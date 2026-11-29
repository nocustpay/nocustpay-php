<?php

declare(strict_types=1);

namespace NoCustPay\Data;

final class UpdateInvoiceData
{
    use HoldsFields;
    use HoldsInvoiceItems;

    public static function make(): self
    {
        return new self();
    }

    public function withCustomerId(string $customerId): self
    {
        return $this->with('customer_id', $customerId);
    }

    public function withCurrency(string $currency): self
    {
        return $this->with('currency', strtoupper($currency));
    }

    public function withItems(InvoiceItemData ...$items): self
    {
        return $this->withItemList(array_values($items));
    }

    public function withDueOn(?string $date): self
    {
        return $this->with('due_on', $date);
    }

    public function withNotes(?string $notes): self
    {
        return $this->with('notes', $notes);
    }
}
