<?php

declare(strict_types=1);

namespace NoCustPay;

use NoCustPay\Http\Attributes;

final class BillingBalance
{
    private Attributes $attributes;

    private function __construct(Attributes $attributes)
    {
        $this->attributes = $attributes;
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(Attributes::of($data));
    }

    public function balance(): string
    {
        return $this->attributes->string('balance');
    }

    public function floor(): string
    {
        return $this->attributes->string('floor');
    }

    public function feeRate(): int
    {
        return $this->attributes->int('fee_rate');
    }

    public function status(): string
    {
        return $this->attributes->string('status');
    }

    public function acceptsPayments(): bool
    {
        return $this->attributes->bool('accepts_payments');
    }
}
