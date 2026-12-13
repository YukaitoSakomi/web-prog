<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/stats.php';

$stmt = $pdo->query('SELECT id, title, content, created_at, pages FROM books ORDER BY id ASC');
$books = $stmt->fetchAll();

$booksCount = getBooksCount($books);
$avgTitleLen = getAverageTitleLength($books);
$avgPages = getAveragePages($books);
?>
<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Книги — <?= htmlspecialchars($siteTitle, ENT_QUOTES, 'UTF-8') ?></title>
        <link rel="stylesheet" href="styles.css" />
    </head>
    <body>
        <a class="skip" href="#main">К содержимому</a>
        <?php include __DIR__ . '/includes/header.php'; ?>
        <main class="guide" id="main">
            <h1>Книги</h1>
            <form class="filters" action="catalog.php" method="get">
                <label>Поиск
                    <input type="search" name="q" maxlength="100" placeholder="Название записи" />
                </label>
                <label>Порядок
                    <select name="sort">
                        <option value="new">Сначала новые</option>
                        <option value="old">Сначала старые</option>
                        <option value="title">По названию</option>
                    </select>
                </label>
                <button disabled aria-describedby="search-note">Найти</button>
            </form>
            <p class="meta" id="search-note">
                Сейчас поиск не работает.
            </p>
            <p class="meta">
                Всего записей: <?= $booksCount ?> ·
                Средняя длина заголовка: <?= $avgTitleLen ?> симв. ·
                Среднее число страниц: <?= $avgPages ?>
            </p>

            <div class="catalog-toolbar">
                <button type="button" id="toggle-descriptions-btn" aria-pressed="false">
                    Скрыть описания
                </button>
                <span class="meta" id="visible-cards-counter"></span>
            </div>

            <div class="grid">
                <?php foreach ($books as $book): ?>
                    <article class="card">
                        <span class="tag"><?= (int) $book['pages'] ?> стр.</span>
                        <?php if (isShortBook($book)): ?>
                            <span class="tag">Короткая книга</span>
                        <?php endif; ?>
                        <h2>
                            <a href="detail.php?id=<?= (int) $book['id'] ?>">
                                <?= htmlspecialchars($book['title'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </h2>
                        <p class="meta">
                            <time datetime="<?= htmlspecialchars($book['created_at'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($book['created_at'], ENT_QUOTES, 'UTF-8') ?>
                            </time>
                        </p>
                        <p class="card-summary"><?= htmlspecialchars($book['content'], ENT_QUOTES, 'UTF-8') ?></p>
                        <a href="detail.php?id=<?= (int) $book['id'] ?>">Подробнее</a>
                    </article>
                <?php endforeach; ?>
            </div>
            <nav aria-label="Пагинация">
                <span aria-current="page">Страница 1 из 1</span>
            </nav>
            <p class="notice">
                Учебный проект. Данные каталога загружаются из базы MySQL (`variant_08`).
                <a href="README.php">Инструкция</a>.
            </p>
        </main>
        <script src="catalog.js" defer></script>
        <?php include __DIR__ . '/includes/footer.php'; ?>
    </body>
</html>