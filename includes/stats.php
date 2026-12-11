<?php

function getBooksCount(array $books): int
{
    return count($books);
}

function getAverageTitleLength(array $books): float
{
    $count = count($books);
    if ($count === 0) {
        return 0.0;
    }

    $totalLength = 0;
    foreach ($books as $book) {
        $totalLength += mb_strlen((string) ($book['title'] ?? ''), 'UTF-8');
    }

    return round($totalLength / $count, 1);
}

function getAveragePages(array $books): float
{
    $count = count($books);
    if ($count === 0) {
        return 0.0;
    }

    $totalPages = 0;
    foreach ($books as $book) {
        $totalPages += (int) ($book['pages'] ?? 0);
    }

    return round($totalPages / $count, 1);
}

function isShortBook(array $book, int $maxPages = 150): bool
{
    return ((int) ($book['pages'] ?? 0)) <= $maxPages;
}