<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Личный профиль</title>
        <link rel="stylesheet" href="styles.css" />
    </head>
    <body>
        <a class="skip" href="#main">К содержимому</a>
        <?php
        require_once __DIR__ . '/config.php';
        include __DIR__ . '/includes/header.php';
        ?>
        <main class="guide" id="main">
            <h1>Личный профиль</h1>
            <p class="meta">Пример отображения после входа.</p>
            <!-- PHP: текущий пользователь, защита до HTML, no-store -->
            <dl>
                <dt>Имя</dt>
                <dd>Анна</dd>
                <dt>Email</dt>
                <dd>anna@example.test</dd>
                <dt>Роль</dt>
                <dd>Пользователь</dd>
            </dl>
            <p><a href="saved.php">Избранное</a></p>
            <form action="login.php" method="post">
                <!-- PHP: logout.php и csrf --><button disabled>Выйти</button>
            </form>
            <p class="notice">
                Учебный HTML-макет. Поиск, сохранение, вход и изменение записей появятся после
                интеграции PHP. <a href="README.php">Инструкция</a>.
            </p>
        </main>
        <?php include __DIR__ . '/includes/footer.php'; ?>
    </body>
</html>
