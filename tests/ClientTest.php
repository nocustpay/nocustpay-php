<?php

declare(strict_types=1);

namespace NoCustPay\Tests;

use NoCustPay\Client;
use NoCustPay\CreatePaymentRequest;
use NoCustPay\Exception\ApiError;
use NoCustPay\Exception\AuthenticationError;
use NoCustPay\Exception\InsufficientBalance;
use NoCustPay\Exception\RateLimited;
use NoCustPay\Exception\ValidationError;
use NoCustPay\PaymentStatus;
use PHPUnit\Framework\TestCase;

final class ClientTest extends TestCase
{
    private const VALIDATION_BODY = '{"message":"The amount field is required.","errors":{"amount":["The amount field is required."]}}';

    public function test_create_payment_posts_json_with_bearer_key(): void
    {
        $transport = FakeTransport::respondingWith(201, $this->fixture('created-payment.json'));

        $payment = (new Client('key_123', Client::DEFAULT_BASE_URL, $transport))
            ->createPayment(new CreatePaymentRequest('Ada', 'ada@example.com', '25', 'USD'));

        $request = $transport->lastRequest();
        $body = json_decode((string) $request->body(), true);
        self::assertSame('POST', $request->method());
        self::assertSame('https://api.nocustpay.com/v1/payments', $request->url());
        self::assertSame('Bearer key_123', $request->headers()['Authorization']);
        self::assertSame('application/json', $request->headers()['Accept']);
        self::assertSame('application/json', $request->headers()['Content-Type']);
        self::assertSame('nocustpay-php/' . Client::VERSION, $request->headers()['User-Agent']);
        self::assertSame('25.00', $body['amount']);
        self::assertSame(PaymentStatus::PENDING, $payment->status());
        self::assertSame('https://pay.nocustpay.com/checkout/01jd8k3m9x4q7r2s5t6v8w0yzb', $payment->checkoutUrl());
    }

    public function test_get_payment_calls_verify(): void
    {
        $transport = FakeTransport::respondingWith(200, $this->fixture('payment-details.json'));

        $payment = (new Client('key_123', Client::DEFAULT_BASE_URL, $transport))->getPayment('01jd8k3m9x4q7r2s5t6v8w0yzb');

        $request = $transport->lastRequest();
        self::assertSame('GET', $request->method());
        self::assertSame('https://api.nocustpay.com/v1/payments/01jd8k3m9x4q7r2s5t6v8w0yzb/verify', $request->url());
        self::assertNull($request->body());
        self::assertSame(PaymentStatus::PAID, $payment->status());
    }

    public function test_unwrapped_bodies_are_accepted(): void
    {
        $unwrapped = json_encode(json_decode($this->fixture('payment-details.json'), true)['data']);
        $transport = FakeTransport::respondingWith(200, (string) $unwrapped);

        $payment = (new Client('key_123', Client::DEFAULT_BASE_URL, $transport))->getPayment('p1');

        self::assertSame('USDT', $payment->coin());
    }

    public function test_base_url_trailing_slash_is_ignored(): void
    {
        $transport = FakeTransport::respondingWith(201, $this->fixture('created-payment.json'));

        (new Client('key_123', 'http://localhost:8787/v1/', $transport))
            ->createPayment(new CreatePaymentRequest('Ada', 'ada@example.com', '25', 'USD'));

        self::assertSame('http://localhost:8787/v1/payments', $transport->lastRequest()->url());
    }

    /**
     * @dataProvider failures
     * @param class-string<\Throwable> $exception
     */
    public function test_status_codes_map_to_exceptions(int $status, string $body, string $exception): void
    {
        $transport = FakeTransport::respondingWith($status, $body);

        $this->expectException($exception);

        (new Client('key_123', Client::DEFAULT_BASE_URL, $transport))->getPayment('p1');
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
            [500, 'oops', ApiError::class],
            [201, 'not json', ApiError::class],
        ];
    }

    public function test_validation_error_exposes_message_and_field_errors(): void
    {
        $transport = FakeTransport::respondingWith(422, self::VALIDATION_BODY);

        try {
            (new Client('key_123', Client::DEFAULT_BASE_URL, $transport))->getPayment('p1');
            self::fail('Expected a ValidationError.');
        } catch (ValidationError $error) {
            self::assertSame('The amount field is required.', $error->getMessage());
            self::assertSame('The amount field is required.', $error->errors()['amount'][0]);
        }
    }

    public function test_api_error_exposes_status_and_never_the_key(): void
    {
        $transport = FakeTransport::respondingWith(503, 'down');

        try {
            (new Client('secret_key_999', Client::DEFAULT_BASE_URL, $transport))->getPayment('p1');
            self::fail('Expected an ApiError.');
        } catch (ApiError $error) {
            self::assertSame(503, $error->status());
            self::assertStringNotContainsString('secret_key_999', $error->getMessage());
        }
    }

    private function fixture(string $name): string
    {
        return (string) file_get_contents(__DIR__ . '/Fixtures/' . $name);
    }
}
