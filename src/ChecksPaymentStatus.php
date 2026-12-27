<?php

declare(strict_types=1);

namespace NoCustPay;

/**
 * @internal
 */
trait ChecksPaymentStatus
{
    abstract public function status(): string;

    public function isPending(): bool
    {
        return $this->status() === PaymentStatus::PENDING;
    }

    public function isPartiallyPaid(): bool
    {
        return $this->status() === PaymentStatus::PARTIALLY_PAID;
    }

    public function isPaid(): bool
    {
        return $this->status() === PaymentStatus::PAID;
    }

    public function isOverpaid(): bool
    {
        return $this->status() === PaymentStatus::OVERPAID;
    }

    public function isUnderpaid(): bool
    {
        return $this->status() === PaymentStatus::UNDERPAID;
    }

    public function isExpired(): bool
    {
        return $this->status() === PaymentStatus::EXPIRED;
    }

    public function isCancelled(): bool
    {
        return $this->status() === PaymentStatus::CANCELLED;
    }
}
