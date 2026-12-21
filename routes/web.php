<?php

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
    });
