<?php

namespace App\Http\Controllers;

use App\Http\Requests\PlaceOrderRequest;
use App\Models\Cart;
use App\Models\Market;
use App\Models\Order;
use App\OrderStatus;
use App\StripeCheckout;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Stripe\Exception\ApiErrorException;

class CheckoutController extends Controller
{
    /**
     * Ask for the delivery address and show what will be ordered.
     */
    public function show(Market $market): View|RedirectResponse
    {
        $summary = Cart::current()?->summary($market);

        if (! $summary || $summary['lines'] === []) {
            return to_route('cart.show');
        }

        return view('checkout.show', ['market' => $market, 'summary' => $summary]);
    }

    /**
     * Place the order, which reserves its stock, and send the customer to Stripe to pay.
     */
    public function store(PlaceOrderRequest $request, Market $market, StripeCheckout $stripe): RedirectResponse
    {
        $cart = Cart::current();

        if (! $cart) {
            return to_route('cart.show');
        }

        // One checkout per cart at a time: a double click must not cancel an order whose payment page just opened.
        // The lock outlives the longest wait for Stripe.
        try {
            return Cache::lock("checkout-{$cart->id}", 90)->block(10, fn () => $this->placeOrder($request, $market, $cart, $stripe));
        } catch (LockTimeoutException) {
            return $this->backToCart('Your order is still being processed. Please try again in a moment.');
        }
    }

    private function placeOrder(PlaceOrderRequest $request, Market $market, Cart $cart, StripeCheckout $stripe): RedirectResponse
    {
        $order = null;

        try {
            // The visitor may have changed the cart or address since an earlier attempt, so start over.
            if ($earlier = Order::pending()->firstWhere('cart_id', $cart->id)) {
                $stripe->cancel($earlier);

                if ($earlier->status === OrderStatus::Paid) {
                    session()->push(Order::SESSION_KEY, $earlier->id);

                    return to_route('orders.show', ['order' => $earlier]);
                }
            }

            $order = Order::place($cart, $market, $request->safe()->except('total'), $request->integer('total'));

            if (! $order) {
                return $this->backToCart('Your cart cannot be ordered as shown. Please check the items and the total, then try again.');
            }

            $paymentUrl = $stripe->start($order);
        } catch (ApiErrorException $exception) {
            report($exception);
            $order?->cancel();

            return $this->backToCart('We could not open the payment page. You have not been charged. Please try again.');
        }

        // The cart now belongs to the order; it comes back if the order is cancelled.
        session()->forget(Cart::SESSION_KEY);
        session()->push(Order::SESSION_KEY, $order->id);

        return redirect()->away($paymentUrl);
    }

    private function backToCart(string $error): RedirectResponse
    {
        return to_route('cart.show')->withErrors(['cart' => $error]);
    }
}
