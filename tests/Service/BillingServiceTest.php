<?php

declare(strict_types=1);

namespace NoCustPay\Tests\Service;

use NoCustPay\BillingActivity;
use NoCustPay\BillingStatus;
use NoCustPay\Client;
use NoCustPay\Data\UpdateLowBalanceAlertData;
use NoCustPay\Tests\FakeTransport;
use NoCustPay\TransactionType;
use PHPUnit\Framework\TestCase;

final class BillingServiceTest extends TestCase
{
    public function test_balance_maps_the_balance(): void
    {
        $transport = FakeTransport::respondingWithData([
            'balance' => '42.817400',
            'floor' => '0.000000',
            'fee_rate' => 40,
            'status' => 'healthy',
            'accepts_payments' => true,
        ]);

        $balance = (new Client('key', Client::DEFAULT_BASE_URL, $transport))->billing->balance();

        self::assertSame('GET', $transport->lastRequest()->method());
        self::assertSame('https://api.nocustpay.com/v1/billing/balance', $transport->lastRequest()->url());
        self::assertSame('42.817400', $balance->balance());
        self::assertSame('0.000000', $balance->floor());
        self::assertSame(40, $balance->feeRate());
        self::assertSame(BillingStatus::HEALTHY, $balance->status());
        self::assertTrue($balance->acceptsPayments());
    }

    public function test_transactions_sends_activity_and_cursor(): void
    {
        $body = (string) json_encode([
            'data' => [
                [
                    'id' => 't1',
                    'type' => 'fee',
                    'type_label' => 'Fee',
                    'details' => '24.630653 USDT on BNB Smart Chain (BEP-20)',
                    'amount' => '-0.098520',
                    'payment' => ['id' => 'p1', 'customer_name' => 'Ada Lovelace'],
                    'created_at' => '2026-10-04T10:04:12+00:00',
                ],
                [
                    'id' => 't2',
                    'type' => 'top_up',
                    'type_label' => 'Top-up',
                    'details' => null,
                    'amount' => '50.000000',
                    'payment' => null,
                    'created_at' => '2026-09-20T15:22:41+00:00',
                ],
            ],
            'next_cursor' => 'c2',
        ]);
        $transport = FakeTransport::respondingWith(200, $body);

        $page = (new Client('key', Client::DEFAULT_BASE_URL, $transport))->billing->transactions(BillingActivity::FEES, 'c1');

        self::assertSame('GET', $transport->lastRequest()->method());
        self::assertSame('https://api.nocustpay.com/v1/billing/transactions?activity=fees&cursor=c1', $transport->lastRequest()->url());
        [$fee, $topUp] = $page->data();
        self::assertSame('t1', $fee->id());
        self::assertSame(TransactionType::FEE, $fee->type());
        self::assertSame('Fee', $fee->typeLabel());
        self::assertSame('24.630653 USDT on BNB Smart Chain (BEP-20)', $fee->details());
        self::assertSame('-0.098520', $fee->amount());
        self::assertSame('p1', $fee->paymentId());
        self::assertSame('Ada Lovelace', $fee->paymentCustomerName());
        self::assertSame('2026-10-04T10:04:12+00:00', $fee->createdAt());
        self::assertNull($topUp->details());
        self::assertNull($topUp->paymentId());
        self::assertNull($topUp->paymentCustomerName());
        self::assertSame('c2', $page->nextCursor());
    }

    public function test_update_alert_patches_only_set_fields(): void
    {
        $transport = FakeTransport::respondingWithData(['threshold' => '25.000000', 'enabled' => false]);

        $alert = (new Client('key', Client::DEFAULT_BASE_URL, $transport))->billing->updateAlert(
            UpdateLowBalanceAlertData::make()->withThreshold('25.00')->disable()
        );

        self::assertSame('PATCH', $transport->lastRequest()->method());
        self::assertSame('https://api.nocustpay.com/v1/billing/alert', $transport->lastRequest()->url());
        self::assertSame(['threshold' => '25.00', 'enabled' => false], $transport->lastJson());
        self::assertSame('25.000000', $alert->threshold());
        self::assertFalse($alert->enabled());
    }

    public function test_top_up_returns_the_checkout_url(): void
    {
        $transport = FakeTransport::respondingWithData(['checkout_url' => 'https://pay.nocustpay.com/checkout/tok'], 201);

        $url = (new Client('key', Client::DEFAULT_BASE_URL, $transport))->billing->topUp('50.00');

        self::assertSame('POST', $transport->lastRequest()->method());
        self::assertSame('https://api.nocustpay.com/v1/billing/top-ups', $transport->lastRequest()->url());
        self::assertSame(['amount' => '50.00'], $transport->lastJson());
        self::assertSame('https://pay.nocustpay.com/checkout/tok', $url);
    }
}
