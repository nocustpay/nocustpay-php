<?php

declare(strict_types=1);

namespace NoCustPay\Tests;

use NoCustPay\Exception\InvalidSignature;
use NoCustPay\Webhook;
use PHPUnit\Framework\TestCase;

final class WebhookTest extends TestCase
{
    private const SECRET = 'whsec_test';
    private const BODY = '{"id":"e1","event":"payment.paid","created_at":"2026-11-27T10:00:00+00:00","data":{"id":"p1","status":"paid","amount":"25.00","currency":"USD","metadata":{"platform":"woocommerce","order_id":"123"}}}';

    public function test_valid_signature_returns_event(): void
    {
        $event = Webhook::verify(self::BODY, $this->sign(self::BODY), self::SECRET);

        self::assertSame('e1', $event->id());
        self::assertSame('payment.paid', $event->event());
        self::assertSame('2026-11-27T10:00:00+00:00', $event->createdAt());
        self::assertSame('p1', $event->payment()->id());
        self::assertSame('123', $event->payment()->orderReference('woocommerce', 'order_id'));
    }

    public function test_raw_body_with_trailing_newline_verifies_against_its_own_bytes(): void
    {
        $body = self::BODY . "\n";

        self::assertSame('p1', Webhook::verify($body, $this->sign($body), self::SECRET)->payment()->id());
    }

    public function test_tampered_body_is_rejected(): void
    {
        $this->expectException(InvalidSignature::class);

        Webhook::verify(str_replace('25.00', '2.50', self::BODY), $this->sign(self::BODY), self::SECRET);
    }

    public function test_wrong_secret_is_rejected(): void
    {
        $this->expectException(InvalidSignature::class);

        Webhook::verify(self::BODY, $this->sign(self::BODY), 'another_secret');
    }

    /**
     * @dataProvider missingSignatures
     */
    public function test_missing_or_empty_signature_is_rejected(?string $signature): void
    {
        $this->expectException(InvalidSignature::class);

        Webhook::verify(self::BODY, $signature, self::SECRET);
    }

    /**
     * @return list<array{0: string|null}>
     */
    public function missingSignatures(): array
    {
        return [[null], [''], ['   ']];
    }

    public function test_signed_but_malformed_json_is_rejected(): void
    {
        $this->expectException(InvalidSignature::class);

        Webhook::verify('x', $this->sign('x'), self::SECRET);
    }

    public function test_signed_body_without_data_is_rejected_as_malformed(): void
    {
        $body = '{"id":"e1","event":"payment.paid"}';

        $this->expectException(InvalidSignature::class);
        $this->expectExceptionMessage('Malformed webhook');

        Webhook::verify($body, $this->sign($body), self::SECRET);
    }

    /**
     * @dataProvider blankSecrets
     */
    public function test_blank_secret_is_rejected_even_with_a_matching_signature(string $secret): void
    {
        $this->expectException(InvalidSignature::class);

        Webhook::verify(self::BODY, hash_hmac('sha256', self::BODY, $secret), $secret);
    }

    /**
     * @return list<array{0: string}>
     */
    public function blankSecrets(): array
    {
        return [[''], ['  ']];
    }

    public function test_uppercase_hex_signature_is_accepted(): void
    {
        $event = Webhook::verify(self::BODY, strtoupper($this->sign(self::BODY)), self::SECRET);

        self::assertSame('p1', $event->payment()->id());
    }

    private function sign(string $body): string
    {
        return hash_hmac('sha256', $body, self::SECRET);
    }
}
