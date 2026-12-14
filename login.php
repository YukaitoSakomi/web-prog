<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/config.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: profile.php', true, 303);
    exit;
}

if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

$errorMessage = '';
$emailValue = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($submittedToken) || $submittedToken === '' || !hash_equals($csrfToken, $submittedToken)) {
        http_response_code(403);
        $errorMessage = 'Неверный CSRF-токен. Обновите страницу и попробуйте снова.';
    } else {
        $rawEmail = $_POST['email'] ?? '';
        $rawPassword = $_POST['password'] ?? '';

        $email = is_string($rawEmail) ? trim($rawEmail) : '';
        $password = is_string($rawPassword) ? $rawPassword : '';
        $emailValue = $email;

        if ($email === '' || $password === '') {
            http_response_code(422);
            $errorMessage = 'Неверный email или пароль.';
        } else {
            $stmt = $pdo->prepare(
                'SELECT `id`, `name`, `email`, `password_hash`, `role`
                 FROM `users`
                 WHERE `email` = :email
                 LIMIT 1'
            );
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            $genericAuthError = 'Неверный email или пароль.';

            if (!is_array($user) || !is_string($user['password_hash'])) {
                http_response_code(401);
                $errorMessage = $genericAuthError;
            } elseif (!password_verify($password, $user['password_hash'])) {
                http_response_code(401);
                $errorMessage = $genericAuthError;
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['user_role'] = (string) $user['role'];
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header('Location: profile.php', true, 303);
                exit;
            }
        }
    }
}
?>
<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Вход — <?= htmlspecialchars($siteTitle, ENT_QUOTES, 'UTF-8') ?></title>
        <link rel="stylesheet" href="styles.css" />
    </head>
    <body>
        <a class="skip" href="#main">К содержимому</a>
        <?php include __DIR__ . '/includes/header.php'; ?>
        <main class="guide" id="main">
            <h1>Вход</h1>

            <?php if ($errorMessage !== ''): ?>
                <p class="notice" role="alert"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <form class="form" action="login.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>" />

                <label>
                    Email
                    <input
                        type="email"
                        name="email"
                        required
                        autocomplete="username"
                        value="<?= htmlspecialchars($emailValue, ENT_QUOTES, 'UTF-8') ?>"
                    />
                </label>

                <label>
                    Пароль
                    <input
                        type="password"
                        name="password"
                        required
                        autocomplete="current-password"
                    />
                </label>

                <button type="submit">Войти</button>
            </form>

            <p><a href="register.php">Создать учётную запись</a></p>

            <p class="notice">
                Вход проверяет пароль через <code>password_verify</code> и обновляет ID сессии.
                <a href="README.php">Инструкция</a>.
            </p>
        </main>
        <?php include __DIR__ . '/includes/footer.php'; ?>
    </body>
</html>