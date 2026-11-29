<?php

declare(strict_types=1);

namespace NoCustPay\Data;

final class CreateInvoiceData
{
    use HoldsFields;
    use HoldsInvoiceItems;

    public static function make(string $customerId, string $currency): self
    {
        return new self(['customer_id' => $customerId, 'currency' => strtoupper($currency), 'items' => []]);
    }

    public function withDueOn(string $date): self
    {
        return $this->with('due_on', $date);
    }

    public function withNotes(string $notes): self
    {
        return $this->with('notes', $notes);
    }
}
