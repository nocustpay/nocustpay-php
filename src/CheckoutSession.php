<?php

declare(strict_types=1);

namespace NoCustPay;

use NoCustPay\Http\Attributes;

final class CheckoutSession
{
    use ChecksPaymentStatus;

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

    public function object(): string
    {
        return $this->attributes->string('object');
    }

    public function url(): string
    {
        return $this->attributes->string('url');
    }

    public function status(): string
    {
        return $this->attributes->string('status');
    }

    public function amount(): string
    {
        return $this->attributes->string('amount');
    }

    public function currency(): string
    {
        return $this->attributes->string('currency');
    }

    public function customerName(): string
    {
        return $this->attributes->string('customer_name');
    }

    public function customerEmail(): string
    {
        return $this->attributes->string('customer_email');
    }

    public function externalId(): ?string
    {
        return $this->attributes->nullableString('external_id');
    }

    public function description(): ?string
    {
        return $this->attributes->nullableString('description');
    }

    /**
     * @return array<string, mixed>
     */
    public function metadata(): array
    {
        return $this->attributes->map('metadata');
    }

    public function successUrl(): ?string
    {
        return $this->attributes->nullableString('success_url');
    }

    public function cancelUrl(): ?string
    {
        return $this->attributes->nullableString('cancel_url');
    }

    public function expiresAt(): string
    {
        return $this->attributes->string('expires_at');
    }

    public function createdAt(): ?string
    {
        return $this->attributes->nullableString('created_at');
    }
}
