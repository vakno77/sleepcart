<?php

namespace Tests\Feature;

use App\Mail\OrderConfirmation;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Market;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\OrderStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Sleep;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\FakeStripe;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private FakeStripe $stripe;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->stripe = FakeStripe::install();
        Market::factory()->create(['code' => 'si', 'name' => 'Slovenia', 'vat_rate' => 2200]);
    }

    public function test_checkout_needs_items_in_the_cart(): void
    {
        $this->get('/si/checkout')->assertRedirect('/si/cart');
        $this->checkout(5990)->assertRedirect('/si/cart');

        $this->assertSame(0, Order::count());
    }

    public function test_placing_an_order_reserves_the_stock_and_opens_the_payment_page(): void
    {
        $variant = $this->variantInCart(price: 5990, stock: 5, quantity: 2);

        $this->get('/si/checkout')->assertOk()->assertSee('Down Pillow')->assertSee('€119.80');
        $this->checkout(11980)->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_fake');

        $order = Order::sole();
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame([11980, 2160, 'EUR'], [$order->total, $order->vat, $order->currency]);
        $this->assertSame(3, $variant->fresh()->stock);

        $request = $this->stripe->requests[0];
        $this->assertSame(11980, $request['params']['line_items'][0]['price_data']['unit_amount']);
        $this->assertSame('eur', $request['params']['line_items'][0]['price_data']['currency']);
        $this->assertSame($order->reserved_until->getTimestamp(), $request['params']['expires_at']);
        $this->assertContains("Idempotency-Key: checkout-{$order->number}", $request['headers']);
    }

    public function test_the_order_keeps_its_own_copy_of_names_prices_and_discount(): void
    {
        $variant = $this->variantInCart(price: 10000, stock: 5);
        Cart::sole()->coupon()->associate(Coupon::factory()->create(['code' => 'SAVE10', 'value' => 1000]))->save();
        $this->checkout(9000);

        $variant->product->update(['name' => 'Renamed']);
        $variant->prices()->update(['amount' => 1]);

        $order = Order::sole();
        $this->assertSame([10000, 1000, 9000, 'SAVE10'], [$order->subtotal, $order->discount, $order->total, $order->coupon_code]);
        $this->assertSame(['Down Pillow, 50 × 70 cm, Soft', 10000], [$order->items->sole()->name, $order->items->sole()->unit_price]);
    }

    public function test_the_order_is_refused_when_the_total_changed(): void
    {
        $variant = $this->variantInCart(price: 5990, stock: 5);
        $variant->prices()->update(['amount' => 6990]);

        $this->checkout(5990)->assertRedirect('/si/cart')->assertSessionHasErrors('cart');

        $this->assertSame(0, Order::count());
        $this->assertSame(5, $variant->fresh()->stock);
    }

    #[TestWith([0], 'sold out')]
    #[TestWith([1], 'less stock than ordered')]
    public function test_the_order_is_refused_when_stock_ran_low(int $stockLeft): void
    {
        $variant = $this->variantInCart(price: 5990, stock: 5, quantity: 2);
        $variant->update(['stock' => $stockLeft]);

        $this->checkout(5990 * $stockLeft)->assertRedirect('/si/cart')->assertSessionHasErrors('cart');

        $this->assertSame(0, Order::count());
        $this->assertSame($stockLeft, $variant->fresh()->stock);
    }

    public function test_a_total_below_the_stripe_minimum_is_refused(): void
    {
        $this->variantInCart(price: Order::MINIMUM_TOTAL - 1, stock: 5);

        $this->get('/si/cart')->assertSee('Orders must be at least €0.50')->assertDontSee('Go to checkout');
        $this->checkout(Order::MINIMUM_TOTAL - 1)->assertSessionHasErrors('cart');

        $this->assertSame(0, Order::count());
    }

    public function test_address_fields_are_required(): void
    {
        $this->variantInCart(price: 5990, stock: 5);

        $this->post('/si/checkout')->assertSessionHasErrors(['email', 'name', 'address', 'postal_code', 'city', 'total']);
    }

    #[TestWith(['not-an-email'], 'no domain')]
    #[TestWith(["\"a\r\n b\"@example.com"], 'line break')]
    public function test_a_bad_email_is_rejected(string $email): void
    {
        $this->variantInCart(price: 5990, stock: 5);

        $this->checkout(5990, ['email' => $email])->assertSessionHasErrors('email');
    }

    public function test_checking_out_the_same_cart_again_replaces_the_unpaid_order(): void
    {
        $variant = $this->variantInCart(price: 5990, stock: 5);
        $cartId = Cart::sole()->id;
        $this->checkout(5990, ['city' => 'Lubljana']);
        $this->stripe->openNewPage('cs_test_second');

        $this->withSession([Cart::SESSION_KEY => $cartId])->checkout(5990, ['city' => 'Ljubljana'])->assertRedirectContains('checkout.stripe.com');

        [$first, $second] = Order::orderBy('id')->get()->all();
        $this->assertContains("/v1/checkout/sessions/{$first->stripe_session_id}/expire", array_column($this->stripe->requests, 'path'));
        $this->assertSame([OrderStatus::Cancelled, OrderStatus::Pending], [$first->status, $second->status]);
        $this->assertSame('Ljubljana', $second->city);
        $this->assertSame(4, $variant->fresh()->stock);
    }

    public function test_checking_out_again_after_paying_shows_the_paid_order(): void
    {
        $variant = $this->variantInCart(price: 5990, stock: 5);
        $cartId = Cart::sole()->id;
        $this->checkout(5990);
        $this->stripe->pay();

        $this->withSession([Cart::SESSION_KEY => $cartId])->checkout(5990)->assertRedirect($this->orderUrl());

        $this->assertSame(OrderStatus::Paid, Order::sole()->status);
        $this->assertSame(4, $variant->fresh()->stock);
    }

    public function test_a_second_checkout_waits_for_the_first_and_changes_nothing(): void
    {
        Sleep::fake(syncWithCarbon: true);
        $variant = $this->variantInCart(price: 5990, stock: 5);
        Cache::lock('checkout-'.Cart::sole()->id, 90)->get();

        $this->checkout(5990)->assertRedirect('/si/cart')->assertSessionHasErrors('cart');

        $this->assertSame(0, Order::count());
        $this->assertSame(5, $variant->fresh()->stock);
    }

    public function test_a_visitor_can_still_open_an_earlier_order_after_placing_another(): void
    {
        $this->variantInCart(price: 5990, stock: 5);
        $this->checkout(5990);
        $first = Order::sole();
        $this->stripe->openNewPage('cs_test_second');
        $this->variantInCart(price: 6990, stock: 5);
        $this->checkout(6990);

        $this->get("/si/orders/{$first->number}")->assertOk();
        $this->get('/si/cart')->assertSee($first->reference())->assertSee(Order::latest('id')->first()->reference());
    }

    public function test_coupon_attempts_do_not_use_up_the_checkout_limit(): void
    {
        $this->variantInCart(price: 5990, stock: 5);

        foreach (range(1, 11) as $attempt) {
            $response = $this->post('/si/cart/coupon', ['code' => 'WRONG']);
        }

        $response->assertTooManyRequests();
        $this->checkout(5990)->assertRedirectContains('checkout.stripe.com');
    }

    public function test_when_stripe_is_down_the_stock_and_the_cart_are_kept(): void
    {
        $variant = $this->variantInCart(price: 5990, stock: 5);
        $this->stripe->isDown = true;

        $this->checkout(5990)->assertRedirect('/si/cart')->assertSessionHasErrors('cart');

        $this->assertSame(OrderStatus::Cancelled, Order::sole()->status);
        $this->assertSame(5, $variant->fresh()->stock);
        $this->get('/si/cart')->assertSee('Down Pillow');
    }

    public function test_returning_after_paying_confirms_the_order_without_waiting_for_the_webhook(): void
    {
        $variant = $this->variantInCart(price: 5990, stock: 5);
        $this->checkout(5990);
        $this->stripe->pay();

        $this->get($this->orderUrl().'?returned=1')->assertOk()->assertSee('Thank you for your order');

        $this->assertSame(OrderStatus::Paid, Order::sole()->status);
        $this->assertSame(4, $variant->fresh()->stock);
        $this->assertSame(0, Cart::count());
        Mail::assertQueued(OrderConfirmation::class, fn (OrderConfirmation $mail): bool => $mail->hasTo('ana@example.com'));
    }

    public function test_returning_without_paying_does_not_confirm_the_order(): void
    {
        $this->variantInCart(price: 5990, stock: 5);
        $this->checkout(5990);

        $this->get($this->orderUrl().'?returned=1')->assertOk()->assertSee('Confirming your payment');

        $this->assertSame(OrderStatus::Pending, Order::sole()->status);
        Mail::assertNothingQueued();
    }

    public function test_cancelling_closes_the_payment_page_and_returns_stock_and_cart(): void
    {
        $variant = $this->variantInCart(price: 5990, stock: 5);
        $this->checkout(5990);
        $this->get('/si/cart')->assertSee('is waiting for payment');

        $this->delete($this->orderUrl())->assertRedirect('/si/cart');

        $this->assertSame('expired', $this->stripe->status);
        $this->assertSame(OrderStatus::Cancelled, Order::sole()->status);
        $this->assertSame(5, $variant->fresh()->stock);
        $this->get('/si/cart')->assertSee('Down Pillow')->assertDontSee('is waiting for payment');
    }

    public function test_cancelling_an_order_that_was_just_paid_keeps_it_paid(): void
    {
        $variant = $this->variantInCart(price: 5990, stock: 5);
        $this->checkout(5990);
        $this->stripe->pay();

        $this->delete($this->orderUrl())->assertRedirect($this->orderUrl());

        $this->assertSame(OrderStatus::Paid, Order::sole()->status);
        $this->assertSame(4, $variant->fresh()->stock);
    }

    public function test_someone_elses_order_is_not_found(): void
    {
        $order = Order::factory()->for(Market::sole())->create();

        $this->get("/si/orders/{$order->number}")->assertNotFound();
        $this->delete("/si/orders/{$order->number}")->assertNotFound();

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_overdue_orders_are_cancelled_and_others_left_alone(): void
    {
        $variant = ProductVariant::factory()->create(['stock' => 0]);
        $overdue = $this->orderFor($variant, Order::factory()->overdue()->create());
        $current = $this->orderFor($variant, Order::factory()->create());

        $this->artisan('orders:release-expired')->assertSuccessful();

        $this->assertSame(OrderStatus::Cancelled, $overdue->fresh()->status);
        $this->assertSame(OrderStatus::Pending, $current->fresh()->status);
        $this->assertSame(1, $variant->fresh()->stock);
    }

    public function test_overdue_orders_keep_their_stock_while_stripe_cannot_be_asked(): void
    {
        $variant = ProductVariant::factory()->create(['stock' => 0]);
        $overdue = $this->orderFor($variant, Order::factory()->overdue()->create());
        $this->stripe->isDown = true;

        $this->artisan('orders:release-expired')->assertSuccessful();

        $this->assertSame(OrderStatus::Pending, $overdue->fresh()->status);
        $this->assertSame(0, $variant->fresh()->stock);
    }

    public function test_the_confirmation_email_lists_the_order(): void
    {
        $order = $this->orderFor(ProductVariant::factory()->create(), Order::factory()->create(['name' => 'Ana Novak']));

        (new OrderConfirmation($order))
            ->assertHasSubject("Your SleepCart order {$order->reference()}")
            ->assertSeeInOrderInHtml(['2 × Test Pillow', '€59.90', 'Ana Novak']);
    }

    private function variantInCart(int $price, int $stock, int $quantity = 1): ProductVariant
    {
        $variant = ProductVariant::factory()
            ->for(Product::factory()->state(['name' => 'Down Pillow']))
            ->create(['size' => '50x70', 'firmness' => 'soft', 'stock' => $stock]);
        $variant->prices()->create(['currency' => 'EUR', 'amount' => $price]);

        $this->post('/si/cart/items', ['variant_id' => $variant->id, 'quantity' => $quantity]);

        return $variant;
    }

    /**
     * @param  array<string, string>  $overrides
     */
    private function checkout(int $total, array $overrides = []): TestResponse
    {
        return $this->post('/si/checkout', [
            'email' => 'ana@example.com',
            'name' => 'Ana Novak',
            'address' => 'Slovenska cesta 1',
            'postal_code' => '1000',
            'city' => 'Ljubljana',
            'total' => $total,
            ...$overrides,
        ]);
    }

    private function orderUrl(): string
    {
        return '/si/orders/'.Order::sole()->number;
    }

    private function orderFor(ProductVariant $variant, Order $order): Order
    {
        $order->items()->create([
            'product_variant_id' => $variant->id,
            'sku' => $variant->sku,
            'name' => 'Test Pillow',
            'unit_price' => 5990,
            'quantity' => $order->reserved_until->isPast() ? 1 : 2,
            'line_total' => 5990,
        ]);

        return $order;
    }
}
