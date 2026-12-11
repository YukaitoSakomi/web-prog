<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Вход</title>
        <link rel="stylesheet" href="styles.css" />
    </head>
    <body>
        <a class="skip" href="#main">К содержимому</a>
        <?php
        require_once __DIR__ . '/config.php';
        include __DIR__ . '/includes/header.php';
        ?>
        <main class="guide" id="main">
            <h1>Вход</h1>
            <!-- PHP: password_verify, session_regenerate_id, CSRF -->
            <form class="form" action="login.php" method="post">
                <label
                    >Email<input
                        type="email"
                        name="email"
                        required
                        autocomplete="username" /></label
                ><label
                    >Пароль<input
                        type="password"
                        name="password"
                        required
                        autocomplete="current-password" /></label
                ><button disabled>Войти</button>
            </form>
            <p><a href="register.php">Создать учётную запись</a></p>
            <p class="notice">
                Учебный HTML-макет. Поиск, сохранение, вход и изменение записей появятся после
                интеграции PHP. <a href="README.php">Инструкция</a>.
            </p>
        </main>
        <?php include __DIR__ . '/includes/footer.php'; ?>
    </body>
</html>
