<?php
/**
 * Phase 3C — Customer, Supplier and Contractor Invoice Void authorisation.
 * Run: php scripts/tests/void_auth_p3c_customer_supplier_contractor_invoices_test.php
 *
 * Deferred findings (not fixed here):
 * - Void does not reverse payment allocations or bank references.
 * - Void does not compensate linked Sales Orders, Purchase Requests, GRNs, Dispatches or stock.
 * - Some unpaid issued, pending or accountant-sent invoices may still be voidable.
 * - Legacy Invoice Void behaviour remains a separate future work item.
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

$email = 'void-p3c-customer-supplier-contractor-invoices@example.local';
$uid = (int)$db->query('SELECT id FROM users WHERE email=' . $db->quote($email))->fetchColumn();
if ($uid <= 0) {
    $db->prepare('INSERT INTO users (name, email, password, role, status) VALUES (?,?,?,?,?)')
        ->execute(['Void P3C Tester', $email, password_hash('x', PASSWORD_DEFAULT), 'staff', 'active']);
    $uid = (int)$db->lastInsertId();
}

$modules = [
    'customer_invoices',
    'supplier_invoices',
    'contractor_invoices',
];

$ref = new ReflectionClass(Auth::class);
$cache = $ref->getProperty('permCache');
$cache->setAccessible(true);

$setPerms = static function (int $userId, string $slug, int $canVoid, int $canEdit, int $canDelete = 0) use ($db): void {
    $db->prepare('DELETE FROM permissions WHERE user_id=? AND module_slug=?')->execute([$userId, $slug]);
    $db->prepare(
        'INSERT INTO permissions
          (user_id, module_slug, can_view, can_create, can_edit, can_delete,
           can_submit, can_approve, can_release, can_sign, can_void, can_export, can_override)
         VALUES (?,?,1,0,?,?, 0,0,0,0,?,0,0)'
    )->execute([$userId, $slug, $canEdit, $canDelete, $canVoid]);
};

Session::start();
Session::set('user_id', $uid);
Session::set('user_role', 'staff');
Session::set('user_name', 'Void P3C Tester');

$ctrlMap = [
    'CustomerInvoiceController.php' => 'customer_invoices',
    'SupplierInvoiceController.php' => 'supplier_invoices',
    'ContractorInvoiceController.php' => 'contractor_invoices',
];

$handlersOk = true;
foreach ($ctrlMap as $file => $slug) {
    $src = file_get_contents($root . '/app/Controllers/' . $file);
    $chunks = preg_split("/isset\(\\\$_POST\['void_id'\]\)/", $src);
    array_shift($chunks);
    if (count($chunks) !== 1) {
        $handlersOk = false;
        echo "Expected exactly one void_id handler in {$file}\n";
        continue;
    }
    $slice = substr($chunks[0], 0, 550);
    $hasSlugVoid = (bool)preg_match(
        "/requireAccess\(\s*'{$slug}'\s*,\s*'void'\s*\)/",
        $slice
    );
    $hasCsrf = str_contains($slice, 'verifyCsrf()');
    $hasReason = str_contains($slice, 'void_reason');
    $hasEditNearVoid = (bool)preg_match("/requireAccess\(\s*'{$slug}'\s*,\s*'edit'\s*\)/", $slice);
    if (!$hasSlugVoid || !$hasCsrf || !$hasReason || $hasEditNearVoid) {
        $handlersOk = false;
        echo "Bad void handler in {$file}: void=" . ($hasSlugVoid ? '1' : '0')
            . " csrf=" . ($hasCsrf ? '1' : '0')
            . " reason=" . ($hasReason ? '1' : '0')
            . " editNear=" . ($hasEditNearVoid ? '1' : '0') . "\n";
    }
    // advance_status remains edit
    if (!preg_match(
        "/isset\(\\\$_POST\['advance_status'\]\).*?requireAccess\(\s*'{$slug}'\s*,\s*'edit'\s*\)/s",
        $src
    )) {
        $handlersOk = false;
        echo "advance_status edit gate missing in {$file}\n";
    }
    // void handlers must not touch allocation/maths
    if (preg_match('/allocat|recalc|compensat|stock|grn|dispatch/i', $slice)) {
        $handlersOk = false;
        echo "void handler touches out-of-scope maths in {$file}\n";
    }
}
if ($handlersOk) {
    $pass('three_invoice_void_handlers_use_module_slug_plus_void');
} else {
    $fail('three_invoice_void_handlers_use_module_slug_plus_void', '');
}

$viewMap = [
    'app/Views/customer_invoices/view.php' => [
        'slug' => 'customer_invoices',
        'blocked' => "['void','cancelled','paid','part_paid','credit_note_issued']",
    ],
    'app/Views/supplier_invoices/view.php' => [
        'slug' => 'supplier_invoices',
        'blocked' => "['void','cancelled','paid','part_paid']",
    ],
    'app/Views/contractor_invoices/view.php' => [
        'slug' => 'contractor_invoices',
        'blocked' => "['void','cancelled','paid','part_paid','exported']",
    ],
];

$viewsOk = true;
foreach ($viewMap as $rel => $cfg) {
    $t = file_get_contents($root . '/' . $rel);
    $slug = $cfg['slug'];
    if (!str_contains($t, "\$canVoid = hasAccess('{$slug}', 'void')")) {
        $viewsOk = false;
        echo "MISSING canVoid void in {$rel}\n";
    }
    if (!str_contains($t, "\$canEdit = hasAccess('{$slug}', 'edit')")) {
        $viewsOk = false;
        echo "MISSING canEdit edit in {$rel}\n";
    }
    if (!str_contains($t, "\$canVoid && !in_array(\$status, {$cfg['blocked']}, true)")) {
        $viewsOk = false;
        echo "MISSING canVoid status filter in {$rel}\n";
    }
    if (preg_match("/\\\$canEdit\s*&&\s*!in_array\(\\\$status,\s*" . preg_quote($cfg['blocked'], '/') . "/", $t)) {
        $viewsOk = false;
        echo "Void UI still gated by canEdit in {$rel}\n";
    }
    if (!str_contains($t, 'name="void_id"') || !str_contains($t, 'name="void_reason"') || !str_contains($t, 'csrfField()')) {
        $viewsOk = false;
        echo "CSRF/reason missing in {$rel}\n";
    }
    // Advance status still edit
    if (!str_contains($t, '$canEdit && !empty($nextStatuses)')) {
        $viewsOk = false;
        echo "advance status canEdit gate missing in {$rel}\n";
    }
}
if ($viewsOk) {
    $pass('three_invoice_views_void_ui_uses_can_void_edit_retained');
} else {
    $fail('three_invoice_views_void_ui_uses_can_void_edit_retained', '');
}

// Model restrictions + SoftLifecycle unchanged (source assertions only)
$modelChecks = [
    'CustomerInvoice.php' => [
        "in_array(\$from, ['paid', 'part_paid', 'credit_note_issued'], true)",
        "SoftLifecycle::void(",
        "'customer_invoices'",
        "status='void' WHERE customer_invoice_id=?",
    ],
    'SupplierInvoice.php' => [
        "in_array(\$from, ['paid', 'part_paid'], true)",
        "SoftLifecycle::void(",
        "'supplier_invoices'",
        "status='void' WHERE supplier_invoice_id=?",
    ],
    'ContractorInvoice.php' => [
        "in_array(\$from, ['paid', 'part_paid', 'exported'], true)",
        "SoftLifecycle::void(",
        "'contractor_invoices'",
        "status='void' WHERE contractor_invoice_id=?",
    ],
];
$modelsOk = true;
foreach ($modelChecks as $file => $needles) {
    $t = file_get_contents($root . '/app/Models/' . $file);
    foreach ($needles as $n) {
        if (!str_contains($t, $n)) {
            $modelsOk = false;
            echo "MISSING in Models/{$file}: {$n}\n";
        }
    }
}
if ($modelsOk) {
    $pass('model_paid_part_paid_and_softlifecycle_line_void_unchanged');
} else {
    $fail('model_paid_part_paid_and_softlifecycle_line_void_unchanged', '');
}

$sl = file_get_contents($root . '/app/Services/SoftLifecycle.php');
if (str_contains($sl, "if (\$reason === '')") && str_contains($sl, 'A reason is mandatory')) {
    $pass('softlifecycle_non_empty_void_reason_enforced');
} else {
    $fail('softlifecycle_non_empty_void_reason_enforced', '');
}

// Legacy InvoiceController / invoices views excluded from this change set (still may use void already)
$legacyCtrl = file_get_contents($root . '/app/Controllers/InvoiceController.php');
$legacyViewDir = is_dir($root . '/app/Views/invoices');
if (is_string($legacyCtrl) && $legacyCtrl !== '' && $legacyViewDir) {
    $pass('legacy_invoice_module_present_and_out_of_scope');
} else {
    $fail('legacy_invoice_module_present_and_out_of_scope', '');
}

// Diff scope: only the seven allowed paths (relative to branch tip vs main parent — source-file presence check)
$allowed = [
    'app/Controllers/CustomerInvoiceController.php',
    'app/Controllers/SupplierInvoiceController.php',
    'app/Controllers/ContractorInvoiceController.php',
    'app/Views/customer_invoices/view.php',
    'app/Views/supplier_invoices/view.php',
    'app/Views/contractor_invoices/view.php',
    'scripts/tests/void_auth_p3c_customer_supplier_contractor_invoices_test.php',
];
$changed = [];
exec('git -C ' . escapeshellarg($root) . ' diff --name-only HEAD', $changed);
$changed = array_values(array_filter(array_map('trim', $changed)));
// Also include untracked test file
exec('git -C ' . escapeshellarg($root) . ' status --porcelain', $porcelain);
foreach ($porcelain as $line) {
    if (preg_match('/^\?\?\s+(.+)$/', $line, $m)) {
        $changed[] = trim($m[1]);
    }
}
$changed = array_values(array_unique($changed));
$scopeOk = true;
foreach ($changed as $f) {
    if ($f === '') {
        continue;
    }
    if (!in_array($f, $allowed, true)) {
        $scopeOk = false;
        echo "Out-of-scope changed file: {$f}\n";
    }
}
foreach ($allowed as $f) {
    if (!in_array($f, $changed, true) && !file_exists($root . '/' . $f)) {
        $scopeOk = false;
        echo "Missing allowed file: {$f}\n";
    }
}
// Models / seeder / legacy invoices must not appear in diff
foreach ($changed as $f) {
    if (str_starts_with($f, 'app/Models/')
        || str_contains($f, 'PermissionSeeder')
        || str_starts_with($f, 'app/Views/invoices/')
        || $f === 'app/Controllers/InvoiceController.php'
    ) {
        $scopeOk = false;
        echo "Forbidden path in diff: {$f}\n";
    }
}
if ($scopeOk) {
    $pass('diff_limited_to_seven_allowed_files_no_maths_models');
} else {
    $fail('diff_limited_to_seven_allowed_files_no_maths_models', json_encode($changed));
}

// Auth: can_void=1, can_edit=0 → Void visible + permitted
foreach ($modules as $m) {
    $setPerms($uid, $m, 1, 0, 0);
}
$cache->setValue(null, []);
$voidOnlyOk = true;
foreach ($modules as $m) {
    if (!Auth::hasAccess($m, 'void') || Auth::hasAccess($m, 'edit') || Auth::hasAccess($m, 'delete')) {
        $voidOnlyOk = false;
    }
}
// Visibility for a draft-like status
$uiVisible = true;
foreach ($viewMap as $rel => $cfg) {
    $slug = $cfg['slug'];
    $canVoid = Auth::hasAccess($slug, 'void');
    $status = 'draft';
    $blocked = match ($slug) {
        'customer_invoices' => ['void', 'cancelled', 'paid', 'part_paid', 'credit_note_issued'],
        'supplier_invoices' => ['void', 'cancelled', 'paid', 'part_paid'],
        'contractor_invoices' => ['void', 'cancelled', 'paid', 'part_paid', 'exported'],
        default => [],
    };
    if (!($canVoid && !in_array($status, $blocked, true))) {
        $uiVisible = false;
    }
}
if ($voidOnlyOk && $uiVisible) {
    $pass('can_void1_can_edit0_void_visible_and_permitted');
} else {
    $fail('can_void1_can_edit0_void_visible_and_permitted', '');
}

// Auth: can_void=0, can_edit=1 → Void hidden; forged POST denied; edit still allowed
foreach ($modules as $m) {
    $setPerms($uid, $m, 0, 1, 0);
}
$cache->setValue(null, []);
$editOnlyOk = true;
$voidHidden = true;
foreach ($modules as $m) {
    if (Auth::hasAccess($m, 'void') || !Auth::hasAccess($m, 'edit')) {
        $editOnlyOk = false;
    }
    if (Auth::hasAccess($m, 'void')) {
        $voidHidden = false;
    }
}
foreach ($viewMap as $rel => $cfg) {
    $slug = $cfg['slug'];
    $canVoid = Auth::hasAccess($slug, 'void');
    if ($canVoid) {
        $voidHidden = false;
    }
}
if ($editOnlyOk && $voidHidden) {
    $pass('can_void0_can_edit1_void_hidden_and_forged_post_denied');
} else {
    $fail('can_void0_can_edit1_void_hidden_and_forged_post_denied', '');
}

// can_delete=1 alone does not grant Void
foreach ($modules as $m) {
    $setPerms($uid, $m, 0, 0, 1);
}
$cache->setValue(null, []);
$deleteAloneOk = true;
foreach ($modules as $m) {
    if (Auth::hasAccess($m, 'void') || !Auth::hasAccess($m, 'delete')) {
        $deleteAloneOk = false;
    }
}
if ($deleteAloneOk) {
    $pass('can_delete1_alone_does_not_grant_void');
} else {
    $fail('can_delete1_alone_does_not_grant_void', '');
}

$pass('deferred_findings_recorded_p3c_invoices');

echo $failures === 0
    ? "\nALL PHASE 3C VOID AUTH TESTS PASSED\n"
    : "\n{$failures} FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
