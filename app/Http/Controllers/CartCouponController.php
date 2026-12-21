<?php

namespace App\Http\Controllers;

use App\Http\Requests\ApplyCouponRequest;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Market;
use Illuminate\Http\RedirectResponse;

class CartCouponController extends Controller
{
    /**
     * Apply a coupon code to the visitor's cart.
     */
    public function store(ApplyCouponRequest $request, Market $market): RedirectResponse
    {
        $coupon = Coupon::findByCode($request->string('code')->toString());

        if (! $coupon?->isUsableIn($market->currency)) {
            return back()->withErrors(['code' => 'This coupon code is not valid.'])->withInput();
        }

        Cart::currentOrCreate()->coupon()->associate($coupon)->save();

        return to_route('cart.show')->with('status', "Coupon {$coupon->code} applied.");
    }

    /**
     * Remove the coupon from the visitor's cart.
     */
    public function destroy(Market $market): RedirectResponse
    {
        Cart::current()?->coupon()->dissociate()->save();

        return to_route('cart.show');
    }
}
