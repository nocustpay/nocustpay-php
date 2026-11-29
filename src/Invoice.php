<?php

declare(strict_types=1);

namespace NoCustPay;

use NoCustPay\Http\Attributes;

final class Invoice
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

    public function id(): string
    {
        return $this->attributes->string('id');
    }

    public function number(): string
    {
        return $this->attributes->string('number');
    }

    public function status(): string
    {
        return $this->attributes->string('status');
    }

    public function isDraft(): bool
    {
        return $this->status() === InvoiceStatus::DRAFT;
    }

    public function isOpen(): bool
    {
        return $this->status() === InvoiceStatus::OPEN;
    }

    public function isPaid(): bool
    {
        return $this->status() === InvoiceStatus::PAID;
    }

    public function isVoid(): bool
    {
        return $this->status() === InvoiceStatus::VOID;
    }

    public function overdue(): bool
    {
        return $this->attributes->bool('overdue');
    }

    public function customerId(): ?string
    {
        return $this->attributes->nullableString('customer_id');
    }

    public function customerName(): string
    {
        return $this->attributes->string('customer_name');
    }

    public function customerEmail(): string
    {
        return $this->attributes->string('customer_email');
    }

    public function currency(): string
    {
        return $this->attributes->string('currency');
    }

    public function total(): string
    {
        return $this->attributes->string('total');
    }

    public function dueOn(): ?string
    {
        return $this->attributes->nullableString('due_on');
    }

    public function notes(): ?string
    {
        return $this->attributes->nullableString('notes');
    }

    public function paidAt(): ?string
    {
        return $this->attributes->nullableString('paid_at');
    }

    public function emailedAt(): ?string
    {
        return $this->attributes->nullableString('emailed_at');
    }

    public function voidedAt(): ?string
    {
        return $this->attributes->nullableString('voided_at');
    }

    public function createdAt(): ?string
    {
        return $this->attributes->nullableString('created_at');
    }

    /**
     * @return list<InvoiceItem>
     */
    public function items(): array
    {
        return array_map([InvoiceItem::class, 'fromArray'], $this->attributes->arrays('items'));
    }

    public function customer(): ?Customer
    {
        $customer = $this->attributes->nullableArray('customer');

        return $customer === null ? null : Customer::fromArray($customer);
    }

    /**
     * @return list<ApiObject>
     */
    public function payments(): array
    {
        return array_map([ApiObject::class, 'fromArray'], $this->attributes->arrays('payments'));
    }

    public function publicUrl(): string
    {
        return $this->attributes->string('public_url');
    }

    public function pdfUrl(): ?string
    {
        return $this->attributes->nullableString('pdf_url');
    }

    public function changeable(): ?bool
    {
        return $this->attributes->nullableBool('changeable');
    }

    public function deletable(): ?bool
    {
        return $this->attributes->nullableBool('deletable');
    }

    public function publishable(): bool
    {
        return $this->attributes->bool('publishable');
    }

    public function sendable(): bool
    {
        return $this->attributes->bool('sendable');
    }
}
