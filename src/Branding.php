<?php

declare(strict_types=1);

namespace NoCustPay;

use NoCustPay\Http\Attributes;

final class Branding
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

    public function name(): string
    {
        return $this->attributes->string('name');
    }

    public function customName(): ?string
    {
        return $this->attributes->nullableString('custom_name');
    }

    public function iconUrl(): ?string
    {
        return $this->attributes->nullableString('icon_url');
    }

    public function logoUrl(): ?string
    {
        return $this->attributes->nullableString('logo_url');
    }

    public function primaryColor(): ?string
    {
        return $this->attributes->nullableString('primary_color');
    }

    public function primaryForeground(): ?string
    {
        return $this->attributes->nullableString('primary_foreground');
    }

    public function backgroundColor(): ?string
    {
        return $this->attributes->nullableString('background_color');
    }

    public function supportEmail(): ?string
    {
        return $this->attributes->nullableString('support_email');
    }

    public function supportUrl(): ?string
    {
        return $this->attributes->nullableString('support_url');
    }
}
