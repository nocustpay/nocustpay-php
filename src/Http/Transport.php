<?php

declare(strict_types=1);

namespace NoCustPay\Http;

interface Transport
{
    /**
     * @throws \NoCustPay\Exception\NetworkError
     */
    public function send(Request $request): Response;
}
