<?php

declare(strict_types=1);

namespace NoCustPay\Tests\Data;

use InvalidArgumentException;
use NoCustPay\Data\CreateCheckoutSessionData;
use NoCustPay\Data\CreateCustomerData;
use NoCustPay\Data\CreateInvoiceData;
use NoCustPay\Data\CreateWalletData;
use NoCustPay\Data\InvoiceItemData;
use PHPUnit\Framework\TestCase;

final class CreateDataTest extends TestCase
{
    public function test_checkout_session_holds_the_required_fields_only_until_options_are_set(): void
    {
        $data = CreateCheckoutSessionData::make('A', 'a@x.io', '1000.00', 'jpy');

        self::assertSame(['name' => 'A', 'email' => 'a@x.io', 'amount' => '1000', 'currency' => 'JPY'], $data->toArray());
    }

    public function test_checkout_session_formats_numeric_amounts(): void
    {
        self::assertSame('25.00', CreateCheckoutSessionData::make('A', 'a@x.io', 25, 'USD')->toArray()['amount']);
        self::assertSame('20.00', CreateCheckoutSessionData::make('A', 'a@x.io', 19.995, 'USD')->toArray()['amount']);
    }

    public function test_checkout_session_rejects_an_unsupported_currency(): void
    {
        $this->expectException(InvalidArgumentException::class);

        CreateCheckoutSessionData::make('A', 'a@x.io', '1', 'XYZ');
    }

    public function test_checkout_session_withers_return_new_instances(): void
    {
        $base = CreateCheckoutSessionData::make('A', 'a@x.io', '1', 'USD');
        $full = $base->withDescription('Order #1')
            ->withExternalId('order-1')
            ->withSuccessUrl('https://s.test/ok?id={CHECKOUT_SESSION_ID}')
            ->withCancelUrl('https://s.test/no')
            ->withWebhookUrl('https://s.test/hook')
            ->withMetadata(['platform' => 'whmcs', 'invoice_id' => 7]);

        self::assertNotSame($base, $full);
        self::assertCount(4, $base->toArray());
        self::assertSame([
            'name' => 'A',
            'email' => 'a@x.io',
            'amount' => '1.00',
            'currency' => 'USD',
            'description' => 'Order #1',
            'external_id' => 'order-1',
            'success_url' => 'https://s.test/ok?id={CHECKOUT_SESSION_ID}',
            'cancel_url' => 'https://s.test/no',
            'webhook_url' => 'https://s.test/hook',
            'metadata' => ['platform' => 'whmcs', 'invoice_id' => 7],
        ], $full->toArray());
    }

    public function test_checkout_session_description_is_cut_to_255_characters_without_splitting_multibyte(): void
    {
        $description = CreateCheckoutSessionData::make('A', 'a@x.io', '1', 'USD')->withDescription(str_repeat('ক', 300))->toArray()['description'];

        self::assertIsString($description);
        self::assertSame(255, mb_strlen($description, 'UTF-8'));
        self::assertTrue(mb_check_encoding($description, 'UTF-8'));
    }

    public function test_invoice_requires_customer_currency_and_items(): void
    {
        $base = CreateInvoiceData::make('cus_1', 'eur');
        $withItem = $base->addItem('Hosting', 1, '24.00');

        self::assertSame(['customer_id' => 'cus_1', 'currency' => 'EUR', 'items' => []], $base->toArray());
        self::assertSame([['description' => 'Hosting', 'quantity' => 1, 'unit_price' => '24.00']], $withItem->toArray()['items']);
    }

    public function test_invoice_add_item_appends_without_touching_the_original(): void
    {
        $one = CreateInvoiceData::make('cus_1', 'USD')->addItem('A', 1, '1.00');
        $two = $one->addItem('B', 2, '2.00');

        self::assertCount(1, (array) $one->toArray()['items']);
        self::assertCount(2, (array) $two->toArray()['items']);
    }

    public function test_invoice_item_holds_its_three_fields(): void
    {
        self::assertSame(['description' => 'A', 'quantity' => 3, 'unit_price' => '9.99'], InvoiceItemData::make('A', 3, '9.99')->toArray());
    }

    public function test_customer_holds_name_and_email_then_options(): void
    {
        $base = CreateCustomerData::make('Ada', 'ada@example.com');
        $full = $base->withPhone('+1')->withAddress('Street 1');

        self::assertSame(['name' => 'Ada', 'email' => 'ada@example.com'], $base->toArray());
        self::assertSame(['name' => 'Ada', 'email' => 'ada@example.com', 'phone' => '+1', 'address' => 'Street 1'], $full->toArray());
    }

    public function test_wallet_holds_family_address_assets_and_defaults(): void
    {
        $base = CreateWalletData::make('bitcoin', 'bc1q', 'bitcoin:btc');
        $inactive = $base->inactive()->withLabel('Cold');

        self::assertSame([
            'family' => 'bitcoin',
            'address' => 'bc1q',
            'active' => true,
            'fee_percent' => '0',
            'fee_fixed' => '0',
            'underpayment_tolerance' => '0.01',
            'assets' => ['bitcoin:btc'],
        ], $base->toArray());
        self::assertFalse($inactive->toArray()['active']);
        self::assertSame('Cold', $inactive->toArray()['label']);
        self::assertArrayNotHasKey('label', $base->toArray());
    }
}
