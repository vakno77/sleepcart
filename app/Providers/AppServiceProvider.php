<?php

namespace App\Providers;

use App\Models\Cart;
use App\Models\Market;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Route::bind('market', fn (string $code): Market => Market::active()->where('code', $code)->firstOrFail());

        View::composer('components.layout', function (ViewContract $view): void {
            // Count what the cart page would total in this market, so the badge never disagrees with it.
            $market = View::shared('currentMarket');
            $cart = $market ? Cart::current() : null;

            $view->with('cartQuantity', $cart ? $cart->summary($market)['quantity'] : 0);
        });
    }
}
