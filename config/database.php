<?php
/**
 * SmartSale AI — подключение к базе данных
 * PDO + prepared statements (ЛЗ 7 — защита от SQL-инъекций)
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'smartsale_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // В production логируй ошибку, не показывай детали пользователю
            error_log('DB connection failed: ' . $e->getMessage());
            die(json_encode(['error' => 'Ошибка подключения к базе данных']));
        }
    }
    return $pdo;
}
