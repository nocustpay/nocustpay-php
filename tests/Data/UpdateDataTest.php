<?php

declare(strict_types=1);

namespace NoCustPay\Tests\Data;

use NoCustPay\Data\InvoiceItemData;
use NoCustPay\CheckoutFont;
use NoCustPay\CornerStyle;
use NoCustPay\Data\UpdateAppearanceData;
use NoCustPay\Data\UpdateBrandingData;
use NoCustPay\Data\UpdateCustomerData;
use NoCustPay\Data\UpdateInvoiceData;
use NoCustPay\Data\UpdateLowBalanceAlertData;
use NoCustPay\Data\UpdateWalletData;
use PHPUnit\Framework\TestCase;

final class UpdateDataTest extends TestCase
{
    public function test_empty_updates_send_nothing(): void
    {
        self::assertSame([], UpdateCustomerData::make()->toArray());
        self::assertSame([], UpdateInvoiceData::make()->toArray());
        self::assertSame([], UpdateWalletData::make()->toArray());
        self::assertSame([], UpdateBrandingData::make()->toArray());
        self::assertSame([], UpdateAppearanceData::make()->toArray());
        self::assertSame([], UpdateLowBalanceAlertData::make()->toArray());
    }

    public function test_customer_sends_only_set_fields_and_null_clears(): void
    {
        $base = UpdateCustomerData::make();
        $changed = $base->withName('Ada')->withEmail('ada@example.com')->withPhone(null)->withAddress(null);

        self::assertSame([], $base->toArray());
        self::assertSame(['name' => 'Ada', 'email' => 'ada@example.com', 'phone' => null, 'address' => null], $changed->toArray());
        self::assertSame(['phone' => '+1'], $base->withPhone('+1')->toArray());
    }

    public function test_invoice_sends_only_set_fields_and_null_clears(): void
    {
        $changed = UpdateInvoiceData::make()
            ->withCustomerId('cus_2')
            ->withCurrency('eur')
            ->withDueOn(null)
            ->withNotes(null);

        self::assertSame(['customer_id' => 'cus_2', 'currency' => 'EUR', 'due_on' => null, 'notes' => null], $changed->toArray());
    }

    public function test_invoice_items_replace_or_append(): void
    {
        $replaced = UpdateInvoiceData::make()->withItems(InvoiceItemData::make('A', 1, '1.00'), InvoiceItemData::make('B', 2, '2.00'));
        $appended = $replaced->addItem('C', 3, '3.00');
        $reset = $appended->withItems(InvoiceItemData::make('D', 4, '4.00'));

        self::assertCount(2, (array) $replaced->toArray()['items']);
        self::assertCount(3, (array) $appended->toArray()['items']);
        self::assertSame([['description' => 'D', 'quantity' => 4, 'unit_price' => '4.00']], $reset->toArray()['items']);
    }

    public function test_wallet_sends_only_set_settings(): void
    {
        $base = UpdateWalletData::make();
        $changed = $base->withFeePercent('1.00')->withFeeFixed('0.50')->withUnderpaymentTolerance('0.02')->withAssets('bsc:usdt')->inactive();

        self::assertSame([], $base->toArray());
        self::assertSame([
            'fee_percent' => '1.00',
            'fee_fixed' => '0.50',
            'underpayment_tolerance' => '0.02',
            'assets' => ['bsc:usdt'],
            'active' => false,
        ], $changed->toArray());
        self::assertSame(['active' => true], $base->active()->toArray());
        self::assertSame(['label' => null], $base->withLabel(null)->toArray());
    }

    public function test_branding_sends_only_set_fields_and_null_clears(): void
    {
        $base = UpdateBrandingData::make();
        $changed = $base->withName(null)
            ->withSupportEmail(null)
            ->withSupportUrl('https://acme.example/help')
            ->removeIcon()
            ->removeLogo()
            ->removeLogoDark()
            ->removeLogoLight();

        self::assertSame([], $base->toArray());
        self::assertSame([
            'name' => null,
            'support_email' => null,
            'support_url' => 'https://acme.example/help',
            'remove_icon' => true,
            'remove_logo' => true,
            'remove_logo_dark' => true,
            'remove_logo_light' => true,
        ], $changed->toArray());
    }

    public function test_appearance_sends_only_set_fields_and_null_resets(): void
    {
        $base = UpdateAppearanceData::make();
        $changed = $base->withColor('accent_color', '#0F766E')
            ->withColor('panel_color', null)
            ->withCornerStyle(CornerStyle::ROUND)
            ->withFont(CheckoutFont::DM_SANS)
            ->withGlow(false);

        self::assertSame([], $base->toArray());
        self::assertSame([
            'accent_color' => '#0F766E',
            'panel_color' => null,
            'corner_style' => 'round',
            'font' => 'dm-sans',
            'glow' => false,
        ], $changed->toArray());
        self::assertSame(['corner_style' => null, 'font' => null, 'glow' => null], $base->withCornerStyle(null)->withFont(null)->withGlow(null)->toArray());
    }

    public function test_low_balance_alert_sends_only_set_fields(): void
    {
        $base = UpdateLowBalanceAlertData::make();

        self::assertSame(['threshold' => '10.00'], $base->withThreshold('10.00')->toArray());
        self::assertSame(['enabled' => true], $base->enable()->toArray());
        self::assertSame(['enabled' => false], $base->disable()->toArray());
        self::assertSame([], $base->toArray());
    }
}
