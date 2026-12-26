<?php

declare(strict_types=1);

$status = (int) ltrim((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');

http_response_code($status);
header('Content-Type: application/json');
header('Retry-After: 7');
echo json_encode([
    'method' => $_SERVER['REQUEST_METHOD'],
    'authorization' => $_SERVER['HTTP_AUTHORIZATION'] ?? null,
    'content_length' => $_SERVER['CONTENT_LENGTH'] ?? null,
    'body' => file_get_contents('php://input'),
]);
