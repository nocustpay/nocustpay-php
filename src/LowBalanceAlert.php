<?php

declare(strict_types=1);

namespace NoCustPay;

use NoCustPay\Http\Attributes;

final class LowBalanceAlert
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

    public function threshold(): string
    {
        return $this->attributes->string('threshold');
    }

    public function enabled(): bool
    {
        return $this->attributes->bool('enabled');
    }
}
