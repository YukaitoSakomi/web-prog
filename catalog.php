<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/stats.php';

$perPage = 6; //количество книг на одной странице
$validationErrors = [];

function getOptionalScalarString(array $source, string $key, array &$errors): ?string
{
    if (!array_key_exists($key, $source)) {
        return null;
    }

    $raw = $source[$key];
    if (!is_scalar($raw) || is_bool($raw)) {
        $errors[] = "Параметр «{$key}» не должен быть массивом или сложным типом.";
        return null;
    }

    return trim((string) $raw);
}

$qRaw = getOptionalScalarString($_GET, 'q', $validationErrors);
$pagesRaw = getOptionalScalarString($_GET, 'pages', $validationErrors);
$dateRaw = getOptionalScalarString($_GET, 'date', $validationErrors);
$sortRaw = getOptionalScalarString($_GET, 'sort', $validationErrors);
$lengthTypeRaw = getOptionalScalarString($_GET, 'length_type', $validationErrors);
$pageRaw = getOptionalScalarString($_GET, 'page', $validationErrors);

$q = '';
if ($qRaw !== null && $qRaw !== '') {
    if (mb_strlen($qRaw, 'UTF-8') > 100) {
        $validationErrors[] = 'Поисковый запрос «q» не должен превышать 100 символов.';
    } else {
        $q = $qRaw;
    }
}

$pagesFilter = null;
if ($pagesRaw !== null && $pagesRaw !== '') {
    $filteredPages = filter_var($pagesRaw, FILTER_VALIDATE_INT);
    if ($filteredPages === false || $filteredPages < 1) {
        $validationErrors[] = 'Параметр «pages» должен быть положительным целым числом.';
    } else {
        $pagesFilter = (int) $filteredPages;
    }
}

$dateFilter = '';
if ($dateRaw !== null && $dateRaw !== '') {
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $dateRaw);
    if ($dt === false || $dt->format('Y-m-d') !== $dateRaw) {
        $validationErrors[] = 'Параметр «date» должен быть в формате ГГГГ-ММ-ДД.';
    } else {
        $dateFilter = $dateRaw;
    }
}

$allowedLengthTypes = ['all', 'short', 'long'];
$lengthType = 'all';
if ($lengthTypeRaw !== null && $lengthTypeRaw !== '') {
    if (!in_array($lengthTypeRaw, $allowedLengthTypes, true)) {
        $validationErrors[] = 'Некорректное значение фильтра «length_type».';
    } else {
        $lengthType = $lengthTypeRaw;
    }
}

$allowedSorts = [
    'new' => '`created_at` DESC, `id` DESC',
    'old' => '`created_at` ASC, `id` ASC',
    'title' => '`title` ASC, `id` ASC',
];
$sort = 'new';
if ($sortRaw !== null && $sortRaw !== '') {
    if (!array_key_exists($sortRaw, $allowedSorts)) {
        $validationErrors[] = 'Некорректное значение параметра «sort».';
    } else {
        $sort = $sortRaw;
    }
}

$requestedPage = 1;
if ($pageRaw !== null && $pageRaw !== '') {
    $filteredPage = filter_var($pageRaw, FILTER_VALIDATE_INT);
    if ($filteredPage === false || $filteredPage < 1) {
        $validationErrors[] = 'Параметр «page» должен быть целым числом не меньше 1.';
    } else {
        $requestedPage = (int) $filteredPage;
    }
}

if (!empty($validationErrors)) {
    http_response_code(400);
}

$books = [];
$totalMatched = 0;
$totalPages = 1;
$currentPage = 1;

if (empty($validationErrors)) {
    $where = [];
    $params = [];

    if ($q !== '') {
        $where[] = '`title` LIKE :q ESCAPE \'\\\\\'';
        $escapedQ = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q);
        $params[':q'] = '%' . $escapedQ . '%';
    }

    if ($pagesFilter !== null) {
        $where[] = '`pages` = :pages';
        $params[':pages'] = $pagesFilter;
    }

    if ($dateFilter !== '') {
        $where[] = '`created_at` = :created_at';
        $params[':created_at'] = $dateFilter;
    }

    if ($lengthType === 'short') {
        $where[] = '`pages` <= 150';
    } elseif ($lengthType === 'long') {
        $where[] = '`pages` > 150';
    }

    $whereSql = '';
    if (!empty($where)) {
        $whereSql = ' WHERE ' . implode(' AND ', $where);
    }

    $countSql = 'SELECT COUNT(*) FROM `books`' . $whereSql;
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $totalMatched = (int) $countStmt->fetchColumn();

    if ($totalMatched === 0) {
        $totalPages = 1;
        $currentPage = 1;
        $books = [];
    } else {
        $totalPages = (int) ceil($totalMatched / $perPage);
        $currentPage = min($requestedPage, $totalPages);
        $offset = ($currentPage - 1) * $perPage;

        $sql = 'SELECT `id`, `title`, `content`, `created_at`, `pages` FROM `books`'
            . $whereSql
            . ' ORDER BY ' . $allowedSorts[$sort]
            . ' LIMIT :limit OFFSET :offset';

        $stmt = $pdo->prepare($sql);
        foreach ($params as $placeholder => $value) {
            $stmt->bindValue($placeholder, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $books = $stmt->fetchAll();
    }
}

function buildCatalogPageUrl(
    int $targetPage,
    string $q,
    ?int $pagesFilter,
    string $lengthType,
    string $dateFilter,
    string $sort
): string {
    $query = ['page' => $targetPage];
    if ($q !== '') {
        $query['q'] = $q;
    }
    if ($pagesFilter !== null) {
        $query['pages'] = $pagesFilter;
    }
    if ($lengthType !== 'all') {
        $query['length_type'] = $lengthType;
    }
    if ($dateFilter !== '') {
        $query['date'] = $dateFilter;
    }
    if ($sort !== 'new') {
        $query['sort'] = $sort;
    }

    return 'catalog.php?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
}

$booksCount = getBooksCount($books);
$avgTitleLen = getAverageTitleLength($books);
$avgPages = getAveragePages($books);
?>
<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Книги — <?= htmlspecialchars($siteTitle, ENT_QUOTES, 'UTF-8') ?></title>
        <link rel="stylesheet" href="styles.css" />
    </head>
    <body>
        <a class="skip" href="#main">К содержимому</a>
        <?php include __DIR__ . '/includes/header.php'; ?>
        <main class="guide" id="main">
            <h1>Книги</h1>

            <?php if (!empty($validationErrors)): ?>
                <div class="notice" role="alert">
                    <p><strong>Ошибка запроса (400):</strong></p>
                    <ul>
                        <?php foreach ($validationErrors as $err): ?>
                            <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form class="filters" action="catalog.php" method="get">
                <input type="hidden" name="page" value="1" />

                <label>Поиск по названию
                    <input
                        type="search"
                        name="q"
                        maxlength="100"
                        placeholder="Например, PHP"
                        value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>"
                    />
                </label>

                <label>Страниц (точно)
                    <input
                        type="number"
                        name="pages"
                        min="1"
                        placeholder="Например, 240"
                        value="<?= $pagesFilter !== null ? (int) $pagesFilter : '' ?>"
                    />
                </label>

                <label>Объём
                    <select name="length_type">
                        <option value="all" <?= $lengthType === 'all' ? 'selected' : '' ?>>Все</option>
                        <option value="short" <?= $lengthType === 'short' ? 'selected' : '' ?>>Короткие (до 150 стр.)</option>
                        <option value="long" <?= $lengthType === 'long' ? 'selected' : '' ?>>Объёмные (более 150 стр.)</option>
                    </select>
                </label>

                <label>Дата создания
                    <input
                        type="date"
                        name="date"
                        value="<?= htmlspecialchars($dateFilter, ENT_QUOTES, 'UTF-8') ?>"
                    />
                </label>

                <label>Порядок
                    <select name="sort">
                        <option value="new" <?= $sort === 'new' ? 'selected' : '' ?>>Сначала новые</option>
                        <option value="old" <?= $sort === 'old' ? 'selected' : '' ?>>Сначала старые</option>
                        <option value="title" <?= $sort === 'title' ? 'selected' : '' ?>>По названию</option>
                    </select>
                </label>

                <button type="submit">Найти</button>
                <a href="catalog.php">Сбросить</a>
            </form>

            <p class="meta">
                Всего по фильтру: <?= $totalMatched ?> ·
                На странице: <?= $booksCount ?> ·
                Средняя длина заголовка: <?= $avgTitleLen ?> симв. ·
                Среднее число страниц: <?= $avgPages ?>
            </p>

            <?php if (empty($validationErrors) && $totalMatched === 0): ?>
                <p class="notice">Ничего не найдено.</p>
            <?php endif; ?>

            <div class="grid">
                <?php foreach ($books as $book): ?>
                    <article class="card">
                        <span class="tag"><?= (int) $book['pages'] ?> стр.</span>
                        <?php if (isShortBook($book)): ?>
                            <span class="tag">Короткая книга</span>
                        <?php endif; ?>
                        <h2>
                            <a href="detail.php?id=<?= (int) $book['id'] ?>">
                                <?= htmlspecialchars($book['title'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </h2>
                        <p class="meta">
                            <time datetime="<?= htmlspecialchars($book['created_at'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($book['created_at'], ENT_QUOTES, 'UTF-8') ?>
                            </time>
                        </p>
                        <p class="card-summary"><?= htmlspecialchars($book['content'], ENT_QUOTES, 'UTF-8') ?></p>
                        <a href="detail.php?id=<?= (int) $book['id'] ?>">Подробнее</a>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php if (empty($validationErrors) && $totalMatched > 0): ?>
                <nav aria-label="Пагинация">
                    <?php if ($currentPage > 1): ?>
                        <a href="<?= htmlspecialchars(buildCatalogPageUrl($currentPage - 1, $q, $pagesFilter, $lengthType, $dateFilter, $sort), ENT_QUOTES, 'UTF-8') ?>">Назад</a>
                    <?php endif; ?>

                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <?php if ($p === $currentPage): ?>
                            <span aria-current="page">Страница <?= $p ?> из <?= $totalPages ?></span>
                        <?php else: ?>
                            <a href="<?= htmlspecialchars(buildCatalogPageUrl($p, $q, $pagesFilter, $lengthType, $dateFilter, $sort), ENT_QUOTES, 'UTF-8') ?>">Стр. <?= $p ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($currentPage < $totalPages): ?>
                        <a href="<?= htmlspecialchars(buildCatalogPageUrl($currentPage + 1, $q, $pagesFilter, $lengthType, $dateFilter, $sort), ENT_QUOTES, 'UTF-8') ?>">Вперёд</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>

            <p class="notice">
                Учебный проект. Данные каталога загружаются из базы MySQL (`variant_08`).
                <a href="README.php">Инструкция</a>.
            </p>
        </main>
        <script src="catalog.js" defer></script>
        <?php include __DIR__ . '/includes/footer.php'; ?>
    </body>
</html>