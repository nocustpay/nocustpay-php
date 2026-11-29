<?php

declare(strict_types=1);

namespace NoCustPay\Service;

use NoCustPay\CheckoutSession;
use NoCustPay\Data\CreateCheckoutSessionData;
use NoCustPay\Http\Requester;

final class CheckoutSessionService
{
    private Requester $requester;

    public function __construct(Requester $requester)
    {
        $this->requester = $requester;
    }

    public function create(CreateCheckoutSessionData $session): CheckoutSession
    {
        return CheckoutSession::fromArray($this->requester->post('/checkout/sessions', $session->toArray()));
    }

    public function retrieve(string $id): CheckoutSession
    {
        return CheckoutSession::fromArray($this->requester->get('/checkout/sessions/' . rawurlencode($id)));
    }

    public function expire(string $id): CheckoutSession
    {
        return CheckoutSession::fromArray($this->requester->post('/checkout/sessions/' . rawurlencode($id) . '/expire'));
    }
}
