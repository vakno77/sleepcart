<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetCurrentMarket;
use App\Models\Market;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /**
     * Send the customer to the market they used last, or to the first market.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $marketCode = Market::active()->where('code', $request->cookie(SetCurrentMarket::COOKIE))->value('code')
            ?? Market::active()->orderBy('id')->value('code');

        abort_if($marketCode === null, 503, 'No market is open.');

        return redirect()->route('products.index', ['market' => $marketCode]);
    }
}
