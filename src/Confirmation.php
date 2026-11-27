<?php

declare(strict_types=1);

namespace NoCustPay;

final class Confirmation
{
    private const ACTIONABLE_STATUSES = [
        PaymentStatus::PAID,
        PaymentStatus::UNDERPAID,
        PaymentStatus::OVERPAID,
        PaymentStatus::EXPIRED,
        PaymentStatus::CANCELLED,
    ];

    private const REOPENED_NOTE = 'Paid after the order was cancelled; check stock before fulfilling.';

    public static function decide(Payment $payment, OrderState $order): Decision
    {
        $status = $payment->status();

        if ($order->hasRecordedPayment()) {
            return new Decision(Decision::ALREADY_APPLIED);
        }

        if (! in_array($status, self::ACTIONABLE_STATUSES, true)) {
            return new Decision(Decision::NONE);
        }

        if ($status === PaymentStatus::EXPIRED || $status === PaymentStatus::CANCELLED) {
            return new Decision(Decision::NOTE_ONLY, self::noteFor($payment));
        }

        $settled = $status === PaymentStatus::PAID || $status === PaymentStatus::OVERPAID;

        if ($order->isPaid()) {
            return $settled
                ? new Decision(Decision::DUPLICATE, sprintf('Duplicate NoCustPay payment %s received; refund it manually if needed', $payment->id()))
                : new Decision(Decision::NOTE_ONLY, self::noteFor($payment));
        }

        if ($order->isClosed() && ! $settled) {
            return new Decision(Decision::NOTE_ONLY, self::noteFor($payment));
        }

        if (! self::matches($payment, $order)) {
            return new Decision(Decision::MISMATCH, sprintf('NoCustPay payment %s: amount/currency does not match, not applied', $payment->id()));
        }

        if (! $settled) {
            return new Decision(Decision::HOLD, self::noteFor($payment));
        }

        $note = self::noteFor($payment);

        return new Decision(
            Decision::MARK_PAID,
            $order->isClosed() ? $note . ' ' . self::REOPENED_NOTE : $note,
            $order->isClosed()
        );
    }

    private static function matches(Payment $payment, OrderState $order): bool
    {
        return strcasecmp($payment->currency(), $order->currency()) === 0
            && Amount::equals($payment->amount(), $order->amountDue(), $order->currency());
    }

    private static function noteFor(Payment $payment): string
    {
        $parts = [sprintf('NoCustPay payment %s: %s.', $payment->id(), $payment->status())];

        $received = self::joined([$payment->receivedAmount(), $payment->coin()]);
        if ($received !== '') {
            $parts[] = 'Received ' . $received . ($payment->network() !== null ? ' on ' . $payment->network() : '') . '.';
        }

        $transaction = self::joined([$payment->txHash(), $payment->explorerUrl()]);
        if ($transaction !== '') {
            $parts[] = 'Tx ' . $transaction;
        }

        return implode(' ', $parts);
    }

    /**
     * @param list<string|null> $values
     */
    private static function joined(array $values): string
    {
        return implode(' ', array_filter($values, static function (?string $value): bool {
            return $value !== null && $value !== '';
        }));
    }
}
