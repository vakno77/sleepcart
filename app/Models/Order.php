<?php

namespace App\Models;

use App\Mail\OrderConfirmation;
use App\OrderStatus;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Number;
use Stripe\Checkout\Session;

/**
 * An order with its own copy of prices, VAT and address. Placing it takes the stock; cancelling gives it back.
 */
#[Fillable([
    'market_id', 'cart_id', 'status', 'email', 'name', 'address', 'postal_code', 'city', 'currency', 'subtotal',
    'coupon_code', 'discount', 'total', 'vat_rate', 'vat', 'stripe_session_id', 'stripe_session_url',
    'reserved_until', 'paid_at',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory, HasUlids;

    /**
     * The visitor's session keeps a list of the orders they placed.
     */
    public const SESSION_KEY = 'order_ids';

    /**
     * How long unpaid orders hold their stock. Stripe payment pages must stay open for at least 30 minutes, so this
     * leaves a minute to create one.
     */
    public const RESERVATION_MINUTES = 31;

    /**
     * Stripe refuses smaller payments in EUR and CHF.
     */
    public const MINIMUM_TOTAL = 50;

    /**
     * Turn a cart into a pending order and take its stock, or return null when the cart can no longer be bought as
     * the customer saw it (sold out, less stock, or a different total).
     *
     * @param  array{email: string, name: string, address: string, postal_code: string, city: string}  $customer
     */
    public static function place(Cart $cart, Market $market, array $customer, int $expectedTotal): ?self
    {
        return DB::transaction(function () use ($cart, $market, $customer, $expectedTotal): ?self {
            // Lock before any normal read: MySQL would otherwise keep showing the stock from before the wait.
            // Variants are locked in id order, so two carts with the same products cannot deadlock.
            if (! Cart::whereKey($cart->id)->lockForUpdate()->first()) {
                return null;
            }

            $variantIds = $cart->items()->lockForUpdate()->pluck('product_variant_id');
            ProductVariant::whereKey($variantIds)->orderBy('id')->lockForUpdate()->get();

            // One cart, one open order: CheckoutController closes the earlier one first.
            if (self::query()->pending()->where('cart_id', $cart->id)->exists()) {
                return null;
            }

            $summary = $cart->refresh()->summary($market);

            if ($summary['lines'] === []
                || $summary['unavailable'] !== []
                || in_array(true, array_column($summary['lines'], 'limited'), true)
                || $summary['total'] !== $expectedTotal
                || $summary['total'] < self::MINIMUM_TOTAL) {
                return null;
            }

            $order = self::create([
                ...$customer,
                'market_id' => $market->id,
                'cart_id' => $cart->id,
                'status' => OrderStatus::Pending,
                'currency' => $market->currency,
                'subtotal' => $summary['subtotal'],
                'coupon_code' => $summary['coupon_applies'] ? $summary['coupon']->code : null,
                'discount' => $summary['discount'],
                'total' => $summary['total'],
                'vat_rate' => $market->vat_rate,
                'vat' => $summary['vat'],
                'reserved_until' => now()->addMinutes(self::RESERVATION_MINUTES),
            ]);

            foreach ($summary['lines'] as $line) {
                $variant = $line['item']->variant;

                $order->items()->create([
                    'product_variant_id' => $variant->id,
                    'sku' => $variant->sku,
                    'name' => implode(', ', array_filter([
                        $variant->product->name,
                        $variant->sizeLabel(),
                        $variant->firmness?->name,
                    ])),
                    'unit_price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                    'line_total' => $line['line_total'],
                ]);

                $variant->decrement('stock', $line['quantity']);
            }

            return $order;
        }, attempts: 3);
    }

    /**
     * Cancel a pending order and give its stock back. Does nothing when it is already paid or cancelled.
     *
     * Close the Stripe payment page first (see StripeCheckout::cancel), or the customer could still pay.
     */
    public function cancel(): void
    {
        DB::transaction(function (): void {
            if ($this->lockAndRefresh()->status !== OrderStatus::Pending) {
                return;
            }

            foreach ($this->items()->orderBy('product_variant_id')->get() as $item) {
                ProductVariant::whereKey($item->product_variant_id)->increment('stock', $item->quantity);
            }

            $this->update(['status' => OrderStatus::Cancelled]);
        }, attempts: 3);
    }

    /**
     * Mark the order paid once Stripe reports the full amount as paid, and send the confirmation. Safe to call
     * repeatedly: only the first call has an effect.
     */
    public function recordPayment(Session $payment): void
    {
        if ($payment->payment_status !== Session::PAYMENT_STATUS_PAID) {
            return;
        }

        DB::transaction(function () use ($payment): void {
            if ($this->lockAndRefresh()->status === OrderStatus::Paid) {
                return;
            }

            if ($this->status !== OrderStatus::Pending
                || $payment->id !== $this->stripe_session_id
                || $payment->amount_total !== $this->total
                || strtoupper($payment->currency) !== $this->currency) {
                Log::critical('Stripe payment does not match its order; check whether it needs a refund.', [
                    'order_id' => $this->id,
                    'status' => $this->status->value,
                    'stripe_session_id' => $payment->id,
                ]);

                return;
            }

            $this->update(['status' => OrderStatus::Paid, 'paid_at' => now()]);
            $this->cart?->delete();

            Mail::to($this->email)->send((new OrderConfirmation($this))->afterCommit());
        }, attempts: 3);
    }

    /**
     * The order number customers see, e.g. "SC-000042".
     */
    public function reference(): string
    {
        return sprintf('SC-%06d', $this->id);
    }

    /**
     * Format an amount in minor units in the order's currency.
     */
    public function formatPrice(int $amount): string
    {
        return Number::currency($amount / 100, in: $this->currency, locale: 'en');
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return BelongsTo<Market, $this>
     */
    public function market(): BelongsTo
    {
        return $this->belongsTo(Market::class);
    }

    /**
     * @return BelongsTo<Cart, $this>
     */
    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    /**
     * Generate a ULID for the public number; the primary key stays an integer.
     *
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['number'];
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    /**
     * Only orders still waiting for payment.
     *
     * @param  Builder<Order>  $query
     * @return Builder<Order>
     */
    #[Scope]
    protected function pending(Builder $query): Builder
    {
        return $query->where('status', OrderStatus::Pending);
    }

    /**
     * Lock the row and read its latest state, so a payment and a cancellation cannot both win.
     */
    private function lockAndRefresh(): static
    {
        return $this->setRawAttributes(self::whereKey($this->id)->lockForUpdate()->firstOrFail()->getAttributes(), true);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string|class-string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'subtotal' => 'integer',
            'discount' => 'integer',
            'total' => 'integer',
            'vat_rate' => 'integer',
            'vat' => 'integer',
            'reserved_until' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }
}
