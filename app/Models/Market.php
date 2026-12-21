<?php

namespace App\Models;

use Database\Factories\MarketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A country storefront (/si, /de, ...) with its own language, currency and VAT rate.
 */
#[Fillable(['code', 'name', 'locale', 'currency', 'vat_rate', 'is_active'])]
class Market extends Model
{
    /** @use HasFactory<MarketFactory> */
    use HasFactory;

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
