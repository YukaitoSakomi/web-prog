<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require_once __DIR__ . '/config.php';

$currentUserId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
if ($currentUserId <= 0) {
    header('Location: login.php', true, 303);
    exit;
}

if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

$logoutError = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($submittedToken) || $submittedToken === '' || !hash_equals($csrfToken, $submittedToken)) {
        http_response_code(403);
        $logoutError = 'Неверный CSRF-токен при выходе. Попробуйте снова.';
    } else {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                (bool) $params['secure'],
                (bool) $params['httponly']
            );
        }

        session_destroy();
        header('Location: login.php', true, 303);
        exit;
    }
}

$stmt = $pdo->prepare(
    'SELECT `id`, `name`, `email`, `role`
     FROM `users`
     WHERE `id` = :id
     LIMIT 1'
);
$stmt->execute([':id' => $currentUserId]);
$user = $stmt->fetch();

if (!is_array($user)) {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php', true, 303);
    exit;
}

$roleLabel = (string) $user['role'] === 'user' ? 'Пользователь' : (string) $user['role'];
?>
<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Личный профиль — <?= htmlspecialchars($siteTitle, ENT_QUOTES, 'UTF-8') ?></title>
        <link rel="stylesheet" href="styles.css" />
    </head>
    <body>
        <a class="skip" href="#main">К содержимому</a>
        <?php include __DIR__ . '/includes/header.php'; ?>
        <main class="guide" id="main">
            <h1>Личный профиль</h1>
            <p class="meta">Данные текущего авторизованного пользователя.</p>

            <?php if ($logoutError !== ''): ?>
                <p class="notice" role="alert"><?= htmlspecialchars($logoutError, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <dl>
                <dt>Имя</dt>
                <dd><?= htmlspecialchars((string) $user['name'], ENT_QUOTES, 'UTF-8') ?></dd>

                <dt>Email</dt>
                <dd><?= htmlspecialchars((string) $user['email'], ENT_QUOTES, 'UTF-8') ?></dd>

                <dt>Роль</dt>
                <dd><?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?></dd>
            </dl>

            <p><a href="saved.php">Избранное</a></p>

            <form action="profile.php" method="post">
                <input type="hidden" name="action" value="logout" />
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>" />
                <button type="submit">Выйти</button>
            </form>

            <p class="notice">
                Профиль загружается только по идентификатору из сессии пользователя.
                <a href="README.php">Инструкция</a>.
            </p>
        </main>
        <?php include __DIR__ . '/includes/footer.php'; ?>
    </body>
</html>