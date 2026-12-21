<?php

namespace Database\Seeders;

use App\CouponType;
use App\Models\Coupon;
use Illuminate\Database\Seeder;

/**
 * Demo coupons. Safe to run repeatedly: rows are matched by code.
 */
class CouponSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $coupons = [
            ['code' => 'WELCOME10', 'type' => CouponType::Percent, 'value' => 1000, 'currency' => null, 'ends_at' => null],
            ['code' => 'SLEEP20', 'type' => CouponType::Fixed, 'value' => 2000, 'currency' => 'EUR', 'ends_at' => null],
            ['code' => 'SWISS15', 'type' => CouponType::Fixed, 'value' => 1500, 'currency' => 'CHF', 'ends_at' => null],
            ['code' => 'BLACKFRIDAY', 'type' => CouponType::Percent, 'value' => 3000, 'currency' => null, 'ends_at' => '2026-11-30 23:59:59'],
        ];

        foreach ($coupons as $coupon) {
            Coupon::updateOrCreate(['code' => $coupon['code']], [...$coupon, 'starts_at' => null, 'is_active' => true]);
        }
    }
}
