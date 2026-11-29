<?php

declare(strict_types=1);

namespace NoCustPay\Tests\Service;

use NoCustPay\Client;
use NoCustPay\Data\CreateInvoiceData;
use NoCustPay\Data\InvoiceItemData;
use NoCustPay\Data\ListInvoicesData;
use NoCustPay\Data\UpdateInvoiceData;
use NoCustPay\InvoiceStatus;
use NoCustPay\Tests\FakeTransport;
use PHPUnit\Framework\TestCase;

final class InvoiceServiceTest extends TestCase
{
    private const INVOICE_URL = 'https://api.nocustpay.com/v1/invoices/inv_1';

    public function test_all_sends_filters_and_maps_summaries(): void
    {
        $body = (string) json_encode(['data' => [$this->invoice('open')], 'next_cursor' => null]);
        $transport = FakeTransport::respondingWith(200, $body);

        $page = (new Client('key', Client::DEFAULT_BASE_URL, $transport))->invoices->all(
            ListInvoicesData::make()
                ->withSearch('INV-0042')
                ->withStatuses(InvoiceStatus::OPEN, InvoiceStatus::DRAFT)
                ->onlyOverdue()
                ->withCursor('c1')
        );

        self::assertSame('GET', $transport->lastRequest()->method());
        self::assertSame(
            'https://api.nocustpay.com/v1/invoices?search=INV-0042&status%5B%5D=open&status%5B%5D=draft&overdue=true&cursor=c1',
            $transport->lastRequest()->url()
        );
        self::assertTrue($page->data()[0]->isOpen());
        self::assertFalse($page->hasMore());
    }

    public function test_create_posts_the_invoice_with_its_items(): void
    {
        $transport = FakeTransport::respondingWithData($this->invoice('draft'), 201);

        $invoice = (new Client('key', Client::DEFAULT_BASE_URL, $transport))->invoices->create(
            CreateInvoiceData::make('cus_1', 'usd')
                ->addItem('Design work', 2, '150.50')
                ->addItem('Hosting', 1, '24.00')
                ->withDueOn('2026-10-31')
                ->withNotes('Thanks for your business.')
        );

        self::assertSame('POST', $transport->lastRequest()->method());
        self::assertSame('https://api.nocustpay.com/v1/invoices', $transport->lastRequest()->url());
        self::assertSame([
            'customer_id' => 'cus_1',
            'currency' => 'USD',
            'items' => [
                ['description' => 'Design work', 'quantity' => 2, 'unit_price' => '150.50'],
                ['description' => 'Hosting', 'quantity' => 1, 'unit_price' => '24.00'],
            ],
            'due_on' => '2026-10-31',
            'notes' => 'Thanks for your business.',
        ], $transport->lastJson());
        self::assertTrue($invoice->isDraft());
    }

    public function test_retrieve_maps_the_full_invoice(): void
    {
        $data = $this->invoice('paid') + [
            'items' => [['id' => 'it_1', 'description' => 'Design work', 'quantity' => 2, 'unit_price' => '150.50', 'amount' => '301.00']],
            'customer' => ['id' => 'cus_1', 'name' => 'Ada Lovelace', 'email' => 'ada@example.com', 'phone' => null, 'address' => null, 'invoices_count' => null, 'created_at' => '2026-09-12T08:30:00+00:00'],
            'payments' => [['id' => 'p1', 'fiat_amount' => '325.00', 'network_label' => 'BNB Smart Chain (BEP-20)']],
            'changeable' => false,
            'deletable' => false,
        ];
        $transport = FakeTransport::respondingWithData($data);

        $invoice = (new Client('key', Client::DEFAULT_BASE_URL, $transport))->invoices->retrieve('inv_1');

        self::assertSame('GET', $transport->lastRequest()->method());
        self::assertSame(self::INVOICE_URL, $transport->lastRequest()->url());
        self::assertSame('inv_1', $invoice->id());
        self::assertSame('INV-0042', $invoice->number());
        self::assertTrue($invoice->isPaid());
        self::assertFalse($invoice->isVoid());
        self::assertFalse($invoice->overdue());
        self::assertSame('cus_1', $invoice->customerId());
        self::assertSame('Ada Lovelace', $invoice->customerName());
        self::assertSame('ada@example.com', $invoice->customerEmail());
        self::assertSame('USD', $invoice->currency());
        self::assertSame('325.00', $invoice->total());
        self::assertSame('2026-10-31', $invoice->dueOn());
        self::assertNull($invoice->notes());
        self::assertSame('2026-10-03T14:41:09+00:00', $invoice->paidAt());
        self::assertSame('2026-10-01T09:20:00+00:00', $invoice->emailedAt());
        self::assertNull($invoice->voidedAt());
        self::assertSame('2026-10-01T09:12:00+00:00', $invoice->createdAt());
        self::assertSame('https://invoice.nocustpay.com/tok', $invoice->publicUrl());
        self::assertSame('https://invoice.nocustpay.com/tok/pdf', $invoice->pdfUrl());
        self::assertFalse($invoice->changeable());
        self::assertFalse($invoice->deletable());
        self::assertFalse($invoice->publishable());
        self::assertFalse($invoice->sendable());

        $item = $invoice->items()[0];
        self::assertSame('it_1', $item->id());
        self::assertSame('Design work', $item->description());
        self::assertSame(2, $item->quantity());
        self::assertSame('150.50', $item->unitPrice());
        self::assertSame('301.00', $item->amount());

        $customer = $invoice->customer();
        self::assertNotNull($customer);
        self::assertSame('Ada Lovelace', $customer->name());
        self::assertNull($customer->invoicesCount());

        self::assertSame('325.00', $invoice->payments()[0]->get('fiat_amount'));
    }

    public function test_summary_without_details_has_no_items_customer_or_flags(): void
    {
        $invoice = (new Client('key', Client::DEFAULT_BASE_URL, FakeTransport::respondingWithData($this->invoice('open'))))
            ->invoices->retrieve('inv_1');

        self::assertSame([], $invoice->items());
        self::assertNull($invoice->customer());
        self::assertSame([], $invoice->payments());
        self::assertNull($invoice->changeable());
        self::assertNull($invoice->deletable());
    }

    public function test_update_patches_only_the_set_fields(): void
    {
        $transport = FakeTransport::respondingWithData($this->invoice('draft'));

        (new Client('key', Client::DEFAULT_BASE_URL, $transport))->invoices->update(
            'inv_1',
            UpdateInvoiceData::make()
                ->withDueOn('2026-11-15')
                ->withNotes(null)
                ->withItems(InvoiceItemData::make('Hosting', 3, '24.00'))
        );

        self::assertSame('PATCH', $transport->lastRequest()->method());
        self::assertSame(self::INVOICE_URL, $transport->lastRequest()->url());
        self::assertSame('application/json', $transport->lastRequest()->headers()['Content-Type']);
        self::assertSame([
            'due_on' => '2026-11-15',
            'notes' => null,
            'items' => [['description' => 'Hosting', 'quantity' => 3, 'unit_price' => '24.00']],
        ], $transport->lastJson());
    }

    public function test_delete_sends_delete_and_accepts_no_content(): void
    {
        $transport = FakeTransport::respondingWith(204, '');

        (new Client('key', Client::DEFAULT_BASE_URL, $transport))->invoices->delete('inv_1');

        self::assertSame('DELETE', $transport->lastRequest()->method());
        self::assertSame(self::INVOICE_URL, $transport->lastRequest()->url());
        self::assertNull($transport->lastRequest()->body());
    }

    public function test_publish_posts_send_email(): void
    {
        $transport = FakeTransport::respondingWithData($this->invoice('open'));

        $invoice = (new Client('key', Client::DEFAULT_BASE_URL, $transport))->invoices->publish('inv_1', true);

        self::assertSame('POST', $transport->lastRequest()->method());
        self::assertSame(self::INVOICE_URL . '/publish', $transport->lastRequest()->url());
        self::assertSame(['send_email' => true], $transport->lastJson());
        self::assertTrue($invoice->isOpen());
    }

    public function test_send_posts_without_a_body(): void
    {
        $transport = FakeTransport::respondingWithData($this->invoice('open'));

        (new Client('key', Client::DEFAULT_BASE_URL, $transport))->invoices->send('inv_1');

        self::assertSame('POST', $transport->lastRequest()->method());
        self::assertSame(self::INVOICE_URL . '/send', $transport->lastRequest()->url());
        self::assertNull($transport->lastRequest()->body());
    }

    public function test_void_posts_without_a_body(): void
    {
        $transport = FakeTransport::respondingWithData($this->invoice('void'));

        $invoice = (new Client('key', Client::DEFAULT_BASE_URL, $transport))->invoices->void('inv_1');

        self::assertSame('POST', $transport->lastRequest()->method());
        self::assertSame(self::INVOICE_URL . '/void', $transport->lastRequest()->url());
        self::assertNull($transport->lastRequest()->body());
        self::assertTrue($invoice->isVoid());
    }

    /**
     * @return array<string, mixed>
     */
    private function invoice(string $status): array
    {
        return [
            'id' => 'inv_1',
            'number' => 'INV-0042',
            'status' => $status,
            'overdue' => false,
            'customer_id' => 'cus_1',
            'customer_name' => 'Ada Lovelace',
            'customer_email' => 'ada@example.com',
            'currency' => 'USD',
            'total' => '325.00',
            'due_on' => '2026-10-31',
            'notes' => null,
            'paid_at' => '2026-10-03T14:41:09+00:00',
            'emailed_at' => '2026-10-01T09:20:00+00:00',
            'voided_at' => null,
            'created_at' => '2026-10-01T09:12:00+00:00',
            'public_url' => 'https://invoice.nocustpay.com/tok',
            'pdf_url' => 'https://invoice.nocustpay.com/tok/pdf',
            'publishable' => false,
            'sendable' => false,
        ];
    }
}
