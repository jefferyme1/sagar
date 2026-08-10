<?php
namespace App\Core;

/**
 * Config - loads app/config.php once and exposes values by dot-key.
 */
class Config
{
    private static ?array $data = null;

    public static function get(?string $key = null)
    {
        if (self::$data === null) {
            self::$data = require dirname(__DIR__) . '/config.php';
        }
        if ($key === null) {
            return self::$data;
        }
        return self::$data[$key] ?? null;
    }
}
