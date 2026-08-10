<?php
namespace App\Core;

/**
 * Url - builds front-controller URLs for a route name.
 *
 * Every route now has a "pretty" REST-ish path (see app/routeMap.php),
 * e.g. route "supplier_edit" -> "/supplier/5/edit". {placeholder}
 * segments in the pattern are filled from $query; any leftover $query
 * keys that aren't placeholders are appended as a query string.
 *
 * If a route has no pretty pattern registered (shouldn't normally
 * happen - every route in routeMap.php has one, even if it's the
 * empty string for the site root), this falls back to the legacy
 * "route.php?..." form so nothing ever breaks.
 */
class Url
{
    /** @var array<string,string>|null */
    private static ?array $map = null;

    /** @var string|null */
    private static ?string $basePath = null;

    private static function map(): array
    {
        if (self::$map === null) {
            self::$map = require dirname(__DIR__) . '/routeMap.php';
        }
        return self::$map;
    }

    /**
     * Detects the sub-path the app is installed under (e.g. "/projects/8"
     * for a cPanel subfolder install, or "" when installed at the domain
     * root) from SCRIPT_NAME, which reflects index.php's real filesystem
     * location even when the request went through a "pretty" rewritten
     * URL. Every generated URL (nav links, form actions, redirects,
     * asset paths) must be prefixed with this so the app works no matter
     * where it's deployed, instead of assuming it lives at the domain
     * root.
     */
    public static function base(): string
    {
        if (self::$basePath === null) {
            $script = $_SERVER['SCRIPT_NAME'] ?? ($_SERVER['PHP_SELF'] ?? '/index.php');
            $dir    = str_replace('\\', '/', dirname($script));
            self::$basePath = ($dir === '/' || $dir === '.') ? '' : rtrim($dir, '/');
        }
        return self::$basePath;
    }

    public static function to(string $route, array $query = []): string
    {
        $pattern = self::map()[$route] ?? null;

        if ($pattern === null) {
            // Unknown route (shouldn't happen) - fall back to legacy form.
            $url = $route . '.php';
            if (!empty($query)) {
                $url .= '?' . http_build_query($query);
            }
            return $url;
        }

        $segments = $pattern === '' ? [] : explode('/', $pattern);
        $used     = [];
        $path     = [];
        foreach ($segments as $seg) {
            if ($seg !== '' && $seg[0] === '{' && substr($seg, -1) === '}') {
                $key = substr($seg, 1, -1);
                $used[$key] = true;
                $path[] = rawurlencode((string)($query[$key] ?? ''));
            } else {
                $path[] = $seg;
            }
        }

        $url = self::base() . '/' . implode('/', array_filter($path, fn($s) => $s !== ''));
        $remaining = array_diff_key($query, $used);
        if (!empty($remaining)) {
            $url .= '?' . http_build_query($remaining);
        }
        return $url;
    }

    public static function asset(string $path): string
    {
        return self::base() . '/assets/' . ltrim($path, '/');
    }
}
