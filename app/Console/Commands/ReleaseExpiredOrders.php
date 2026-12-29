<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\StripeCheckout;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Stripe\Exception\ApiErrorException;

#[Signature('orders:release-expired')]
#[Description('Cancel orders that were not paid in time and give their stock back')]
class ReleaseExpiredOrders extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(StripeCheckout $stripe): int
    {
        Order::pending()
            ->where('reserved_until', '<', now())
            ->eachById(function (Order $order) use ($stripe): void {
                try {
                    $stripe->cancel($order);
                } catch (ApiErrorException $exception) {
                    report($exception); // Keep the stock reserved and try again on the next run.
                }
            });

        return self::SUCCESS;
    }
}
