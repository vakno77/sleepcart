<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Market;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_listing_shows_each_product_with_its_lowest_price_in_the_market_currency(): void
    {
        $market = Market::factory()->create(['code' => 'si']);
        $product = Product::factory()->create(['name' => 'Cloud Mattress']);
        $this->variantPricedAt($product, ['EUR' => 64900], ['size' => '140x200']);
        $this->variantPricedAt($product, ['EUR' => 44900], ['size' => '90x200']);

        $this->get(route('products.index', ['market' => $market->code]))
            ->assertOk()
            ->assertSeeInOrder(['Cloud Mattress', 'from', '€449.00'])
            ->assertDontSee('€649.00');
    }

    public function test_a_swiss_franc_market_shows_franc_prices(): void
    {
        $market = Market::factory()->create(['code' => 'ch', 'currency' => 'CHF', 'vat_rate' => 810]);
        $product = Product::factory()->create();
        $this->variantPricedAt($product, ['EUR' => 44900, 'CHF' => 42690]);

        $this->get(route('products.index', ['market' => $market->code]))
            ->assertOk()
            ->assertSee("CHF\u{00A0}426.90") // intl puts a non-breaking space after the currency code
            ->assertDontSee('€449.00')
            ->assertSee('include 8.1% VAT');
    }

    public function test_the_listing_hides_products_that_cannot_be_bought_in_the_market(): void
    {
        $market = Market::factory()->create(['code' => 'ch', 'currency' => 'CHF']);
        $this->variantPricedAt(Product::factory()->create(['name' => 'Buyable Pillow']), ['CHF' => 5990]);
        $this->variantPricedAt(Product::factory()->inactive()->create(['name' => 'Hidden Product']), ['CHF' => 5990]);
        $this->variantPricedAt(Product::factory()->create(['name' => 'Euro Only Product']), ['EUR' => 5990]);
        $this->variantPricedAt(Product::factory()->create(['name' => 'Retired Variant Product']), ['CHF' => 5990], active: false);

        $this->get(route('products.index', ['market' => $market->code]))
            ->assertOk()
            ->assertSee('Buyable Pillow')
            ->assertDontSee('Hidden Product')
            ->assertDontSee('Euro Only Product')
            ->assertDontSee('Retired Variant Product');
    }

    public function test_the_listing_can_be_filtered_by_category(): void
    {
        $market = Market::factory()->create(['code' => 'si']);
        $pillows = Category::factory()->create(['slug' => 'pillows', 'name' => 'Pillows']);
        $this->variantPricedAt(Product::factory()->for($pillows)->create(['name' => 'Down Pillow']), ['EUR' => 8990]);
        $this->variantPricedAt(Product::factory()->create(['name' => 'Latex Mattress']), ['EUR' => 52900]);

        $this->get(route('products.index', ['market' => $market->code, 'category' => 'pillows']))
            ->assertOk()
            ->assertSee('Down Pillow')
            ->assertDontSee('Latex Mattress');
    }

    public function test_the_listing_groups_products_by_category_in_shop_order(): void
    {
        $market = Market::factory()->create(['code' => 'si']);
        $mattresses = Category::factory()->create(['name' => 'Mattresses', 'position' => 1]);
        $pillows = Category::factory()->create(['name' => 'Pillows', 'position' => 2]);
        $this->variantPricedAt(Product::factory()->for($pillows)->create(['name' => 'A Down Pillow']), ['EUR' => 8990]);
        $this->variantPricedAt(Product::factory()->for($mattresses)->create(['name' => 'Z Latex Mattress']), ['EUR' => 52900]);
        $this->variantPricedAt(Product::factory()->for($pillows)->create(['name' => 'B Gel Pillow']), ['EUR' => 4990]);

        $this->get(route('products.index', ['market' => $market->code]))
            ->assertOk()
            ->assertSeeInOrder(['Z Latex Mattress', 'A Down Pillow', 'B Gel Pillow']);
    }

    public function test_pillows_are_drawn_with_the_long_side_across_the_bed(): void
    {
        $market = Market::factory()->create(['code' => 'si']);
        $pillows = Category::factory()->create(['slug' => 'pillows']);
        $product = Product::factory()->for($pillows)->create();
        $this->variantPricedAt($product, ['EUR' => 5990], ['size' => '40x60']);
        $this->variantPricedAt($product, ['EUR' => 6990], ['size' => '50x70']);

        $this->get(route('products.show', ['market' => $market->code, 'product' => $product]))
            ->assertOk()
            ->assertSee('70 by 50 cm, seen from above');
    }

    public function test_a_product_that_fits_the_bed_is_drawn_in_the_bed_size(): void
    {
        $market = Market::factory()->create(['code' => 'si']);
        $product = Product::factory()->create();
        $this->variantPricedAt($product, ['EUR' => 44900], ['size' => '160x200']);
        $this->variantPricedAt($product, ['EUR' => 54900], ['size' => '180x200']);

        $this->get(route('products.show', ['market' => $market->code, 'product' => $product]))
            ->assertOk()
            ->assertSee('160 by 200 cm, seen from above');
    }

    public function test_an_empty_category_still_shows_its_name_as_the_heading(): void
    {
        $market = Market::factory()->create(['code' => 'si']);
        Category::factory()->create(['slug' => 'duvets', 'name' => 'Duvets']);

        $this->get(route('products.index', ['market' => $market->code, 'category' => 'duvets']))
            ->assertOk()
            ->assertSeeInOrder(['<h1', 'Duvets', '</h1>', 'No products found.'], false);
    }

    public function test_the_listing_can_be_searched_by_name(): void
    {
        $market = Market::factory()->create(['code' => 'si']);
        $this->variantPricedAt(Product::factory()->create(['name' => 'Memory Foam Pillow']), ['EUR' => 5990]);
        $this->variantPricedAt(Product::factory()->create(['name' => 'Summer Duvet']), ['EUR' => 7990]);

        $this->get(route('products.index', ['market' => $market->code, 'q' => 'foam']))
            ->assertOk()
            ->assertSee('Memory Foam Pillow')
            ->assertDontSee('Summer Duvet');
    }

    public function test_search_wildcards_are_matched_literally(): void
    {
        $market = Market::factory()->create(['code' => 'si']);
        $this->variantPricedAt(Product::factory()->create(['name' => 'Summer Duvet']), ['EUR' => 7990]);

        $this->get(route('products.index', ['market' => $market->code, 'q' => '%']))
            ->assertOk()
            ->assertDontSee('Summer Duvet')
            ->assertSee('No products found');
    }

    public function test_a_non_text_search_is_ignored(): void
    {
        Market::factory()->create(['code' => 'si']);
        $this->variantPricedAt(Product::factory()->create(['name' => 'Summer Duvet']), ['EUR' => 7990]);

        $this->get('/si?q[]=duvet')
            ->assertOk()
            ->assertSee('Summer Duvet');
    }

    public function test_the_product_page_shows_each_variant_with_price_and_availability(): void
    {
        $market = Market::factory()->create(['code' => 'si', 'name' => 'Slovenia', 'vat_rate' => 2200]);
        $product = Product::factory()->create(['slug' => 'cloud-mattress', 'name' => 'Cloud Mattress']);
        $this->variantPricedAt($product, ['EUR' => 44900], ['size' => '90x200', 'stock' => 10]);
        $this->variantPricedAt($product, ['EUR' => 64900], ['size' => '140x200', 'stock' => ProductVariant::LOW_STOCK]);
        $this->variantPricedAt($product, ['EUR' => 74900], ['size' => '160x200', 'stock' => 0]);
        $this->variantPricedAt($product, ['EUR' => 84900], ['size' => '180x200'], active: false);

        $this->get(route('products.show', ['market' => $market->code, 'product' => 'cloud-mattress']))
            ->assertOk()
            ->assertSee('Cloud Mattress')
            ->assertSeeInOrder(['90 × 200 cm', 'In stock', '€449.00'])
            ->assertSeeInOrder(['140 × 200 cm', 'Only '.ProductVariant::LOW_STOCK.' left', '€649.00'])
            ->assertSeeInOrder(['160 × 200 cm', 'Sold out', '€749.00'])
            ->assertDontSee('180 × 200 cm')
            ->assertSee('Prices in EUR include 22% VAT for Slovenia.');
    }

    public function test_the_product_page_says_when_the_product_is_not_sold_in_the_market(): void
    {
        $market = Market::factory()->create(['code' => 'ch', 'name' => 'Switzerland', 'currency' => 'CHF']);
        $product = Product::factory()->create(['slug' => 'euro-pillow']);
        $this->variantPricedAt($product, ['EUR' => 5990]);

        $this->get(route('products.show', ['market' => $market->code, 'product' => 'euro-pillow']))
            ->assertOk()
            ->assertSee('This product is not available in Switzerland.')
            ->assertDontSee('seen from above');
    }

    public function test_an_inactive_product_page_is_not_found(): void
    {
        $market = Market::factory()->create(['code' => 'si']);
        Product::factory()->inactive()->create(['slug' => 'old-mattress']);

        $this->get(route('products.show', ['market' => $market->code, 'product' => 'old-mattress']))
            ->assertNotFound();
    }

    public function test_an_unknown_product_page_is_not_found(): void
    {
        $market = Market::factory()->create(['code' => 'si']);

        $this->get(route('products.show', ['market' => $market->code, 'product' => 'does-not-exist']))
            ->assertNotFound();
    }

    /**
     * @param  array<string, int>  $prices  Amounts in cents keyed by currency.
     * @param  array<string, mixed>  $attributes
     */
    private function variantPricedAt(Product $product, array $prices, array $attributes = [], bool $active = true): ProductVariant
    {
        $factory = ProductVariant::factory()->for($product);

        $variant = ($active ? $factory : $factory->inactive())->create($attributes);

        foreach ($prices as $currency => $amount) {
            $variant->prices()->create(['currency' => $currency, 'amount' => $amount]);
        }

        return $variant;
    }
}
