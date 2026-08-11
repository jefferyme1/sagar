<?php
/**
 * Phase 1B-i — Forms / GDP Gap / Historic Documents void authorisation.
 * Run: php scripts/tests/void_auth_p1b_forms_gap_historic_test.php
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

$email = 'void-p1b-forms-gap-historic@example.local';
$uid = (int)$db->query('SELECT id FROM users WHERE email=' . $db->quote($email))->fetchColumn();
if ($uid <= 0) {
    $db->prepare('INSERT INTO users (name, email, password, role, status) VALUES (?,?,?,?,?)')
        ->execute(['Void P1B Tester', $email, password_hash('x', PASSWORD_DEFAULT), 'staff', 'active']);
    $uid = (int)$db->lastInsertId();
}

$modules = ['forms_templates', 'gdp_gap_analysis', 'historic_documents'];
$ref = new ReflectionClass(Auth::class);
$cache = $ref->getProperty('permCache');
$cache->setAccessible(true);

$setRow = static function (int $userId, string $slug, int $canVoid, int $canDelete) use ($db): void {
    $db->prepare('DELETE FROM permissions WHERE user_id=? AND module_slug=?')->execute([$userId, $slug]);
    $db->prepare(
        'INSERT INTO permissions
          (user_id, module_slug, can_view, can_create, can_edit, can_delete,
           can_submit, can_approve, can_release, can_sign, can_void, can_export, can_override)
         VALUES (?,?,1,0,0,?, 0,0,0,0,?,0,0)'
    )->execute([$userId, $slug, $canDelete, $canVoid]);
};

Session::start();
Session::set('user_id', $uid);
Session::set('user_role', 'staff');
Session::set('user_name', 'Void P1B Tester');

// --- Source: five handlers require void ---
$handlerSources = [
    'FormTemplateController.php' => 2,
    'GdpGapAnalysisController.php' => 2,
    'HistoricDocumentController.php' => 1,
];
$srcOk = true;
foreach ($handlerSources as $file => $minCount) {
    $t = file_get_contents($root . '/app/Controllers/' . $file);
    $voidCount = substr_count($t, "requireAccess(") - substr_count($t, "requireAccess('" . (
        $file === 'FormTemplateController.php' ? 'forms_templates' : (
            $file === 'GdpGapAnalysisController.php' ? 'gdp_gap_analysis' : 'historic_documents'
        )
    ) . "', 'view')");
    // Explicit: each void_id block must use 'void', and must not use 'delete' for void_id
    if (!preg_match_all("/isset\(\\\$_POST\['void_id'\]\).*?requireAccess\('([^']+)',\s*'([^']+)'\)/s", $t, $m, PREG_SET_ORDER)) {
        // Historic / forms may have requireAccess before verifyCsrf in different order
        if (!preg_match_all("/isset\(\\\$_POST\['void_id'\]\).*?requireAccess\('([^']+)',\s*'([^']+)'\)/s", $t, $m, PREG_SET_ORDER)) {
            $srcOk = false;
            echo "NO void_id requireAccess match in {$file}\n";
            continue;
        }
    }
    // Broader scan: lines near void_id
    $chunks = preg_split("/isset\(\\\$_POST\['void_id'\]\)/", $t);
    array_shift($chunks);
    $found = 0;
    foreach ($chunks as $chunk) {
        $slice = substr($chunk, 0, 350);
        if (preg_match("/requireAccess\('([^']+)',\s*'([^']+)'\)/", $slice, $mm)) {
            $found++;
            if ($mm[2] !== 'void') {
                $srcOk = false;
                echo "FAIL handler action in {$file}: {$mm[1]}/{$mm[2]}\n";
            }
        }
    }
    if ($found < $minCount) {
        $srcOk = false;
        echo "Expected >= {$minCount} void_id handlers in {$file}, found {$found}\n";
    }
}
if ($srcOk) {
    $pass('five_server_handlers_require_void');
} else {
    $fail('five_server_handlers_require_void', 'source mismatch');
}

// Forms delete_id still present and unchanged intent
$ft = file_get_contents($root . '/app/Controllers/FormTemplateController.php');
if (str_contains($ft, "isset(\$_POST['delete_id'])")
    && str_contains($ft, 'Hard delete is disabled for GDP records. Use Void with a mandatory reason.')
) {
    $pass('forms_delete_id_handler_unchanged');
} else {
    $fail('forms_delete_id_handler_unchanged', 'delete_id block missing or altered');
}

// View sources
$viewChecks = [
    'app/Views/forms_templates/index.php' => ["\$canVoid = hasAccess('forms_templates', 'void')", "\$voidButtonRequiredAction='void'", 'unset($voidButtonRequiredAction)'],
    'app/Views/forms_templates/view.php' => ["hasAccess('forms_templates','void')", "\$voidButtonRequiredAction='void'", 'unset($voidButtonRequiredAction)'],
    'app/Views/gdp_gap_analysis/index.php' => ["hasAccess('gdp_gap_analysis', 'void')", "\$voidButtonRequiredAction = 'void'", 'unset($voidButtonRequiredAction)'],
    'app/Views/gdp_gap_analysis/view.php' => ["hasAccess('gdp_gap_analysis', 'void')", "\$voidButtonRequiredAction = 'void'", 'unset($voidButtonRequiredAction)'],
    'app/Views/historic_documents/view.php' => ["(\$row['status'] ?? '') === 'active' && hasAccess('historic_documents', 'void')"],
];
$viewOk = true;
foreach ($viewChecks as $rel => $needles) {
    $t = file_get_contents($root . '/' . $rel);
    foreach ($needles as $n) {
        if (!str_contains($t, $n)) {
            $viewOk = false;
            echo "MISSING in {$rel}: {$n}\n";
        }
    }
    if (str_contains($t, "hasAccess('forms_templates','delete')") && str_contains($t, 'void_button')) {
        // forms view must not gate void on delete
        if ($rel === 'app/Views/forms_templates/view.php') {
            $viewOk = false;
            echo "forms view still delete-gates void\n";
        }
    }
}
if ($viewOk) {
    $pass('view_void_gates_and_optin_unset');
} else {
    $fail('view_void_gates_and_optin_unset', 'view source');
}

// Historic active-only still present
$hd = file_get_contents($root . '/app/Views/historic_documents/view.php');
if (str_contains($hd, "(\$row['status'] ?? '') === 'active' && hasAccess('historic_documents', 'void')")
    && str_contains($hd, 'name="void_reason"')
    && str_contains($hd, 'required')
    && str_contains($hd, 'csrfField()')
) {
    $pass('historic_active_only_void_ui_with_csrf_reason');
} else {
    $fail('historic_active_only_void_ui_with_csrf_reason', '');
}

// Auth matrix: void=1 delete=0
foreach ($modules as $m) {
    $setRow($uid, $m, 1, 0);
}
$cache->setValue(null, []);
$okVisible = true;
foreach ($modules as $m) {
    if (!Auth::hasAccess($m, 'void') || Auth::hasAccess($m, 'delete')) {
        $okVisible = false;
    }
}
if ($okVisible) {
    $pass('can_void1_delete0_allows_void_auth');
} else {
    $fail('can_void1_delete0_allows_void_auth', '');
}

// Simulate partial visibility for forms + gap with opt-in
ob_start();
$moduleSlug = 'forms_templates';
$recordId = 1;
$recordLabel = 'FRM-TEST';
$voidButtonRequiredAction = 'void';
require $root . '/app/Views/partials/void_button.php';
unset($voidButtonRequiredAction);
$out = ob_get_clean();
if (str_contains($out, 'void_id') && !isset($voidButtonRequiredAction)) {
    $pass('void_user_sees_partial_and_action_unset');
} else {
    $fail('void_user_sees_partial_and_action_unset', json_encode(['isset' => isset($voidButtonRequiredAction), 'len' => strlen($out)]));
}

// Auth matrix: void=0 delete=1 — forged void denied
foreach ($modules as $m) {
    $setRow($uid, $m, 0, 1);
}
$cache->setValue(null, []);
$denied = true;
foreach ($modules as $m) {
    if (Auth::hasAccess($m, 'void') || !Auth::hasAccess($m, 'delete')) {
        $denied = false;
    }
}
ob_start();
$moduleSlug = 'forms_templates';
$recordId = 1;
$recordLabel = 'FRM-TEST';
$voidButtonRequiredAction = 'void';
require $root . '/app/Views/partials/void_button.php';
unset($voidButtonRequiredAction);
$hidden = ob_get_clean();
if ($denied && $hidden === '') {
    $pass('can_void0_delete1_hides_and_denies_void');
} else {
    $fail('can_void0_delete1_hides_and_denies_void', json_encode(['denied' => $denied, 'hidden_len' => strlen($hidden)]));
}

// CSRF still on handlers
$csrfOk = true;
foreach (['FormTemplateController.php', 'GdpGapAnalysisController.php', 'HistoricDocumentController.php'] as $file) {
    $t = file_get_contents($root . '/app/Controllers/' . $file);
    foreach (preg_split("/isset\(\\\$_POST\['void_id'\]\)/", $t) as $i => $chunk) {
        if ($i === 0) {
            continue;
        }
        if (!str_contains(substr($chunk, 0, 400), 'verifyCsrf()')) {
            $csrfOk = false;
            echo "Missing verifyCsrf near void_id in {$file}\n";
        }
    }
}
if ($csrfOk) {
    $pass('void_handlers_still_verify_csrf');
} else {
    $fail('void_handlers_still_verify_csrf', '');
}

echo $failures === 0
    ? "\nALL PHASE 1B-i VOID AUTH TESTS PASSED\n"
    : "\n{$failures} FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
