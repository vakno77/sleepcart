<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Market;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class StockRaceTest extends TestCase
{
    // Other processes must see the data, so it cannot live in the usual uncommitted test transaction.
    use DatabaseMigrations;

    public function test_customers_racing_for_the_last_item_get_exactly_one_order(): void
    {
        $market = Market::factory()->create(['code' => 'si']);
        $variant = ProductVariant::factory()->create(['stock' => 1]);
        $variant->prices()->create(['currency' => 'EUR', 'amount' => 5990]);
        $startAt = microtime(true) + 12;

        $processes = collect(range(1, 4))->map(function () use ($market, $variant, $startAt): Process {
            $cart = Cart::factory()->create();
            $cart->items()->create(['product_variant_id' => $variant->id, 'quantity' => 1]);

            $process = new Process(
                [PHP_BINARY, base_path('tests/Support/place-order.php'), $cart->id, $market->id, 5990, sprintf('%.4F', $startAt)],
                env: ['APP_ENV' => 'testing', 'DB_DATABASE' => config('database.connections.mysql.database')],
            );
            $process->start();

            return $process;
        });

        $results = $processes->map(function (Process $process): string {
            $process->wait();

            return trim($process->getOutput().$process->getErrorOutput());
        });

        $this->assertEqualsCanonicalizing(['ordered', 'refused', 'refused', 'refused'], $results->all());
        $this->assertSame(1, Order::count());
        $this->assertSame(0, $variant->fresh()->stock);
    }
}
