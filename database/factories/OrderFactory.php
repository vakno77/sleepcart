<?php

namespace Database\Factories;

use App\Models\Market;
use App\Models\Order;
use App\OrderStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state: a pending order whose payment page is open.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'market_id' => Market::factory(),
            'status' => OrderStatus::Pending,
            'email' => fake()->safeEmail(),
            'name' => fake()->name(),
            'address' => fake()->streetAddress(),
            'postal_code' => fake()->postcode(),
            'city' => fake()->city(),
            'currency' => 'EUR',
            'subtotal' => 5990,
            'total' => 5990,
            'vat_rate' => 2200,
            'vat' => 1080,
            'stripe_session_id' => fake()->unique()->bothify('cs_test_########'),
            'stripe_session_url' => 'https://checkout.stripe.com/c/pay/test',
            'reserved_until' => now()->addMinutes(Order::RESERVATION_MINUTES),
        ];
    }

    /**
     * An unpaid order whose reservation has run out.
     */
    public function overdue(): static
    {
        return $this->state(fn (array $attributes) => ['reserved_until' => now()->subMinute()]);
    }
}
