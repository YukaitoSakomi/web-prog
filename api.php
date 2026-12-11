<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/data/info.php';

if (!isset($books) || !is_array($books)) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'Источник данных недоступен.',
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

$items = [];
foreach ($books as $book) {
    if (!is_array($book)) {
        continue;
    }

    $items[] = [
        'id' => (int) ($book['id'] ?? 0),
        'title' => (string) ($book['title'] ?? ''),
        'content' => (string) ($book['content'] ?? ''),
        'created_at' => (string) ($book['created_at'] ?? ''),
        'pages' => (int) ($book['pages'] ?? 0),
    ];
}

echo json_encode([
    'ok' => true,
    'count' => count($items),
    'books' => $items,
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);