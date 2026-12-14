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
?>
<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Книги без перезагрузки — <?= htmlspecialchars($siteTitle, ENT_QUOTES, 'UTF-8') ?></title>
        <link rel="stylesheet" href="styles.css" />
    </head>
    <body>
        <a class="skip" href="#main">К содержимому</a>
        <?php include __DIR__ . '/includes/header.php'; ?>
        <main class="guide" id="main">
            <h1>Книги без перезагрузки</h1>
            <p>Загрузка, добавление и удаление книг через <code>fetch</code> и <code>api-books.php</code>.</p>

            <p id="api-status" class="notice" role="status" aria-live="polite">Готово к загрузке.</p>
            <button type="button" id="reload-books-btn">Загрузить записи</button>

            <h2>Список записей</h2>
            <div id="api-list"></div>

            <h2>Добавить запись</h2>
            <form class="form" id="create-book-form" action="api-books.php" method="post">
                <label>
                    Название
                    <input name="title" required minlength="3" maxlength="120" />
                </label>
                <label>
                    Описание
                    <textarea name="content" rows="4" required minlength="20" maxlength="3000"></textarea>
                </label>
                <label>
                    Количество страниц
                    <input type="number" name="pages" min="10" max="2000" required />
                </label>
                <button type="submit" id="create-book-btn">Добавить</button>
            </form>

            <p class="notice">
                Учебный проект. Операции выполняются через JSON API (<code>api-books.php</code>) и обновляют DOM без перезагрузки.
                <a href="README.php">Инструкция</a>.
            </p>
        </main>
        <?php include __DIR__ . '/includes/footer.php'; ?>

        <script>
        'use strict';

        (() => {
            const API_URL = 'api-books.php';
            const CSRF_TOKEN = <?= json_encode($csrfToken, JSON_UNESCAPED_UNICODE) ?>;

            const statusEl = document.getElementById('api-status');
            const reloadBtn = document.getElementById('reload-books-btn');
            const listEl = document.getElementById('api-list');
            const formEl = document.getElementById('create-book-form');
            const submitBtn = document.getElementById('create-book-btn');

            if (!statusEl || !reloadBtn || !listEl || !formEl || !submitBtn) {
                return;
            }

            function setStatus(text, isError = false) {
                statusEl.textContent = text;
                statusEl.setAttribute('role', isError ? 'alert' : 'status');
            }

            function renderBooks(books) {
                listEl.replaceChildren();

                if (!Array.isArray(books) || books.length === 0) {
                    const emptyP = document.createElement('p');
                    emptyP.className = 'meta';
                    emptyP.textContent = 'Список записей пуст.';
                    listEl.appendChild(emptyP);
                    return;
                }

                const ul = document.createElement('ul');

                books.forEach((book) => {
                    const li = document.createElement('li');

                    const titleStrong = document.createElement('strong');
                    titleStrong.textContent = String(book.title ?? '');

                    const metaSpan = document.createElement('span');
                    metaSpan.className = 'meta';
                    const pagesNum = Number(book.pages ?? 0);
                    const createdStr = String(book.created_at ?? '');
                    metaSpan.textContent = ` (${pagesNum} стр., ${createdStr}) — `;

                    const contentSpan = document.createElement('span');
                    contentSpan.textContent = String(book.content ?? '');

                    const delBtn = document.createElement('button');
                    delBtn.type = 'button';
                    delBtn.textContent = 'Удалить';
                    delBtn.dataset.id = String(book.id ?? '');

                    delBtn.addEventListener('click', async () => {
                        const bookId = Number(delBtn.dataset.id);
                        if (!Number.isInteger(bookId) || bookId < 1) {
                            setStatus('Некорректный ID записи для удаления.', true);
                            return;
                        }

                        delBtn.disabled = true;
                        setStatus(`Удаление записи #${bookId}...`);

                        try {
                            const response = await fetch(`${API_URL}?id=${encodeURIComponent(String(bookId))}`, {
                                method: 'DELETE',
                                headers: { 'X-CSRF-Token': CSRF_TOKEN },
                            });
                            const data = await response.json().catch(() => null);

                            if (!response.ok || !data || data.ok !== true) {
                                const msg = (data && data.error) ? data.error : `Ошибка удаления (HTTP ${response.status}).`;
                                setStatus(msg, true);
                                delBtn.disabled = false;
                                return;
                            }

                            li.remove();
                            if (ul.children.length === 0) {
                                renderBooks([]);
                            }
                            setStatus(`Запись #${bookId} удалена.`);
                        } catch (err) {
                            setStatus('Ошибка сети при удалении записи.', true);
                            delBtn.disabled = false;
                        }
                    });

                    li.appendChild(titleStrong);
                    li.appendChild(metaSpan);
                    li.appendChild(contentSpan);
                    li.appendChild(document.createTextNode(' '));
                    li.appendChild(delBtn);

                    ul.appendChild(li);
                });

                listEl.appendChild(ul);
            }

            async function loadBooks() {
                reloadBtn.disabled = true;
                setStatus('Загрузка записей...');

                try {
                    const response = await fetch(API_URL, { method: 'GET' });
                    const data = await response.json().catch(() => null);

                    if (!response.ok || !data || data.ok !== true || !Array.isArray(data.books)) {
                        const msg = (data && data.error) ? data.error : `Ошибка загрузки (HTTP ${response.status}).`;
                        setStatus(msg, true);
                        return;
                    }

                    renderBooks(data.books);
                    setStatus(`Загружено записей: ${data.books.length}.`);
                } catch (err) {
                    setStatus('Ошибка сети при загрузке записей.', true);
                } finally {
                    reloadBtn.disabled = false;
                }
            }

            formEl.addEventListener('submit', async (event) => {
                event.preventDefault();

                const formData = new FormData(formEl);
                const payload = {
                    title: String(formData.get('title') ?? ''),
                    content: String(formData.get('content') ?? ''),
                    pages: String(formData.get('pages') ?? ''),
                    csrf_token: CSRF_TOKEN,
                };

                submitBtn.disabled = true;
                setStatus('Сохранение новой записи...');

                try {
                    const response = await fetch(API_URL, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-Token': CSRF_TOKEN,
                        },
                        body: JSON.stringify(payload),
                    });
                    const data = await response.json().catch(() => null);

                    if (!response.ok || !data || data.ok !== true) {
                        const msg = (data && data.error) ? data.error : `Ошибка добавления (HTTP ${response.status}).`;
                        setStatus(msg, true);
                        return;
                    }

                    formEl.reset();
                    setStatus('Запись добавлена.');
                    await loadBooks();
                } catch (err) {
                    setStatus('Ошибка сети при добавлении записи.', true);
                } finally {
                    submitBtn.disabled = false;
                }
            });

            reloadBtn.addEventListener('click', loadBooks);

            loadBooks();
        })();
        </script>
    </body>
</html>