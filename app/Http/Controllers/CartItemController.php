<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddCartItemRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Market;
use App\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;

class CartItemController extends Controller
{
    /**
     * Add a variant to the visitor's cart.
     */
    public function store(AddCartItemRequest $request, Market $market): RedirectResponse
    {
        $variant = ProductVariant::pricedIn($market->currency)
            ->whereHas('product', fn ($products) => $products->active())
            ->with('product')
            ->find($request->integer('variant_id'));

        if (! $variant || ! $variant->isInStock()) {
            return back()->withErrors(['variant_id' => 'Sorry, this item is not available.']);
        }

        Cart::currentOrCreate()->add($variant, $request->integer('quantity', 1));

        return to_route('cart.show')->with('status', "Added {$variant->product->name} ({$variant->sizeLabel()}) to your cart.");
    }

    /**
     * Change how many units of a line the cart holds.
     */
    public function update(UpdateCartItemRequest $request, Market $market, CartItem $item): RedirectResponse
    {
        $this->ensureItemIsInCurrentCart($item);

        $item->update(['quantity' => Cart::allowedQuantity($item->variant, $request->integer('quantity'))]);

        return to_route('cart.show');
    }

    /**
     * Remove a line from the cart.
     */
    public function destroy(Market $market, CartItem $item): RedirectResponse
    {
        $this->ensureItemIsInCurrentCart($item);

        $item->delete();

        return to_route('cart.show');
    }

    /**
     * Visitors may only change lines of their own cart; anything else looks like it does not exist.
     */
    private function ensureItemIsInCurrentCart(CartItem $item): void
    {
        abort_unless($item->cart_id === (int) session(Cart::SESSION_KEY), 404);
    }
}
