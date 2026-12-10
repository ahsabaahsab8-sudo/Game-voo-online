<?php
/**
 * EarnTimes InfoTech - bootstrap (config, DB, helpers entry point)
 */
error_reporting(E_ALL);
ini_set('display_errors', '0');
define('ROOT', dirname(__DIR__));
define('APP_VERSION', '1.2.0');
if (PHP_VERSION_ID < 70400) { http_response_code(500); die('PHP 7.4 or newer is required.'); }

$__dir = dirname(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php'));
if (defined('IN_SUBDIR')) { $__dir = dirname($__dir); }
define('BASE_PATH', rtrim($__dir === '.' ? '' : $__dir, '/'));

require __DIR__ . '/functions.php';

if (!defined('NO_CONFIG')) {
    if (!is_file(ROOT . '/config.php')) {
        header('Location: ' . BASE_PATH . '/install/');
        exit;
    }
    require ROOT . '/config.php';
    try {
        db();
    } catch (Throwable $e) {
        http_response_code(500);
        die('Database connection failed. Check config.php');
    }
}
