<?php

namespace App\Providers;

use App\Models\Cart;
use App\Models\Market;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Stripe\HttpClient\CurlClient;
use Stripe\StripeClient;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(StripeClient::class, function (): StripeClient {
            // Stripe's default is to wait up to 80 seconds; a customer should not.
            CurlClient::instance()->setTimeout(15);
            CurlClient::instance()->setConnectTimeout(5);

            return new StripeClient([
                'api_key' => config('services.stripe.secret') ?: null,
                'max_network_retries' => 2,
            ]);
        });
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
