<?php
/**
 * Bootstrap - autoloading, session start, timezone, helper functions.
 * Included by public/index.php (the single front controller).
 */

spl_autoload_register(function ($class) {
    $prefix  = 'App\\';
    $baseDir = __DIR__ . '/';

    if (strncmp($prefix, $class, strlen($prefix)) !== 0) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file     = $baseDir . str_replace('\\', '/', $relative) . '.php';
    if (file_exists($file)) {
        require $file;
    }
});

require_once __DIR__ . '/Helpers/functions.php';

use App\Core\Config;
use App\Core\Session;

$configPath = dirname(__DIR__) . '/config.php';
if (file_exists($configPath)) {
    try {
        $appCfg = Config::get('app');
        date_default_timezone_set($appCfg['timezone'] ?? 'Europe/London');
    } catch (\Throwable $e) {
        date_default_timezone_set('Europe/London');
    }
} else {
    date_default_timezone_set('Europe/London');
}

Session::start();
