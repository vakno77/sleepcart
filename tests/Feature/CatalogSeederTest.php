<?php

namespace Tests\Feature;

use App\Models\Market;
use App\Models\Product;
use App\Models\ProductVariant;
use Database\Seeders\CatalogSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_seeded_variant_has_a_price_in_every_market_currency(): void
    {
        $this->seed(CatalogSeeder::class);

        $currencies = Market::active()->distinct()->pluck('currency');
        $variants = ProductVariant::with('prices')->get();

        $this->assertEqualsCanonicalizing(['EUR', 'CHF'], $currencies->all());
        $this->assertNotEmpty($variants);

        foreach ($variants as $variant) {
            foreach ($currencies as $currency) {
                $this->assertGreaterThan(0, $variant->priceIn($currency), "{$variant->sku} has no {$currency} price");
            }
        }
    }

    public function test_seeding_twice_does_not_duplicate_rows(): void
    {
        $this->seed(CatalogSeeder::class);
        $counts = [Market::count(), Product::count(), ProductVariant::count()];

        $this->seed(CatalogSeeder::class);

        $this->assertSame($counts, [Market::count(), Product::count(), ProductVariant::count()]);
    }

    public function test_swiss_prices_are_rounded_to_point_ninety(): void
    {
        $this->seed(CatalogSeeder::class);

        $variant = ProductVariant::with('prices')->where('sku', 'SC-CLOUD-90x200-M')->firstOrFail();

        $this->assertSame(44900, $variant->priceIn('EUR'));
        $this->assertSame(42690, $variant->priceIn('CHF'));
        $this->assertNull($variant->priceIn('HUF'));
    }

    public function test_a_product_with_variants_cannot_be_deleted(): void
    {
        $variant = ProductVariant::factory()->create();

        $this->expectException(QueryException::class);

        $variant->product->delete();
    }

    public function test_the_same_size_and_firmness_cannot_exist_twice_for_one_product(): void
    {
        $variant = ProductVariant::factory()->create();

        $this->expectException(UniqueConstraintViolationException::class);

        ProductVariant::factory()->create([
            'product_id' => $variant->product_id,
            'size' => $variant->size,
            'firmness' => $variant->firmness,
        ]);
    }

    public function test_product_name_falls_back_when_locale_is_missing(): void
    {
        $product = Product::factory()->create(['name' => ['en' => 'Pillow', 'sl' => 'Vzglavnik']]);

        $this->assertSame('Vzglavnik', $product->translate('name', 'sl'));
        $this->assertSame('Pillow', $product->translate('name', 'fr'));
    }
}
