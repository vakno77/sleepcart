<?php

namespace App\Models;

use App\Firmness;
use Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A buyable version of a product (size and firmness) with its own SKU, stock and prices.
 */
#[Fillable(['product_id', 'sku', 'size', 'firmness', 'stock', 'is_active'])]
class ProductVariant extends Model
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return HasMany<VariantPrice, $this>
     */
    public function prices(): HasMany
    {
        return $this->hasMany(VariantPrice::class);
    }

    /**
     * Get the price in minor units (cents) for a currency, or null when the variant is not sold in it.
     *
     * Eager load `prices` when calling this for many variants to avoid one query per variant.
     */
    public function priceIn(string $currency): ?int
    {
        return $this->prices->firstWhere('currency', $currency)?->amount;
    }

    /**
     * At or below this stock the shop shows "Only N left".
     */
    public const LOW_STOCK = 3;

    public function isInStock(): bool
    {
        return $this->is_active && $this->stock > 0;
    }

    public function isLowOnStock(): bool
    {
        return $this->isInStock() && $this->stock <= self::LOW_STOCK;
    }

    /**
     * The size for display, e.g. "90x200" -> "90 × 200 cm".
     */
    public function sizeLabel(): string
    {
        return str_replace('x', ' × ', $this->size).' cm';
    }

    /**
     * Only variants that can still be bought.
     *
     * @param  Builder<ProductVariant>  $query
     * @return Builder<ProductVariant>
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Only active variants that have a price in the currency.
     *
     * @param  Builder<ProductVariant>  $query
     * @return Builder<ProductVariant>
     */
    #[Scope]
    protected function pricedIn(Builder $query, string $currency): Builder
    {
        return $query
            ->where('is_active', true)
            ->whereHas('prices', fn (Builder $prices) => $prices->where('currency', $currency));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string|class-string>
     */
    protected function casts(): array
    {
        return [
            'firmness' => Firmness::class,
            'stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
