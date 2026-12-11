<?php

declare(strict_types=1);

$siteTitle = 'Библиотека практикумов';

$dbHost = '127.0.0.1';
$dbName = 'variants_08';
$dbUser = 'root';
$dbPass = 'root';
$dbCharset = 'utf8mb4';

$dsn = "mysql:host={$dbHost};dbname={$dbName};charset={$dbCharset}";

$pdoOptions = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, $pdoOptions);
} catch (PDOException $e) {
    http_response_code(500);
    exit('Ошибка подключения к базе данных.');
}