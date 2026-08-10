<?php
/**
 * Dev-only router for `php -S`.
 * Mimics Apache rewrite + blocks direct /uploads access.
 */
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');

// Block direct access to uploads, app source, logs
if (preg_match('#^/(uploads|app|logs)(/|$)#', $uri)) {
    http_response_code(403);
    header('Content-Type: text/plain');
    echo "Forbidden. Use /file/download?path=uploads/... for authenticated file access.\n";
    return true;
}

// Serve real public files (assets) directly
if ($uri !== '/' && file_exists(__DIR__ . $uri) && !is_dir(__DIR__ . $uri)) {
    return false;
}

if (preg_match('#^/([A-Za-z0-9_]+)\.php$#', $uri, $m)) {
    $_GET['route'] = $m[1];
} else {
    $_GET['_path'] = ltrim($uri, '/');
}

require __DIR__ . '/index.php';
