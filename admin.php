<?php
require_once __DIR__ . '/config.php';

$errors = [];
$old = [
    'title' => '',
    'content' => '',
    'pages' => '',
];
$successMessage = '';

if (isset($_GET['created']) && $_GET['created'] === '1') {
    $successMessage = 'Запись успешно добавлена в базу данных.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawTitle = $_POST['title'] ?? '';
    $rawContent = $_POST['content'] ?? '';
    $rawPages = $_POST['pages'] ?? '';

    // 1. Проверка title (сначала тип до trim(), чтобы title[] не ломал код)
    if (!is_string($rawTitle)) {
        $errors['title'] = 'Поле «Название» должно быть строкой, а не массивом.';
    } else {
        $trimmedTitle = trim($rawTitle);
        $titleLen = mb_strlen($trimmedTitle, 'UTF-8');

        if ($titleLen < 3 || $titleLen > 120) {
            $errors['title'] = 'Название должно содержать от 3 до 120 символов.';
        } else {
            $old['title'] = $trimmedTitle;
        }
    }

    // 2. Проверка content (сначала тип до trim())
    if (!is_string($rawContent)) {
        $errors['content'] = 'Поле «Описание» должно быть строкой.';
    } else {
        $trimmedContent = trim($rawContent);
        $contentLen = mb_strlen($trimmedContent, 'UTF-8');

        if ($contentLen < 20 || $contentLen > 3000) {
            $errors['content'] = 'Описание должно содержать от 20 до 3000 символов.';
        } else {
            $old['content'] = $trimmedContent;
        }
    }

    // 3. Проверка pages (целое число от 10 до 2000)
    if (!is_scalar($rawPages) || is_bool($rawPages)) {
        $errors['pages'] = 'Количество страниц должно быть целым числом от 10 до 2000.';
    } else {
        $pagesTrimmed = trim((string) $rawPages);
        $pagesInt = filter_var($pagesTrimmed, FILTER_VALIDATE_INT);

        if ($pagesInt === false || $pagesInt < 10 || $pagesInt > 2000) {
            $errors['pages'] = 'Количество страниц должно быть целым числом от 10 до 2000.';
        } else {
            $old['pages'] = (string) $pagesInt;
        }
    }

    if (empty($errors)) {
        $sql = 'INSERT INTO `books` (`title`, `content`, `created_at`, `pages`)
                VALUES (:title, :content, :created_at, :pages)';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':title' => $trimmedTitle,
            ':content' => $trimmedContent,
            ':created_at' => date('Y-m-d'),
            ':pages' => $pagesInt,
        ]);

        header('Location: admin.php?created=1', true, 303);
        exit;
    }
}

$booksStmt = $pdo->query('SELECT `id`, `title`, `pages`, `created_at` FROM `books` ORDER BY `id` DESC');
$books = $booksStmt->fetchAll();
?>
<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Управление записями</title>
        <link rel="stylesheet" href="styles.css" />
    </head>
    <body>
        <a class="skip" href="#main">К содержимому</a>
        <?php include __DIR__ . '/includes/header.php'; ?>
        <main class="guide" id="main">
            <h1>Управление записями</h1>

            <?php if ($successMessage !== ''): ?>
                <p class="notice"><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="notice" role="alert">
                    <p><strong>Ошибки при заполнении формы:</strong></p>
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form class="form" action="admin.php" method="post">
                <input type="hidden" name="action" value="create" />

                <label>
                    Название
                    <input
                        name="title"
                        value="<?= htmlspecialchars($old['title'], ENT_QUOTES, 'UTF-8') ?>"
                    />
                </label>
                <?php if (isset($errors['title'])): ?>
                    <p class="meta"><?= htmlspecialchars($errors['title'], ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>

                <label>
                    Описание
                    <textarea name="content" rows="5"><?= htmlspecialchars($old['content'], ENT_QUOTES, 'UTF-8') ?></textarea>
                </label>
                <?php if (isset($errors['content'])): ?>
                    <p class="meta"><?= htmlspecialchars($errors['content'], ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>

                <label>
                    Количество страниц
                    <input
                        name="pages"
                        value="<?= htmlspecialchars($old['pages'], ENT_QUOTES, 'UTF-8') ?>"
                    />
                </label>
                <?php if (isset($errors['pages'])): ?>
                    <p class="meta"><?= htmlspecialchars($errors['pages'], ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>

                <button type="submit">Сохранить запись</button>
            </form>

            <h2>Записи</h2>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Название</th>
                            <th scope="col">Страниц</th>
                            <th scope="col">Дата</th>
                            <th scope="col">Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($books as $book): ?>
                            <tr>
                                <td><?= (int) $book['id'] ?></td>
                                <td><?= htmlspecialchars((string) $book['title'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= (int) $book['pages'] ?></td>
                                <td><?= htmlspecialchars((string) $book['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <a href="admin.php?edit=<?= (int) $book['id'] ?>">Редактировать</a>
                                    <form action="admin.php" method="post">
                                        <input type="hidden" name="action" value="delete" />
                                        <input type="hidden" name="id" value="<?= (int) $book['id'] ?>" />
                                        <button disabled>Удалить</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
        <?php include __DIR__ . '/includes/footer.php'; ?>
    </body>
</html>