<?php

namespace App;

enum CouponType: string
{
    /** Value is in basis points: 1000 = 10 % off. */
    case Percent = 'percent';

    /** Value is an amount in minor units of the coupon's currency. */
    case Fixed = 'fixed';
}
