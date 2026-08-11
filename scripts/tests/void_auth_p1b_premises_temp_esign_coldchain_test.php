<?php
/**
 * Phase 1B-ii — Premises / Temp Logs / E-sign / Cold-chain / Site Compliance void auth.
 * Run: php scripts/tests/void_auth_p1b_premises_temp_esign_coldchain_test.php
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

$email = 'void-p1b-premises-temp-esign-coldchain@example.local';
$uid = (int)$db->query('SELECT id FROM users WHERE email=' . $db->quote($email))->fetchColumn();
if ($uid <= 0) {
    $db->prepare('INSERT INTO users (name, email, password, role, status) VALUES (?,?,?,?,?)')
        ->execute(['Void P1B-ii Tester', $email, password_hash('x', PASSWORD_DEFAULT), 'staff', 'active']);
    $uid = (int)$db->lastInsertId();
}

$modules = [
    'premises_equipment',
    'temperature_logs',
    'electronic_signatures',
    'cold_chain_imports',
    'premises_checks',
    'cleaning_logs',
    'pest_control_logs',
    'fire_safety_records',
];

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
Session::set('user_name', 'Void P1B-ii Tester');

/** Scan void_id / void_approval_id handler blocks for requireAccess(module, action). */
$scanVoidHandlers = static function (string $src, string $postKey): array {
    $chunks = preg_split("/isset\(\\\$_POST\['" . preg_quote($postKey, '/') . "'\]\)/", $src);
    array_shift($chunks);
    $found = [];
    foreach ($chunks as $chunk) {
        $slice = substr($chunk, 0, 450);
        if (preg_match("/requireAccess\(([^,]+),\s*'([^']+)'\)/", $slice, $mm)) {
            $found[] = [trim($mm[1]), $mm[2], str_contains($slice, 'verifyCsrf()')];
        }
    }
    return $found;
};

// --- PremisesEquipment: 3 void_id handlers → void ---
$pe = file_get_contents($root . '/app/Controllers/PremisesEquipmentController.php');
$peHandlers = $scanVoidHandlers($pe, 'void_id');
$peOk = count($peHandlers) >= 3;
foreach ($peHandlers as [$modExpr, $action, $csrf]) {
    if ($action !== 'void' || !$csrf) {
        $peOk = false;
        echo "Premises handler: {$modExpr}/{$action} csrf=" . ($csrf ? '1' : '0') . "\n";
    }
    if (!str_contains($modExpr, 'premises_equipment')) {
        $peOk = false;
        echo "Premises unexpected module expr: {$modExpr}\n";
    }
}
if ($peOk) {
    $pass('premises_three_void_handlers_require_void');
} else {
    $fail('premises_three_void_handlers_require_void', 'count=' . count($peHandlers));
}

// --- Temperature: void uses temperature_logs + void; create/edit/view remain temperature ---
$tl = file_get_contents($root . '/app/Controllers/TemperatureLogController.php');
$tlHandlers = $scanVoidHandlers($tl, 'void_id');
$tlOk = count($tlHandlers) === 1
    && $tlHandlers[0][0] === "'temperature_logs'"
    && $tlHandlers[0][1] === 'void'
    && $tlHandlers[0][2];
if ($tlOk) {
    $pass('temperature_void_uses_temperature_logs_void');
} else {
    $fail('temperature_void_uses_temperature_logs_void', json_encode($tlHandlers));
}
$tlVoidSlice = count($tlHandlers) ? true : false;
$tlVoidUsesTemperature = false;
foreach ($tlHandlers as [$modExpr, $action]) {
    if (str_contains($modExpr, 'temperature') && !str_contains($modExpr, 'temperature_logs')) {
        $tlVoidUsesTemperature = true;
    }
}
if (str_contains($tl, "requireAccess('temperature_logs', 'view')")
    && str_contains($tl, "requireAccess('temperature_logs', 'create')")
    && str_contains($tl, "requireAccess('temperature_logs', 'edit')")
    && $tlVoidSlice
    && !$tlVoidUsesTemperature
) {
    $pass('temperature_create_edit_view_gates_use_temperature_logs');
} else {
    $fail('temperature_create_edit_view_gates_use_temperature_logs', 'unexpected temperature slug');
}
if (str_contains($tl, "isset(\$_POST['delete_id'])")
    && str_contains($tl, 'Hard delete is disabled for temperature records. Use Void with a mandatory reason.')
) {
    $pass('temperature_delete_id_handler_unchanged');
} else {
    $fail('temperature_delete_id_handler_unchanged', '');
}

// --- Electronic signatures: void_id + void_approval_id ---
$es = file_get_contents($root . '/app/Controllers/ElectronicSignatureController.php');
$esRevoke = $scanVoidHandlers($es, 'void_id');
$esAppr = $scanVoidHandlers($es, 'void_approval_id');
$esOk = count($esRevoke) === 1 && $esRevoke[0][0] === "'electronic_signatures'" && $esRevoke[0][1] === 'void' && $esRevoke[0][2]
    && count($esAppr) === 1 && $esAppr[0][0] === "'electronic_signatures'" && $esAppr[0][1] === 'void' && $esAppr[0][2];
if ($esOk) {
    $pass('esign_revoke_and_approval_void_require_void');
} else {
    $fail('esign_revoke_and_approval_void_require_void', json_encode(['revoke' => $esRevoke, 'appr' => $esAppr]));
}
if (str_contains($es, "isset(\$_POST['delete_id'])")
    && str_contains($es, 'Hard delete is disabled. Use Revoke with a mandatory reason.')
) {
    $pass('esign_delete_id_handler_unchanged');
} else {
    $fail('esign_delete_id_handler_unchanged', '');
}

// --- Cold-chain ---
$cc = file_get_contents($root . '/app/Controllers/ColdChainImportController.php');
$ccHandlers = $scanVoidHandlers($cc, 'void_id');
$ccOk = count($ccHandlers) === 1
    && $ccHandlers[0][0] === "'cold_chain_imports'"
    && $ccHandlers[0][1] === 'void'
    && $ccHandlers[0][2];
if ($ccOk) {
    $pass('cold_chain_void_handler_requires_void');
} else {
    $fail('cold_chain_void_handler_requires_void', json_encode($ccHandlers));
}
$ccModel = file_get_contents($root . '/app/Models/ColdChainImport.php');
if (str_contains($ccModel, 'function voidRows')
    && str_contains($ccModel, "UPDATE cold_chain_import_rows SET status='void'")
    && str_contains($ccModel, '$this->voidRows($id, $reason)')
) {
    $pass('cold_chain_parent_child_void_behaviour_unchanged');
} else {
    $fail('cold_chain_parent_child_void_behaviour_unchanged', '');
}

// --- Site compliance: dynamic $module + void ---
$sc = file_get_contents($root . '/app/Controllers/SiteComplianceController.php');
$scHandlers = $scanVoidHandlers($sc, 'void_id');
$scOk = count($scHandlers) === 1
    && $scHandlers[0][0] === '$module'
    && $scHandlers[0][1] === 'void'
    && $scHandlers[0][2];
if ($scOk) {
    $pass('site_compliance_void_handler_requires_void');
} else {
    $fail('site_compliance_void_handler_requires_void', json_encode($scHandlers));
}

// Site–contractor assignment still delete (out of scope)
$sca = file_get_contents($root . '/app/Controllers/SiteContractorController.php');
if (str_contains($sca, "requireAccess('company_sites', 'void')")
    && !str_contains($sca, "requireAccess('company_sites', 'delete')")
) {
    $pass('site_contractor_assignment_void_uses_company_sites_void');
} else {
    $fail('site_contractor_assignment_void_uses_company_sites_void', 'expected company_sites void gate');
}

// --- Views ---
$viewChecks = [
    'app/Views/premises_equipment/contractors.php' => [
        "\$moduleSlug = 'premises_equipment'",
        "\$voidButtonRequiredAction = 'void'",
        'unset($voidButtonRequiredAction)',
    ],
    'app/Views/premises_equipment/view.php' => [
        "\$moduleSlug = 'premises_equipment'",
        "\$voidButtonRequiredAction = 'void'",
        'unset($voidButtonRequiredAction)',
    ],
    'app/Views/premises_equipment/contractor_view.php' => [
        "\$moduleSlug = 'premises_equipment'",
        "\$voidButtonRequiredAction = 'void'",
        'unset($voidButtonRequiredAction)',
    ],
    'app/Views/temperature_logs/index.php' => [
        "\$moduleSlug = 'temperature_logs'",
        "\$voidButtonRequiredAction = 'void'",
        'unset($voidButtonRequiredAction)',
        "hasAccess('temperature_logs','edit')",
        "hasAccess('temperature_logs','create')",
    ],
    'app/Views/electronic_signatures/index.php' => [
        "hasAccess('electronic_signatures', 'void')",
        'name="void_id"',
        'name="void_approval_id"',
        'name="void_reason"',
        'csrfField()',
        'required',
    ],
    'app/Views/cold_chain_imports/index.php' => [
        "\$moduleSlug = 'cold_chain_imports'",
        "\$voidButtonRequiredAction = 'void'",
        'unset($voidButtonRequiredAction)',
    ],
    'app/Views/site_compliance/index.php' => [
        '$moduleSlug = $module',
        "\$voidButtonRequiredAction = 'void'",
        'unset($voidButtonRequiredAction)',
    ],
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
}
$tlView = file_get_contents($root . '/app/Views/temperature_logs/index.php');
if (preg_match("/\\\$moduleSlug\s*=\s*'temperature'/", $tlView)
    || str_contains($tlView, "\$moduleSlug='temperature'")
) {
    $viewOk = false;
    echo "temperature_logs index still uses moduleSlug temperature for void\n";
}
$esView = file_get_contents($root . '/app/Views/electronic_signatures/index.php');
if (str_contains($esView, "hasAccess('electronic_signatures', 'delete')")) {
    $viewOk = false;
    echo "esign index still delete-gates Revoke/Void UI\n";
}
if ($viewOk) {
    $pass('view_void_gates_and_optin_unset');
} else {
    $fail('view_void_gates_and_optin_unset', 'view source');
}

// --- Auth matrix: void=1 delete=0 ---
foreach ($modules as $m) {
    $setRow($uid, $m, 1, 0);
}
$cache->setValue(null, []);
$okVisible = true;
foreach ($modules as $m) {
    if (!Auth::hasAccess($m, 'void') || Auth::hasAccess($m, 'delete')) {
        $okVisible = false;
        echo "auth fail void1 for {$m}\n";
    }
}
if ($okVisible) {
    $pass('can_void1_delete0_allows_void_auth_all_slugs');
} else {
    $fail('can_void1_delete0_allows_void_auth_all_slugs', '');
}

// Partial visibility for temperature_logs + premises + each site compliance slug
$partialSlugs = [
    'premises_equipment',
    'temperature_logs',
    'cold_chain_imports',
    'premises_checks',
    'cleaning_logs',
    'pest_control_logs',
    'fire_safety_records',
];
$partialVisible = true;
foreach ($partialSlugs as $slug) {
    ob_start();
    $moduleSlug = $slug;
    $recordId = 1;
    $recordLabel = $slug . '-TEST';
    $voidButtonRequiredAction = 'void';
    require $root . '/app/Views/partials/void_button.php';
    unset($voidButtonRequiredAction);
    $out = ob_get_clean();
    if (!str_contains($out, 'void_id') || isset($voidButtonRequiredAction)) {
        $partialVisible = false;
        echo "partial not visible for {$slug}\n";
    }
}
if ($partialVisible) {
    $pass('void_user_sees_partial_all_optin_slugs');
} else {
    $fail('void_user_sees_partial_all_optin_slugs', '');
}

// E-sign UI gates via hasAccess void (not partial)
if (Auth::hasAccess('electronic_signatures', 'void') && !Auth::hasAccess('electronic_signatures', 'delete')) {
    $pass('esign_void_user_auth_for_revoke_and_evidence');
} else {
    $fail('esign_void_user_auth_for_revoke_and_evidence', '');
}

// --- Auth matrix: void=0 delete=1 ---
foreach ($modules as $m) {
    $setRow($uid, $m, 0, 1);
}
$cache->setValue(null, []);
$denied = true;
foreach ($modules as $m) {
    if (Auth::hasAccess($m, 'void') || !Auth::hasAccess($m, 'delete')) {
        $denied = false;
        echo "auth fail void0 for {$m}\n";
    }
}
$partialHidden = true;
foreach ($partialSlugs as $slug) {
    ob_start();
    $moduleSlug = $slug;
    $recordId = 1;
    $recordLabel = $slug . '-TEST';
    $voidButtonRequiredAction = 'void';
    require $root . '/app/Views/partials/void_button.php';
    unset($voidButtonRequiredAction);
    $hidden = ob_get_clean();
    if ($hidden !== '') {
        $partialHidden = false;
        echo "partial still visible for {$slug}\n";
    }
}
if ($denied && $partialHidden && !Auth::hasAccess('electronic_signatures', 'void')) {
    $pass('can_void0_delete1_hides_and_denies_void_all_slugs');
} else {
    $fail('can_void0_delete1_hides_and_denies_void_all_slugs', json_encode([
        'denied' => $denied,
        'partialHidden' => $partialHidden,
        'esign_void' => Auth::hasAccess('electronic_signatures', 'void'),
    ]));
}

// Four site-compliance slugs tested separately (auth + partial above); assert list explicitly
$scModules = ['premises_checks', 'cleaning_logs', 'pest_control_logs', 'fire_safety_records'];
$scSeparate = true;
foreach ($scModules as $m) {
    $setRow($uid, $m, 1, 0);
}
$cache->setValue(null, []);
foreach ($scModules as $m) {
    if (!Auth::hasAccess($m, 'void')) {
        $scSeparate = false;
    }
    ob_start();
    $moduleSlug = $m;
    $recordId = 99;
    $recordLabel = $m;
    $voidButtonRequiredAction = 'void';
    require $root . '/app/Views/partials/void_button.php';
    unset($voidButtonRequiredAction);
    $out = ob_get_clean();
    if (!str_contains($out, 'void_id')) {
        $scSeparate = false;
        echo "site compliance partial fail for {$m}\n";
    }
}
foreach ($scModules as $m) {
    $setRow($uid, $m, 0, 1);
}
$cache->setValue(null, []);
foreach ($scModules as $m) {
    if (Auth::hasAccess($m, 'void')) {
        $scSeparate = false;
    }
    ob_start();
    $moduleSlug = $m;
    $recordId = 99;
    $recordLabel = $m;
    $voidButtonRequiredAction = 'void';
    require $root . '/app/Views/partials/void_button.php';
    unset($voidButtonRequiredAction);
    if (ob_get_clean() !== '') {
        $scSeparate = false;
        echo "site compliance still visible for delete-only {$m}\n";
    }
}
if ($scSeparate) {
    $pass('four_site_compliance_slugs_tested_separately');
} else {
    $fail('four_site_compliance_slugs_tested_separately', '');
}

// Temperature must never use slug temperature for void path
if (!str_contains($tl, "requireAccess('temperature', 'void')")
    && !str_contains($tl, "requireAccess('temperature', 'delete')")
    && str_contains($tl, "requireAccess('temperature_logs', 'void')")
) {
    $pass('temperature_void_never_uses_temperature_slug');
} else {
    $fail('temperature_void_never_uses_temperature_slug', '');
}

echo $failures === 0
    ? "\nALL PHASE 1B-ii VOID AUTH TESTS PASSED\n"
    : "\n{$failures} FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
