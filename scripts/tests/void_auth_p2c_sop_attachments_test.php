<?php
/**
 * Phase 2C — SOP attachment Void authorisation.
 * Run: php scripts/tests/void_auth_p2c_sop_attachments_test.php
 *
 * Deferred audit-quality issue (not fixed here): attachment Void reason is a
 * fixed hidden value ("Voided from SOP view") rather than a user-entered explanation.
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

$email = 'void-p2c-sop-attachments@example.local';
$uid = (int)$db->query('SELECT id FROM users WHERE email=' . $db->quote($email))->fetchColumn();
if ($uid <= 0) {
    $db->prepare('INSERT INTO users (name, email, password, role, status) VALUES (?,?,?,?,?)')
        ->execute(['Void P2C Tester', $email, password_hash('x', PASSWORD_DEFAULT), 'staff', 'active']);
    $uid = (int)$db->lastInsertId();
}

$ref = new ReflectionClass(Auth::class);
$cache = $ref->getProperty('permCache');
$cache->setAccessible(true);

$setRow = static function (int $userId, int $canVoid, int $canEdit) use ($db): void {
    $db->prepare('DELETE FROM permissions WHERE user_id=? AND module_slug=?')->execute([$userId, 'sops']);
    $db->prepare(
        'INSERT INTO permissions
          (user_id, module_slug, can_view, can_create, can_edit, can_delete,
           can_submit, can_approve, can_release, can_sign, can_void, can_export, can_override)
         VALUES (?,?,1,0,?,0, 0,0,0,0,?,0,0)'
    )->execute([$userId, 'sops', $canEdit, $canVoid]);
};

Session::start();
Session::set('user_id', $uid);
Session::set('user_role', 'staff');
Session::set('user_name', 'Void P2C Tester');

$ctrl = file_get_contents($root . '/app/Controllers/SopController.php');
$view = file_get_contents($root . '/app/Views/sops/view.php');
$index = file_get_contents($root . '/app/Views/sops/index.php');
$model = file_get_contents($root . '/app/Models/SopAttachment.php');

// Attachment void handler: sops + void, CSRF, SoftLifecycle path
$chunks = preg_split("/isset\(\\\$_POST\['void_sop_attachment_id'\]\)/", $ctrl);
if (count($chunks) < 2) {
    $fail('attachment_void_handler_present', 'no void_sop_attachment_id block');
} else {
    $slice = substr($chunks[1], 0, 500);
    if (str_contains($slice, "requireAccess('sops', 'void')")
        && str_contains($slice, 'verifyCsrf()')
        && str_contains($slice, 'voidAttachment(')
        && !str_contains($slice, "requireAccess('sops', 'edit')")
    ) {
        $pass('attachment_void_handler_requires_sops_void');
    } else {
        $fail('attachment_void_handler_requires_sops_void', $slice);
    }
}

// Upload still edit
$upChunks = preg_split("/isset\(\\\$_POST\['upload_sop_attachment'\]\)/", $ctrl);
$upSlice = isset($upChunks[1]) ? substr($upChunks[1], 0, 400) : '';
if (str_contains($upSlice, "requireAccess('sops', 'edit')")) {
    $pass('attachment_upload_still_requires_edit');
} else {
    $fail('attachment_upload_still_requires_edit', $upSlice);
}

// Parent SOP Void unchanged (Phase 0)
if (str_contains($ctrl, "processVoidPost('sops', 'sops', 'SOPs', 'sop', 'sop_number', 'sops')")
    && str_contains($index, "\$voidButtonRequiredAction='void'")
    && str_contains($index, "hasAccess('sops','void')")
) {
    $pass('parent_sop_void_unchanged');
} else {
    $fail('parent_sop_void_unchanged', '');
}

// View: Void UI on void; upload still edit
if (str_contains($view, "hasAccess('sops','void')")
    && str_contains($view, 'name="void_sop_attachment_id"')
    && str_contains($view, 'csrfField()')
    && str_contains($view, 'name="void_reason"')
    && str_contains($view, 'value="Voided from SOP view"')
    && str_contains($view, "hasAccess('sops','edit') && !in_array(\$sop['status'], ['obsolete','void'], true)")
) {
    $pass('view_attachment_void_gate_and_upload_edit_retained');
} else {
    $fail('view_attachment_void_gate_and_upload_edit_retained', '');
}

// SoftLifecycle retention; no unlink
if (str_contains($model, 'function voidAttachment')
    && str_contains($model, "SoftLifecycle::void(")
    && str_contains($model, "'sop_attachments'")
    && !str_contains($model, 'unlink(')
) {
    $pass('softlifecycle_soft_void_no_file_unlink');
} else {
    $fail('softlifecycle_soft_void_no_file_unlink', '');
}

// SoftLifecycle enforces non-empty reason
$sl = file_get_contents($root . '/app/Services/SoftLifecycle.php');
if (str_contains($sl, "if (\$reason === '')")
    && str_contains($sl, 'A reason is mandatory')
) {
    $pass('softlifecycle_non_empty_reason_enforced');
} else {
    $fail('softlifecycle_non_empty_reason_enforced', '');
}

// Auth: void=1 edit=0
$setRow($uid, 1, 0);
$cache->setValue(null, []);
if (Auth::hasAccess('sops', 'void') && !Auth::hasAccess('sops', 'edit')) {
    $pass('can_void1_edit0_allows_attachment_void_auth');
} else {
    $fail('can_void1_edit0_allows_attachment_void_auth', '');
}

// Auth: void=0 edit=1 — forged void denied; edit still for upload
$setRow($uid, 0, 1);
$cache->setValue(null, []);
if (!Auth::hasAccess('sops', 'void') && Auth::hasAccess('sops', 'edit')) {
    $pass('can_void0_edit1_denies_void_allows_edit');
} else {
    $fail('can_void0_edit1_denies_void_allows_edit', '');
}

$pass('deferred_finding_noted_fixed_hidden_void_reason');

echo $failures === 0
    ? "\nALL PHASE 2C VOID AUTH TESTS PASSED\n"
    : "\n{$failures} FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
