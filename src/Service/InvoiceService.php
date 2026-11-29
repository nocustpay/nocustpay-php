<?php

declare(strict_types=1);

namespace NoCustPay\Service;

use NoCustPay\Data\CreateInvoiceData;
use NoCustPay\Data\ListInvoicesData;
use NoCustPay\Data\UpdateInvoiceData;
use NoCustPay\Http\Requester;
use NoCustPay\Invoice;
use NoCustPay\Page;

final class InvoiceService
{
    private Requester $requester;

    public function __construct(Requester $requester)
    {
        $this->requester = $requester;
    }

    /**
     * @return Page<Invoice>
     */
    public function all(?ListInvoicesData $filters = null): Page
    {
        return $this->requester->page('/invoices', $filters === null ? [] : $filters->toArray(), [Invoice::class, 'fromArray']);
    }

    public function create(CreateInvoiceData $invoice): Invoice
    {
        return Invoice::fromArray($this->requester->post('/invoices', $invoice->toArray()));
    }

    public function retrieve(string $id): Invoice
    {
        return Invoice::fromArray($this->requester->get($this->pathOf($id)));
    }

    public function update(string $id, UpdateInvoiceData $changes): Invoice
    {
        return Invoice::fromArray($this->requester->patch($this->pathOf($id), $changes->toArray()));
    }

    public function delete(string $id): void
    {
        $this->requester->delete($this->pathOf($id));
    }

    public function publish(string $id, bool $sendEmail): Invoice
    {
        return Invoice::fromArray($this->requester->post($this->pathOf($id) . '/publish', ['send_email' => $sendEmail]));
    }

    public function send(string $id): Invoice
    {
        return Invoice::fromArray($this->requester->post($this->pathOf($id) . '/send'));
    }

    public function void(string $id): Invoice
    {
        return Invoice::fromArray($this->requester->post($this->pathOf($id) . '/void'));
    }

    private function pathOf(string $id): string
    {
        return '/invoices/' . rawurlencode($id);
    }
}
