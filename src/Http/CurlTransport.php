<?php

declare(strict_types=1);

namespace NoCustPay\Http;

use NoCustPay\Exception\NetworkError;

final class CurlTransport implements Transport
{
    /** @var int */
    private $timeoutSeconds;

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

        $options = [
            CURLOPT_CUSTOMREQUEST => $request->method(),
            CURLOPT_HTTPHEADER => $this->headerLinesOf($request),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeoutSeconds,
            CURLOPT_CONNECTTIMEOUT => $this->timeoutSeconds,
        ];
        if ($request->body() !== null) {
            $options[CURLOPT_POSTFIELDS] = $request->body();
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

        return new Response($status, $body);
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
