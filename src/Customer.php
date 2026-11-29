<?php

declare(strict_types=1);

namespace NoCustPay;

use NoCustPay\Http\Attributes;

final class Customer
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

    public function name(): string
    {
        return $this->attributes->string('name');
    }

    public function email(): string
    {
        return $this->attributes->string('email');
    }

    public function phone(): ?string
    {
        return $this->attributes->nullableString('phone');
    }

    public function address(): ?string
    {
        return $this->attributes->nullableString('address');
    }

    public function invoicesCount(): ?int
    {
        return $this->attributes->nullableInt('invoices_count');
    }

    public function createdAt(): ?string
    {
        return $this->attributes->nullableString('created_at');
    }
}
