<?php

namespace App;

enum OrderStatus: string
{
    /** Stock is reserved and the customer can pay. */
    case Pending = 'pending';

    case Paid = 'paid';

    /** Cancelled by the customer or not paid in time; the stock was given back. */
    case Cancelled = 'cancelled';
}
