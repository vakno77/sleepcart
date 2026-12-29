<?php

namespace Tests\Feature;

use App\Mail\OrderConfirmation;
use App\Models\Order;
use App\Models\ProductVariant;
use App\OrderStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\Support\FakeStripe;
use Tests\TestCase;

class StripeWebhookTest extends TestCase
{
    use RefreshDatabase;

    private FakeStripe $stripe;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->stripe = FakeStripe::install();
        $this->stripe->amount = 5990;
    }

    public function test_a_paid_event_marks_the_order_paid(): void
    {
        $order = $this->order();
        $this->stripe->pay();

        $this->sendEvent('checkout.session.completed')->assertNoContent();

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->paid_at);
    }

    public function test_the_same_event_sent_twice_is_applied_once(): void
    {
        $this->order();
        $this->stripe->pay();

        $this->sendEvent('checkout.session.completed')->assertNoContent();
        $this->sendEvent('checkout.session.completed')->assertNoContent();

        Mail::assertQueuedCount(1);
        $this->assertSame(1, DB::table('stripe_events')->count());
    }

    public function test_two_different_events_for_one_payment_send_one_confirmation(): void
    {
        $this->order();
        $this->stripe->pay();

        $this->sendEvent('checkout.session.completed', 'evt_1');
        $this->sendEvent('checkout.session.completed', 'evt_2');

        Mail::assertQueued(OrderConfirmation::class, 1);
    }

    public function test_an_expired_event_gives_the_stock_back_once(): void
    {
        $order = $this->order();
        $variant = $order->items->sole()->product_variant_id;

        $this->sendEvent('checkout.session.expired', 'evt_1');
        $this->sendEvent('checkout.session.expired', 'evt_2');

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(2, ProductVariant::findOrFail($variant)->stock);
    }

    public function test_an_expired_event_does_not_cancel_a_paid_order(): void
    {
        $order = $this->order(['status' => OrderStatus::Paid]);

        $this->sendEvent('checkout.session.expired');

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
    }

    public function test_a_wrongly_signed_event_is_rejected(): void
    {
        $order = $this->order();
        $this->stripe->pay();

        $this->sendEvent('checkout.session.completed', secret: 'whsec_wrong')->assertBadRequest();

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        $this->assertSame(0, DB::table('stripe_events')->count());
    }

    public function test_events_are_refused_while_no_webhook_secret_is_set(): void
    {
        config(['services.stripe.webhook_secret' => '']);
        $order = $this->order();
        $this->stripe->pay();

        $this->sendEvent('checkout.session.completed', secret: '')->assertInternalServerError();

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_a_payment_of_the_wrong_amount_is_flagged_and_not_accepted(): void
    {
        Log::spy();
        $order = $this->order();
        $this->stripe->pay();
        $this->stripe->amount = 100;

        $this->sendEvent('checkout.session.completed')->assertNoContent();

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        Log::shouldHaveReceived('critical')->once();
    }

    public function test_an_event_that_failed_is_processed_when_stripe_sends_it_again(): void
    {
        $order = $this->order();
        $this->stripe->pay();
        Order::updating(fn () => throw new \RuntimeException('Database trouble'));

        $this->sendEvent('checkout.session.completed')->assertInternalServerError();
        Order::flushEventListeners();
        $this->sendEvent('checkout.session.completed')->assertNoContent();

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function order(array $attributes = []): Order
    {
        $variant = ProductVariant::factory()->create(['stock' => 1]);
        $order = Order::factory()->create(['stripe_session_id' => $this->stripe->sessionId, ...$attributes]);
        $order->items()->create([
            'product_variant_id' => $variant->id,
            'sku' => $variant->sku,
            'name' => 'Test Pillow',
            'unit_price' => 5990,
            'quantity' => 1,
            'line_total' => 5990,
        ]);

        return $order;
    }

    private function sendEvent(string $type, string $id = 'evt_test', string $secret = 'whsec_fake'): TestResponse
    {
        $payload = (string) json_encode([
            'id' => $id,
            'object' => 'event',
            'type' => $type,
            'data' => ['object' => $this->stripe->session()],
        ]);
        $signature = 't='.time().',v1='.hash_hmac('sha256', time().'.'.$payload, $secret);

        return $this->call('POST', '/stripe/webhook', server: [
            'HTTP_STRIPE_SIGNATURE' => $signature,
            'CONTENT_TYPE' => 'application/json',
        ], content: $payload);
    }
}
