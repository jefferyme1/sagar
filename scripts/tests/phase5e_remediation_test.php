<?php
/**
 * Phase 5e checks: MFA TOTP, activity_log append-only, RP delegation.
 * Run: php scripts/tests/phase5e_remediation_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
require_once $root . '/app/bootstrap.php';

use App\Core\Database;
use App\Core\Session;
use App\Services\AuthorityDelegationService;
use App\Services\MfaService;

$db = Database::connection();
$failures = 0;
$pass = static function (string $n) { echo "PASS  {$n}\n"; };
$fail = static function (string $n, string $why) use (&$failures) {
    echo "FAIL  {$n}: {$why}\n";
    $failures++;
};

// MFA crypto
$secret = MfaService::generateSecret();
$code = null;
// Derive current code via reflection of verify by brute? Use internal: verify against generated from same algo - call verify with wrong then compute via copying hotp - easier: use priv... 
// Compute TOTP by temporarily including same algorithm - verify false then:
$bin = null;
$ref = new ReflectionClass(MfaService::class);
$decode = $ref->getMethod('base32Decode');
$decode->setAccessible(true);
$hotp = $ref->getMethod('hotp');
$hotp->setAccessible(true);
$secretBin = $decode->invoke(null, $secret);
$code = $hotp->invoke(null, $secretBin, (int)floor(time() / 30));
if (MfaService::verifyCode($secret, $code)) {
    $pass('mfa_totp_verify');
} else {
    $fail('mfa_totp_verify', 'code mismatch');
}
if (!MfaService::verifyCode($secret, 'abcdef')) {
    $pass('mfa_rejects_non_digit');
} else {
    $fail('mfa_rejects_non_digit', 'accepted garbage');
}

// Append-only trigger
try {
    $id = (int)$db->query('SELECT id FROM activity_log ORDER BY id DESC LIMIT 1')->fetchColumn();
    if ($id <= 0) {
        $db->exec("INSERT INTO activity_log (user_id, action, module, description, ip_address, created_at) VALUES (1,'TEST','Test','append-only seed','127.0.0.1',NOW())");
        $id = (int)$db->lastInsertId();
    }
    $blocked = false;
    try {
        $db->prepare('UPDATE activity_log SET description=? WHERE id=?')->execute(['tamper', $id]);
    } catch (Throwable $e) {
        $blocked = true;
    }
    if ($blocked) {
        $pass('activity_log_update_blocked');
    } else {
        $fail('activity_log_update_blocked', 'UPDATE succeeded — trigger missing?');
    }
    $blockedDel = false;
    try {
        $db->prepare('DELETE FROM activity_log WHERE id=?')->execute([$id]);
    } catch (Throwable $e) {
        $blockedDel = true;
    }
    if ($blockedDel) {
        $pass('activity_log_delete_blocked');
    } else {
        $fail('activity_log_delete_blocked', 'DELETE succeeded — trigger missing?');
    }
} catch (Throwable $e) {
    $fail('activity_log_append_only', $e->getMessage());
}

// Delegation grant/revoke (session required)
$users = $db->query('SELECT id, role FROM users ORDER BY id ASC LIMIT 5')->fetchAll(PDO::FETCH_ASSOC);
$rp = null;
$delegate = null;
foreach ($users as $u) {
    if (in_array($u['role'], ['rp', 'deputy_rp', 'admin'], true) && !$rp) {
        $rp = (int)$u['id'];
    }
}
foreach ($users as $u) {
    if ((int)$u['id'] !== $rp) {
        $delegate = (int)$u['id'];
        break;
    }
}
Session::start();
Session::set('user_id', $rp ?: 1);
Session::set('user_role', 'rp');
if ($rp && $delegate) {
    $res = AuthorityDelegationService::grant($delegate, date('Y-m-d', strtotime('+7 days')), 'Phase5e automated delegation test reason');
    if ($res['ok']) {
        $pass('delegation_grant');
        if (AuthorityDelegationService::hasActiveRpDelegation($delegate)) {
            $pass('delegation_active');
        } else {
            $fail('delegation_active', 'not visible');
        }
        $rev = AuthorityDelegationService::revoke((int)$res['id']);
        if ($rev['ok']) {
            $pass('delegation_revoke');
        } else {
            $fail('delegation_revoke', $rev['message']);
        }
    } else {
        $fail('delegation_grant', $res['message']);
    }
} else {
    $fail('delegation_seed', 'need >=2 users including rp/admin');
}

echo $failures === 0 ? "\nALL PHASE5E TESTS PASSED\n" : "\nFAILURES={$failures}\n";
exit($failures === 0 ? 0 : 1);
