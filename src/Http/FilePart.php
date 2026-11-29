<?php

declare(strict_types=1);

namespace NoCustPay\Http;

final class FilePart
{
    private const MIME_TYPES = [
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
    ];

    private string $name;

    private string $path;

    public function __construct(string $name, string $path)
    {
        $this->name = $name;
        $this->path = $path;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function fileName(): string
    {
        return basename($this->path);
    }

    public function mimeType(): string
    {
        return self::MIME_TYPES[strtolower(pathinfo($this->path, PATHINFO_EXTENSION))] ?? 'application/octet-stream';
    }
}
