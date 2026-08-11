<?php
/**
 * Programme C2 — Lookup suggest requires module view.
 * Run: php scripts/tests/lookup_module_view_c2_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
require_once $root . '/app/bootstrap.php';

use App\Core\Database;
use App\Core\Session;
use App\Helpers\Auth;

$db = Database::connection();
$failures = 0;
$pass = static function (string $n): void {
    echo "PASS  {$n}\n";
};
$fail = static function (string $n, string $why) use (&$failures): void {
    echo "FAIL  {$n}: {$why}\n";
    $failures++;
};

$src = file_get_contents($root . '/app/Controllers/LookupController.php');
$map = [
    'products' => 'products',
    'batches' => 'stock_batches',
    'customers' => 'customers',
    'suppliers' => 'suppliers',
];
foreach ($map as $method => $module) {
    if (preg_match(
        '/function ' . $method . '\(string \$q, int \$limit\): array\s*\{(.{0,200})/s',
        $src,
        $m
    ) && str_contains($m[1], "hasAccess('{$module}', 'view')")) {
        $pass("lookup_{$method}_requires_{$module}_view");
    } else {
        $fail("lookup_{$method}_requires_{$module}_view", $m[1] ?? '');
    }
}

$email = 'lookup-c2@example.local';
$uid = (int)$db->query('SELECT id FROM users WHERE email=' . $db->quote($email))->fetchColumn();
if ($uid <= 0) {
    $db->prepare('INSERT INTO users (name, email, password, role, status) VALUES (?,?,?,?,?)')
        ->execute(['Lookup C2', $email, password_hash('x', PASSWORD_DEFAULT), 'staff', 'active']);
    $uid = (int)$db->lastInsertId();
}
$db->prepare('DELETE FROM permissions WHERE user_id=?')->execute([$uid]);
$db->prepare(
    'INSERT INTO permissions
      (user_id, module_slug, can_view, can_create, can_edit, can_delete,
       can_submit, can_approve, can_release, can_sign, can_void, can_export, can_override)
     VALUES (?,?,1,0,0,0, 0,0,0,0,0,0,0)'
)->execute([$uid, 'products']);

$ref = new ReflectionClass(Auth::class);
$cache = $ref->getProperty('permCache');
$cache->setAccessible(true);
$cache->setValue(null, []);

Session::start();
Session::set('user_id', $uid);
Session::set('user_role', 'staff');
Session::set('user_name', 'Lookup C2');

if (Auth::hasAccess('products', 'view')
    && !Auth::hasAccess('customers', 'view')
    && !Auth::hasAccess('suppliers', 'view')
    && !Auth::hasAccess('stock_batches', 'view')
) {
    $pass('auth_products_only_view');
} else {
    $fail('auth_products_only_view', '');
}

echo $failures === 0
    ? "\nALL LOOKUP C2 TESTS PASSED\n"
    : "\n{$failures} FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
