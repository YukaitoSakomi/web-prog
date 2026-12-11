<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Введение в веб-разработку</title>
        <link rel="stylesheet" href="styles.css" />
    </head>
    <body>
        <a class="skip" href="#main">К содержимому</a>
        <?php
        require_once __DIR__ . '/config.php';
        include __DIR__ . '/includes/header.php';
        ?>
        <main class="guide" id="main">
            <p><a href="catalog.php">Вернуться в каталог</a></p>
            <!-- PHP: читать выбранную запись по GET id -->
            <article class="prose">
                <h1>Введение в веб-разработку</h1>
                <p class="meta"><time datetime="2026-10-14">14 октября 2026</time></p>
                <p>
                    Понятное введение в устройство веб-страниц. Каждая глава заканчивается небольшим
                    практическим заданием.
                </p>
                <p><strong>Автор:</strong> Анна Миронова</p>
                <p>Подробности можно уточнить у команды проекта.</p>
            </article>
            <form action="saved.php" method="post">
                <input type="hidden" name="id" value="1" /><input
                    type="hidden"
                    name="action"
                    value="add"
                /><!-- PHP: csrf --><button disabled>Добавить в избранное</button>
            </form>
            <p class="meta">
                Это образец первой записи. В HTML разные id показывают тот же образец; выбор записи
                реализуйте в PHP.
            </p>
            <p class="notice">
                Учебный HTML-макет. Поиск, сохранение, вход и изменение записей появятся после
                интеграции PHP. <a href="README.php">Инструкция</a>.
            </p>
        </main>
        <?php include __DIR__ . '/includes/footer.php'; ?>
    </body>
</html>
