<?php

declare(strict_types=1);

namespace NoCustPay;

use NoCustPay\Http\Attributes;

final class WebhookSecret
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

    public function secret(): string
    {
        return $this->attributes->string('secret');
    }

    /**
     * @return list<string>
     */
    public function events(): array
    {
        return $this->attributes->strings('events');
    }
}
