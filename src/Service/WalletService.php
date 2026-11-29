<?php

declare(strict_types=1);

namespace NoCustPay\Service;

use NoCustPay\Data\CreateWalletData;
use NoCustPay\Data\UpdateWalletData;
use NoCustPay\Http\Attributes;
use NoCustPay\Http\Requester;
use NoCustPay\Wallet;

final class WalletService
{
    private Requester $requester;

    public function __construct(Requester $requester)
    {
        $this->requester = $requester;
    }

    /**
     * @return list<Wallet>
     */
    public function all(): array
    {
        return array_map([Wallet::class, 'fromArray'], Attributes::arraysIn($this->requester->get('/wallets')));
    }

    public function create(CreateWalletData $wallet): Wallet
    {
        return Wallet::fromArray($this->requester->post('/wallets', $wallet->toArray()));
    }

    public function update(string $id, UpdateWalletData $changes): Wallet
    {
        return Wallet::fromArray($this->requester->patch($this->pathOf($id), $changes->toArray()));
    }

    public function delete(string $id): void
    {
        $this->requester->delete($this->pathOf($id));
    }

    private function pathOf(string $id): string
    {
        return '/wallets/' . rawurlencode($id);
    }
}
