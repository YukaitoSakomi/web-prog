<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/config.php';

if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

$errors = [];
$form = [
    'name' => '',
    'email' => '',
];
$registeredSuccess = false;

if (isset($_GET['registered']) && $_GET['registered'] === '1') {
    $registeredSuccess = true;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($submittedToken) || $submittedToken === '' || !hash_equals($csrfToken, $submittedToken)) {
        http_response_code(403);
        $errors[] = 'Неверный CSRF-токен. Обновите страницу и попробуйте снова.';
    } else {
        $rawName = $_POST['name'] ?? '';
        $rawEmail = $_POST['email'] ?? '';
        $rawPassword = $_POST['password'] ?? '';
        $rawConfirmation = $_POST['confirmation'] ?? '';

        if (!is_string($rawName)) {
            $errors[] = 'Поле «Имя» должно быть строкой.';
        } else {
            $name = trim($rawName);
            $form['name'] = $name;
            $nameLen = mb_strlen($name, 'UTF-8');
            if ($nameLen < 2 || $nameLen > 80) {
                $errors[] = 'Имя должно содержать от 2 до 80 символов.';
            }
        }

        if (!is_string($rawEmail)) {
            $errors[] = 'Поле «Email» должно быть строкой.';
        } else {
            $email = trim($rawEmail);
            $form['email'] = $email;
            if (mb_strlen($email, 'UTF-8') > 191 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $errors[] = 'Введите корректный адрес электронной почты.';
            }
        }

        if (!is_string($rawPassword) || !is_string($rawConfirmation)) {
            $errors[] = 'Некорректные данные пароля.';
        } else {
            // 1. Проверка длины пароля в байтах (12..72 байт по правилам ЛР 11 / bcrypt)
            $passwordBytes = strlen($rawPassword);
            if ($passwordBytes < 12 || $passwordBytes > 72) {
                $errors[] = 'Пароль должен занимать от 12 до 72 байт.';
            }

            // 2. Проверка совпадения пароля и повтора пароля
            if (!hash_equals($rawPassword, $rawConfirmation)) {
                $errors[] = 'Пароль и повтор пароля не совпадают.';
            }
        }

        if (empty($errors)) {
            $checkStmt = $pdo->prepare('SELECT `id` FROM `users` WHERE `email` = :email LIMIT 1');
            $checkStmt->execute([':email' => $email]);

            if ($checkStmt->fetchColumn() !== false) {
                $errors[] = 'Пользователь с таким email уже зарегистрирован.';
            } else {
                $passwordHash = password_hash($rawPassword, PASSWORD_DEFAULT);
                if ($passwordHash === false) {
                    http_response_code(500);
                    $errors[] = 'Не удалось создать хеш пароля.';
                } else {
                    // Роль задаётся только на сервере; любое $_POST['role'] игнорируется
                    $role = 'user';

                    try {
                        $insertStmt = $pdo->prepare(
                            'INSERT INTO `users` (`name`, `email`, `password_hash`, `role`)
                             VALUES (:name, :email, :password_hash, :role)'
                        );
                        $insertStmt->execute([
                            ':name' => $name,
                            ':email' => $email,
                            ':password_hash' => $passwordHash,
                            ':role' => $role,
                        ]);

                        header('Location: register.php?registered=1', true, 303);
                        exit;
                    } catch (PDOException $e) {
                        if ($e->getCode() === '23000') {
                            $errors[] = 'Пользователь с таким email уже зарегистрирован.';
                        } else {
                            throw $e;
                        }
                    }
                }
            }
        }

        if (!empty($errors) && http_response_code() < 400) {
            http_response_code(422);
        }
    }
}
?>
<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Регистрация — <?= htmlspecialchars($siteTitle, ENT_QUOTES, 'UTF-8') ?></title>
        <link rel="stylesheet" href="styles.css" />
    </head>
    <body>
        <a class="skip" href="#main">К содержимому</a>
        <?php include __DIR__ . '/includes/header.php'; ?>
        <main class="guide" id="main">
            <h1>Регистрация</h1>

            <?php if ($registeredSuccess): ?>
                <p class="notice">Учётная запись создана. Теперь можно войти на страницу входа.</p>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="notice" role="alert">
                    <p><strong>Ошибки регистрации:</strong></p>
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form class="form" action="register.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>" />

                <label>
                    Имя
                    <input
                        name="name"
                        required
                        minlength="2"
                        maxlength="80"
                        autocomplete="name"
                        value="<?= htmlspecialchars($form['name'], ENT_QUOTES, 'UTF-8') ?>"
                    />
                </label>

                <label>
                    Email
                    <input
                        name="email"
                        type="email"
                        required
                        maxlength="191"
                        autocomplete="email"
                        value="<?= htmlspecialchars($form['email'], ENT_QUOTES, 'UTF-8') ?>"
                    />
                    <small>Email используется для входа.</small>
                </label>

                <label>
                    Пароль
                    <input
                        name="password"
                        type="password"
                        required
                        autocomplete="new-password"
                        aria-describedby="password-hint"
                    />
                </label>
                <p id="password-hint">
                    12–72 байта. Для первой проверки используйте латинские буквы и цифры.
                </p>

                <label>
                    Повтор пароля
                    <input
                        name="confirmation"
                        type="password"
                        required
                        autocomplete="new-password"
                    />
                </label>

                <button type="submit">Зарегистрироваться</button>
            </form>

            <p><a href="login.php">Уже есть учётная запись</a></p>

            <p class="notice">
                Учебный проект. Пароль сохраняется в виде хеша, а роль назначается на сервере.
                <a href="README.php">Инструкция</a>.
            </p>
        </main>
        <?php include __DIR__ . '/includes/footer.php'; ?>
    </body>
</html>