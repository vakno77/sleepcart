<?php

namespace App\Models;

use Database\Factories\CartFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * A shopping cart kept in the visitor's session. It stores only variants and quantities; prices are always read
 * live in the current market's currency, so switching market re-prices the cart.
 */
#[Fillable(['coupon_id'])]
class Cart extends Model
{
    /** @use HasFactory<CartFactory> */
    use HasFactory;

    public const SESSION_KEY = 'cart_id';

    /**
     * Most units of one variant a customer can put in the cart.
     */
    public const MAX_QUANTITY = 10;

    /**
     * The visitor's cart, or null when they have not added anything yet.
     */
    public static function current(): ?self
    {
        $cartId = session(self::SESSION_KEY);

        return $cartId ? self::find($cartId) : null;
    }

    /**
     * The visitor's cart, created and remembered in the session on first use.
     */
    public static function currentOrCreate(): self
    {
        $cart = self::current() ?? self::create();
        session([self::SESSION_KEY => $cart->id]);

        return $cart;
    }

    /**
     * @return HasMany<CartItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    /**
     * @return BelongsTo<Coupon, $this>
     */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /**
     * Add units of a variant, merging with a line that already holds it. The quantity is capped at the stock and at
     * MAX_QUANTITY; stock is only checked here, it is reserved at checkout.
     */
    public function add(ProductVariant $variant, int $quantity): CartItem
    {
        // Lock the cart row so two quick clicks on "Add" are applied one after the other instead of racing.
        return DB::transaction(function () use ($variant, $quantity): CartItem {
            self::whereKey($this->id)->lockForUpdate()->first();

            $item = $this->items()->firstOrNew(['product_variant_id' => $variant->id]);
            $item->quantity = self::allowedQuantity($variant, ($item->quantity ?? 0) + $quantity);
            $item->save();

            return $item;
        });
    }

    /**
     * The quantity a line may hold for a variant: at least 1, at most its stock and MAX_QUANTITY.
     */
    public static function allowedQuantity(ProductVariant $variant, int $wanted): int
    {
        return max(1, min($wanted, $variant->stock, self::MAX_QUANTITY));
    }

    /**
     * Price the cart in the market's currency. Lines whose variant is retired, sold out or not sold in the currency
     * are listed as unavailable and left out of the totals. VAT is the share already included in the gross total.
     *
     * @return array{
     *     lines: list<array{item: CartItem, quantity: int, limited: bool, unit_price: int, line_total: int}>,
     *     unavailable: list<CartItem>,
     *     quantity: int,
     *     subtotal: int,
     *     coupon: Coupon|null,
     *     coupon_applies: bool,
     *     discount: int,
     *     total: int,
     *     vat: int,
     * }
     */
    public function summary(Market $market): array
    {
        $this->load([
            'coupon',
            'items' => fn ($items) => $items->orderBy('id'),
            'items.variant.product',
            'items.variant.prices' => fn ($prices) => $prices->where('currency', $market->currency),
        ]);

        $lines = [];
        $unavailable = [];

        foreach ($this->items as $item) {
            $unitPrice = $item->variant->priceIn($market->currency);

            if ($unitPrice === null || ! $item->variant->isInStock() || ! $item->variant->product->is_active) {
                $unavailable[] = $item;

                continue;
            }

            // Stock may have dropped since the item was added: never price more units than can be bought.
            $quantity = self::allowedQuantity($item->variant, $item->quantity);

            $lines[] = [
                'item' => $item,
                'quantity' => $quantity,
                'limited' => $quantity < $item->quantity,
                'unit_price' => $unitPrice,
                'line_total' => $unitPrice * $quantity,
            ];
        }

        $subtotal = array_sum(array_column($lines, 'line_total'));
        $couponApplies = $this->coupon?->isUsableIn($market->currency) ?? false;
        $discount = $couponApplies ? $this->coupon->discountFor($subtotal) : 0;
        $total = $subtotal - $discount;

        return [
            'lines' => $lines,
            'unavailable' => $unavailable,
            'quantity' => array_sum(array_column($lines, 'quantity')),
            'subtotal' => $subtotal,
            'coupon' => $this->coupon,
            'coupon_applies' => $couponApplies,
            'discount' => $discount,
            'total' => $total,
            'vat' => $total - intdiv($total * 10000 + intdiv(10000 + $market->vat_rate, 2), 10000 + $market->vat_rate),
        ];
    }
}
