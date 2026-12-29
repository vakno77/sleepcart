<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Stripe\Checkout\Session;
use Stripe\Event;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use UnexpectedValueException;

class StripeWebhookController extends Controller
{
    /**
     * Handle an event from Stripe. Each event is applied once, however often Stripe sends it.
     */
    public function __invoke(Request $request): Response
    {
        $secret = config('services.stripe.webhook_secret');

        // Without a secret anyone could sign a fake "paid" event.
        abort_if(blank($secret), 500, 'STRIPE_WEBHOOK_SECRET is not set.');

        try {
            $event = Webhook::constructEvent($request->getContent(), $request->header('Stripe-Signature', ''), $secret);
        } catch (SignatureVerificationException|UnexpectedValueException) {
            abort(400, 'Invalid Stripe event.');
        }

        // One transaction: if handling fails, the event is not remembered and Stripe's retry is processed again.
        DB::transaction(function () use ($event): void {
            $isNew = DB::table('stripe_events')->insertOrIgnore([
                'id' => $event->id,
                'type' => $event->type,
                'created_at' => now(),
            ]);

            if ($isNew) {
                $this->apply($event);
            }
        });

        return response()->noContent();
    }

    private function apply(Event $event): void
    {
        $session = $event->data->object;

        if (! $session instanceof Session) {
            return;
        }

        $order = Order::firstWhere('stripe_session_id', $session->id);

        match ($event->type) {
            Event::CHECKOUT_SESSION_COMPLETED => $order?->recordPayment($session),
            Event::CHECKOUT_SESSION_EXPIRED => $order?->cancel(),
            default => null,
        };
    }
}
