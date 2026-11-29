<?php

declare(strict_types=1);

namespace NoCustPay\Data;

final class CreateWalletData
{
    use HoldsFields;
    use HoldsWalletSettings;

    public static function make(string $family, string $address, string ...$assets): self
    {
        return new self([
            'family' => $family,
            'address' => $address,
            'active' => true,
            'fee_percent' => '0',
            'fee_fixed' => '0',
            'underpayment_tolerance' => '0.01',
            'assets' => array_values($assets),
        ]);
    }
}
