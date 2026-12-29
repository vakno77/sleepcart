<?php

namespace App;

use App\Models\Order;
use App\Models\OrderItem;
use Stripe\Checkout\Session;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\InvalidRequestException;
use Stripe\StripeClient;

/**
 * Takes payments on Stripe's hosted payment page, so card details never reach this application.
 */
class StripeCheckout
{
    public function __construct(private StripeClient $stripe) {}

    /**
     * Open a payment page for a pending order and return its URL.
     *
     * @throws ApiErrorException
     */
    public function start(Order $order): string
    {
        $orderUrl = route('orders.show', ['market' => $order->market->code, 'order' => $order]);

        $session = $this->stripe->checkout->sessions->create([
            'mode' => 'payment',
            'allowed_payment_method_types' => ['card'],
            'adaptive_pricing' => ['enabled' => false], // Charge exactly the currency and amount of the order.
            'client_reference_id' => $order->number,
            'customer_email' => $order->email,
            'expires_at' => $order->reserved_until->getTimestamp(),
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower($order->currency),
                    'unit_amount' => $order->total,
                    'product_data' => [
                        'name' => "SleepCart order {$order->reference()}",
                        'description' => $order->items
                            ->map(fn (OrderItem $item): string => "{$item->quantity} × {$item->name}")
                            ->implode('; '),
                    ],
                ],
            ]],
            'success_url' => $orderUrl.'?returned=1',
            'cancel_url' => $orderUrl,
        ], ['idempotency_key' => "checkout-{$order->number}"]);

        $order->update(['stripe_session_id' => $session->id, 'stripe_session_url' => $session->url]);

        return $session->url;
    }

    /**
     * Ask Stripe whether the order was paid. Covers a webhook that is late or never arrives.
     *
     * @throws ApiErrorException
     */
    public function refresh(Order $order): void
    {
        if ($order->stripe_session_id) {
            $order->recordPayment($this->stripe->checkout->sessions->retrieve($order->stripe_session_id));
        }
    }

    /**
     * Close the payment page, then cancel the order and release its stock. When the customer has just paid, the
     * payment is recorded instead.
     *
     * @throws ApiErrorException
     */
    public function cancel(Order $order): void
    {
        if ($order->stripe_session_id) {
            try {
                $this->stripe->checkout->sessions->expire($order->stripe_session_id);
            } catch (InvalidRequestException) {
                // Stripe refuses when the page is already closed: either it expired or the customer paid.
                $session = $this->stripe->checkout->sessions->retrieve($order->stripe_session_id);

                if ($session->status !== Session::STATUS_EXPIRED) {
                    $order->recordPayment($session);

                    return;
                }
            }
        }

        $order->cancel();
    }
}
