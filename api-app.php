<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Книги без перезагрузки</title>
        <link rel="stylesheet" href="styles.css" />
    </head>
    <body>
        <a class="skip" href="#main">К содержимому</a>
        <?php
        require_once __DIR__ . '/config.php';
        include __DIR__ . '/includes/header.php';
        ?>
        <main class="guide" id="main">
            <h1>Книги без перезагрузки</h1>
            <p>Заготовка интерфейса для ЛР 7.</p>
            <!-- JS/PHP: fetch, textContent, JSON -->
            <p id="api-status" role="status" aria-live="polite">API ещё не подключён.</p>
            <button disabled>Загрузить записи</button>
            <div id="api-list"></div>
            <h2>Добавить запись</h2>
            <form class="form" action="api-app.php" method="post">
                <label>Название<input name="title" required minlength="3" maxlength="120" /></label
                ><label
                    >Описание<textarea
                        name="content"
                        required
                        minlength="20"
                        maxlength="3000"
                    ></textarea></label
                ><label>Автор<input name="author" required value="Анна Миронова" /></label
                ><button disabled>Добавить</button>
            </form>
            <p class="notice">
                Учебный HTML-макет. Поиск, сохранение, вход и изменение записей появятся после
                интеграции PHP. <a href="README.php">Инструкция</a>.
            </p>
        </main>
        <?php include __DIR__ . '/includes/footer.php'; ?>
    </body>
</html>
