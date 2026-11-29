<?php

declare(strict_types=1);

namespace NoCustPay\Tests\Service;

use NoCustPay\Client;
use NoCustPay\Data\CreateCustomerData;
use NoCustPay\Data\UpdateCustomerData;
use NoCustPay\Tests\FakeTransport;
use PHPUnit\Framework\TestCase;

final class CustomerServiceTest extends TestCase
{
    private const CUSTOMER_URL = 'https://api.nocustpay.com/v1/customers/cus_1';

    public function test_all_sends_search_and_cursor(): void
    {
        $body = (string) json_encode(['data' => [$this->customer()], 'next_cursor' => 'c2']);
        $transport = FakeTransport::respondingWith(200, $body);

        $page = (new Client('key', Client::DEFAULT_BASE_URL, $transport))->customers->all('Ada', 'c1');

        self::assertSame('GET', $transport->lastRequest()->method());
        self::assertSame('https://api.nocustpay.com/v1/customers?search=Ada&cursor=c1', $transport->lastRequest()->url());
        self::assertSame('Ada Lovelace', $page->data()[0]->name());
        self::assertSame('c2', $page->nextCursor());
    }

    public function test_all_without_arguments_has_no_query_string(): void
    {
        $transport = FakeTransport::respondingWith(200, '{"data":[],"next_cursor":null}');

        (new Client('key', Client::DEFAULT_BASE_URL, $transport))->customers->all();

        self::assertSame('https://api.nocustpay.com/v1/customers', $transport->lastRequest()->url());
    }

    public function test_create_posts_the_customer(): void
    {
        $transport = FakeTransport::respondingWithData($this->customer(), 201);

        $customer = (new Client('key', Client::DEFAULT_BASE_URL, $transport))->customers->create(
            CreateCustomerData::make('Ada Lovelace', 'ada@example.com')
                ->withPhone('+44 20 7946 0958')
                ->withAddress('12 St James Square')
        );

        self::assertSame('POST', $transport->lastRequest()->method());
        self::assertSame('https://api.nocustpay.com/v1/customers', $transport->lastRequest()->url());
        self::assertSame([
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'phone' => '+44 20 7946 0958',
            'address' => '12 St James Square',
        ], $transport->lastJson());
        self::assertSame('cus_1', $customer->id());
        self::assertSame('ada@example.com', $customer->email());
        self::assertSame('+44 20 7946 0958', $customer->phone());
        self::assertSame('12 St James Square', $customer->address());
        self::assertSame(3, $customer->invoicesCount());
        self::assertSame('2026-09-12T08:30:00+00:00', $customer->createdAt());
    }

    public function test_retrieve_gets_the_customer(): void
    {
        $transport = FakeTransport::respondingWithData($this->customer());

        (new Client('key', Client::DEFAULT_BASE_URL, $transport))->customers->retrieve('cus_1');

        self::assertSame('GET', $transport->lastRequest()->method());
        self::assertSame(self::CUSTOMER_URL, $transport->lastRequest()->url());
    }

    public function test_update_patches_only_set_fields_and_sends_null_to_clear(): void
    {
        $transport = FakeTransport::respondingWithData(['phone' => null] + $this->customer());

        $customer = (new Client('key', Client::DEFAULT_BASE_URL, $transport))->customers->update(
            'cus_1',
            UpdateCustomerData::make()->withEmail('billing@lovelace.example')->withPhone(null)
        );

        self::assertSame('PATCH', $transport->lastRequest()->method());
        self::assertSame(self::CUSTOMER_URL, $transport->lastRequest()->url());
        self::assertSame('{"email":"billing@lovelace.example","phone":null}', $transport->lastRequest()->body());
        self::assertNull($customer->phone());
    }

    public function test_delete_sends_delete(): void
    {
        $transport = FakeTransport::respondingWith(204, '');

        (new Client('key', Client::DEFAULT_BASE_URL, $transport))->customers->delete('cus_1');

        self::assertSame('DELETE', $transport->lastRequest()->method());
        self::assertSame(self::CUSTOMER_URL, $transport->lastRequest()->url());
    }

    /**
     * @return array<string, mixed>
     */
    private function customer(): array
    {
        return [
            'id' => 'cus_1',
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'phone' => '+44 20 7946 0958',
            'address' => '12 St James Square',
            'invoices_count' => 3,
            'created_at' => '2026-09-12T08:30:00+00:00',
        ];
    }
}
