<?php

namespace App\Models;

use App\CouponType;
use Database\Factories\CouponFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A discount code: a percentage off the subtotal, or a fixed amount in one currency.
 */
#[Fillable(['code', 'type', 'value', 'currency', 'starts_at', 'ends_at', 'is_active'])]
class Coupon extends Model
{
    /** @use HasFactory<CouponFactory> */
    use HasFactory;

    /**
     * Find a coupon by the code a customer typed, ignoring case and surrounding spaces.
     */
    public static function findByCode(string $code): ?self
    {
        return self::where('code', strtoupper(trim($code)))->first();
    }

    /**
     * Whether the coupon can be used right now for a cart priced in the currency.
     */
    public function isUsableIn(string $currency): bool
    {
        if (! $this->is_active || $this->starts_at?->isFuture() || $this->ends_at?->isPast()) {
            return false;
        }

        return $this->type === CouponType::Percent || $this->currency === $currency;
    }

    /**
     * The discount in minor units for a subtotal; never more than the subtotal itself.
     */
    public function discountFor(int $subtotal): int
    {
        $discount = match ($this->type) {
            CouponType::Percent => intdiv($subtotal * $this->value + 5000, 10000),
            CouponType::Fixed => $this->value,
        };

        return min($discount, $subtotal);
    }

    /**
     * @return Attribute<string, string>
     */
    protected function code(): Attribute
    {
        return Attribute::make(set: fn (string $value): string => strtoupper(trim($value)));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string|class-string>
     */
    protected function casts(): array
    {
        return [
            'type' => CouponType::class,
            'value' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }
}
