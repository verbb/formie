<?php

declare(strict_types=1);
namespace Tests\Support;

use RuntimeException;
use Stripe\Collection;
use Stripe\Coupon;
use Stripe\Customer;
use Stripe\PaymentIntent;
use Stripe\Plan;
use Stripe\PromotionCode;
use Stripe\StripeClient;
use Stripe\Subscription;

/**
 * A Stripe client answering like Stripe's API from fixtures, which records every call it's given.
 */
final class StripeStubClient extends StripeClient
{
    /** @var array<int, array{resource: string, method: string, arguments: array}> */
    public array $calls = [];

    /** @var array<int, array> Promotion codes as Stripe returns them. Not named after the service, which would hide it. */
    public array $promotionCodeFixtures = [];

    /** @var array<string, array> Coupons by ID, for promotion codes that only give the coupon's ID. */
    public array $couponFixtures = [];

    /** @var array<string, array> PaymentIntents for `paymentIntents.retrieve`, by their ID. */
    public array $paymentIntentStatuses = [];

    public function __construct()
    {
        parent::__construct('sk_test_stub');
    }

    public function __get($name)
    {
        return new StripeStubService($this, (string)$name);
    }

    public function created(string $resource): array
    {
        $payloads = [];

        foreach ($this->calls as $call) {
            if ($call['resource'] === $resource && $call['method'] === 'create') {
                $payloads[] = $call['arguments'][0];
            }
        }

        return $payloads;
    }

    public function respond(string $resource, string $method, array $arguments): mixed
    {
        $this->calls[] = ['resource' => $resource, 'method' => $method, 'arguments' => $arguments];
        $payload = $arguments[0] ?? [];

        return match ("$resource.$method") {
            'customers.create' => Customer::constructFrom(['id' => 'cus_stub']),
            'customers.retrieve' => Customer::constructFrom(['id' => $payload]),
            'plans.retrieve' => throw new \Stripe\Exception\InvalidRequestException('No such plan'),
            'plans.create' => Plan::constructFrom([
                'id' => $payload['id'], 'nickname' => $payload['nickname'], 'amount' => $payload['amount'], 'currency' => $payload['currency'],
                'interval' => $payload['interval'], 'interval_count' => $payload['interval_count'], 'active' => true,
            ]),
            'paymentIntents.create' => PaymentIntent::constructFrom([
                'id' => 'pi_stub_' . count($this->created('paymentIntents')),
                'client_secret' => 'pi_stub_secret_' . count($this->created('paymentIntents')),
                'amount' => $payload['amount'],
                'currency' => strtolower((string)$payload['currency']),
                'status' => 'requires_payment_method',
                'metadata' => $payload['metadata'] ?? [],
            ]),
            // Returns a created PaymentIntent with the status a test gives it, as after the visitor confirms it.
            'paymentIntents.retrieve' => PaymentIntent::constructFrom($this->paymentIntentStatuses[$payload] ?? throw new \Stripe\Exception\InvalidRequestException('No such payment intent')),
            'subscriptions.create' => Subscription::constructFrom([
                'id' => 'sub_stub',
                'status' => 'incomplete',
                'customer' => $payload['customer'],
                'items' => ['data' => []],
                'latest_invoice' => ['id' => 'in_stub', 'payment_intent' => ['id' => 'pi_sub_stub', 'client_secret' => 'pi_sub_stub_secret']],
                'metadata' => $payload['metadata'] ?? [],
            ]),
            'promotionCodes.all' => Collection::constructFrom([
                'object' => 'list',
                'data' => array_values(array_filter(
                    array_map(fn($code) => PromotionCode::constructFrom($code), $this->promotionCodeFixtures),
                    fn($code) => strcasecmp((string)$code->code, (string)($payload['code'] ?? '')) === 0 && (!isset($payload['active']) || $code->active === $payload['active']),
                )),
            ]),
            'coupons.retrieve' => Coupon::constructFrom($this->couponFixtures[$payload] ?? throw new \Stripe\Exception\InvalidRequestException('No such coupon')),
            default => throw new RuntimeException("Unexpected Stripe call $resource.$method"),
        };
    }
}

final class StripeStubService
{
    public function __construct(private StripeStubClient $client, private string $resource)
    {
    }

    public function __call(string $method, array $arguments): mixed
    {
        return $this->client->respond($this->resource, $method, $arguments);
    }
}
