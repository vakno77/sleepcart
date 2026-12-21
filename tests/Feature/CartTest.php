<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Market;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    private Market $slovenia;

    protected function setUp(): void
    {
        parent::setUp();

        $this->slovenia = Market::factory()->create(['code' => 'si', 'name' => 'Slovenia', 'currency' => 'EUR', 'vat_rate' => 2200]);
    }

    public function test_an_empty_cart_says_so(): void
    {
        $this->get(route('cart.show', ['market' => 'si']))
            ->assertOk()
            ->assertSee('Your cart is empty.');
    }

    public function test_adding_a_variant_shows_it_in_the_cart_with_totals_and_vat(): void
    {
        $variant = $this->variant(['EUR' => 44900], ['stock' => 5], name: 'Cloud Mattress');

        $this->post(route('cart.items.store', ['market' => 'si']), ['variant_id' => $variant->id, 'quantity' => 2])
            ->assertRedirect(route('cart.show', ['market' => 'si']));

        $this->get(route('cart.show', ['market' => 'si']))
            ->assertOk()
            ->assertSee('Cloud Mattress')
            ->assertSee('€898.00')
            ->assertSeeInOrder(['Includes 22% VAT', '€161.93']); // 898.00 - 898.00 / 1.22
    }

    public function test_adding_the_same_variant_again_merges_the_line(): void
    {
        $variant = $this->variant(['EUR' => 5990], ['stock' => 20]);

        $this->post(route('cart.items.store', ['market' => 'si']), ['variant_id' => $variant->id]);
        $this->post(route('cart.items.store', ['market' => 'si']), ['variant_id' => $variant->id, 'quantity' => 2]);

        $this->assertSame(1, CartItem::count());
        $this->assertSame(3, CartItem::first()->quantity);
    }

    public function test_the_quantity_is_capped_at_the_stock(): void
    {
        $variant = $this->variant(['EUR' => 5990], ['stock' => 2]);

        $this->post(route('cart.items.store', ['market' => 'si']), ['variant_id' => $variant->id, 'quantity' => 5]);

        $this->assertSame(2, CartItem::first()->quantity);
    }

    public function test_sold_out_retired_or_unpriced_variants_cannot_be_added(): void
    {
        $soldOut = $this->variant(['EUR' => 5990], ['stock' => 0]);
        $retired = $this->variant(['EUR' => 5990], ['is_active' => false]);
        $francsOnly = $this->variant(['CHF' => 5990]);

        foreach ([$soldOut, $retired, $francsOnly] as $variant) {
            $this->post(route('cart.items.store', ['market' => 'si']), ['variant_id' => $variant->id])
                ->assertSessionHasErrors('variant_id');
        }

        $this->assertSame(0, CartItem::count());
    }

    public function test_a_line_can_be_updated_and_removed(): void
    {
        $variant = $this->variant(['EUR' => 5990], ['stock' => 10]);
        $this->post(route('cart.items.store', ['market' => 'si']), ['variant_id' => $variant->id]);
        $item = CartItem::firstOrFail();

        $this->patch(route('cart.items.update', ['market' => 'si', 'item' => $item]), ['quantity' => 4]);
        $this->assertSame(4, $item->fresh()->quantity);

        $this->delete(route('cart.items.destroy', ['market' => 'si', 'item' => $item]));
        $this->assertModelMissing($item);
    }

    public function test_a_visitor_cannot_change_someone_elses_cart(): void
    {
        $othersItem = CartItem::factory()->create(['quantity' => 1]);
        $this->post(route('cart.items.store', ['market' => 'si']), ['variant_id' => $this->variant(['EUR' => 5990])->id]);

        $this->patch(route('cart.items.update', ['market' => 'si', 'item' => $othersItem]), ['quantity' => 3])->assertNotFound();
        $this->delete(route('cart.items.destroy', ['market' => 'si', 'item' => $othersItem]))->assertNotFound();

        $this->assertSame(1, $othersItem->fresh()->quantity);
    }

    public function test_switching_market_reprices_the_cart_in_that_currency(): void
    {
        Market::factory()->create(['code' => 'ch', 'currency' => 'CHF', 'vat_rate' => 810]);
        $variant = $this->variant(['EUR' => 44900, 'CHF' => 42690]);

        $this->post(route('cart.items.store', ['market' => 'si']), ['variant_id' => $variant->id]);

        $this->get(route('cart.show', ['market' => 'ch']))
            ->assertOk()
            ->assertSee("CHF\u{00A0}426.90")
            ->assertDontSee('€449.00');
    }

    public function test_a_line_that_became_unavailable_is_left_out_of_the_total(): void
    {
        $variant = $this->variant(['EUR' => 5990], ['stock' => 3], name: 'Down Pillow');
        $this->post(route('cart.items.store', ['market' => 'si']), ['variant_id' => $variant->id]);

        $variant->update(['stock' => 0]);

        $summary = Cart::firstOrFail()->summary($this->slovenia);
        $this->assertSame(0, $summary['total']);
        $this->assertCount(1, $summary['unavailable']);

        $this->get(route('cart.show', ['market' => 'si']))->assertSee('Down Pillow (90 × 200 cm) is no longer available');
    }

    public function test_when_stock_drops_the_cart_prices_only_what_is_left(): void
    {
        $variant = $this->variant(['EUR' => 5990], ['stock' => 10]);
        $this->post(route('cart.items.store', ['market' => 'si']), ['variant_id' => $variant->id, 'quantity' => 5]);

        $variant->update(['stock' => 2]);

        $summary = Cart::firstOrFail()->summary($this->slovenia);
        $this->assertSame(2, $summary['quantity']);
        $this->assertSame(11980, $summary['total']);

        $this->get(route('cart.show', ['market' => 'si']))->assertSee('Only 2 left, so we reduced the quantity.');
    }

    public function test_the_header_count_leaves_out_items_not_sold_in_the_market(): void
    {
        Market::factory()->create(['code' => 'ch', 'currency' => 'CHF']);
        $this->post(route('cart.items.store', ['market' => 'si']), ['variant_id' => $this->variant(['EUR' => 5990])->id]);

        $this->get(route('products.index', ['market' => 'ch']))->assertSee('aria-label="0 items"', escape: false);
    }

    public function test_the_header_shows_how_many_items_are_in_the_cart(): void
    {
        $variant = $this->variant(['EUR' => 5990], ['stock' => 10]);
        $this->post(route('cart.items.store', ['market' => 'si']), ['variant_id' => $variant->id, 'quantity' => 3]);

        $this->get(route('products.index', ['market' => 'si']))->assertSee('aria-label="3 items"', escape: false);
    }

    /**
     * @param  array<string, int>  $prices  Amounts in minor units keyed by currency
     * @param  array<string, mixed>  $attributes
     */
    private function variant(array $prices, array $attributes = [], string $name = 'Test Product'): ProductVariant
    {
        $variant = ProductVariant::factory()
            ->for(Product::factory()->state(['name' => $name]))
            ->create(['size' => '90x200', 'stock' => 10, ...$attributes]);

        foreach ($prices as $currency => $amount) {
            $variant->prices()->create(['currency' => $currency, 'amount' => $amount]);
        }

        return $variant;
    }
}
