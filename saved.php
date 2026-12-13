<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/config.php';

if (!isset($_SESSION['favorites']) || !is_array($_SESSION['favorites'])) {
    $_SESSION['favorites'] = [];
}

if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

function parseFavoriteId($raw): ?int
{
    if (!is_scalar($raw) || is_bool($raw)) {
        return null;
    }
    $trimmed = trim((string) $raw);
    if ($trimmed === '') {
        return null;
    }
    $parsed = filter_var($trimmed, FILTER_VALIDATE_INT);
    if ($parsed === false || $parsed < 1) {
        return null;
    }
    return (int) $parsed;
}

$statusMessage = '';
$errorMessage = '';

if (isset($_GET['added']) && $_GET['added'] === '1') {
    $statusMessage = 'Запись добавлена в избранное.';
} elseif (isset($_GET['removed']) && $_GET['removed'] === '1') {
    $statusMessage = 'Запись удалена из избранного.';
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($submittedToken) || $submittedToken === '' || !hash_equals($csrfToken, $submittedToken)) {
        http_response_code(403);
        $errorMessage = 'Неверный CSRF-токен (403). Изменения не сохранены.';
    } else {
        $action = $_POST['action'] ?? '';
        $bookId = parseFavoriteId($_POST['id'] ?? null);

        if (!is_string($action) || !in_array($action, ['add', 'remove'], true)) {
            http_response_code(400);
            $errorMessage = 'Некорректное действие.';
        } elseif ($bookId === null) {
            http_response_code(400);
            $errorMessage = 'Некорректный идентификатор записи.';
        } elseif ($action === 'add') {
            $checkStmt = $pdo->prepare('SELECT `id` FROM `books` WHERE `id` = :id LIMIT 1');
            $checkStmt->execute([':id' => $bookId]);
            $exists = $checkStmt->fetchColumn();

            if ($exists === false) {
                http_response_code(404);
                $errorMessage = 'Книга с таким ID не найдена в каталоге.';
            } else {
                $currentFavorites = array_values(array_unique(array_map('intval', $_SESSION['favorites'])));
                if (!in_array($bookId, $currentFavorites, true)) {
                    $currentFavorites[] = $bookId;
                }
                $_SESSION['favorites'] = $currentFavorites;

                header('Location: saved.php?added=1', true, 303);
                exit;
            }
        } elseif ($action === 'remove') {
            $currentFavorites = array_values(array_unique(array_map('intval', $_SESSION['favorites'])));
            $_SESSION['favorites'] = array_values(array_filter(
                $currentFavorites,
                static fn (int $id): bool => $id !== $bookId
            ));

            header('Location: saved.php?removed=1', true, 303);
            exit;
        }
    }
}

// Загружаем все книги для выпадающего списка быстрого добавления и сверяем существующие ID
$allBooksStmt = $pdo->query('SELECT `id`, `title`, `pages`, `created_at` FROM `books` ORDER BY `id` ASC');
$allBooks = $allBooksStmt->fetchAll();

$existingIdsMap = [];
foreach ($allBooks as $b) {
    $existingIdsMap[(int) $b['id']] = true;
}

// Чистим сессию от ID книг, которые были удалены из БД
$sessionIds = array_values(array_unique(array_map('intval', $_SESSION['favorites'])));
$validFavoriteIds = array_values(array_filter(
    $sessionIds,
    static fn (int $id): bool => $id > 0 && isset($existingIdsMap[$id])
));
$_SESSION['favorites'] = $validFavoriteIds;

$favoriteBooks = [];
if (!empty($validFavoriteIds)) {
    $placeholders = implode(',', array_fill(0, count($validFavoriteIds), '?'));
    $favStmt = $pdo->prepare(
        "SELECT `id`, `title`, `content`, `created_at`, `pages` FROM `books` WHERE `id` IN ({$placeholders})"
    );
    $favStmt->execute($validFavoriteIds);
    $rows = $favStmt->fetchAll();

    $byId = [];
    foreach ($rows as $row) {
        $byId[(int) $row['id']] = $row;
    }

    foreach ($validFavoriteIds as $id) {
        if (isset($byId[$id])) {
            $favoriteBooks[] = $byId[$id];
        }
    }
}
?>
<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Избранное</title>
        <link rel="stylesheet" href="styles.css" />
    </head>
    <body>
        <a class="skip" href="#main">К содержимому</a>
        <?php include __DIR__ . '/includes/header.php'; ?>
        <main class="guide" id="main">
            <h1>Избранное</h1>

            <?php if ($statusMessage !== ''): ?>
                <p class="notice"><?= htmlspecialchars($statusMessage, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <?php if ($errorMessage !== ''): ?>
                <div class="notice" role="alert">
                    <p><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            <?php endif; ?>

            <?php if (!empty($allBooks)): ?>
                <form class="filters" action="saved.php" method="post">
                    <input type="hidden" name="action" value="add" />
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>" />
                    <label>
                        Добавить книгу в избранное
                        <select name="id">
                            <?php foreach ($allBooks as $b): ?>
                                <option value="<?= (int) $b['id'] ?>">
                                    #<?= (int) $b['id'] ?> — <?= htmlspecialchars((string) $b['title'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <button type="submit">Добавить в избранное</button>
                </form>
            <?php endif; ?>

            <?php if (empty($favoriteBooks)): ?>
                <p>Пока здесь нет сохранённых записей.</p>
                <a class="button" href="catalog.php">Выбрать записи</a>
            <?php else: ?>
                <div class="grid">
                    <?php foreach ($favoriteBooks as $book): ?>
                        <?php $favId = (int) $book['id']; ?>
                        <article class="card">
                            <span class="tag"><?= (int) $book['pages'] ?> стр.</span>
                            <h2>
                                <a href="detail.php?id=<?= $favId ?>">
                                    <?= htmlspecialchars((string) $book['title'], ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </h2>
                            <p class="meta">
                                <time datetime="<?= htmlspecialchars((string) $book['created_at'], ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars((string) $book['created_at'], ENT_QUOTES, 'UTF-8') ?>
                                </time>
                            </p>
                            <p class="card-summary"><?= htmlspecialchars((string) $book['content'], ENT_QUOTES, 'UTF-8') ?></p>
                            <a href="detail.php?id=<?= $favId ?>">Подробнее</a>
                            <form action="saved.php" method="post">
                                <input type="hidden" name="action" value="remove" />
                                <input type="hidden" name="id" value="<?= $favId ?>" />
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>" />
                                <button type="submit">Убрать из избранного</button>
                            </form>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <p class="notice">
                Список избранного хранится в серверной сессии (<code>$_SESSION</code>) для текущего браузера.
                <a href="README.php">Инструкция</a>.
            </p>
        </main>
        <?php include __DIR__ . '/includes/footer.php'; ?>
    </body>
</html>