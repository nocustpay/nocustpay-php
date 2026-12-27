<?php

declare(strict_types=1);

namespace NoCustPay\Tests;

use NoCustPay\Payment;
use NoCustPay\PaymentStatus;
use PHPUnit\Framework\TestCase;

final class PaymentTest extends TestCase
{
    public function test_from_array_reads_details_fixture(): void
    {
        $json = (string) file_get_contents(__DIR__ . '/Fixtures/payment-details.json');
        $payment = Payment::fromArray(json_decode($json, true)['data']);

        self::assertSame('paid', $payment->status());
        self::assertSame('25.00', $payment->amount());
        self::assertSame('USD', $payment->currency());
        self::assertSame('USDT', $payment->coin());
        self::assertSame('tron', $payment->network());
        self::assertSame('25.250000', $payment->receivedAmount());
        self::assertSame('9f2c1d7a4b6e8f0a3c5d7e9b1a2c4d6e8f0a1b3c5d7e9f1a2b4c6d8e0f1a3b5c', $payment->txHash());
        self::assertStringStartsWith('https://tronscan.org/', (string) $payment->explorerUrl());
        self::assertSame('woocommerce', $payment->metadata()['platform']);
        self::assertSame('2026-11-27T14:41:00+00:00', $payment->paidAt());
        self::assertSame('2026-11-27T15:30:00+00:00', $payment->expiresAt());
        self::assertNull($payment->externalId());
        self::assertSame('25.00', $payment->usdAmount());
        self::assertSame('1.00000000', $payment->exchangeRate());
        self::assertSame('0.25', $payment->fee());
        self::assertSame('25.25', $payment->total());
        self::assertSame('25.250000', $payment->cryptoAmount());
        self::assertSame('Order #42 – Acme Store', $payment->description());
        self::assertSame('2026-11-27T14:30:00+00:00', $payment->createdAt());
    }

    public function test_order_reference_requires_matching_platform(): void
    {
        $payment = Payment::fromArray([
            'id' => 'p1', 'status' => 'paid', 'amount' => '1.00', 'currency' => 'USD',
            'metadata' => ['platform' => 'whmcs', 'invoice_id' => 42],
        ]);

        self::assertSame('42', $payment->orderReference('whmcs', 'invoice_id'));
        self::assertNull($payment->orderReference('woocommerce', 'invoice_id'));
        self::assertNull($payment->orderReference('whmcs', 'order_id'));
    }

    public function test_order_reference_with_matching_site(): void
    {
        self::assertSame('42', $this->sitePayment(['site' => 'abc'])->orderReference('whmcs', 'invoice_id', 'abc'));
    }

    public function test_order_reference_with_different_site_is_null(): void
    {
        self::assertNull($this->sitePayment(['site' => 'abc'])->orderReference('whmcs', 'invoice_id', 'xyz'));
    }

    public function test_order_reference_without_site_is_null_when_site_is_required(): void
    {
        self::assertNull($this->sitePayment([])->orderReference('whmcs', 'invoice_id', 'abc'));
    }

    public function test_order_reference_ignores_site_when_none_is_given(): void
    {
        self::assertSame('42', $this->sitePayment(['site' => 'abc'])->orderReference('whmcs', 'invoice_id'));
        self::assertSame('42', $this->sitePayment([])->orderReference('whmcs', 'invoice_id', null));
    }

    public function test_missing_metadata_is_empty(): void
    {
        $payment = Payment::fromArray(['id' => 'p1', 'metadata' => null]);

        self::assertSame([], $payment->metadata());
        self::assertNull($payment->orderReference('whmcs', 'invoice_id'));
    }

    /**
     * @dataProvider statuses
     */
    public function test_status_checks_match_only_their_own_status(string $status, string $check): void
    {
        $payment = Payment::fromArray(['id' => 'p1', 'status' => $status]);

        foreach (self::statusChecks($payment) as $name => $result) {
            self::assertSame($name === $check, $result, $name);
        }
    }

    /**
     * @return list<array{0: string, 1: string}>
     */
    public function statuses(): array
    {
        return [
            [PaymentStatus::PENDING, 'isPending'],
            [PaymentStatus::PARTIALLY_PAID, 'isPartiallyPaid'],
            [PaymentStatus::PAID, 'isPaid'],
            [PaymentStatus::OVERPAID, 'isOverpaid'],
            [PaymentStatus::UNDERPAID, 'isUnderpaid'],
            [PaymentStatus::EXPIRED, 'isExpired'],
            [PaymentStatus::CANCELLED, 'isCancelled'],
            ['refunded', ''],
            ['', ''],
        ];
    }

    /**
     * @return array<string, bool>
     */
    private static function statusChecks(Payment $payment): array
    {
        return [
            'isPending' => $payment->isPending(),
            'isPartiallyPaid' => $payment->isPartiallyPaid(),
            'isPaid' => $payment->isPaid(),
            'isOverpaid' => $payment->isOverpaid(),
            'isUnderpaid' => $payment->isUnderpaid(),
            'isExpired' => $payment->isExpired(),
            'isCancelled' => $payment->isCancelled(),
        ];
    }

    /**
     * @param array<string, string> $extra
     */
    private function sitePayment(array $extra): Payment
    {
        return Payment::fromArray([
            'id' => 'p1', 'status' => 'paid', 'amount' => '1.00', 'currency' => 'USD',
            'metadata' => ['platform' => 'whmcs', 'invoice_id' => '42'] + $extra,
        ]);
    }
}
