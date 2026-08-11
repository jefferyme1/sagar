<?php
/**
 * Phase 1.2 — E-sign atomic bind (deferred write + hash match).
 * Run: php scripts/tests/phase12_esign_bind_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
require_once $root . '/app/bootstrap.php';

use App\Core\Database;
use App\Core\Session;
use App\Helpers\Auth;
use App\Models\Capa;
use App\Services\EsignService;

$db = Database::connection();
$failures = 0;
$pass = static function (string $n): void { echo "PASS  {$n}\n"; };
$fail = static function (string $n, string $why) use (&$failures): void {
    echo "FAIL  {$n}: {$why}\n";
    $failures++;
};

Session::start();

// Hash helpers
$a = ['x' => 1, 'y' => ['z' => 2]];
$h1 = EsignService::hashCanonicalPayload($a);
$h2 = EsignService::hashCanonicalPayload($a);
if (hash_equals($h1, $h2) && strlen($h1) === 64) {
    $pass('hash_stable');
} else {
    $fail('hash_stable', 'hash mismatch on identical payload');
}

try {
    EsignService::assertHashMatches($a, $h1);
    $pass('assert_hash_ok');
} catch (Throwable $e) {
    $fail('assert_hash_ok', $e->getMessage());
}

$changed = $a;
$changed['y']['z'] = 3;
$rejected = false;
try {
    EsignService::assertHashMatches($changed, $h1);
} catch (Throwable $e) {
    $rejected = str_contains($e->getMessage(), 'changed');
}
if ($rejected) {
    $pass('assert_hash_rejects_stale');
} else {
    $fail('assert_hash_rejects_stale', 'stale content accepted');
}

// Meaning normalisation for CAPA closure free-text no longer required — use closed
if (EsignService::normaliseMeaning('closed') === 'closed'
    && in_array('closed', EsignService::HIGH_RISK_MEANINGS, true)) {
    $pass('closed_is_high_risk');
} else {
    $fail('closed_is_high_risk', 'closed meaning missing');
}

// FinalizeDeferred rejects on hash drift
$deferred = [
    'ok' => true,
    'signature_id' => 1,
    'meaning_code' => 'closed',
    'content_hash' => $h1,
    'record_type' => 'capa',
    'record_id' => 1,
    'approval_context' => 'test',
];
$fin = EsignService::finalizeDeferred($deferred, $changed);
if (empty($fin['ok']) && !empty($fin['errors']['content_hash'])) {
    $pass('finalize_rejects_stale_without_write');
} else {
    $fail('finalize_rejects_stale_without_write', 'unexpected: ' . json_encode($fin));
}

// Confirm finalizeDeferred did not create an approval for the failed bind
$before = (int)$db->query("SELECT COUNT(*) FROM approval_signatures")->fetchColumn();
$fin2 = EsignService::finalizeDeferred($deferred, $changed);
$after = (int)$db->query("SELECT COUNT(*) FROM approval_signatures")->fetchColumn();
if ($before === $after && empty($fin2['ok'])) {
    $pass('failed_finalize_leaves_no_approval');
} else {
    $fail('failed_finalize_leaves_no_approval', "before={$before} after={$after}");
}

// CAPA payload helper shape
$payload = Capa::closureCanonicalPayload(9, [
    'capa_number' => 'CAPA-TEST',
    'title' => 'T',
    'status' => 'completed',
    'corrective_action' => 'c',
    'preventive_action' => 'p',
    'effectiveness_check' => 'e',
    'effectiveness_check_date' => '2026-01-01',
], 'closed');
if (($payload['status_to'] ?? '') === 'closed' && ($payload['capa_id'] ?? 0) === 9) {
    $pass('capa_payload_shape');
} else {
    $fail('capa_payload_shape', json_encode($payload));
}

// Ensure Dispatch release requires bound_esign (call advance without it on a fake id)
Auth::clearCaches();
Session::set('user_id', 1);
Session::set('user_role', 'admin');
$disp = new \App\Models\Dispatch();
$res = $disp->advanceStatus(0, 'dispatched', 1, []);
if (!$res['ok']) {
    $pass('dispatch_release_needs_record');
} else {
    $fail('dispatch_release_needs_record', 'unexpected ok');
}

echo $failures === 0 ? "\nALL PASSED\n" : "\n{$failures} FAILED\n";
exit($failures === 0 ? 0 : 1);
