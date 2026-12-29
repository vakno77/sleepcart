<?php

namespace Tests\Support;

use Stripe\ApiRequestor;
use Stripe\Exception\ApiConnectionException;
use Stripe\HttpClient\ClientInterface;

/**
 * Answers Stripe API calls without the network, keeping the state of one payment page.
 */
class FakeStripe implements ClientInterface
{
    /** @var list<array{method: string, path: string, params: array<string, mixed>, headers: list<string>}> */
    public array $requests = [];

    public string $status = 'open';

    public string $paymentStatus = 'unpaid';

    public int $amount = 0;

    public string $currency = 'eur';

    public string $sessionId = 'cs_test_fake';

    private ?string $nextSessionId = null;

    public bool $isDown = false;

    public static function install(): self
    {
        config(['services.stripe.secret' => 'sk_test_fake', 'services.stripe.webhook_secret' => 'whsec_fake']);
        ApiRequestor::setHttpClient($fake = new self);

        return $fake;
    }

    public function pay(): void
    {
        $this->status = 'complete';
        $this->paymentStatus = 'paid';
    }

    /**
     * Give the next payment page its own id, as Stripe does for every page.
     */
    public function openNewPage(string $sessionId): void
    {
        $this->nextSessionId = $sessionId;
    }

    /**
     * @return array{string, int, array<string, string>}
     */
    public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null): array
    {
        if ($this->isDown) {
            throw new ApiConnectionException('Stripe is down.');
        }

        $path = (string) parse_url($absUrl, PHP_URL_PATH);
        $this->requests[] = ['method' => $method, 'path' => $path, 'params' => $params, 'headers' => $headers];

        if ($path === '/v1/checkout/sessions') {
            $this->sessionId = $this->nextSessionId ?? $this->sessionId;
            $this->status = 'open';
            $this->amount = $params['line_items'][0]['price_data']['unit_amount'];
            $this->currency = $params['line_items'][0]['price_data']['currency'];
        }

        if (str_ends_with($path, '/expire')) {
            if ($this->status !== 'open') {
                return [(string) json_encode(['error' => ['type' => 'invalid_request_error', 'message' => 'Not open.']]), 400, []];
            }

            $this->status = 'expired';
        }

        return [(string) json_encode($this->session()), 200, []];
    }

    /**
     * @return array<string, mixed>
     */
    public function session(): array
    {
        return [
            'id' => $this->sessionId,
            'object' => 'checkout.session',
            'status' => $this->status,
            'payment_status' => $this->paymentStatus,
            'amount_total' => $this->amount,
            'currency' => $this->currency,
            'url' => 'https://checkout.stripe.com/c/pay/cs_test_fake',
        ];
    }
}
