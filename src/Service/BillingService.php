<?php

declare(strict_types=1);

namespace NoCustPay\Service;

use NoCustPay\BillingBalance;
use NoCustPay\Data\UpdateLowBalanceAlertData;
use NoCustPay\Http\Attributes;
use NoCustPay\Http\Requester;
use NoCustPay\LowBalanceAlert;
use NoCustPay\Page;
use NoCustPay\Transaction;

final class BillingService
{
    private Requester $requester;

    public function __construct(Requester $requester)
    {
        $this->requester = $requester;
    }

    public function balance(): BillingBalance
    {
        return BillingBalance::fromArray($this->requester->get('/billing/balance'));
    }

    /**
     * @return Page<Transaction>
     */
    public function transactions(?string $activity = null, ?string $cursor = null): Page
    {
        return $this->requester->page('/billing/transactions', ['activity' => $activity, 'cursor' => $cursor], [Transaction::class, 'fromArray']);
    }

    public function updateAlert(UpdateLowBalanceAlertData $changes): LowBalanceAlert
    {
        return LowBalanceAlert::fromArray($this->requester->patch('/billing/alert', $changes->toArray()));
    }

    public function topUp(string $amount): string
    {
        return Attributes::of($this->requester->post('/billing/top-ups', ['amount' => $amount]))->string('checkout_url');
    }
}
