<?php

declare(strict_types=1);

namespace NoCustPay;

final class OrderState
{
    /** @var string */
    private $currency;

    /** @var string */
    private $amountDue;

    /** @var bool */
    private $paid;

    /** @var bool */
    private $closed;

    /** @var bool */
    private $paymentAlreadyRecorded;

    public function __construct(string $currency, string $amountDue, bool $paid, bool $closed, bool $paymentAlreadyRecorded)
    {
        $this->currency = $currency;
        $this->amountDue = $amountDue;
        $this->paid = $paid;
        $this->closed = $closed;
        $this->paymentAlreadyRecorded = $paymentAlreadyRecorded;
    }

    public function currency(): string
    {
        return $this->currency;
    }

    public function amountDue(): string
    {
        return $this->amountDue;
    }

    public function isPaid(): bool
    {
        return $this->paid;
    }

    public function isClosed(): bool
    {
        return $this->closed;
    }

    public function hasRecordedPayment(): bool
    {
        return $this->paymentAlreadyRecorded;
    }
}
