<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Market;
use App\Models\Order;
use App\OrderStatus;
use App\StripeCheckout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Stripe\Exception\ApiErrorException;

class OrderController extends Controller
{
    /**
     * Show the visitor's order. Stripe sends customers back here after paying (?returned=1) or going back.
     */
    public function show(Request $request, Market $market, Order $order, StripeCheckout $stripe): View
    {
        $this->ensureOrderBelongsToVisitor($order);

        $returned = $request->boolean('returned');

        if ($returned && $order->status === OrderStatus::Pending) {
            try {
                $stripe->refresh($order);
            } catch (ApiErrorException $exception) {
                report($exception); // The webhook will still confirm the payment.
            }
        }

        $this->restoreCart($order);

        return view('orders.show', ['order' => $order->load('items'), 'returned' => $returned]);
    }

    /**
     * Cancel an unpaid order and give the visitor their cart back.
     */
    public function destroy(Market $market, Order $order, StripeCheckout $stripe): RedirectResponse
    {
        $this->ensureOrderBelongsToVisitor($order);

        if ($order->status === OrderStatus::Pending) {
            try {
                $stripe->cancel($order);
            } catch (ApiErrorException $exception) {
                report($exception);

                return to_route('orders.show', ['order' => $order])
                    ->withErrors(['order' => 'We could not cancel the order right now. Please try again.']);
            }
        }

        if ($order->status !== OrderStatus::Cancelled) {
            return to_route('orders.show', ['order' => $order]);
        }

        $this->restoreCart($order);

        return to_route('cart.show')->with('status', "Order {$order->reference()} was cancelled.");
    }

    /**
     * Orders hold personal data, so only the visitor who placed one may see it; to others it does not exist.
     */
    private function ensureOrderBelongsToVisitor(Order $order): void
    {
        abort_unless(in_array($order->id, session(Order::SESSION_KEY, []), true), 404);
    }

    /**
     * Give the cart of a cancelled order back, unless the visitor has already started a new one.
     */
    private function restoreCart(Order $order): void
    {
        if ($order->status === OrderStatus::Cancelled && $order->cart_id && ! Cart::current()) {
            session([Cart::SESSION_KEY => $order->cart_id]);
        }
    }
}
