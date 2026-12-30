<?php
declare(strict_types=1);

define('FP_DB_HOST', '127.0.0.1');
define('FP_DB_NAME', 'forcepride');
define('FP_DB_USER', 'root');
define('FP_DB_PASS', '');
define('FP_DB_CHARSET', 'utf8mb4');

function fp_get_pdo(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        FP_DB_HOST,
        FP_DB_NAME,
        FP_DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, FP_DB_USER, FP_DB_PASS, $options);
    } catch (PDOException $e) {
        error_log('FORCEPRIDE DB connection error: ' . $e->getMessage());
        http_response_code(500);
        exit('Database service is currently unavailable.');
    }

    return $pdo;
}
