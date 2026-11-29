<?php

declare(strict_types=1);

namespace NoCustPay;

use NoCustPay\Http\Attributes;

final class Transaction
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

    public function type(): string
    {
        return $this->attributes->string('type');
    }

    public function typeLabel(): string
    {
        return $this->attributes->string('type_label');
    }

    public function details(): ?string
    {
        return $this->attributes->nullableString('details');
    }

    public function amount(): string
    {
        return $this->attributes->string('amount');
    }

    public function paymentId(): ?string
    {
        return $this->payment()->nullableString('id');
    }

    public function paymentCustomerName(): ?string
    {
        return $this->payment()->nullableString('customer_name');
    }

    public function createdAt(): ?string
    {
        return $this->attributes->nullableString('created_at');
    }

    private function payment(): Attributes
    {
        return Attributes::of($this->attributes->nullableArray('payment') ?? []);
    }
}
