<?php
/**
 * Programme B — requireRp() Admin ≠ RP.
 * Run: php scripts/tests/require_rp_admin_neq_rp_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
require_once $root . '/app/bootstrap.php';

use App\Core\Database;
use App\Core\Session;
use App\Helpers\Auth;
use App\Services\AuthorityDelegationService;

$db = Database::connection();
$failures = 0;
$pass = static function (string $n): void {
    echo "PASS  {$n}\n";
};
$fail = static function (string $n, string $why) use (&$failures): void {
    echo "FAIL  {$n}: {$why}\n";
    $failures++;
};

$ctrl = file_get_contents($root . '/app/Core/Controller.php');
$rpSlice = '';
if (preg_match('/protected function requireRp\(\): void\s*\{(.*?)\n    \}/s', $ctrl, $m)) {
    $rpSlice = $m[1];
}
if (str_contains($rpSlice, 'hasRpAuthority(false)')
    && !str_contains($rpSlice, 'hasRpAuthority(true)')
) {
    $pass('requireRp_uses_hasRpAuthority_false');
} else {
    $fail('requireRp_uses_hasRpAuthority_false', $rpSlice);
}

// Admin tooling still role-gated (not requireRp)
$userCtrl = file_get_contents($root . '/app/Controllers/UserController.php');
$permCtrl = file_get_contents($root . '/app/Controllers/PermissionController.php');
$siteCtrl = file_get_contents($root . '/app/Controllers/SiteSettingController.php');
if (substr_count($userCtrl, "requireRole('admin')") >= 1
    && substr_count($permCtrl, "requireRole('admin')") >= 1
    && substr_count($siteCtrl, "requireRole('admin')") >= 1
    && !str_contains($userCtrl, 'requireRp()')
    && !str_contains($permCtrl, 'requireRp()')
) {
    $pass('admin_tooling_still_requireRole_admin');
} else {
    $fail('admin_tooling_still_requireRole_admin', '');
}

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
        'RP Gate Test ' . $role,
        $email,
        password_hash('RpGate!2026', PASSWORD_DEFAULT),
        $role,
    ]);
    return (int)$db->lastInsertId();
};

$asUser = static function (int $userId, string $role): void {
    Auth::clearCaches();
    Session::start();
    Session::set('user_id', $userId);
    Session::set('user_role', $role);
    Session::set('user_name', 'rp-gate-test');
};

Session::start();

$adminId = $mkUser('admin', 'rp-gate-admin@example.local');
$rpId = $mkUser('rp', 'rp-gate-rp@example.local');
$deputyId = $mkUser('deputy_rp', 'rp-gate-deputy@example.local');
$staffId = $mkUser('staff', 'rp-gate-staff@example.local');

$asUser($adminId, 'admin');
if (!Auth::hasRpAuthority(false) && Auth::hasRpAuthority(true)) {
    $pass('admin_without_rp_authority_denied_for_requireRp');
} else {
    $fail('admin_without_rp_authority_denied_for_requireRp', 'admin must fail hasRpAuthority(false)');
}

$asUser($rpId, 'rp');
if (Auth::hasRpAuthority(false)) {
    $pass('rp_allowed');
} else {
    $fail('rp_allowed', '');
}

$asUser($deputyId, 'deputy_rp');
if (Auth::hasRpAuthority(false)) {
    $pass('deputy_rp_allowed');
} else {
    $fail('deputy_rp_allowed', '');
}

// Active valid delegation for staff
$db->prepare("UPDATE authority_delegations SET status='revoked', revoked_at=NOW() WHERE delegate_user_id=? AND status='active'")
    ->execute([$staffId]);
$db->prepare(
    "INSERT INTO authority_delegations
      (delegator_user_id, delegate_user_id, authority, starts_on, ends_on, reason, status, created_at)
     VALUES (?,?, 'rp', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 7 DAY), ?, 'active', NOW())"
)->execute([$rpId, $staffId, 'Test RP delegation for requireRp gate suite']);

$asUser($staffId, 'staff');
if (Auth::hasRpAuthority(false) && AuthorityDelegationService::hasActiveRpDelegation($staffId)) {
    $pass('active_valid_delegation_allowed');
} else {
    $fail('active_valid_delegation_allowed', '');
}

// Expire / inactive
$db->prepare(
    "UPDATE authority_delegations SET status='expired', ends_on=DATE_SUB(CURDATE(), INTERVAL 1 DAY)
     WHERE delegate_user_id=? AND status='active'"
)->execute([$staffId]);
Auth::clearCaches();
if (!Auth::hasRpAuthority(false) && !AuthorityDelegationService::hasActiveRpDelegation($staffId)) {
    $pass('expired_inactive_delegation_denied');
} else {
    $fail('expired_inactive_delegation_denied', '');
}

// Company still has authorised RP users after policy change
$rpCount = (int)$db->query(
    "SELECT COUNT(*) FROM users WHERE status='active' AND role IN ('rp','deputy_rp')"
)->fetchColumn();
if ($rpCount >= 1) {
    $pass('company_retains_authorised_rp_users');
} else {
    $fail('company_retains_authorised_rp_users', 'would leave company without RP — STOP');
}

echo $failures === 0
    ? "\nALL REQUIRE-RP ADMIN-NEQ-RP TESTS PASSED\n"
    : "\n{$failures} FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
