<?php

declare(strict_types=1);

$status = (int) ltrim((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');

$files = [];
foreach ($_FILES as $name => $file) {
    $files[$name] = [
        'name' => $file['name'],
        'type' => $file['type'],
        'contents' => file_get_contents($file['tmp_name']),
    ];
}

http_response_code($status);
header('Content-Type: application/json');
header('Retry-After: 7');
echo json_encode([
    'method' => $_SERVER['REQUEST_METHOD'],
    'authorization' => $_SERVER['HTTP_AUTHORIZATION'] ?? null,
    'content_type' => $_SERVER['CONTENT_TYPE'] ?? null,
    'content_length' => $_SERVER['CONTENT_LENGTH'] ?? null,
    'body' => $files === [] ? file_get_contents('php://input') : null,
    'files' => $files,
]);
