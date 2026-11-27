<?php

declare(strict_types=1);

namespace NoCustPay\Tests;

use NoCustPay\Confirmation;
use NoCustPay\Decision;
use NoCustPay\OrderState;
use NoCustPay\Payment;
use PHPUnit\Framework\TestCase;

final class ConfirmationTest extends TestCase
{
    public function test_already_recorded_payment_is_a_no_op(): void
    {
        $decision = Confirmation::decide($this->payment('paid'), $this->order(true, false, true));

        self::assertSame(Decision::ALREADY_APPLIED, $decision->type());
        self::assertFalse($decision->marksPaid());
        self::assertNull($decision->note());
    }

    public function test_pending_payment_does_nothing(): void
    {
        $decision = Confirmation::decide($this->payment('pending'), $this->order());

        self::assertSame(Decision::NONE, $decision->type());
        self::assertFalse($decision->marksPaid());
    }

    public function test_paid_on_open_order_marks_paid(): void
    {
        $decision = Confirmation::decide($this->payment('paid'), $this->order());

        self::assertSame(Decision::MARK_PAID, $decision->type());
        self::assertTrue($decision->marksPaid());
        self::assertFalse($decision->reopensOrder());
        self::assertSame(
            'NoCustPay payment p1: paid. Received 25.250000 USDT on tron. Tx abc123 https://explorer.test/tx/abc123',
            $decision->note()
        );
    }

    public function test_note_skips_parts_that_are_missing(): void
    {
        $payment = Payment::fromArray(['id' => 'p9', 'status' => 'paid', 'amount' => '25.00', 'currency' => 'USD']);

        self::assertSame('NoCustPay payment p9: paid.', Confirmation::decide($payment, $this->order())->note());
    }

    public function test_overpaid_marks_paid_and_notes_received_amount(): void
    {
        $decision = Confirmation::decide($this->payment('overpaid', '25.00', 'USD', '30.000000'), $this->order());

        self::assertSame(Decision::MARK_PAID, $decision->type());
        self::assertStringContainsString('30.000000', (string) $decision->note());
    }

    public function test_paid_on_closed_order_reopens_with_stock_note(): void
    {
        $decision = Confirmation::decide($this->payment('paid'), $this->order(false, true));

        self::assertSame(Decision::MARK_PAID, $decision->type());
        self::assertTrue($decision->reopensOrder());
        self::assertStringContainsString('Paid after the order was cancelled; check stock before fulfilling.', (string) $decision->note());
    }

    public function test_second_paid_payment_on_paid_order_is_duplicate(): void
    {
        $decision = Confirmation::decide($this->payment('paid', '25.00', 'USD', null, 'p2'), $this->order(true));

        self::assertSame(Decision::DUPLICATE, $decision->type());
        self::assertFalse($decision->marksPaid());
        self::assertSame('Duplicate NoCustPay payment p2 received; refund it manually if needed', $decision->note());
    }

    public function test_duplicate_wins_over_amount_mismatch(): void
    {
        $decision = Confirmation::decide($this->payment('paid'), $this->order(true, false, false, '0.00'));

        self::assertSame(Decision::DUPLICATE, $decision->type());
    }

    public function test_wrong_amount_is_mismatch(): void
    {
        $decision = Confirmation::decide($this->payment('paid', '24.00'), $this->order());

        self::assertSame(Decision::MISMATCH, $decision->type());
        self::assertFalse($decision->marksPaid());
        self::assertSame('NoCustPay payment p1: amount/currency does not match, not applied', $decision->note());
    }

    public function test_wrong_currency_is_mismatch(): void
    {
        $decision = Confirmation::decide($this->payment('paid', '25.00', 'EUR'), $this->order());

        self::assertSame(Decision::MISMATCH, $decision->type());
    }

    public function test_currency_is_compared_case_insensitively(): void
    {
        $decision = Confirmation::decide($this->payment('paid', '25.00', 'usd'), $this->order());

        self::assertSame(Decision::MARK_PAID, $decision->type());
    }

    public function test_amount_is_compared_at_currency_precision(): void
    {
        $decision = Confirmation::decide($this->payment('paid', '25.0'), $this->order(false, false, false, '25.00'));

        self::assertSame(Decision::MARK_PAID, $decision->type());
    }

    public function test_underpaid_holds_without_marking_paid(): void
    {
        $decision = Confirmation::decide($this->payment('underpaid', '25.00', 'USD', '10.000000'), $this->order());

        self::assertSame(Decision::HOLD, $decision->type());
        self::assertFalse($decision->marksPaid());
        self::assertStringContainsString('10.000000', (string) $decision->note());
    }

    public function test_underpaid_then_paid_same_payment_marks_paid(): void
    {
        $order = $this->order(false, false, false);

        self::assertSame(Decision::HOLD, Confirmation::decide($this->payment('underpaid'), $order)->type());
        self::assertSame(Decision::MARK_PAID, Confirmation::decide($this->payment('paid'), $order)->type());
    }

    public function test_underpaid_on_paid_order_is_note_only(): void
    {
        $decision = Confirmation::decide($this->payment('underpaid'), $this->order(true));

        self::assertSame(Decision::NOTE_ONLY, $decision->type());
        self::assertFalse($decision->marksPaid());
    }

    public function test_underpaid_on_closed_order_is_note_only(): void
    {
        $decision = Confirmation::decide($this->payment('underpaid', '25.00', 'USD', '10.000000'), $this->order(false, true));

        self::assertSame(Decision::NOTE_ONLY, $decision->type());
        self::assertFalse($decision->marksPaid());
        self::assertFalse($decision->reopensOrder());
        self::assertStringContainsString('10.000000', (string) $decision->note());
    }

    /**
     * @dataProvider unknownStatuses
     */
    public function test_unknown_or_empty_status_does_nothing(string $status): void
    {
        $decision = Confirmation::decide($this->payment($status), $this->order());

        self::assertSame(Decision::NONE, $decision->type());
        self::assertFalse($decision->marksPaid());
        self::assertNull($decision->note());
    }

    /**
     * @return list<array{0: string}>
     */
    public function unknownStatuses(): array
    {
        return [[''], ['refunded']];
    }

    /**
     * @dataProvider endedStatuses
     */
    public function test_expired_and_cancelled_are_note_only(string $status): void
    {
        $decision = Confirmation::decide($this->payment($status, '1.00'), $this->order());

        self::assertSame(Decision::NOTE_ONLY, $decision->type());
        self::assertFalse($decision->marksPaid());
        self::assertNotNull($decision->note());
    }

    /**
     * @return list<array{0: string}>
     */
    public function endedStatuses(): array
    {
        return [['expired'], ['cancelled']];
    }

    private function order(bool $paid = false, bool $closed = false, bool $recorded = false, string $due = '25.00'): OrderState
    {
        return new OrderState('USD', $due, $paid, $closed, $recorded);
    }

    private function payment(string $status, string $amount = '25.00', string $currency = 'USD', ?string $received = '25.250000', string $id = 'p1'): Payment
    {
        return Payment::fromArray($this->data($status, $amount, $currency, $received, $id));
    }

    /**
     * @return array<string, string|null>
     */
    private function data(string $status, string $amount = '25.00', string $currency = 'USD', ?string $received = '25.250000', string $id = 'p1'): array
    {
        return [
            'id' => $id,
            'status' => $status,
            'amount' => $amount,
            'currency' => $currency,
            'coin' => 'USDT',
            'network' => 'tron',
            'tx_hash' => 'abc123',
            'explorer_url' => 'https://explorer.test/tx/abc123',
            'received_amount' => $received,
        ];
    }
}
