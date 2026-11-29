<?php

declare(strict_types=1);

namespace NoCustPay;

use NoCustPay\Http\Attributes;

final class InvoiceItem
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

    public function description(): string
    {
        return $this->attributes->string('description');
    }

    public function quantity(): int
    {
        return $this->attributes->int('quantity');
    }

    public function unitPrice(): string
    {
        return $this->attributes->string('unit_price');
    }

    public function amount(): string
    {
        return $this->attributes->string('amount');
    }
}
