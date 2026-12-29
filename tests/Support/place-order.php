<?php

// Places one order in its own process, so StockRaceTest can run several at the same moment.
// Usage: php place-order.php <cart id> <market id> <total> <start time>

use App\Models\Cart;
use App\Models\Market;
use App\Models\Order;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Events\TransactionRolledBack;
use Illuminate\Support\Facades\Event;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $cartId, $marketId, $total, $startAt] = $argv;

$cart = Cart::findOrFail($cartId);
$market = Market::findOrFail($marketId);

// Without the stock lock the orders deadlock and are retried, which can hide the missing lock. Make that visible.
Event::listen(TransactionRolledBack::class, function (): void {
    echo 'rolled back, ';
});

// Everything is loaded: wait for the common start so the orders really overlap.
if (microtime(true) >= (float) $startAt) {
    exit('late');
}

time_sleep_until((float) $startAt);

$order = Order::place($cart, $market, [
    'email' => 'buyer@example.com',
    'name' => 'Buyer',
    'address' => 'Street 1',
    'postal_code' => '1000',
    'city' => 'Ljubljana',
], (int) $total);

echo $order ? 'ordered' : 'refused';
