<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\CartCouponController;
use App\Http\Controllers\CartItemController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProductController;
use App\Http\Middleware\SetCurrentMarket;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::prefix('{market}')
    ->where(['market' => '[a-z]{2}'])
    ->middleware(SetCurrentMarket::class)
    ->group(function () {
        Route::get('/', [ProductController::class, 'index'])->name('products.index');
        Route::get('/products/{product:slug}', [ProductController::class, 'show'])
            ->name('products.show')
            ->withoutScopedBindings();

        Route::get('/cart', [CartController::class, 'show'])->name('cart.show');
        Route::post('/cart/items', [CartItemController::class, 'store'])->name('cart.items.store');
        Route::patch('/cart/items/{item}', [CartItemController::class, 'update'])->name('cart.items.update');
        Route::delete('/cart/items/{item}', [CartItemController::class, 'destroy'])->name('cart.items.destroy');
        Route::post('/cart/coupon', [CartCouponController::class, 'store'])
            ->name('cart.coupon.store')
            ->middleware('throttle:10,1'); // Slow down guessing coupon codes: 10 tries a minute.
        Route::delete('/cart/coupon', [CartCouponController::class, 'destroy'])->name('cart.coupon.destroy');
    });
