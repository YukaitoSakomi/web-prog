<?php
require_once __DIR__ . '/config.php';

$errors = [];
$form = [
    'id' => '',
    'title' => '',
    'content' => '',
    'pages' => '',
];
$isEditing = false;
$noticeMessage = '';
$errorNoticeMessage = '';

if (isset($_GET['created']) && $_GET['created'] === '1') {
    $noticeMessage = 'Запись успешно добавлена в базу данных.';
} elseif (isset($_GET['updated']) && $_GET['updated'] === '1') {
    $noticeMessage = 'Запись успешно обновлена в базе данных.';
} elseif (isset($_GET['deleted']) && $_GET['deleted'] === '1') {
    $noticeMessage = 'Запись успешно удалена из базы данных.';
}

/**
 * Валидация полей записи (возвращает массив ошибок).
 */
function validateBookInput(array $input, array &$clean, array &$fieldsForForm): array
{
    $fieldErrors = [];

    $rawTitle = $input['title'] ?? '';
    $rawContent = $input['content'] ?? '';
    $rawPages = $input['pages'] ?? '';

    if (!is_string($rawTitle)) {
        $fieldErrors['title'] = 'Поле «Название» должно быть строкой, а не массивом.';
    } else {
        $trimmedTitle = trim($rawTitle);
        $titleLen = mb_strlen($trimmedTitle, 'UTF-8');

        if ($titleLen < 3 || $titleLen > 120) {
            $fieldErrors['title'] = 'Название должно содержать от 3 до 120 символов.';
        } else {
            $clean['title'] = $trimmedTitle;
            $fieldsForForm['title'] = $trimmedTitle;
        }
    }

    if (!is_string($rawContent)) {
        $fieldErrors['content'] = 'Поле «Описание» должно быть строкой.';
    } else {
        $trimmedContent = trim($rawContent);
        $contentLen = mb_strlen($trimmedContent, 'UTF-8');

        if ($contentLen < 20 || $contentLen > 3000) {
            $fieldErrors['content'] = 'Описание должно содержать от 20 до 3000 символов.';
        } else {
            $clean['content'] = $trimmedContent;
            $fieldsForForm['content'] = $trimmedContent;
        }
    }

    if (!is_scalar($rawPages) || is_bool($rawPages)) {
        $fieldErrors['pages'] = 'Количество страниц должно быть целым числом от 10 до 2000.';
    } else {
        $pagesTrimmed = trim((string) $rawPages);
        $pagesInt = filter_var($pagesTrimmed, FILTER_VALIDATE_INT);

        if ($pagesInt === false || $pagesInt < 10 || $pagesInt > 2000) {
            $fieldErrors['pages'] = 'Количество страниц должно быть целым числом от 10 до 2000.';
        } else {
            $clean['pages'] = $pagesInt;
            $fieldsForForm['pages'] = (string) $pagesInt;
        }
    }

    return $fieldErrors;
}

/**
 * Проверка корректного ID записи (целое число >= 1).
 */
function parsePositiveIntId($rawId): ?int
{
    if (!is_scalar($rawId) || is_bool($rawId)) {
        return null;
    }

    $trimmed = trim((string) $rawId);
    if ($trimmed === '') {
        return null;
    }

    $parsed = filter_var($trimmed, FILTER_VALIDATE_INT);
    if ($parsed === false || $parsed < 1) {
        return null;
    }

    return (int) $parsed;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create';

    if ($action === 'delete') {
        $deleteId = parsePositiveIntId($_POST['id'] ?? null);

        if ($deleteId === null) {
            $errorNoticeMessage = 'Некорректный идентификатор записи для удаления.';
        } else {
            $delStmt = $pdo->prepare('DELETE FROM `books` WHERE `id` = :id');
            $delStmt->execute([':id' => $deleteId]);

            if ($delStmt->rowCount() === 0) {
                $errorNoticeMessage = 'Запись для удаления не найдена (возможно, она уже удалена).';
            } else {
                header('Location: admin.php?deleted=1', true, 303);
                exit;
            }
        }
    } elseif ($action === 'update') {
        $isEditing = true;
        $editId = parsePositiveIntId($_POST['id'] ?? null);

        if ($editId === null) {
            $isEditing = false;
            $errorNoticeMessage = 'Некорректный идентификатор записи для редактирования.';
        } else {
            $form['id'] = (string) $editId;

            $checkStmt = $pdo->prepare('SELECT `id`, `title`, `content`, `pages` FROM `books` WHERE `id` = :id LIMIT 1');
            $checkStmt->execute([':id' => $editId]);
            $existing = $checkStmt->fetch();

            if ($existing === false) {
                $isEditing = false;
                $errorNoticeMessage = 'Запись с указанным ID не найдена.';
            } else {
                // Сохраняем введённый текст даже при ошибке валидации
                $form['title'] = is_string($_POST['title'] ?? null) ? trim((string) $_POST['title']) : (string) $existing['title'];
                $form['content'] = is_string($_POST['content'] ?? null) ? trim((string) $_POST['content']) : (string) $existing['content'];
                $form['pages'] = is_scalar($_POST['pages'] ?? null) && !is_bool($_POST['pages'])
                    ? trim((string) $_POST['pages'])
                    : (string) $existing['pages'];

                $clean = [];
                $errors = validateBookInput($_POST, $clean, $form);

                if (empty($errors)) {
                    $sql = 'UPDATE `books`
                            SET `title` = :title, `content` = :content, `pages` = :pages
                            WHERE `id` = :id';
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        ':title' => $clean['title'],
                        ':content' => $clean['content'],
                        ':pages' => $clean['pages'],
                        ':id' => $editId,
                    ]);

                    header('Location: admin.php?updated=1', true, 303);
                    exit;
                }
            }
        }
    } else {
        $form['title'] = is_string($_POST['title'] ?? null) ? trim((string) $_POST['title']) : '';
        $form['content'] = is_string($_POST['content'] ?? null) ? trim((string) $_POST['content']) : '';
        $form['pages'] = is_scalar($_POST['pages'] ?? null) && !is_bool($_POST['pages'])
            ? trim((string) $_POST['pages'])
            : '';

        $clean = [];
        $errors = validateBookInput($_POST, $clean, $form);

        if (empty($errors)) {
            $sql = 'INSERT INTO `books` (`title`, `content`, `created_at`, `pages`)
                    VALUES (:title, :content, :created_at, :pages)';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':title' => $clean['title'],
                ':content' => $clean['content'],
                ':created_at' => date('Y-m-d'),
                ':pages' => $clean['pages'],
            ]);

            header('Location: admin.php?created=1', true, 303);
            exit;
        }
    }
} elseif (isset($_GET['edit'])) {
    $editId = parsePositiveIntId($_GET['edit']);

    if ($editId === null) {
        $errorNoticeMessage = 'Некорректный параметр edit в адресной строке.';
    } else {
        $stmt = $pdo->prepare('SELECT `id`, `title`, `content`, `pages` FROM `books` WHERE `id` = :id LIMIT 1');
        $stmt->execute([':id' => $editId]);
        $bookToEdit = $stmt->fetch();

        if ($bookToEdit === false) {
            $errorNoticeMessage = 'Запись для редактирования не найдена.';
        } else {
            $isEditing = true;
            $form['id'] = (string) $bookToEdit['id'];
            $form['title'] = (string) $bookToEdit['title'];
            $form['content'] = (string) $bookToEdit['content'];
            $form['pages'] = (string) $bookToEdit['pages'];
        }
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

            <?php if ($noticeMessage !== ''): ?>
                <p class="notice"><?= htmlspecialchars($noticeMessage, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <?php if ($errorNoticeMessage !== ''): ?>
                <div class="notice" role="alert">
                    <p><?= htmlspecialchars($errorNoticeMessage, ENT_QUOTES, 'UTF-8') ?></p>
                </div>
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

            <h2><?= $isEditing ? 'Редактирование записи #' . (int) $form['id'] : 'Новая запись' ?></h2>

            <form class="form" action="admin.php<?= $isEditing ? '?edit=' . (int) $form['id'] : '' ?>" method="post">
                <input type="hidden" name="action" value="<?= $isEditing ? 'update' : 'create' ?>" />
                <?php if ($isEditing): ?>
                    <input type="hidden" name="id" value="<?= (int) $form['id'] ?>" />
                <?php endif; ?>

                <label>
                    Название
                    <input
                        name="title"
                        value="<?= htmlspecialchars($form['title'], ENT_QUOTES, 'UTF-8') ?>"
                    />
                </label>

                <label>
                    Описание
                    <textarea name="content" rows="5"><?= htmlspecialchars($form['content'], ENT_QUOTES, 'UTF-8') ?></textarea>
                </label>

                <label>
                    Количество страниц
                    <input
                        name="pages"
                        value="<?= htmlspecialchars($form['pages'], ENT_QUOTES, 'UTF-8') ?>"
                    />
                </label>

                <button type="submit"><?= $isEditing ? 'Сохранить изменения' : 'Сохранить запись' ?></button>
                <?php if ($isEditing): ?>
                    <a href="admin.php">Отменить редактирование</a>
                <?php endif; ?>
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
                            <?php
                            $bookId = (int) $book['id'];
                            $bookTitle = (string) $book['title'];
                            $confirmText = 'Удалить запись #' . $bookId . ' («' . $bookTitle . '»)?';
                            ?>
                            <tr>
                                <td><?= $bookId ?></td>
                                <td><?= htmlspecialchars($bookTitle, ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= (int) $book['pages'] ?></td>
                                <td><?= htmlspecialchars((string) $book['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <a href="admin.php?edit=<?= $bookId ?>">Редактировать</a>
                                    <form action="admin.php" method="post">
                                        <input type="hidden" name="action" value="delete" />
                                        <input type="hidden" name="id" value="<?= $bookId ?>" />
                                        <button
                                            type="submit"
                                            onclick="return confirm(<?= htmlspecialchars(json_encode($confirmText, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>)"
                                        >
                                            Удалить
                                        </button>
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