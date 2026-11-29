<?php

declare(strict_types=1);

namespace NoCustPay\Tests;

use NoCustPay\Http\Request;
use NoCustPay\Http\Response;
use NoCustPay\Http\Transport;

final class FakeTransport implements Transport
{
    /** @var list<Response> */
    private array $queue = [];

    /** @var list<Request> */
    private array $requests = [];

    /**
     * @param array<string, string> $headers
     */
    public static function respondingWith(int $status, string $body, array $headers = []): self
    {
        return (new self())->then($status, $body, $headers);
    }

    /**
     * @param array<mixed> $data
     */
    public static function respondingWithData(array $data, int $status = 200): self
    {
        return self::respondingWith($status, (string) json_encode(['data' => $data]));
    }

    /**
     * @param array<string, string> $headers
     */
    public function then(int $status, string $body, array $headers = []): self
    {
        $this->queue[] = new Response($status, $body, $headers);

        return $this;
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

    /**
     * @return list<Request>
     */
    public function requests(): array
    {
        return $this->requests;
    }

    /**
     * @return array<mixed>
     */
    public function lastJson(): array
    {
        $body = json_decode((string) $this->lastRequest()->body(), true);

        return is_array($body) ? $body : [];
    }
}
