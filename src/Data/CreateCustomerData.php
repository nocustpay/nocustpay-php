<?php

declare(strict_types=1);

namespace NoCustPay\Data;

final class CreateCustomerData
{
    use HoldsFields;

    public static function make(string $name, string $email): self
    {
        return new self(['name' => $name, 'email' => $email]);
    }

    public function withPhone(string $phone): self
    {
        return $this->with('phone', $phone);
    }

    public function withAddress(string $address): self
    {
        return $this->with('address', $address);
    }
}
