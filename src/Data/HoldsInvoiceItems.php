<?php

declare(strict_types=1);

namespace NoCustPay\Data;

/**
 * @internal
 */
trait HoldsInvoiceItems
{
    /** @var list<InvoiceItemData> */
    private array $items = [];

    public function addItem(string $description, int $quantity, string $unitPrice): self
    {
        return $this->withItemList(array_merge($this->items, [InvoiceItemData::make($description, $quantity, $unitPrice)]));
    }

    /**
     * @param list<InvoiceItemData> $items
     */
    private function withItemList(array $items): self
    {
        $copy = $this->with('items', array_map(static function (InvoiceItemData $item): array {
            return $item->toArray();
        }, $items));
        $copy->items = $items;

        return $copy;
    }
}
