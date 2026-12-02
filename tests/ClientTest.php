<?php

declare(strict_types=1);

namespace NoCustPay\Tests;

use NoCustPay\Client;
use NoCustPay\Exception\ApiError;
use NoCustPay\Exception\AuthenticationError;
use NoCustPay\Exception\InsufficientBalance;
use NoCustPay\Exception\RateLimited;
use NoCustPay\Exception\ValidationError;
use PHPUnit\Framework\TestCase;

final class ClientTest extends TestCase
{
    private const VALIDATION_BODY = '{"message":"The amount field is required.","errors":{"amount":["The amount field is required."]}}';

    public function test_requests_carry_the_bearer_key_and_sdk_headers(): void
    {
        $transport = FakeTransport::respondingWithData(['id' => 'p1']);

        Client::make('key_123')->withTransport($transport)->payments->retrieve('p1');

        $headers = $transport->lastRequest()->headers();
        self::assertSame('Bearer key_123', $headers['Authorization']);
        self::assertSame('application/json', $headers['Accept']);
        self::assertSame('nocustpay-php/' . Client::VERSION, $headers['User-Agent']);
        self::assertArrayNotHasKey('Content-Type', $headers);
    }

    public function test_json_bodies_are_sent_with_a_json_content_type(): void
    {
        $transport = FakeTransport::respondingWithData(['cancelled' => 1, 'skipped' => 0]);

        Client::make('key_123')->withTransport($transport)->payments->cancel(['p1']);

        self::assertSame('application/json', $transport->lastRequest()->headers()['Content-Type']);
    }

    public function test_it_calls_the_live_api_by_default(): void
    {
        $transport = FakeTransport::respondingWithData(['id' => 'p1']);

        Client::make('key_123')->withTransport($transport)->payments->retrieve('p1');

        self::assertSame('https://api.nocustpay.com/v1/payments/p1', $transport->lastRequest()->url());
    }

    public function test_a_sandbox_client_calls_the_sandbox_api(): void
    {
        $transport = FakeTransport::respondingWithData(['id' => 'p1']);

        Client::make('key_123', true)->withTransport($transport)->payments->retrieve('p1');

        self::assertSame('https://sandbox-api.nocustpay.com/v1/payments/p1', $transport->lastRequest()->url());
    }

    public function test_with_transport_returns_a_new_client_and_leaves_the_original_alone(): void
    {
        $first = FakeTransport::respondingWithData(['id' => 'p1']);
        $second = FakeTransport::respondingWithData(['id' => 'p1']);
        $client = Client::make('key_123')->withTransport($first);

        $client->withTransport($second)->payments->retrieve('p1');

        self::assertCount(0, $first->requests());
        self::assertCount(1, $second->requests());
    }

    public function test_path_ids_are_url_encoded(): void
    {
        $transport = FakeTransport::respondingWithData(['id' => 'a/b']);

        Client::make('key_123')->withTransport($transport)->payments->retrieve('a/b ?');

        self::assertSame('https://api.nocustpay.com/v1/payments/a%2Fb%20%3F', $transport->lastRequest()->url());
    }

    /**
     * @dataProvider failures
     *
     * @param class-string<\Throwable> $exception
     */
    public function test_status_codes_map_to_exceptions(int $status, string $body, string $exception): void
    {
        $transport = FakeTransport::respondingWith($status, $body);

        $this->expectException($exception);

        Client::make('key_123')->withTransport($transport)->payments->retrieve('p1');
    }

    /**
     * @return array<int, array{int, string, class-string}>
     */
    public function failures(): array
    {
        return [
            [422, self::VALIDATION_BODY, ValidationError::class],
            [422, '{"message":"Nope."}', ValidationError::class],
            [402, '{"code":"insufficient_balance","message":"Top up your balance."}', InsufficientBalance::class],
            [401, '{"message":"Unauthenticated."}', AuthenticationError::class],
            [403, '{"message":"Invalid scope(s) provided."}', AuthenticationError::class],
            [429, '{"message":"Too Many Attempts."}', RateLimited::class],
            [404, '{"message":"Not found."}', ApiError::class],
            [500, 'oops', ApiError::class],
            [201, 'not json', ApiError::class],
        ];
    }

    public function test_validation_error_exposes_message_and_field_errors(): void
    {
        $transport = FakeTransport::respondingWith(422, self::VALIDATION_BODY);

        try {
            Client::make('key_123')->withTransport($transport)->payments->retrieve('p1');
            self::fail('Expected a ValidationError.');
        } catch (ValidationError $error) {
            self::assertSame('The amount field is required.', $error->getMessage());
            self::assertSame(['amount' => ['The amount field is required.']], $error->errors());
        }
    }

    public function test_rate_limited_reads_retry_after_seconds(): void
    {
        $transport = FakeTransport::respondingWith(429, '{"message":"Too Many Attempts."}', ['Retry-After' => '42']);

        try {
            Client::make('key_123')->withTransport($transport)->billing->topUp('50.00');
            self::fail('Expected RateLimited.');
        } catch (RateLimited $error) {
            self::assertSame(42, $error->retryAfter());
            self::assertSame(429, $error->getCode());
            self::assertSame('Too Many Attempts.', $error->getMessage());
        }
    }

    public function test_rate_limited_reads_retry_after_http_date(): void
    {
        $retryAt = gmdate('D, d M Y H:i:s \G\M\T', time() + 120);
        $transport = FakeTransport::respondingWith(429, '{}', ['retry-after' => $retryAt]);

        try {
            Client::make('key_123')->withTransport($transport)->billing->topUp('50.00');
            self::fail('Expected RateLimited.');
        } catch (RateLimited $error) {
            self::assertGreaterThanOrEqual(118, $error->retryAfter());
            self::assertLessThanOrEqual(120, $error->retryAfter());
        }
    }

    public function test_rate_limited_without_retry_after_is_null(): void
    {
        $transport = FakeTransport::respondingWith(429, '{}');

        try {
            Client::make('key_123')->withTransport($transport)->billing->topUp('50.00');
            self::fail('Expected RateLimited.');
        } catch (RateLimited $error) {
            self::assertNull($error->retryAfter());
        }
    }

    public function test_api_error_exposes_status_and_never_the_key(): void
    {
        $transport = FakeTransport::respondingWith(503, 'down');

        try {
            Client::make('secret_key_999')->withTransport($transport)->payments->retrieve('p1');
            self::fail('Expected an ApiError.');
        } catch (ApiError $error) {
            self::assertSame(503, $error->status());
            self::assertStringNotContainsString('secret_key_999', $error->getMessage());
        }
    }
}
