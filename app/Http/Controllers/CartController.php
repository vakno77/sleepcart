<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Market;
use App\Models\Order;
use Illuminate\View\View;

class CartController extends Controller
{
    /**
     * Show the cart priced in the market's currency.
     */
    public function show(Market $market): View
    {
        return view('cart.show', [
            'market' => $market,
            'summary' => Cart::current()?->summary($market),
            'pendingOrders' => Order::pending()->whereKey(session(Order::SESSION_KEY, []))->get(),
        ]);
    }
}
