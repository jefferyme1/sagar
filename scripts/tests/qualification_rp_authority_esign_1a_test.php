<?php
/**
 * Supplier Qualification Phase 1A — local RP authority + content-bound e-sign.
 * Run: php scripts/tests/qualification_rp_authority_esign_1a_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
require_once $root . '/app/bootstrap.php';

use App\Controllers\QualificationController;
use App\Core\Database;
use App\Core\Session;
use App\Helpers\Auth;
use App\Services\AuthorityDelegationService;

$db = Database::connection();
$failures = 0;
$pass = static function (string $n): void {
    echo "PASS  {$n}\n";
};
$fail = static function (string $n, string $why = '') use (&$failures): void {
    echo "FAIL  {$n}" . ($why !== '' ? ": {$why}" : '') . "\n";
    $failures++;
};

$ctrlPath = $root . '/app/Controllers/QualificationController.php';
$viewPath = $root . '/app/Views/qualifications/view.php';
$ctrlSrc = file_get_contents($ctrlPath);
$viewSrc = file_get_contents($viewPath);

// --- Source: raw rp/admin gate removed ---
if (!preg_match("/in_array\(\\\$role,\s*\['rp',\s*'admin'\]/", $ctrlSrc)
    && str_contains($ctrlSrc, 'canApproveQualificationAsRp')
    && str_contains($ctrlSrc, 'AuthorityDelegationService::hasActiveRpDelegation')
) {
    $pass('raw_rp_admin_gate_removed');
} else {
    $fail('raw_rp_admin_gate_removed');
}

if (!str_contains($ctrlSrc, 'Auth::hasRpAuthority')
    && !str_contains($ctrlSrc, 'hasRpAuthority(')
) {
    $pass('does_not_call_global_hasRpAuthority');
} else {
    $fail('does_not_call_global_hasRpAuthority');
}

// Auth.php body unchanged for hasRpAuthority (regression: still includes deputy_rp)
$authSrc = file_get_contents($root . '/app/Helpers/Auth.php');
if (preg_match('/function hasRpAuthority\(bool \$includeAdmin = false\): bool\s*\{(.*?)\n    \}/s', $authSrc, $am)
    && str_contains($am[1], "'deputy_rp'")
) {
    $pass('global_hasRpAuthority_untouched_still_includes_deputy');
} else {
    $fail('global_hasRpAuthority_untouched_still_includes_deputy');
}

// --- Source: pending_rp + defer/finalize ---
if (str_contains($ctrlSrc, "!== 'pending_rp'")
    && str_contains($ctrlSrc, "'defer_write' => true")
    && str_contains($ctrlSrc, 'finalizeDeferred')
    && str_contains($ctrlSrc, "gmdate('c')")
    && str_contains($ctrlSrc, "'dossier_status_before_decision' => 'pending_rp'")
    && str_contains($ctrlSrc, "'record_version'")
    && str_contains($ctrlSrc, 'FOR UPDATE')
    && str_contains($ctrlSrc, 'rollBack()')
) {
    $pass('pending_rp_defer_finalize_version_lock');
} else {
    $fail('pending_rp_defer_finalize_version_lock');
}

if (str_contains($ctrlSrc, "'canonical_payload' => \$canonicalPayload")
    && substr_count($ctrlSrc, 'finalizeDeferred($auth, $canonicalPayload)') >= 1
    && preg_match('/\$signedAt\s*=\s*gmdate\(\'c\'\);/', $ctrlSrc)
    && substr_count($ctrlSrc, "'signed_at' => \$signedAt") >= 1
) {
    $pass('canonical_payload_and_fixed_signed_at');
} else {
    $fail('canonical_payload_and_fixed_signed_at');
}

if (str_contains($ctrlSrc, "qualificationDecisionMeaning")
    && str_contains($ctrlSrc, "'meaning' => \$meaning")
    && !str_contains($ctrlSrc, 'I record the RP qualification decision for this party dossier')
) {
    $pass('controlled_meaning_not_free_text');
} else {
    $fail('controlled_meaning_not_free_text');
}

if (str_contains($ctrlSrc, 'profilesForCurrentUser(\'approval\')')
    && str_contains($ctrlSrc, 'hasActiveApprovalProfile')
) {
    $pass('active_approval_profile_required');
} else {
    $fail('active_approval_profile_required');
}

// Fail-closed: finalize failure before commit
if (preg_match('/finalizeDeferred[\s\S]{0,400}?rollBack\(\)/', $ctrlSrc)
    && preg_match('/empty\(\$fin\[\'ok\'\]\)[\s\S]{0,300}?rollBack/', $ctrlSrc)
) {
    $pass('finalize_failure_rolls_back_mutation');
} else {
    $fail('finalize_failure_rolls_back_mutation');
}

// --- View states ---
if (str_contains($viewSrc, 'Not submitted')
    && str_contains($viewSrc, 'Awaiting RP approval')
    && str_contains($viewSrc, 'Electronic signature profile required')
    && str_contains($viewSrc, 'forgotten phrase cannot be recovered')
    && str_contains($viewSrc, 'canRpApprove')
    && str_contains($viewSrc, 'hasActiveApprovalProfile')
    && !str_contains($viewSrc, "in_array(\$dossier, ['pending_rp', 'in_progress', 'under_review', 'draft']")
    && !preg_match('/\$canRp\b/', $viewSrc)
) {
    $pass('view_state_matrix_and_no_draft_rp_form');
} else {
    $fail('view_state_matrix_and_no_draft_rp_form');
}

// Phrase / hash never rendered from qualification view (input names via partial are OK)
if (!str_contains($viewSrc, 'signature_hash')
    && !preg_match('/e\(\s*\$.*phrase/i', $viewSrc)
    && !preg_match('/\$2[ayb]\$/', $viewSrc)
) {
    $pass('phrase_hash_never_rendered_in_view');
} else {
    $fail('phrase_hash_never_rendered_in_view');
}

// RP form only under pending_rp
if (preg_match('/\$isPendingRp\s*=\s*\$dossier\s*===\s*\'pending_rp\'/', $viewSrc)
    && str_contains($viewSrc, 'if ($isPendingRp && !$isVoid)')
    && str_contains($viewSrc, "qd_action\" value=\"rp_approve\"")
) {
    $pass('rp_form_only_when_pending_rp');
} else {
    $fail('rp_form_only_when_pending_rp');
}

// Pre-submit label
if (str_contains($viewSrc, "'draft', 'in_progress', 'under_review'")
    && str_contains($ctrlSrc, "return 'Not submitted'")
) {
    $pass('pre_submit_decision_not_submitted');
} else {
    $fail('pre_submit_decision_not_submitted');
}

// --- Behavioural: private authority method via reflection ---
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
        'Qual 1A ' . $role,
        $email,
        password_hash('Qual1A!LocalOnly', PASSWORD_DEFAULT),
        $role,
    ]);
    return (int)$db->lastInsertId();
};

$rpId = $mkUser('rp', 'qual1a.rp@local.test');
$adminId = $mkUser('admin', 'qual1a.admin@local.test');
$deputyId = $mkUser('deputy_rp', 'qual1a.deputy@local.test');
$staffId = $mkUser('warehouse', 'qual1a.staff@local.test');
$delegatorId = $rpId;

$ref = new ReflectionClass(QualificationController::class);
$method = $ref->getMethod('canApproveQualificationAsRp');
$method->setAccessible(true);
$ctrl = $ref->newInstanceWithoutConstructor();

$call = static function (int $userId, string $role) use ($method, $ctrl): bool {
    return (bool)$method->invoke($ctrl, $userId, $role);
};

if ($call(0, 'rp') === false) {
    $pass('authority_zero_user_denied');
} else {
    $fail('authority_zero_user_denied');
}

if ($call($rpId, 'rp') === true) {
    $pass('authority_rp_allowed');
} else {
    $fail('authority_rp_allowed');
}

// Clear any prior test delegations for these users
$db->prepare(
    "UPDATE authority_delegations SET status='revoked', revoked_at=NOW()
     WHERE delegate_user_id IN (?,?,?) AND status='active'"
)->execute([$adminId, $deputyId, $staffId]);

if ($call($adminId, 'admin') === false
    && !AuthorityDelegationService::hasActiveRpDelegation($adminId)
) {
    $pass('authority_admin_without_delegation_denied');
} else {
    $fail('authority_admin_without_delegation_denied');
}

if ($call($deputyId, 'deputy_rp') === false
    && !AuthorityDelegationService::hasActiveRpDelegation($deputyId)
) {
    $pass('authority_deputy_without_delegation_denied');
} else {
    $fail('authority_deputy_without_delegation_denied');
}

$insActive = static function (int $delegate, string $starts, string $ends, string $status = 'active') use ($db, $delegatorId): int {
    $db->prepare(
        "INSERT INTO authority_delegations
          (delegator_user_id, delegate_user_id, authority, starts_on, ends_on, reason, status)
         VALUES (?,?, 'rp', ?, ?, 'Qual 1A automated test delegation — safe to revoke', ?)"
    )->execute([$delegatorId, $delegate, $starts, $ends, $status]);
    return (int)$db->lastInsertId();
};

$today = date('Y-m-d');
$adminDel = $insActive($adminId, $today, date('Y-m-d', strtotime('+7 days')));
if ($call($adminId, 'admin') === true
    && AuthorityDelegationService::hasActiveRpDelegation($adminId)
) {
    $pass('authority_admin_with_active_delegation_allowed');
} else {
    $fail('authority_admin_with_active_delegation_allowed');
}
$db->prepare("UPDATE authority_delegations SET status='revoked', revoked_at=NOW() WHERE id=?")->execute([$adminDel]);

$deputyDel = $insActive($deputyId, $today, date('Y-m-d', strtotime('+7 days')));
if ($call($deputyId, 'deputy_rp') === true) {
    $pass('authority_deputy_with_active_delegation_allowed');
} else {
    $fail('authority_deputy_with_active_delegation_allowed');
}

$db->prepare("UPDATE authority_delegations SET status='revoked', revoked_at=NOW() WHERE id=?")->execute([$deputyDel]);
if ($call($deputyId, 'deputy_rp') === false) {
    $pass('authority_revoked_delegation_denied');
} else {
    $fail('authority_revoked_delegation_denied');
}

$expiredId = $insActive($staffId, date('Y-m-d', strtotime('-30 days')), date('Y-m-d', strtotime('-1 day')), 'active');
// Service uses date window; expired ends_on should deny even if status still active
if ($call($staffId, 'warehouse') === false
    && !AuthorityDelegationService::hasActiveRpDelegation($staffId)
) {
    $pass('authority_expired_window_denied');
} else {
    $fail('authority_expired_window_denied');
}
$db->prepare("UPDATE authority_delegations SET status='expired' WHERE id=?")->execute([$expiredId]);

$futureId = $insActive($staffId, date('Y-m-d', strtotime('+2 days')), date('Y-m-d', strtotime('+10 days')));
if ($call($staffId, 'warehouse') === false
    && !AuthorityDelegationService::hasActiveRpDelegation($staffId)
) {
    $pass('authority_future_starts_on_denied');
} else {
    $fail('authority_future_starts_on_denied');
}
$db->prepare("UPDATE authority_delegations SET status='revoked', revoked_at=NOW() WHERE id=?")->execute([$futureId]);

$inactiveId = $insActive($staffId, $today, date('Y-m-d', strtotime('+5 days')), 'revoked');
if ($call($staffId, 'warehouse') === false) {
    $pass('authority_inactive_status_denied');
} else {
    $fail('authority_inactive_status_denied');
}
$db->prepare("DELETE FROM authority_delegations WHERE id IN (?,?,?,?,?)")->execute([
    $adminDel, $deputyDel, $expiredId, $futureId, $inactiveId,
]);

// Scope: only authorised files in this branch tip vs merge-base expectation
$diff = [];
exec('git -C ' . escapeshellarg($root) . ' diff --name-only 7640b3d51269d2ab4e7d8e24dd15ca857bdd0ce2 --', $diff);
$diff = array_values(array_filter(array_map('trim', $diff)));
exec('git -C ' . escapeshellarg($root) . ' status --porcelain', $porc);
foreach ($porc as $line) {
    if (preg_match('/^\?\?\s+(.+)$/', $line, $m)) {
        $p = trim($m[1]);
        if (str_starts_with($p, 'docs/ux2/')) {
            continue; // must not be committed; ignore for scope if untracked
        }
        $diff[] = $p;
    }
}
$allowedExact = [
    'app/Controllers/QualificationController.php',
    'app/Views/qualifications/view.php',
    'scripts/tests/qualification_rp_authority_esign_1a_test.php',
];
$allowedPrefix = [
    'docs/qualification-phase1a/',
];
$scopeOk = true;
foreach (array_unique($diff) as $f) {
    if ($f === '') {
        continue;
    }
    $ok = in_array($f, $allowedExact, true);
    foreach ($allowedPrefix as $pref) {
        if (str_starts_with($f, $pref)) {
            $ok = true;
        }
    }
    if (!$ok) {
        $scopeOk = false;
        echo "Out of scope: {$f}\n";
    }
}
if ($scopeOk) {
    $pass('diff_scope_authorised_files_only');
} else {
    $fail('diff_scope_authorised_files_only');
}

echo $failures === 0
    ? "\nALL QUALIFICATION PHASE 1A AUTHORITY/ESIGN TESTS PASSED\n"
    : "\n{$failures} FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
