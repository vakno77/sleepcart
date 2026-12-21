<?php

namespace App\Models;

use Database\Factories\MarketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Number;

/**
 * A country storefront (/si, /de, ...) with its own currency and VAT rate.
 */
#[Fillable(['code', 'name', 'currency', 'vat_rate', 'is_active'])]
class Market extends Model
{
    /** @use HasFactory<MarketFactory> */
    use HasFactory;

    /**
     * Format an amount in minor units (cents) in this market's currency, e.g. 44900 -> "€449.00".
     */
    public function formatPrice(int $amount): string
    {
        return Number::currency($amount / 100, in: $this->currency, locale: 'en');
    }

    /**
     * The VAT rate as a percentage for display, e.g. 810 -> "8.1".
     */
    public function vatPercentage(): string
    {
        return Number::format($this->vat_rate / 100, maxPrecision: 1, locale: 'en');
    }

    /**
     * Only markets that are open for customers.
     *
     * @param  Builder<Market>  $query
     * @return Builder<Market>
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
            'vat_rate' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
