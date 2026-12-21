<?php

namespace Tests\Feature;

use App\Http\Middleware\SetCurrentMarket;
use App\Models\Market;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketSwitchingTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_home_page_redirects_a_new_visitor_to_the_first_market(): void
    {
        Market::factory()->create(['code' => 'si']);
        Market::factory()->create(['code' => 'de']);

        $this->get(route('home'))->assertRedirect(route('products.index', ['market' => 'si']));
    }

    public function test_the_home_page_redirects_to_the_remembered_market(): void
    {
        Market::factory()->create(['code' => 'si']);
        Market::factory()->create(['code' => 'ch', 'currency' => 'CHF']);

        $this->withCookie(SetCurrentMarket::COOKIE, 'ch')
            ->get(route('home'))
            ->assertRedirect(route('products.index', ['market' => 'ch']));
    }

    public function test_the_home_page_ignores_a_remembered_market_that_has_closed(): void
    {
        Market::factory()->create(['code' => 'si']);
        Market::factory()->inactive()->create(['code' => 'hr']);

        $this->withCookie(SetCurrentMarket::COOKIE, 'hr')
            ->get(route('home'))
            ->assertRedirect(route('products.index', ['market' => 'si']));
    }

    public function test_the_home_page_is_unavailable_when_no_market_is_open(): void
    {
        Market::factory()->inactive()->create(['code' => 'si']);

        $this->get(route('home'))->assertServiceUnavailable();
    }

    public function test_visiting_a_market_remembers_it(): void
    {
        Market::factory()->create(['code' => 'de']);

        $this->get(route('products.index', ['market' => 'de']))
            ->assertOk()
            ->assertCookie(SetCurrentMarket::COOKIE, 'de');
    }

    public function test_an_inactive_market_is_not_found(): void
    {
        Market::factory()->inactive()->create(['code' => 'hr']);

        $this->get(route('products.index', ['market' => 'hr']))->assertNotFound();
    }

    public function test_an_unknown_market_is_not_found(): void
    {
        $this->get('/xx')->assertNotFound();
    }

    public function test_the_switcher_links_to_the_same_page_in_every_open_market(): void
    {
        Market::factory()->create(['code' => 'si', 'name' => 'Slovenia']);
        Market::factory()->create(['code' => 'ch', 'name' => 'Switzerland', 'currency' => 'CHF']);
        Market::factory()->inactive()->create(['code' => 'hr', 'name' => 'Croatia']);
        Product::factory()->create(['slug' => 'down-pillow']);

        $this->get(route('products.show', ['market' => 'si', 'product' => 'down-pillow']))
            ->assertOk()
            ->assertSee(route('products.show', ['market' => 'ch', 'product' => 'down-pillow']), escape: false)
            ->assertDontSee(route('products.show', ['market' => 'hr', 'product' => 'down-pillow']), escape: false);
    }

    public function test_the_switcher_keeps_filters_but_starts_from_the_first_page(): void
    {
        Market::factory()->create(['code' => 'si']);
        Market::factory()->create(['code' => 'ch', 'currency' => 'CHF']);

        $this->get(route('products.index', ['market' => 'si', 'category' => 'pillows', 'q' => 'down', 'page' => 2]))
            ->assertOk()
            ->assertSee(e(route('products.index', ['market' => 'ch', 'category' => 'pillows', 'q' => 'down'])), escape: false);
    }

    public function test_the_query_string_cannot_change_which_product_the_switcher_links_to(): void
    {
        Market::factory()->create(['code' => 'si']);
        Market::factory()->create(['code' => 'ch', 'currency' => 'CHF']);
        Product::factory()->create(['slug' => 'down-pillow']);

        $this->get('/si/products/down-pillow?product=other-pillow')
            ->assertOk()
            ->assertDontSee('/ch/products/other-pillow', escape: false);
    }
}
