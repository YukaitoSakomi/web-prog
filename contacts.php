<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

$stmt = $pdo->query('SELECT id, name, email, address, working_hours FROM contacts ORDER BY id ASC');
$contacts = $stmt->fetchAll();
?>
<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Контакты — <?= htmlspecialchars($siteTitle, ENT_QUOTES, 'UTF-8') ?></title>
        <link rel="stylesheet" href="styles.css" />
    </head>
    <body>
        <a class="skip" href="#main">К содержимому</a>
        <?php include __DIR__ . '/includes/header.php'; ?>
        <main class="guide" id="main">
            <h1>Контакты</h1>
            <div class="grid">
                <?php foreach ($contacts as $contact): ?>
                    <section class="card">
                        <h2><?= htmlspecialchars($contact['name'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <p>
                            <a href="mailto:<?= htmlspecialchars($contact['email'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($contact['email'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </p>
                        <p class="meta">Адрес: <?= htmlspecialchars($contact['address'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p>Часы работы: <?= htmlspecialchars($contact['working_hours'], ENT_QUOTES, 'UTF-8') ?></p>
                    </section>
                <?php endforeach; ?>
            </div>
            <p class="notice">
                Учебный проект. Контактные данные загружаются из базы MySQL (`variant_08`).
            </p>
        </main>
        <?php include __DIR__ . '/includes/footer.php'; ?>
    </body>
</html>