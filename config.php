<?php
// Database connection settings. Change these (especially DB_USER / DB_PASS) before deployment.
define('DB_HOST', 'localhost');
define('DB_NAME', 'car_rental');
define('DB_USER', 'root');
define('DB_PASS', '');

// Keep PHP and MySQL on the same clock so reservation checks and NOW() agree.
date_default_timezone_set('Africa/Cairo');

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '" . date('P') . "'"
                ]
            );
        } catch (PDOException $ex) {
            // Never show connection details (host / user) to visitors.
            error_log('DB connection failed: ' . $ex->getMessage());
            http_response_code(500);
            exit('Database connection error. Please try again later.');
        }
    }
    return $pdo;
}
