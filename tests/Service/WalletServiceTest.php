<?php

declare(strict_types=1);

namespace NoCustPay\Tests\Service;

use NoCustPay\ChainFamily;
use NoCustPay\Client;
use NoCustPay\Data\CreateWalletData;
use NoCustPay\Data\UpdateWalletData;
use NoCustPay\Tests\FakeTransport;
use PHPUnit\Framework\TestCase;

final class WalletServiceTest extends TestCase
{
    private const WALLET_URL = 'https://api.nocustpay.com/v1/wallets/wal_1';

    public function test_all_returns_a_plain_list(): void
    {
        $transport = FakeTransport::respondingWithData([$this->wallet(), $this->wallet()]);

        $wallets = (new Client('key', Client::DEFAULT_BASE_URL, $transport))->wallets->all();

        self::assertSame('GET', $transport->lastRequest()->method());
        self::assertSame('https://api.nocustpay.com/v1/wallets', $transport->lastRequest()->url());
        self::assertCount(2, $wallets);
        $wallet = $wallets[0];
        self::assertSame('wal_1', $wallet->id());
        self::assertSame('evm', $wallet->family());
        self::assertSame('EVM', $wallet->familyLabel());
        self::assertSame('0x476e5f2e01ece4e4e43b864c81b96c3b6230f91a', $wallet->address());
        self::assertSame('Main', $wallet->label());
        self::assertSame('1.50', $wallet->feePercent());
        self::assertSame('0.00', $wallet->feeFixed());
        self::assertSame('0.01', $wallet->underpaymentTolerance());
        self::assertTrue($wallet->active());
        self::assertFalse($wallet->removable());
        self::assertSame(['bsc:usdt', 'polygon:usdt'], $wallet->assets());
    }

    public function test_create_posts_the_wallet_with_dashboard_defaults(): void
    {
        $transport = FakeTransport::respondingWithData($this->wallet(), 201);

        (new Client('key', Client::DEFAULT_BASE_URL, $transport))->wallets->create(
            CreateWalletData::make(ChainFamily::EVM, '0x476e5f2e01ece4e4e43b864c81b96c3b6230f91a', 'bsc:usdt')
        );

        self::assertSame('POST', $transport->lastRequest()->method());
        self::assertSame('https://api.nocustpay.com/v1/wallets', $transport->lastRequest()->url());
        self::assertSame([
            'family' => 'evm',
            'address' => '0x476e5f2e01ece4e4e43b864c81b96c3b6230f91a',
            'active' => true,
            'fee_percent' => '0',
            'fee_fixed' => '0',
            'underpayment_tolerance' => '0.01',
            'assets' => ['bsc:usdt'],
        ], $transport->lastJson());
    }

    public function test_create_sends_the_chosen_settings(): void
    {
        $transport = FakeTransport::respondingWithData($this->wallet(), 201);

        (new Client('key', Client::DEFAULT_BASE_URL, $transport))->wallets->create(
            CreateWalletData::make(ChainFamily::TRON, 'TXYZ', 'tron:usdt')
                ->withLabel('Tron')
                ->withFeePercent('1.50')
                ->withFeeFixed('0.25')
                ->withUnderpaymentTolerance('0.05')
                ->inactive()
        );

        self::assertSame([
            'family' => 'tron',
            'address' => 'TXYZ',
            'active' => false,
            'fee_percent' => '1.50',
            'fee_fixed' => '0.25',
            'underpayment_tolerance' => '0.05',
            'assets' => ['tron:usdt'],
            'label' => 'Tron',
        ], $transport->lastJson());
    }

    public function test_update_patches_only_set_fields(): void
    {
        $transport = FakeTransport::respondingWithData($this->wallet());

        $wallet = (new Client('key', Client::DEFAULT_BASE_URL, $transport))->wallets->update(
            'wal_1',
            UpdateWalletData::make()->withLabel(null)->withAssets('bsc:usdt', 'polygon:usdt')->active()
        );

        self::assertSame('PATCH', $transport->lastRequest()->method());
        self::assertSame(self::WALLET_URL, $transport->lastRequest()->url());
        self::assertSame(['label' => null, 'assets' => ['bsc:usdt', 'polygon:usdt'], 'active' => true], $transport->lastJson());
        self::assertSame('wal_1', $wallet->id());
    }

    public function test_delete_sends_delete(): void
    {
        $transport = FakeTransport::respondingWith(204, '');

        (new Client('key', Client::DEFAULT_BASE_URL, $transport))->wallets->delete('wal_1');

        self::assertSame('DELETE', $transport->lastRequest()->method());
        self::assertSame(self::WALLET_URL, $transport->lastRequest()->url());
    }

    /**
     * @return array<string, mixed>
     */
    private function wallet(): array
    {
        return [
            'id' => 'wal_1',
            'family' => 'evm',
            'family_label' => 'EVM',
            'address' => '0x476e5f2e01ece4e4e43b864c81b96c3b6230f91a',
            'label' => 'Main',
            'fee_percent' => '1.50',
            'fee_fixed' => '0.00',
            'underpayment_tolerance' => '0.01',
            'active' => true,
            'removable' => false,
            'assets' => ['bsc:usdt', 'polygon:usdt'],
        ];
    }
}
