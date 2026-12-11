<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Избранное</title>
        <link rel="stylesheet" href="styles.css" />
    </head>
    <body>
        <a class="skip" href="#main">К содержимому</a>
        <?php
        require_once __DIR__ . '/config.php';
        include __DIR__ . '/includes/header.php';
        ?>
        <main class="guide" id="main">
            <h1>Избранное</h1>
            <p>Пока здесь нет сохранённых записей.</p>
            <!-- PHP: записи по id из $_SESSION; обработать удалённые записи --><a
                class="button"
                href="catalog.php"
                >Выбрать записи</a
            >
            <p class="notice">
                Учебный HTML-макет. Поиск, сохранение, вход и изменение записей появятся после
                интеграции PHP. <a href="README.php">Инструкция</a>.
            </p>
        </main>
        <?php include __DIR__ . '/includes/footer.php'; ?>
    </body>
</html>
