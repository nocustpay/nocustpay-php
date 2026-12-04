<?php

declare(strict_types=1);

namespace NoCustPay\Data;

final class UpdateAppearanceData
{
    use HoldsFields;

    public static function make(): self
    {
        return new self();
    }

    public function withColor(string $key, ?string $hex): self
    {
        return $this->with($key, $hex);
    }

    public function withCornerStyle(?string $cornerStyle): self
    {
        return $this->with('corner_style', $cornerStyle);
    }

    public function withFont(?string $font): self
    {
        return $this->with('font', $font);
    }

    public function withGlow(?bool $glow): self
    {
        return $this->with('glow', $glow);
    }
}
