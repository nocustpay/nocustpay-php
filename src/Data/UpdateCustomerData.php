<?php

declare(strict_types=1);

namespace NoCustPay\Data;

final class UpdateCustomerData
{
    use HoldsFields;

    public static function make(): self
    {
        return new self();
    }

    public function withName(string $name): self
    {
        return $this->with('name', $name);
    }

    public function withEmail(string $email): self
    {
        return $this->with('email', $email);
    }

    public function withPhone(?string $phone): self
    {
        return $this->with('phone', $phone);
    }

    public function withAddress(?string $address): self
    {
        return $this->with('address', $address);
    }
}
