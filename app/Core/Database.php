<?php
namespace App\Core;

use PDO;
use PDOException;

/**
 * Database - PDO singleton wrapper.
 * Replaces the old global db() function with a proper MVC service.
 */
class Database
{
    private static ?PDO $instance = null;

    public static function connection(): PDO
    {
        if (self::$instance === null) {
            $cfg = Config::get('database');
            try {
                $port = $cfg['port'] ?? '3306';
                $dsn = "mysql:host={$cfg['host']};port={$port};dbname={$cfg['name']};charset=utf8mb4";
                self::$instance = new PDO($dsn, $cfg['user'], $cfg['pass'], [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                die('<div style="color:#c0392b;background:#fdf0ed;border:1px solid #e74c3c;padding:20px;margin:40px auto;max-width:600px;font-family:sans-serif;border-radius:6px;">'
                    . '<h3>&#9888; Database Connection Error</h3>'
                    . '<p><strong>' . htmlspecialchars($e->getMessage()) . '</strong></p>'
                    . '<p>Please check your <code>app/config.php</code> credentials.</p>'
                    . '</div>');
            }
        }
        return self::$instance;
    }
}
