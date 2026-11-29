<?php

declare(strict_types=1);

namespace NoCustPay\Tests;

use NoCustPay\Http\CurlTransport;
use NoCustPay\Http\Request;
use NoCustPay\Http\Response;
use PHPUnit\Framework\TestCase;

final class WebhookReceiveTest extends TestCase
{
    use RunsLocalServer;

    private const SECRET = 'whsec_test';

    private const BODY = '{"id":"evt_1","event":"payment.paid","created_at":"2026-11-29T10:00:00+00:00","data":{"id":"p1","status":"paid"}}';

    public static function setUpBeforeClass(): void
    {
        self::startServer(__DIR__ . '/Fixtures/webhook-router.php');
    }

    public static function tearDownAfterClass(): void
    {
        self::stopServer();
    }

    public function test_it_reads_the_body_and_signature_from_the_request(): void
    {
        $response = $this->post(self::BODY, ['X-Webhook-Signature' => hash_hmac('sha256', self::BODY, self::SECRET)]);

        self::assertSame(200, $response->status());
        self::assertSame(['event' => 'payment.paid', 'payment' => 'p1'], json_decode($response->body(), true));
    }

    public function test_it_rejects_a_request_without_a_signature(): void
    {
        self::assertSame(401, $this->post(self::BODY, [])->status());
    }

    public function test_it_rejects_a_request_signed_with_another_secret(): void
    {
        self::assertSame(401, $this->post(self::BODY, ['X-Webhook-Signature' => hash_hmac('sha256', self::BODY, 'other')])->status());
    }

    /**
     * @param array<string, string> $headers
     */
    private function post(string $body, array $headers): Response
    {
        return (new CurlTransport(5))->send(new Request('POST', $this->url('/'), ['Content-Type' => 'application/json'] + $headers, $body));
    }
}
