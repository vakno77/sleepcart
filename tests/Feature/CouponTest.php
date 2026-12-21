<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Market;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CouponTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Market::factory()->create(['code' => 'si', 'currency' => 'EUR', 'vat_rate' => 2200]);
        Market::factory()->create(['code' => 'ch', 'currency' => 'CHF', 'vat_rate' => 810]);

        $variant = ProductVariant::factory()->for(Product::factory())->create(['stock' => 10]);
        $variant->prices()->createMany([['currency' => 'EUR', 'amount' => 44900], ['currency' => 'CHF', 'amount' => 42690]]);

        $this->post(route('cart.items.store', ['market' => 'si']), ['variant_id' => $variant->id]);
    }

    public function test_a_percent_coupon_takes_a_share_off_the_subtotal(): void
    {
        Coupon::factory()->create(['code' => 'WELCOME10', 'value' => 1000]);

        $this->post(route('cart.coupon.store', ['market' => 'si']), ['code' => ' welcome10 '])
            ->assertRedirect(route('cart.show', ['market' => 'si']));

        $this->get(route('cart.show', ['market' => 'si']))
            ->assertSee('Coupon WELCOME10')
            ->assertSee('−€44.90')
            ->assertSeeInOrder(['Total', '€404.10']);
    }

    public function test_a_fixed_coupon_never_makes_the_total_negative(): void
    {
        $coupon = Coupon::factory()->fixed(100000)->create();

        $this->post(route('cart.coupon.store', ['market' => 'si']), ['code' => $coupon->code]);

        $this->assertSame(0, Cart::firstOrFail()->summary(Market::firstWhere('code', 'si'))['total']);
    }

    public function test_unknown_expired_inactive_and_future_coupons_are_rejected(): void
    {
        $codes = [
            'NOSUCHCODE',
            Coupon::factory()->expired()->create()->code,
            Coupon::factory()->create(['is_active' => false])->code,
            Coupon::factory()->create(['starts_at' => now()->addDay()])->code,
        ];

        foreach ($codes as $code) {
            $this->post(route('cart.coupon.store', ['market' => 'si']), ['code' => $code])
                ->assertSessionHasErrors(['code' => 'This coupon code is not valid.']);
        }

        $this->assertNull(Cart::firstOrFail()->coupon_id);
    }

    public function test_a_euro_coupon_cannot_be_applied_in_a_franc_market(): void
    {
        $coupon = Coupon::factory()->fixed(2000, 'EUR')->create();

        $this->post(route('cart.coupon.store', ['market' => 'ch']), ['code' => $coupon->code])
            ->assertSessionHasErrors('code');
    }

    public function test_a_euro_coupon_stops_counting_after_switching_to_a_franc_market(): void
    {
        $coupon = Coupon::factory()->fixed(2000, 'EUR')->create();
        $this->post(route('cart.coupon.store', ['market' => 'si']), ['code' => $coupon->code]);

        $this->get(route('cart.show', ['market' => 'ch']))
            ->assertSee("can't be used in", escape: false)
            ->assertSeeInOrder(['Total', "CHF\u{00A0}426.90"]);
    }

    public function test_guessing_coupon_codes_is_rate_limited(): void
    {
        foreach (range(1, 10) as $attempt) {
            $this->post(route('cart.coupon.store', ['market' => 'si']), ['code' => "GUESS{$attempt}"]);
        }

        $this->post(route('cart.coupon.store', ['market' => 'si']), ['code' => 'GUESS11'])->assertTooManyRequests();
    }

    public function test_the_coupon_can_be_removed(): void
    {
        $coupon = Coupon::factory()->create();
        $this->post(route('cart.coupon.store', ['market' => 'si']), ['code' => $coupon->code]);

        $this->delete(route('cart.coupon.destroy', ['market' => 'si']));

        $this->assertNull(Cart::firstOrFail()->coupon_id);
    }
}
