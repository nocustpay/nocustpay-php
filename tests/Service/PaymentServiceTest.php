<?php

declare(strict_types=1);

namespace NoCustPay\Tests\Service;

use NoCustPay\Client;
use NoCustPay\Data\ListPaymentsData;
use NoCustPay\Payment;
use NoCustPay\PaymentStatus;
use NoCustPay\Tests\FakeTransport;
use PHPUnit\Framework\TestCase;

final class PaymentServiceTest extends TestCase
{
    public function test_all_without_filters_lists_the_first_page(): void
    {
        $transport = FakeTransport::respondingWith(200, $this->page([['id' => 'p1', 'status' => 'paid']], 'next123'));

        $page = (new Client('key', Client::DEFAULT_BASE_URL, $transport))->payments->all();

        self::assertSame('GET', $transport->lastRequest()->method());
        self::assertSame('https://api.nocustpay.com/v1/payments', $transport->lastRequest()->url());
        self::assertCount(1, $page->data());
        self::assertInstanceOf(Payment::class, $page->data()[0]);
        self::assertTrue($page->data()[0]->isPaid());
        self::assertSame('next123', $page->nextCursor());
        self::assertTrue($page->hasMore());
    }

    public function test_all_sends_every_filter_in_the_query_string(): void
    {
        $transport = FakeTransport::respondingWith(200, $this->page([], null));

        $page = (new Client('key', Client::DEFAULT_BASE_URL, $transport))->payments->all(
            ListPaymentsData::make()
                ->withSearch('ada lovelace')
                ->withStatuses(PaymentStatus::PAID, PaymentStatus::OVERPAID)
                ->withNetwork('bsc')
                ->withCoin('usdt')
                ->onlyNeedingReview()
                ->withCursor('abc')
        );

        self::assertSame(
            'https://api.nocustpay.com/v1/payments?search=ada%20lovelace&status%5B%5D=paid&status%5B%5D=overpaid&network=bsc&coin=usdt&needs_review=true&cursor=abc',
            $transport->lastRequest()->url()
        );
        self::assertSame([], $page->data());
        self::assertNull($page->nextCursor());
        self::assertFalse($page->hasMore());
    }

    public function test_auto_paginate_follows_cursors_and_keeps_filters(): void
    {
        $transport = FakeTransport::respondingWith(200, $this->page([['id' => 'p1'], ['id' => 'p2']], 'c2'))
            ->then(200, $this->page([['id' => 'p3']], 'c3'))
            ->then(200, $this->page([['id' => 'p4']], null));

        $page = (new Client('key', Client::DEFAULT_BASE_URL, $transport))->payments->all(ListPaymentsData::make()->withCoin('usdt'));

        $ids = [];
        foreach ($page->autoPaginate() as $payment) {
            $ids[] = $payment->id();
        }

        self::assertSame(['p1', 'p2', 'p3', 'p4'], $ids);
        $urls = array_map(static function ($request): string {
            return $request->url();
        }, $transport->requests());
        self::assertSame([
            'https://api.nocustpay.com/v1/payments?coin=usdt',
            'https://api.nocustpay.com/v1/payments?cursor=c2&coin=usdt',
            'https://api.nocustpay.com/v1/payments?cursor=c3&coin=usdt',
        ], $urls);
    }

    public function test_auto_paginate_keys_do_not_repeat_across_pages(): void
    {
        $transport = FakeTransport::respondingWith(200, $this->page([['id' => 'p1']], 'c2'))
            ->then(200, $this->page([['id' => 'p2']], null));

        $payments = iterator_to_array((new Client('key', Client::DEFAULT_BASE_URL, $transport))->payments->all()->autoPaginate());

        self::assertCount(2, $payments);
    }

    public function test_retrieve_maps_every_details_field(): void
    {
        $fixture = (string) file_get_contents(__DIR__ . '/../Fixtures/payment-details.json');
        $transport = FakeTransport::respondingWith(200, $fixture);

        $payment = (new Client('key', Client::DEFAULT_BASE_URL, $transport))->payments->retrieve('01jd8k3m9x4q7r2s5t6v8w0yzb');

        self::assertSame('GET', $transport->lastRequest()->method());
        self::assertSame('https://api.nocustpay.com/v1/payments/01jd8k3m9x4q7r2s5t6v8w0yzb', $transport->lastRequest()->url());
        self::assertSame('01jd8k3m9x4q7r2s5t6v8w0yzb', $payment->id());
        self::assertTrue($payment->isPaid());
    }

    public function test_cancel_posts_ids_and_maps_the_result(): void
    {
        $transport = FakeTransport::respondingWithData(['cancelled' => 1, 'skipped' => 1]);

        $result = (new Client('key', Client::DEFAULT_BASE_URL, $transport))->payments->cancel(['p1', 'p2']);

        self::assertSame('POST', $transport->lastRequest()->method());
        self::assertSame('https://api.nocustpay.com/v1/payments/cancel', $transport->lastRequest()->url());
        self::assertSame(['ids' => ['p1', 'p2']], $transport->lastJson());
        self::assertSame(1, $result->affected());
        self::assertSame(1, $result->skipped());
    }

    public function test_bulk_actions_send_ids_as_a_json_list(): void
    {
        $transport = FakeTransport::respondingWithData(['cancelled' => 2, 'skipped' => 0]);

        (new Client('key', Client::DEFAULT_BASE_URL, $transport))->payments->cancel([3 => 'p1', 7 => 'p2']);

        self::assertSame('{"ids":["p1","p2"]}', $transport->lastRequest()->body());
    }

    public function test_review_posts_ids_with_mark_paid(): void
    {
        $transport = FakeTransport::respondingWithData(['reviewed' => 2, 'skipped' => 0]);

        $result = (new Client('key', Client::DEFAULT_BASE_URL, $transport))->payments->review(['p1', 'p2'], false);

        self::assertSame('https://api.nocustpay.com/v1/payments/review', $transport->lastRequest()->url());
        self::assertSame(['ids' => ['p1', 'p2'], 'mark_paid' => false], $transport->lastJson());
        self::assertSame(2, $result->affected());
        self::assertSame(0, $result->skipped());
    }

    public function test_delete_posts_ids(): void
    {
        $transport = FakeTransport::respondingWithData(['deleted' => 0, 'skipped' => 3]);

        $result = (new Client('key', Client::DEFAULT_BASE_URL, $transport))->payments->delete(['p1', 'p2', 'p3']);

        self::assertSame('POST', $transport->lastRequest()->method());
        self::assertSame('https://api.nocustpay.com/v1/payments/delete', $transport->lastRequest()->url());
        self::assertSame(['ids' => ['p1', 'p2', 'p3']], $transport->lastJson());
        self::assertSame(0, $result->affected());
        self::assertSame(3, $result->skipped());
    }

    /**
     * @param list<array<string, mixed>> $items
     */
    private function page(array $items, ?string $nextCursor): string
    {
        return (string) json_encode(['data' => $items, 'next_cursor' => $nextCursor]);
    }
}
