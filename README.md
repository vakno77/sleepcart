# SleepCart

A small online shop for mattresses, pillows and bedding, made with Laravel 13. It's a portfolio project: the products are made up and Stripe runs in test mode.

![Catalog page](docs/screenshots/catalog.png)

- Slovenia, Germany, Croatia (EUR) and Switzerland (CHF), each with its own VAT rate
- cart without an account, coupon codes
- card payment on Stripe's page
- items are reserved for about 30 minutes while the customer pays
- confirmation email sent from a queue
- products drawn to scale on a 160 × 200 cm bed

![Product page](docs/screenshots/product.png)

## Setup

You need Docker.

```bash
git clone https://github.com/vakno77/sleepcart.git
cd sleepcart
cp .env.example .env
docker compose run --rm app composer install
docker compose run --rm app php artisan key:generate
docker compose run --rm app php artisan migrate --seed
docker compose up -d
```

The first time takes a few minutes. The shop is at http://localhost:8080 and the emails it sends are at http://localhost:8025.

On Linux you may also need `chmod -R a+rwX storage bootstrap/cache`.

To try the payment, add a [Stripe sandbox](https://dashboard.stripe.com/test/apikeys) secret key to `.env` as `STRIPE_SECRET` and pay with card `4242 4242 4242 4242`, any future date and any CVC. There is also a coupon, `WELCOME10`.

Webhooks are optional locally, because the order page also asks Stripe if the order was paid. To receive them, run this and put the `whsec_...` value it prints into `.env` as `STRIPE_WEBHOOK_SECRET`:

```bash
docker run --rm -it stripe/stripe-cli listen --api-key sk_test_... --forward-to http://host.docker.internal:8080/stripe/webhook
```

Tests:

```bash
docker compose exec app php artisan test
```

## How ordering works

![Checkout page](docs/screenshots/checkout.png)

When the customer continues to payment, the shop locks the stock rows, creates the order and lowers the stock in one transaction. Then it sends the customer to Stripe. The order is marked as paid by the webhook or when the customer comes back, whichever is first.

If they cancel or don't pay in time, the Stripe page is closed first and then the stock is returned, so nobody can pay for something that is already back on sale.

The code for this is in [Order.php](app/Models/Order.php), [StripeCheckout.php](app/StripeCheckout.php) and [StripeWebhookController.php](app/Http/Controllers/StripeWebhookController.php). [StockRaceTest](tests/Feature/StockRaceTest.php) runs four PHP processes that all try to buy the last item at the same time.

## Notes

- I used Stripe's hosted page instead of a card form in the shop, so there are no card details or payment scripts to look after.
- There is no JavaScript in the shop, only normal forms. The downside is that every cart change reloads the page.
- Prices are saved in cents, separately for EUR and CHF, so there is no currency conversion.
- Stock is reserved at checkout and not in the cart, so an item can sell out while it's in someone's cart.
