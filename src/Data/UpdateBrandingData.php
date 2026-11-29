<?php

declare(strict_types=1);

namespace NoCustPay\Data;

final class UpdateBrandingData
{
    use HoldsFields;

    public static function make(): self
    {
        return new self();
    }

    public function withName(?string $name): self
    {
        return $this->with('name', $name);
    }

    public function withPrimaryColor(?string $color): self
    {
        return $this->with('primary_color', $color);
    }

    public function withBackgroundColor(?string $color): self
    {
        return $this->with('background_color', $color);
    }

    public function withSupportEmail(?string $email): self
    {
        return $this->with('support_email', $email);
    }

    public function withSupportUrl(?string $url): self
    {
        return $this->with('support_url', $url);
    }

    public function removeIcon(): self
    {
        return $this->with('remove_icon', true);
    }

    public function removeLogo(): self
    {
        return $this->with('remove_logo', true);
    }
}
