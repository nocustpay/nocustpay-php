<?php

declare(strict_types=1);

namespace NoCustPay\Http;

final class Request
{
    private string $method;

    private string $url;

    /** @var array<string, string> */
    private array $headers;

    private ?string $body;

    /** @var list<FilePart> */
    private array $files;

    /**
     * @param array<string, string> $headers
     * @param list<FilePart> $files
     */
    public function __construct(string $method, string $url, array $headers, ?string $body, array $files = [])
    {
        $this->method = $method;
        $this->url = $url;
        $this->headers = $headers;
        $this->body = $body;
        $this->files = $files;
    }

    public function method(): string
    {
        return $this->method;
    }

    public function url(): string
    {
        return $this->url;
    }

    /**
     * @return array<string, string>
     */
    public function headers(): array
    {
        return $this->headers;
    }

    public function body(): ?string
    {
        return $this->body;
    }

    /**
     * @return list<FilePart>
     */
    public function files(): array
    {
        return $this->files;
    }
}
