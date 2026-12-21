<?php

namespace App\Models;

use Closure;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['category_id', 'slug', 'name', 'description', 'is_active'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<ProductVariant, $this>
     */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    /**
     * The lowest price of the loaded variants in a currency, or null when none is priced in it.
     *
     * Load variants with `withVariantsPricedIn()` first so only buyable, priced variants count.
     */
    public function lowestPriceIn(string $currency): ?int
    {
        return $this->variants
            ->map(fn (ProductVariant $variant): ?int => $variant->priceIn($currency))
            ->reject(fn (?int $amount): bool => $amount === null)
            ->min();
    }

    /**
     * Only products with at least one active variant priced in the currency, so every listed product can be bought.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    #[Scope]
    protected function soldIn(Builder $query, string $currency): Builder
    {
        return $query->whereHas('variants', fn (Builder $variants) => $variants->pricedIn($currency));
    }

    /**
     * Eager load the active variants priced in the currency, with only that currency's price.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    #[Scope]
    protected function withVariantsPricedIn(Builder $query, string $currency): Builder
    {
        return $query->with(self::variantsPricedIn($currency));
    }

    /**
     * Load the active variants priced in the currency on an already fetched product.
     */
    public function loadVariantsPricedIn(string $currency): static
    {
        return $this->load(self::variantsPricedIn($currency));
    }

    /**
     * @return array<string, Closure(HasMany<ProductVariant, $this>): mixed>
     */
    private static function variantsPricedIn(string $currency): array
    {
        return [
            'variants' => fn ($variants) => $variants
                ->pricedIn($currency)
                ->with(['prices' => fn ($prices) => $prices->where('currency', $currency)])
                ->orderBy('id'),
        ];
    }

    /**
     * Only products that are visible in the shop.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
