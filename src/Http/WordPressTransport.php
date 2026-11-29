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
        $headers = $request->headers();
        $body = $request->body();
        if ($request->files() !== []) {
            $boundary = 'nocustpay-' . bin2hex(random_bytes(16));
            $headers['Content-Type'] = 'multipart/form-data; boundary=' . $boundary;
            $body = $this->multipartBodyOf($request->files(), $boundary);
        }

        $arguments = [
            'method' => $request->method(),
            'headers' => $headers,
            'timeout' => $this->timeoutSeconds,
        ];
        if ($body !== null) {
            $arguments['body'] = $body;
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
     * @param list<FilePart> $files
     */
    private function multipartBodyOf(array $files, string $boundary): string
    {
        $body = '';
        foreach ($files as $file) {
            $contents = @file_get_contents($file->path());
            if ($contents === false) {
                throw new NetworkError(sprintf('Could not read the file "%s".', $file->path()));
            }

            $body .= '--' . $boundary . "\r\n"
                . 'Content-Disposition: form-data; name="' . $file->name() . '"; filename="' . addcslashes($file->fileName(), '"\\') . "\"\r\n"
                . 'Content-Type: ' . $file->mimeType() . "\r\n\r\n"
                . $contents . "\r\n";
        }

        return $body . '--' . $boundary . "--\r\n";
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
