<?php
/**
 * CryptoVault Database Connection Factory
 * Creates and returns a singleton PDO connection.
 *
 * On connection failure it returns a generic message to the browser
 * and writes the real reason to backend/logs/db-error.log so you can
 * debug on a live host without leaking credentials to visitors.
 */

if (!defined('CV_DEBUG')) {
    define('CV_DEBUG', false); // set true only while debugging locally
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $config = require __DIR__ . '/config.php';
    $dsn = "mysql:host={$config['db_host']};dbname={$config['db_name']};charset=utf8mb4";

    try {
        $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        @file_put_contents(
            __DIR__ . '/../logs/db-error.log',
            '[' . date('Y-m-d H:i:s') . '] ' . $e->getMessage() . "\n",
            FILE_APPEND
        );
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => false,
            'message' => CV_DEBUG
                ? 'Database connection failed: ' . $e->getMessage()
                : 'Database connection failed. Check backend/config/config.php credentials.'
        ]);
        exit;
    }
}
