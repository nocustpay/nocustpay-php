<?php

declare(strict_types=1);

namespace NoCustPay\Tests;

use NoCustPay\Http\Request;
use NoCustPay\Http\Response;
use NoCustPay\Http\Transport;

final class FakeTransport implements Transport
{
    /** @var list<Response> */
    private $queue = [];

    /** @var list<Request> */
    private $requests = [];

    public static function respondingWith(int $status, string $body): self
    {
        $transport = new self();
        $transport->queue[] = new Response($status, $body);

        return $transport;
    }

    public function send(Request $request): Response
    {
        $this->requests[] = $request;

        return array_shift($this->queue) ?? new Response(500, '');
    }

    public function lastRequest(): Request
    {
        return $this->requests[count($this->requests) - 1];
    }
}
