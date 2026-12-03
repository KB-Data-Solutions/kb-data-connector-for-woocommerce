<?php

declare(strict_types=1);

namespace MinoxWooCommerce\Tests\Unit\Api;

use Brain\Monkey;
use Brain\Monkey\Functions;
use KBDataSolutions\Sdk\Client;
use KBDataSolutions\Sdk\Exception\AuthenticationException;
use KBDataSolutions\Sdk\Exception\RateLimitException;
use KBDataSolutions\Sdk\Http\TransportResponse;
use KBDataSolutions\Sdk\PaymentMethod\PaymentMethod;
use MinoxWooCommerce\Api\ClientFactory;
use MinoxWooCommerce\Tests\Fakes\FakeTransport;
use PHPUnit\Framework\TestCase;

final class ClientFactoryTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $transients = [];

    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Functions\when('get_transient')->alias(fn (string $key): mixed => $this->transients[$key] ?? false);
        Functions\when('set_transient')->alias(function (string $key, mixed $value): bool {
            $this->transients[$key] = $value;

            return true;
        });
        Functions\when('delete_transient')->alias(function (string $key): bool {
            unset($this->transients[$key]);

            return true;
        });
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function test_a_new_client_reuses_the_stored_access_token(): void
    {
        $transport = new FakeTransport();
        $transport->queueResponse($this->token());
        $transport->queueResponse($this->methods());
        $transport->queueResponse($this->methods());

        $this->send($this->client($transport));
        $this->send($this->client($transport));

        self::assertSame(['/oauth/token', '/api/v1/payment-methods', '/api/v1/payment-methods'], $this->paths($transport));
        self::assertSame('Bearer secret-token', $transport->lastRequest()?->headers['Authorization']);
        self::assertStringNotContainsString('secret-token', serialize($this->transients));
    }

    public function test_other_credentials_do_not_get_the_stored_token(): void
    {
        $transport = new FakeTransport();
        foreach ([$this->token(), $this->methods(), $this->token(), $this->methods()] as $response) {
            $transport->queueResponse($response);
        }

        $this->send($this->client($transport));
        $this->send($this->client($transport, 'another-secret'));

        self::assertSame(['/oauth/token', '/api/v1/payment-methods', '/oauth/token', '/api/v1/payment-methods'], $this->paths($transport));
    }

    public function test_a_busy_token_endpoint_is_a_wait_and_not_wrong_credentials(): void
    {
        $transport = new FakeTransport();
        $transport->queueResponse(new TransportResponse(429, ['Retry-After' => '37'], '{"message":"Too Many Attempts."}'));

        try {
            $this->send($this->client($transport));
            self::fail('A busy token endpoint must be reported.');
        } catch (RateLimitException $exception) {
            self::assertSame(37, $exception->retryAfterSeconds());
        }
    }

    public function test_wrong_credentials_are_still_reported_as_such(): void
    {
        $transport = new FakeTransport();
        $transport->queueResponse(new TransportResponse(401, [], '{"error":"invalid_client","error_description":"Client authentication failed"}'));

        $this->expectException(AuthenticationException::class);

        $this->send($this->client($transport));
    }

    private function client(FakeTransport $transport, string $secret = 'client-secret'): Client
    {
        return ClientFactory::make('https://example.test', 'client-id', $secret, 'woocommerce', $transport);
    }

    private function send(Client $client): void
    {
        $client->paymentMethods()->sync([new PaymentMethod('ideal', 'iDEAL')]);
    }

    /** @return list<string> */
    private function paths(FakeTransport $transport): array
    {
        return array_map(static fn ($request): string => $request->path, $transport->sentRequests());
    }

    private function token(): TransportResponse
    {
        return new TransportResponse(200, [], '{"access_token":"secret-token","expires_in":3600}');
    }

    private function methods(): TransportResponse
    {
        return new TransportResponse(200, [], '{"data":{"methods":[{"key":"ideal","label":"iDEAL","provider":null,"enabled":true}]}}');
    }
}
