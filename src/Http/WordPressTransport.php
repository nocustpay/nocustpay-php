<?php

declare(strict_types=1);

namespace NoCustPay\Http;

use NoCustPay\Exception\NetworkError;

final class WordPressTransport implements Transport
{
    private int $timeoutSeconds;

    public function __construct(int $timeoutSeconds = 15)
    {
        $this->timeoutSeconds = $timeoutSeconds;
    }

    public function send(Request $request): Response
    {
        $arguments = [
            'method' => $request->method(),
            'headers' => $request->headers(),
            'timeout' => $this->timeoutSeconds,
        ];
        if ($request->body() !== null) {
            $arguments['body'] = $request->body();
        }

        $result = wp_remote_request($request->url(), $arguments);

        if (is_wp_error($result)) {
            throw new NetworkError($result->get_error_message());
        }

        return new Response(
            (int) wp_remote_retrieve_response_code($result),
            wp_remote_retrieve_body($result),
            $this->headersOf($result)
        );
    }

    /**
     * @param array<mixed> $result
     * @return array<string, string>
     */
    private function headersOf(array $result): array
    {
        $headers = [];
        foreach (wp_remote_retrieve_headers($result) as $name => $value) {
            $headers[(string) $name] = implode(', ', array_filter(is_array($value) ? $value : [$value], 'is_string'));
        }

        return $headers;
    }
}
