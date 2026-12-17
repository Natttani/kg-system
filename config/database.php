<?php
require_once __DIR__ . '/config.php';

try {
    $pdo = new PDO('sqlite:' . DB_PATH);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA journal_mode = WAL');
} catch (PDOException $exception) {
    http_response_code(500);
    exit('Не удалось открыть SQLite. Проверьте наличие расширения pdo_sqlite и права на запись в папку database. Подробности: ' . e($exception->getMessage()));
}
