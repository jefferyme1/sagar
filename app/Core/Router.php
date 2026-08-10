<?php
namespace App\Core;

/**
 * Router - maps a route name (the legacy filename without ".php", e.g.
 * "supplier_view", "invoice_add") to a [ControllerClass, action] pair,
 * and ALSO maps a "pretty" path pattern (e.g. "supplier/{id}/edit") to
 * that same route name.
 *
 * Two ways a request reaches dispatch():
 *  1. Legacy: public/.htaccess rewrites GET /supplier_view.php?id=5
 *     -> GET /index.php?route=supplier_view&id=5 (still works forever,
 *     every old bookmark/link/README instruction keeps working).
 *  2. Pretty: public/.htaccess rewrites GET /supplier/5
 *     -> GET /index.php?prettypath=supplier/5 ; matchPretty() below
 *     resolves that path against the registered patterns, merges any
 *     {placeholder} segments into $_GET, and dispatches the same
 *     route name / Controller / action as the legacy URL would have.
 */
class Router
{
    /** @var array<string, array{0:class-string,1:string}> */
    private array $routes = [];

    /** @var array<int, array{pattern:string, routeName:string, segments:array}> */
    private array $prettyRoutes = [];

    public function map(string $routeName, string $controllerClass, string $action = 'index', ?string $prettyPattern = null): void
    {
        $this->routes[$routeName] = [$controllerClass, $action];

        if ($prettyPattern !== null) {
            $this->prettyRoutes[] = [
                'pattern'   => $prettyPattern,
                'routeName' => $routeName,
                // '' (root, e.g. dashboard) has zero segments.
                'segments'  => $prettyPattern === '' ? [] : explode('/', $prettyPattern),
            ];
        }
    }

    /**
     * Build the pretty-path URL for a route name, filling in
     * {placeholder} segments from $query. Any leftover $query keys
     * that weren't consumed by a placeholder are returned as a query
     * string suffix. Returns null if the route has no pretty pattern
     * (caller should fall back to the legacy "name.php" form).
     */
    public function prettyUrl(string $routeName, array $query = []): ?string
    {
        foreach ($this->prettyRoutes as $pr) {
            if ($pr['routeName'] !== $routeName) {
                continue;
            }
            $segments = $pr['segments'];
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
            $url = \App\Core\Url::base() . '/' . implode('/', array_filter($path, fn($s) => $s !== ''));
            $remaining = array_diff_key($query, $used);
            if (!empty($remaining)) {
                $url .= '?' . http_build_query($remaining);
            }
            return $url;
        }
        return null;
    }

    /**
     * Try to match a request path (e.g. "supplier/5/edit") against the
     * registered pretty patterns. On success, merges extracted
     * placeholder values into $_GET and returns the resolved route
     * name. Returns null if nothing matches.
     */
    public function matchPretty(string $path): ?string
    {
        $path = trim($path, '/');
        $reqSegments = $path === '' ? [] : explode('/', $path);

        foreach ($this->prettyRoutes as $pr) {
            $patSegments = array_values(array_filter(
                $pr['segments'],
                fn($s) => $s !== ''
            ));

            if (count($patSegments) !== count($reqSegments)) {
                continue;
            }

            $params = [];
            $matched = true;
            foreach ($patSegments as $i => $seg) {
                $reqSeg = $reqSegments[$i];
                if ($seg !== '' && $seg[0] === '{' && substr($seg, -1) === '}') {
                    $key = substr($seg, 1, -1);
                    if ($reqSeg === '') {
                        $matched = false;
                        break;
                    }
                    $params[$key] = $reqSeg;
                } elseif ($seg !== $reqSeg) {
                    $matched = false;
                    break;
                }
            }

            if ($matched) {
                foreach ($params as $k => $v) {
                    $_GET[$k] = $v;
                }
                return $pr['routeName'];
            }
        }

        return null;
    }

    public function dispatch(string $routeName): void
    {
        $routeName = preg_replace('/[^a-zA-Z0-9_]/', '', $routeName) ?: 'dashboard';

        if (!isset($this->routes[$routeName])) {
            http_response_code(404);
            include dirname(__DIR__) . '/Views/errors/404.php';
            return;
        }

        [$controllerClass, $action] = $this->routes[$routeName];
        $controller = new $controllerClass();
        $method     = $action . 'Action';

        if (!method_exists($controller, $method)) {
            http_response_code(404);
            echo '404 Not Found: unknown action ' . htmlspecialchars($method);
            return;
        }

        // Expose the resolved route name globally so views (nav
        // highlighting, breadcrumbs) work the same regardless of
        // whether the request arrived via a legacy .php URL or a
        // pretty path.
        $_GET['route'] = $routeName;

        $controller->$method();
    }
}
