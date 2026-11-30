<?php
/**
 * PDO Database Connection & Configuration Loader
 */

if (!defined('VISIONDESK_ROOT')) {
    define('VISIONDESK_ROOT', dirname(__DIR__));
}

function app_config(): array
{
    static $config = null;
    if ($config === null) {
        $configFile = VISIONDESK_ROOT . '/config/config.php';
        if (!file_exists($configFile)) {
            $configFile = VISIONDESK_ROOT . '/config/config.example.php';
        }
        $config = require $configFile;
        date_default_timezone_set($config['timezone'] ?? 'Asia/Kolkata');
    }
    return $config;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $cfg = app_config()['db'];
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $cfg['host'],
        $cfg['port'],
        $cfg['name'],
        $cfg['charset'] ?? 'utf8mb4'
    );

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], $options);
        $pdo->exec("SET time_zone = '+05:30'");
    } catch (PDOException $e) {
        error_log('Database connection failed: ' . $e->getMessage());
        http_response_code(500);
        exit('Unable to connect to the database. Please check configuration.');
    }

    return $pdo;
}
