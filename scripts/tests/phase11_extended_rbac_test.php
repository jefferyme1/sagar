<?php
/**
 * Phase 1.1 — Extended RBAC enforcement (Commercial Pilot).
 * Run: php scripts/tests/phase11_extended_rbac_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
require_once $root . '/app/bootstrap.php';

use App\Core\Database;
use App\Core\Session;
use App\Helpers\Auth;
use App\Services\PermissionSeeder;

$db = Database::connection();
$failures = 0;
$pass = static function (string $n): void { echo "PASS  {$n}\n"; };
$fail = static function (string $n, string $why) use (&$failures): void {
    echo "FAIL  {$n}: {$why}\n";
    $failures++;
};

Session::start();
Auth::clearCaches();

$mkUser = static function (string $role, string $email) use ($db): int {
    $stmt = $db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $id = (int)$stmt->fetchColumn();
    if ($id > 0) {
        $db->prepare("UPDATE users SET role=?, status='active' WHERE id=?")->execute([$role, $id]);
        return $id;
    }
    $db->prepare(
        "INSERT INTO users (name, email, password, role, status, created_at)
         VALUES (?,?,?,?, 'active', NOW())"
    )->execute([
        'RBAC Test ' . $role,
        $email,
        password_hash('RbactTest!2026', PASSWORD_DEFAULT),
        $role,
    ]);
    return (int)$db->lastInsertId();
};

$asUser = static function (int $userId, string $role): void {
    Auth::clearCaches();
    Session::set('user_id', $userId);
    Session::set('user_role', $role);
    Session::set('user_name', 'test');
};

// Ensure extended columns exist
try {
    $db->query('SELECT can_release, can_sign, can_approve, can_void, can_export, can_override FROM permissions LIMIT 1');
    $pass('extended_columns_present');
} catch (Throwable $e) {
    $fail('extended_columns_present', $e->getMessage());
    echo "SKIP remaining — migrate to floor 285+\n";
    exit(1);
}

$adminId = $mkUser('admin', 'rbac_admin_p11@test.local');
$warehouseId = $mkUser('warehouse', 'rbac_wh_p11@test.local');
$viewerId = $mkUser('viewer', 'rbac_viewer_p11@test.local');
$rpId = $mkUser('rp', 'rbac_rp_p11@test.local');

PermissionSeeder::seedForUser($warehouseId, 'warehouse');
PermissionSeeder::seedForUser($viewerId, 'viewer');
PermissionSeeder::seedForUser($rpId, 'rp');

// Admin: CRUD ok; regulated denied without RP / flags
$asUser($adminId, 'admin');
if (Auth::hasAccess('dispatches', 'view') && Auth::hasAccess('dispatches', 'edit')) {
    $pass('admin_crud_allowed');
} else {
    $fail('admin_crud_allowed', 'admin should retain CRUD');
}
if (!Auth::hasAccess('dispatches', 'release') && !Auth::hasAccess('dispatches', 'sign')
    && !Auth::hasAccess('dispatches', 'approve') && !Auth::hasAccess('customers', 'override')) {
    $pass('admin_regulated_denied_without_rp');
} else {
    $fail('admin_regulated_denied_without_rp', 'admin must not auto-pass regulated actions');
}

// Warehouse: can approve+sign GRN; cannot release dispatch / override
$asUser($warehouseId, 'warehouse');
if (Auth::hasAccess('goods_receivings', 'approve') && Auth::hasAccess('goods_receivings', 'sign')) {
    $pass('warehouse_grn_approve_sign');
} else {
    $fail('warehouse_grn_approve_sign', 'seed should grant GRN approve+sign');
}
if (!Auth::hasAccess('dispatches', 'release') && !Auth::hasAccess('dispatches', 'sign')) {
    $pass('warehouse_dispatch_release_denied');
} else {
    $fail('warehouse_dispatch_release_denied', 'warehouse must not release/sign dispatch');
}
if (!Auth::hasAccess('customers', 'override')) {
    $pass('warehouse_override_denied');
} else {
    $fail('warehouse_override_denied', 'warehouse must not override trade');
}

// Viewer: write/export denied
$asUser($viewerId, 'viewer');
if (Auth::hasAccess('dispatches', 'view')
    && !Auth::hasAccess('dispatches', 'edit')
    && !Auth::hasAccess('dispatches', 'release')
    && !Auth::hasAccess('dispatches', 'export')
    && !Auth::hasAccess('capas', 'approve')) {
    $pass('viewer_write_and_export_denied');
} else {
    $fail('viewer_write_and_export_denied', 'viewer leak');
}

// RP: regulated ok via role authority + seed flags
$asUser($rpId, 'rp');
if (Auth::hasAccess('dispatches', 'release')
    && Auth::hasAccess('dispatches', 'sign')
    && Auth::hasAccess('capas', 'approve')
    && Auth::hasAccess('customers', 'override')
    && Auth::hasAccess('dispatches', 'void')
    && Auth::hasAccess('reports', 'export')) {
    $pass('rp_regulated_allowed');
} else {
    $fail('rp_regulated_allowed', 'RP should pass regulated gates');
}

// Explicit flag without RP role: upsert can_release for viewer on dispatches
$db->prepare(
    "INSERT INTO permissions
        (user_id, module_slug, can_view, can_create, can_edit, can_delete,
         can_submit, can_approve, can_release, can_sign, can_void, can_export, can_override)
     VALUES (?,?,1,0,0,0,0,0,1,0,0,0,0)
     ON DUPLICATE KEY UPDATE can_release=1, can_view=1"
)->execute([$viewerId, 'dispatches']);
// Fallback if unique key differs
$chk = $db->prepare("SELECT id FROM permissions WHERE user_id=? AND module_slug='dispatches'");
$chk->execute([$viewerId]);
if (!$chk->fetch()) {
    $db->prepare(
        "INSERT INTO permissions
            (user_id, module_slug, can_view, can_create, can_edit, can_delete,
             can_submit, can_approve, can_release, can_sign, can_void, can_export, can_override)
         VALUES (?,?,1,0,0,0,0,0,1,0,0,0,0)"
    )->execute([$viewerId, 'dispatches']);
} else {
    $db->prepare(
        "UPDATE permissions SET can_release=1, can_view=1 WHERE user_id=? AND module_slug='dispatches'"
    )->execute([$viewerId]);
}
Auth::clearCaches();
$asUser($viewerId, 'viewer');
if (Auth::hasAccess('dispatches', 'release')) {
    $pass('explicit_flag_allows_regulated');
} else {
    $fail('explicit_flag_allows_regulated', 'explicit can_release should allow');
}
// cleanup flag
$db->prepare(
    "UPDATE permissions SET can_release=0 WHERE user_id=? AND module_slug='dispatches'"
)->execute([$viewerId]);

// No CRUD fallback: warehouse with edit on dispatches but release=0
$asUser($warehouseId, 'warehouse');
$row = $db->prepare("SELECT can_edit, can_release FROM permissions WHERE user_id=? AND module_slug='dispatches'");
$row->execute([$warehouseId]);
$r = $row->fetch(PDO::FETCH_ASSOC) ?: [];
if ((int)($r['can_edit'] ?? 0) === 1 && (int)($r['can_release'] ?? 0) === 0
    && !Auth::hasAccess('dispatches', 'release')) {
    $pass('no_edit_fallback_to_release');
} else {
    $fail('no_edit_fallback_to_release', 'edit leaked into release');
}

if (Auth::isRegulatedAction('release') && Auth::isRegulatedAction('witness') && !Auth::isRegulatedAction('edit')) {
    $pass('regulated_action_helper');
} else {
    $fail('regulated_action_helper', 'isRegulatedAction mismatch');
}

echo $failures === 0 ? "\nALL PASSED\n" : "\n{$failures} FAILED\n";
exit($failures === 0 ? 0 : 1);
