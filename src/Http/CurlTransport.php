<?php

declare(strict_types=1);

namespace NoCustPay\Http;

use CURLFile;
use NoCustPay\Exception\NetworkError;

final class CurlTransport implements Transport
{
    private int $timeoutSeconds;

    public function __construct(int $timeoutSeconds = 15)
    {
        $this->timeoutSeconds = $timeoutSeconds;
    }

    public function send(Request $request): Response
    {
        $handle = curl_init($request->url());
        if ($handle === false) {
            throw new NetworkError('Could not initialise the HTTP connection.');
        }

        $headers = [];
        $options = [
            CURLOPT_CUSTOMREQUEST => $request->method(),
            CURLOPT_HTTPHEADER => $this->headerLinesOf($request),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeoutSeconds,
            CURLOPT_CONNECTTIMEOUT => $this->timeoutSeconds,
            CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$headers): int {
                $headers = self::headersWith($headers, $line);

                return strlen($line);
            },
        ];
        $payload = $this->payloadOf($request);
        if ($payload !== null) {
            $options[CURLOPT_POSTFIELDS] = $payload;
        }
        foreach ($options as $option => $value) {
            curl_setopt($handle, $option, $value);
        }

        $body = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $error = curl_error($handle);
        if (PHP_VERSION_ID < 80000) {
            curl_close($handle);
        }

        if (!is_string($body)) {
            throw new NetworkError($error !== '' ? $error : 'The HTTP request failed.');
        }

        return new Response($status, $body, $headers);
    }

    /**
     * @return array<string, CURLFile>|string|null
     */
    private function payloadOf(Request $request)
    {
        if ($request->files() !== []) {
            $files = [];
            foreach ($request->files() as $file) {
                $files[$file->name()] = new CURLFile($file->path(), $file->mimeType(), $file->fileName());
            }

            return $files;
        }

        if ($request->body() !== null) {
            return $request->body();
        }

        return $request->method() === 'POST' ? '' : null;
    }

    /**
     * @param array<string, string> $headers
     * @return array<string, string>
     */
    private static function headersWith(array $headers, string $line): array
    {
        if (strncmp($line, 'HTTP/', 5) === 0) {
            return [];
        }

        $parts = explode(':', $line, 2);
        if (count($parts) !== 2) {
            return $headers;
        }

        $headers[strtolower(trim($parts[0]))] = trim($parts[1]);

        return $headers;
    }

    /**
     * @return list<string>
     */
    private function headerLinesOf(Request $request): array
    {
        $lines = [];
        foreach ($request->headers() as $name => $value) {
            $lines[] = $name . ': ' . $value;
        }

        return $lines;
    }
}
