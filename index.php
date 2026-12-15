<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/stats.php';

$stmt = $pdo->query('SELECT id, title, content, created_at, pages FROM books ORDER BY id DESC LIMIT 3');
$latestBooks = $stmt->fetchAll();
?>
<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Главная — <?= htmlspecialchars($siteTitle, ENT_QUOTES, 'UTF-8') ?></title>
        <link rel="stylesheet" href="styles.css" />
    </head>
    <body>
        <a class="skip" href="#main">К содержимому</a>
        <?php include __DIR__ . '/includes/header.php'; ?>
        <main class="guide" id="main">
            <section class="hero">
                <h1><?= htmlspecialchars($siteTitle, ENT_QUOTES, 'UTF-8') ?></h1>
                <p>Учебные практикумы, задачники и материалы для самостоятельной работы.</p>
                <a class="button" href="catalog.php">Открыть каталог</a>
            </section>
            <h2>Последние обновления</h2>
            <div class="grid">
                <?php foreach ($latestBooks as $book): ?>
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
                        <p><?= htmlspecialchars($book['content'], ENT_QUOTES, 'UTF-8') ?></p>
                        <a href="detail.php?id=<?= (int) $book['id'] ?>">Подробнее</a>
                    </article>
                <?php endforeach; ?>
            </div>
            <h2>О проекте</h2>
            <p><?= htmlspecialchars($siteTitle, ENT_QUOTES, 'UTF-8') ?> — учебный веб-проект на PHP и MySQL.</p>
            <p class="notice">
                Учебный проект. Последние записи загружаются из базы MySQL (`variant_08`).
                <a href="README.php">Инструкция</a>.
            </p>
        </main>
        <?php include __DIR__ . '/includes/footer.php'; ?>
    </body>
</html>
