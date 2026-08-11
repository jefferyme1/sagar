<?php
/**
 * Permissions matrix — missing can_* keys must not emit Undefined array key warnings.
 * Staging defect: Admin Tools → Permissions showed Undefined array key "can_submit"
 * when forUser() fell back to the 4-column SELECT (no extended flags).
 *
 * Run: php scripts/tests/permissions_missing_can_keys_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
require_once $root . '/app/bootstrap.php';

use App\Models\Permission;

$failures = 0;
$pass = static function (string $n): void {
    echo "PASS  {$n}\n";
};
$fail = static function (string $n, string $why) use (&$failures): void {
    echo "FAIL  {$n}: {$why}\n";
    $failures++;
};

/** Contract mirror of permMatrixChecked / userFormPermChecked safe lookup. */
$safeFlag = static function (array $perms, string $slug, string $action, bool $missingSlugDefaultView): bool {
    if (!isset($perms[$slug])) {
        return $missingSlugDefaultView && $action === 'view';
    }
    return (bool)($perms[$slug]['can_' . $action] ?? false);
};

$permIndex = (string)file_get_contents($root . '/app/Views/permissions/index.php');
$userMatrix = (string)file_get_contents($root . '/app/Views/users/_perm_matrix.php');
$modelSrc = (string)file_get_contents($root . '/app/Models/Permission.php');

if (preg_match(
    '/function permMatrixChecked[\s\S]{0,400}?\$perms\[\$slug\]\[\'can_\'\s*\.\s*\$action\]\s*\?\?\s*false/',
    $permIndex
) === 1) {
    $pass('permissions_index_uses_null_coalesce');
} else {
    $fail('permissions_index_uses_null_coalesce', 'permMatrixChecked missing ?? false');
}

if (preg_match(
    '/function userFormPermChecked[\s\S]{0,400}?\$perms\[\$slug\]\[\'can_\'\s*\.\s*\$action\]\s*\?\?\s*false/',
    $userMatrix
) === 1) {
    $pass('user_form_matrix_uses_null_coalesce');
} else {
    $fail('user_form_matrix_uses_null_coalesce', 'userFormPermChecked missing ?? false');
}

if (str_contains($modelSrc, "\$row['can_' . \$action] ?? 0")
    || str_contains($modelSrc, '$row[\'can_\' . $action] ?? 0')
) {
    $pass('forUser_normalizes_missing_can_keys');
} else {
    $fail('forUser_normalizes_missing_can_keys', 'Permission::forUser missing key normalisation');
}

// Partial row shaped like the legacy 4-column fallback SELECT
$partial = [
    'customers' => [
        'module_slug' => 'customers',
        'can_view' => 1,
        'can_create' => 1,
        'can_edit' => 0,
        'can_delete' => 0,
    ],
];

$extended = ['submit', 'approve', 'release', 'sign', 'void', 'export', 'override'];
$allQuiet = true;
set_error_handler(static function (int $severity, string $message) use (&$allQuiet): bool {
    if (str_contains($message, 'Undefined array key')) {
        $allQuiet = false;
        return true;
    }
    return false;
});

foreach (Permission::PERM_ACTIONS as $action) {
    $adminMatrix = $safeFlag($partial, 'customers', $action, true);
    $userForm = $safeFlag($partial, 'customers', $action, false);
    $viaCoalesce = (bool)($partial['customers']['can_' . $action] ?? false);
    if ($action === 'view' || $action === 'create') {
        if ($adminMatrix !== true || $viaCoalesce !== true) {
            $fail("partial_row_{$action}", 'expected checked');
            $allQuiet = false;
        } elseif ($action === 'view' && $userForm !== true) {
            $fail("partial_row_{$action}_user_form", 'view should remain checked');
            $allQuiet = false;
        }
    } else {
        if ($adminMatrix !== false || $userForm !== false || $viaCoalesce !== false) {
            $fail("partial_row_{$action}", 'missing extended flag must be false');
            $allQuiet = false;
        }
    }
}
restore_error_handler();

if ($allQuiet) {
    $pass('safe_lookup_no_undefined_key_warnings');
} else {
    $fail('safe_lookup_no_undefined_key_warnings', 'unexpected warning or wrong flag value');
}

// Document which keys the staging defect class covers (same class as can_submit)
foreach ($extended as $action) {
    if (!array_key_exists('can_' . $action, $partial['customers'])) {
        $pass("extended_key_absent_can_{$action}");
    } else {
        $fail("extended_key_absent_can_{$action}", 'fixture unexpectedly has key');
    }
}

// Legacy defaults unchanged: missing module slug → view on for Admin matrix helper
if ($safeFlag([], 'products', 'view', true) === true
    && $safeFlag([], 'products', 'edit', true) === false
    && $safeFlag([], 'products', 'submit', true) === false
) {
    $pass('admin_matrix_missing_slug_legacy_view_default');
} else {
    $fail('admin_matrix_missing_slug_legacy_view_default', '');
}

if ($safeFlag([], 'products', 'view', false) === false) {
    $pass('user_form_missing_slug_defaults_false');
} else {
    $fail('user_form_missing_slug_defaults_false', '');
}

// Runtime: forUser normalisation fills every PERM_ACTIONS key
$model = new Permission();
$email = 'perm-missing-keys@example.local';
$db = \App\Core\Database::connection();
$uid = (int)$db->query('SELECT id FROM users WHERE email=' . $db->quote($email))->fetchColumn();
if ($uid <= 0) {
    $db->prepare('INSERT INTO users (name, email, password, role, status) VALUES (?,?,?,?,?)')
        ->execute(['Perm Missing Keys', $email, password_hash('x', PASSWORD_DEFAULT), 'staff', 'active']);
    $uid = (int)$db->lastInsertId();
}
$db->prepare('DELETE FROM permissions WHERE user_id=?')->execute([$uid]);
$db->prepare(
    'INSERT INTO permissions (user_id, module_slug, can_view, can_create, can_edit, can_delete)
     VALUES (?,?,1,0,0,0)'
)->execute([$uid, 'customers']);

$rows = $model->forUser($uid);
if (!isset($rows['customers'])) {
    $fail('forUser_returns_customers_row', 'no row');
} else {
    $pass('forUser_returns_customers_row');
    $missing = [];
    foreach (Permission::PERM_ACTIONS as $action) {
        $k = 'can_' . $action;
        if (!array_key_exists($k, $rows['customers'])) {
            $missing[] = $k;
        }
    }
    if ($missing === []) {
        $pass('forUser_row_has_all_perm_action_keys');
    } else {
        $fail('forUser_row_has_all_perm_action_keys', implode(',', $missing));
    }
    if ((int)$rows['customers']['can_view'] === 1
        && (int)($rows['customers']['can_submit'] ?? -1) === 0
        && (int)($rows['customers']['can_void'] ?? -1) === 0
    ) {
        $pass('forUser_extended_flags_default_zero');
    } else {
        $fail('forUser_extended_flags_default_zero', json_encode($rows['customers']));
    }
}

echo $failures === 0
    ? "\nALL PERMISSIONS MISSING CAN_* KEYS TESTS PASSED\n"
    : "\n{$failures} PERMISSIONS MISSING CAN_* KEY TEST(S) FAILED\n";
exit($failures === 0 ? 0 : 1);
