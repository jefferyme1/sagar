<?php
namespace App\Core;

/**
 * Config - loads app/config.php once and exposes values by dot-key.
 * Allows a stub during web installer when config.php is not yet present.
 */
class Config
{
    private static ?array $data = null;

    public static function get(?string $key = null)
    {
        if (self::$data === null) {
            $path = dirname(__DIR__) . '/config.php';
            if (is_file($path)) {
                self::$data = require $path;
                if (self::looksUnconfigured(self::$data) && !self::isInstallerContext()) {
                    $base = self::detectWebBasePath();
                    header('Location: ' . $base . '/install.php');
                    exit;
                }
            } elseif (self::isInstallerContext()) {
                self::$data = self::installerStub();
            } else {
                $base = self::detectWebBasePath();
                header('Location: ' . $base . '/install.php');
                exit;
            }
        }
        if ($key === null) {
            return self::$data;
        }
        return self::$data[$key] ?? null;
    }

    /** Force reload after installer writes config.php. */
    public static function reload(): void
    {
        self::$data = null;
    }

    /** @param array<string,mixed> $data */
    private static function looksUnconfigured(array $data): bool
    {
        $db = $data['database'] ?? [];
        if (!is_array($db)) {
            return true;
        }
        foreach (['host', 'name', 'user'] as $k) {
            $v = trim((string)($db[$k] ?? ''));
            if ($v === '' || str_starts_with($v, 'YOUR_')) {
                return true;
            }
        }
        $pass = (string)($db['pass'] ?? '');
        if (str_starts_with($pass, 'YOUR_')) {
            return true;
        }
        return false;
    }

    public static function isInstallerContext(): bool
    {
        $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
        if (str_ends_with($script, '/install.php') || $script === 'install.php') {
            return true;
        }
        $route = (string)($_GET['route'] ?? '');
        if ($route === 'install') {
            return true;
        }
        $path = (string)($_GET['_path'] ?? '');
        return $path === 'install' || str_starts_with($path, 'install/');
    }

    private static function detectWebBasePath(): string
    {
        $script = $_SERVER['SCRIPT_NAME'] ?? ($_SERVER['PHP_SELF'] ?? '/index.php');
        $dir = str_replace('\\', '/', dirname($script));
        return ($dir === '/' || $dir === '.') ? '' : rtrim($dir, '/');
    }

    /** @return array<string,mixed> */
    private static function installerStub(): array
    {
        return [
            'database' => [
                'host' => '127.0.0.1',
                'port' => '3306',
                'name' => 'not_installed',
                'user' => 'not_installed',
                'pass' => '',
            ],
            'app' => [
                'name' => 'GDP Portal',
                'url' => '',
                'timezone' => 'Europe/London',
                'env' => 'local',
                'allow_force_reinstall' => true,
                'trusted_proxies' => false,
                'mfa_optional_framework' => true,
                'malware_scan_required' => false,
                'demo_mode' => false,
            ],
            'features' => [
                'experimental_ai' => false,
                'experimental_accounting' => false,
                'experimental_qr_labels' => false,
                'experimental_cold_chain_imports' => false,
            ],
        ];
    }
}
