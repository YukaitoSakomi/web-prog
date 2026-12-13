<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config.php';

function sendJson(int $statusCode, array $payload): void
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

function parsePositiveId($raw): ?int
{
    if (!is_scalar($raw) || is_bool($raw)) {
        return null;
    }

    $trimmed = trim((string) $raw);
    if ($trimmed === '') {
        return null;
    }

    $filtered = filter_var($trimmed, FILTER_VALIDATE_INT);
    if ($filtered === false || $filtered < 1) {
        return null;
    }

    return (int) $filtered;
}

function readRequestPayload(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') !== false) {
        $rawBody = file_get_contents('php://input');
        if ($rawBody === false || trim($rawBody) === '') {
            return [];
        }

        $decoded = json_decode($rawBody, true);
        if (!is_array($decoded)) {
            sendJson(400, [
                'ok' => false,
                'error' => 'Некорректный JSON в теле запроса.',
            ]);
        }

        return $decoded;
    }

    return $_POST;
}

if (!isset($pdo) || !($pdo instanceof PDO)) {
    sendJson(500, [
        'ok' => false,
        'error' => 'Подключение к базе данных недоступно.',
    ]);
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if ($method === 'GET') {
        $stmt = $pdo->query('SELECT `id`, `title`, `content`, `created_at`, `pages` FROM `books` ORDER BY `id` DESC');
        $rows = $stmt->fetchAll();

        $books = [];
        foreach ($rows as $row) {
            $books[] = [
                'id' => (int) $row['id'],
                'title' => (string) $row['title'],
                'content' => (string) $row['content'],
                'created_at' => (string) $row['created_at'],
                'pages' => (int) $row['pages'],
            ];
        }

        sendJson(200, [
            'ok' => true,
            'count' => count($books),
            'books' => $books,
        ]);
    }

    if ($method === 'POST') {
        $data = readRequestPayload();

        $rawTitle = $data['title'] ?? '';
        $rawContent = $data['content'] ?? '';
        $rawPages = $data['pages'] ?? null;

        $errors = [];

        if (!is_string($rawTitle)) {
            $errors[] = 'Поле «Название» должно быть строкой.';
            $title = '';
        } else {
            $title = trim($rawTitle);
            $titleLen = mb_strlen($title, 'UTF-8');
            if ($titleLen < 3 || $titleLen > 120) {
                $errors[] = 'Название должно содержать от 3 до 120 символов.';
            }
        }

        if (!is_string($rawContent)) {
            $errors[] = 'Поле «Описание» должно быть строкой.';
            $content = '';
        } else {
            $content = trim($rawContent);
            $contentLen = mb_strlen($content, 'UTF-8');
            if ($contentLen < 20 || $contentLen > 3000) {
                $errors[] = 'Описание должно содержать от 20 до 3000 символов.';
            }
        }

        $pagesInt = null;
        if (!is_scalar($rawPages) || is_bool($rawPages)) {
            $errors[] = 'Количество страниц должно быть целым числом от 10 до 2000.';
        } else {
            $pagesTrimmed = trim((string) $rawPages);
            $filteredPages = filter_var($pagesTrimmed, FILTER_VALIDATE_INT);
            if ($filteredPages === false || $filteredPages < 10 || $filteredPages > 2000) {
                $errors[] = 'Количество страниц должно быть целым числом от 10 до 2000.';
            } else {
                $pagesInt = (int) $filteredPages;
            }
        }

        if (!empty($errors)) {
            sendJson(400, [
                'ok' => false,
                'error' => implode(' ', $errors),
                'errors' => $errors,
            ]);
        }

        $createdAt = date('Y-m-d');
        $insertStmt = $pdo->prepare(
            'INSERT INTO `books` (`title`, `content`, `created_at`, `pages`) VALUES (:title, :content, :created_at, :pages)'
        );
        $insertStmt->execute([
            ':title' => $title,
            ':content' => $content,
            ':created_at' => $createdAt,
            ':pages' => $pagesInt,
        ]);

        $newId = (int) $pdo->lastInsertId();

        sendJson(201, [
            'ok' => true,
            'book' => [
                'id' => $newId,
                'title' => $title,
                'content' => $content,
                'created_at' => $createdAt,
                'pages' => $pagesInt,
            ],
        ]);
    }

    if ($method === 'DELETE') {
        $deleteId = parsePositiveId($_GET['id'] ?? null);

        if ($deleteId === null) {
            $rawBody = file_get_contents('php://input');
            if ($rawBody !== false && trim($rawBody) !== '') {
                $decoded = json_decode($rawBody, true);
                if (is_array($decoded) && array_key_exists('id', $decoded)) {
                    $deleteId = parsePositiveId($decoded['id']);
                } else {
                    parse_str($rawBody, $parsedForm);
                    if (is_array($parsedForm) && array_key_exists('id', $parsedForm)) {
                        $deleteId = parsePositiveId($parsedForm['id']);
                    }
                }
            }
        }

        if ($deleteId === null) {
            sendJson(400, [
                'ok' => false,
                'error' => 'Некорректный или отсутствующий id для удаления.',
            ]);
        }

        $delStmt = $pdo->prepare('DELETE FROM `books` WHERE `id` = :id');
        $delStmt->execute([':id' => $deleteId]);

        if ($delStmt->rowCount() === 0) {
            sendJson(404, [
                'ok' => false,
                'error' => 'Запись с указанным id не найдена.',
            ]);
        }

        sendJson(200, [
            'ok' => true,
            'deleted_id' => $deleteId,
        ]);
    }

    sendJson(405, [
        'ok' => false,
        'error' => 'Метод запроса не поддерживается.',
    ]);
} catch (Throwable $e) {
    sendJson(500, [
        'ok' => false,
        'error' => 'Ошибка сервера при работе с базой данных.',
    ]);
}