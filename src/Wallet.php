<?php

declare(strict_types=1);

namespace NoCustPay;

use NoCustPay\Http\Attributes;

final class Wallet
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

    public function id(): string
    {
        return $this->attributes->string('id');
    }

    public function family(): string
    {
        return $this->attributes->string('family');
    }

    public function familyLabel(): string
    {
        return $this->attributes->string('family_label');
    }

    public function address(): string
    {
        return $this->attributes->string('address');
    }

    public function label(): ?string
    {
        return $this->attributes->nullableString('label');
    }

    public function feePercent(): string
    {
        return $this->attributes->string('fee_percent');
    }

    public function feeFixed(): string
    {
        return $this->attributes->string('fee_fixed');
    }

    public function underpaymentTolerance(): string
    {
        return $this->attributes->string('underpayment_tolerance');
    }

    public function active(): bool
    {
        return $this->attributes->bool('active');
    }

    public function removable(): bool
    {
        return $this->attributes->bool('removable');
    }

    /**
     * @return list<string>
     */
    public function assets(): array
    {
        return $this->attributes->strings('assets');
    }
}
