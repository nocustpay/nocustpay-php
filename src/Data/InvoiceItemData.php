<?php

declare(strict_types=1);

namespace NoCustPay\Data;

final class InvoiceItemData
{
    use HoldsFields;

    public static function make(string $description, int $quantity, string $unitPrice): self
    {
        return new self(['description' => $description, 'quantity' => $quantity, 'unit_price' => $unitPrice]);
    }
}
