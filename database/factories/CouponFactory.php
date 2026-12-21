<?php

namespace Database\Factories;

use App\CouponType;
use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    /**
     * Define the model's default state: 10 % off, no time limit.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('SAVE####'),
            'type' => CouponType::Percent,
            'value' => 1000,
            'currency' => null,
            'starts_at' => null,
            'ends_at' => null,
            'is_active' => true,
        ];
    }

    /**
     * A fixed amount off, in minor units of the currency.
     */
    public function fixed(int $amount, string $currency = 'EUR'): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => CouponType::Fixed,
            'value' => $amount,
            'currency' => $currency,
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes) => ['ends_at' => now()->subDay()]);
    }
}
