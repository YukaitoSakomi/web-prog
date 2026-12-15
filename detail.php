<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/stats.php';

if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

$rawId = $_GET['id'] ?? null;

if (
    !is_scalar($rawId)
    || is_bool($rawId)
    || filter_var($rawId, FILTER_VALIDATE_INT) === false
    || (int) $rawId < 1
) {
    http_response_code(400);
    $errorTitle = 'Некорректный запрос (400)';
    $errorMessage = 'Параметр id должен быть положительным целым числом.';
} else {
    $id = (int) $rawId;

    $stmt = $pdo->prepare('SELECT id, title, content, created_at, pages FROM books WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $book = $stmt->fetch();

    if ($book === false) {
        http_response_code(404);
        $errorTitle = 'Запись не найдена (404)';
        $errorMessage = 'Запись с указанным идентификатором не существует.';
    }
}

$pageTitle = isset($book) && is_array($book)
    ? (string) $book['title']
    : ($errorTitle ?? 'Ошибка');
?>
<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> — <?= htmlspecialchars($siteTitle, ENT_QUOTES, 'UTF-8') ?></title>
        <link rel="stylesheet" href="styles.css" />
    </head>
    <body>
        <a class="skip" href="#main">К содержимому</a>
        <?php include __DIR__ . '/includes/header.php'; ?>
        <main class="guide" id="main">
            <p><a href="catalog.php">Вернуться в каталог</a></p>

            <?php if (isset($errorTitle, $errorMessage)): ?>
                <section class="card">
                    <h1><?= htmlspecialchars($errorTitle, ENT_QUOTES, 'UTF-8') ?></h1>
                    <p><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
                </section>
            <?php else: ?>
                <article class="prose">
                    <h1><?= htmlspecialchars((string) $book['title'], ENT_QUOTES, 'UTF-8') ?></h1>
                    <p class="meta">
                        <time datetime="<?= htmlspecialchars((string) $book['created_at'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars((string) $book['created_at'], ENT_QUOTES, 'UTF-8') ?>
                        </time>
                        · <?= (int) $book['pages'] ?> стр.
                        <?php if (function_exists('isShortBook') && isShortBook($book)): ?>
                            · <span class="tag">Короткая книга</span>
                        <?php endif; ?>
                    </p>
                    <p><?= htmlspecialchars((string) $book['content'], ENT_QUOTES, 'UTF-8') ?></p>
                </article>
                <form action="saved.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>" />
                    <input type="hidden" name="id" value="<?= (int) $book['id'] ?>" />
                    <input type="hidden" name="action" value="add" />
                    <button type="submit">Добавить в избранное</button>
                </form>
            <?php endif; ?>

            <p class="notice">
                Учебный проект. Данные записи загружаются из базы MySQL (`variant_08`).
                <a href="README.php">Инструкция</a>.
            </p>
        </main>
        <?php include __DIR__ . '/includes/footer.php'; ?>
    </body>
</html>