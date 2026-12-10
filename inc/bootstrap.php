<?php
/**
 * Wazobia Deli Kitchen — core bootstrap.
 * Plain PHP 8+, PDO (MySQL or SQLite). No framework.
 */
declare(strict_types=1);

define('WDK_ROOT', dirname(__DIR__));
define('WDK_VERSION', '1.0.0');

if (!is_file(WDK_ROOT . '/config.php')) {
    $inRoot = realpath(dirname($_SERVER['SCRIPT_FILENAME'] ?? '')) === realpath(WDK_ROOT);
    header('Location: ' . ($inRoot ? '' : '../') . 'install.php');
    exit;
}

$config = require WDK_ROOT . '/config.php';
define('WDK_CONFIG', $config);

date_default_timezone_set($config['timezone'] ?? 'America/New_York');
error_reporting(E_ALL);
ini_set('display_errors', !empty($config['debug']) ? '1' : '0');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('wdk_sess');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    session_start();
}

require __DIR__ . '/db.php';
require __DIR__ . '/functions.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/migrate.php';
