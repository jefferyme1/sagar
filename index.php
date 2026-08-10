<?php
/**
 * Front Controller
 *
 * Two kinds of incoming requests, both rewritten here by .htaccess:
 *  - Legacy:  /name.php?x=y          -> index.php?route=name&x=y
 *  - Pretty:  /supplier/5/edit       -> index.php?_path=supplier/5/edit
 *
 * Either way we end up dispatching the same Controller/action.
 */

require_once __DIR__ . '/app/bootstrap.php';

use App\Core\Router;

// Baseline security headers (Phase 0)
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; img-src 'self' data: https:; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; font-src 'self' https://cdn.jsdelivr.net data:; frame-ancestors 'self'");
}

$router = new Router();
(require __DIR__ . '/app/routes.php')($router);

if (isset($_GET['_path'])) {
    $route = $router->matchPretty((string)$_GET['_path']);
    if ($route === null) {
        http_response_code(404);
        include __DIR__ . '/app/Views/errors/404.php';
        exit;
    }
} else {
    $route = $_GET['route'] ?? 'dashboard';
}

$router->dispatch($route);
