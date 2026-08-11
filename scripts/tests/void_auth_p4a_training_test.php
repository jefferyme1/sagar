<?php
/**
 * Phase 4A — Training Void authorisation (matrix, requirements, rules, records, SOP sign-offs).
 * Run: php scripts/tests/void_auth_p4a_training_test.php
 *
 * Policy: Void requires module void in UI + server. Edit/advance-status remain edit.
 * Requirements and role×site rules use parent module training_matrix.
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

$email = 'void-p4a-training@example.local';
$uid = (int)$db->query('SELECT id FROM users WHERE email=' . $db->quote($email))->fetchColumn();
if ($uid <= 0) {
    $db->prepare('INSERT INTO users (name, email, password, role, status) VALUES (?,?,?,?,?)')
        ->execute(['Void P4A Tester', $email, password_hash('x', PASSWORD_DEFAULT), 'staff', 'active']);
    $uid = (int)$db->lastInsertId();
}

$ref = new ReflectionClass(Auth::class);
$cache = $ref->getProperty('permCache');
$cache->setAccessible(true);

$setRow = static function (int $userId, string $module, int $canVoid, int $canEdit) use ($db): void {
    $db->prepare('DELETE FROM permissions WHERE user_id=? AND module_slug=?')->execute([$userId, $module]);
    $db->prepare(
        'INSERT INTO permissions
          (user_id, module_slug, can_view, can_create, can_edit, can_delete,
           can_submit, can_approve, can_release, can_sign, can_void, can_export, can_override)
         VALUES (?,?,1,0,?,0, 0,0,0,0,?,0,0)'
    )->execute([$userId, $module, $canEdit, $canVoid]);
};

Session::start();
Session::set('user_id', $uid);
Session::set('user_role', 'staff');
Session::set('user_name', 'Void P4A Tester');

$ctrl = file_get_contents($root . '/app/Controllers/TrainingController.php');
$views = [
    'matrix' => file_get_contents($root . '/app/Views/training/matrix.php'),
    'records' => file_get_contents($root . '/app/Views/training/records.php'),
    'signoffs' => file_get_contents($root . '/app/Views/training/signoffs.php'),
    'requirements' => file_get_contents($root . '/app/Views/training/requirements.php'),
    'rules' => file_get_contents($root . '/app/Views/training/rules.php'),
];

$assertVoidHandler = static function (
    string $label,
    string $src,
    string $tableHint,
    string $module,
    string $action = 'void'
) use ($pass, $fail): void {
    // Match void_id blocks near the named table / redirect context
    if (!preg_match_all(
        '/isset\(\$_POST\[\'void_id\'\]\)\s*\)\s*\{(.{0,450})/s',
        $src,
        $matches
    )) {
        $fail($label . '_handler_present', 'no void_id blocks');
        return;
    }
    $found = false;
    foreach ($matches[1] as $slice) {
        if ($tableHint !== '' && !str_contains($slice, $tableHint)) {
            continue;
        }
        $found = true;
        $needsVoid = "requireAccess('{$module}', '{$action}')";
        $badEdit = "requireAccess('{$module}', 'edit')";
        if (str_contains($slice, $needsVoid)
            && str_contains($slice, 'verifyCsrf()')
            && !str_contains($slice, $badEdit)
        ) {
            $pass($label . '_server_requires_' . $module . '_' . $action);
        } else {
            $fail($label . '_server_requires_' . $module . '_' . $action, $slice);
        }
        return;
    }
    if (!$found) {
        $fail($label . '_handler_present', 'no matching void block for ' . $tableHint);
    }
};

$assertVoidHandler('matrix', $ctrl, "voidRecord('training_matrix'", 'training_matrix');
$assertVoidHandler('records', $ctrl, "voidRecord('training_records'", 'training_records');
$assertVoidHandler('signoffs', $ctrl, "voidRecord('sop_signoffs'", 'sop_signoffs');
$assertVoidHandler('requirements', $ctrl, "voidRecord('training_requirements'", 'training_matrix');
$assertVoidHandler('rules', $ctrl, "voidRecord('training_role_site_rules'", 'training_matrix');

// Advance-status still edit (not void)
foreach ([
    'advanceSignoffStatus' => 'sop_signoffs',
    'advanceRequirementStatus' => 'training_matrix',
    'advanceRuleStatus' => 'training_matrix',
] as $fn => $mod) {
    if (!preg_match(
        '/isset\(\$_POST\[\'advance_status\'\]\).*?requireAccess\(\'' . preg_quote($mod, '/') . '\',\s*\'edit\'\).*?' . preg_quote($fn, '/') . '/s',
        $ctrl
    )) {
        // looser: advance block still uses edit nearby
        $ok = false;
        $chunks = preg_split("/isset\(\\\$_POST\['advance_status'\]\)/", $ctrl);
        foreach (array_slice($chunks, 1) as $chunk) {
            $slice = substr($chunk, 0, 350);
            if (str_contains($slice, $fn) && str_contains($slice, "requireAccess('{$mod}', 'edit')")) {
                $ok = true;
                break;
            }
        }
        if ($ok) {
            $pass($fn . '_still_requires_edit');
        } else {
            $fail($fn . '_still_requires_edit', '');
        }
    } else {
        $pass($fn . '_still_requires_edit');
    }
}

// UI gates
$uiChecks = [
    ['matrix', "hasAccess('training_matrix','void')", "hasAccess('training_matrix','edit')"],
    ['records', "hasAccess('training_records','void')", "hasAccess('training_records','edit')"],
    ['signoffs', "hasAccess('sop_signoffs','void')", null],
    ['requirements', "hasAccess('training_matrix', 'void')", null],
    ['rules', "hasAccess('training_matrix', 'void')", null],
];
foreach ($uiChecks as [$key, $need, $mustNotBeSole]) {
    $v = $views[$key];
    if (!str_contains($v, $need) || !str_contains($v, 'name="void_id"')) {
        $fail("ui_{$key}_void_gate", 'missing void hasAccess or void_id');
        continue;
    }
    // Void button must not be nested only under edit without separate canVoid
    if ($key === 'requirements' || $key === 'rules') {
        if (str_contains($v, '$canVoid') && preg_match('/\$canVoid\s*=\s*hasAccess\(\'training_matrix\',\s*\'void\'\)/', $v)) {
            $pass("ui_{$key}_void_gate");
        } else {
            $fail("ui_{$key}_void_gate", 'canVoid not separated');
        }
    } elseif ($key === 'signoffs') {
        if (str_contains($v, "hasAccess('sop_signoffs','edit')")
            && str_contains($v, "hasAccess('sop_signoffs','void')")
            && str_contains($v, '$canEdit && $next')
            && str_contains($v, '$canVoid && ($r[\'status\']')
        ) {
            $pass('ui_signoffs_void_vs_advance_separated');
        } else {
            $fail('ui_signoffs_void_vs_advance_separated', '');
        }
    } else {
        $pass("ui_{$key}_void_gate");
    }
}

// Auth matrix: void without edit
$setRow($uid, 'training_matrix', 1, 0);
$setRow($uid, 'training_records', 1, 0);
$setRow($uid, 'sop_signoffs', 1, 0);
$cache->setValue(null, []);
if (Auth::hasAccess('training_matrix', 'void') && !Auth::hasAccess('training_matrix', 'edit')
    && Auth::hasAccess('training_records', 'void') && !Auth::hasAccess('training_records', 'edit')
    && Auth::hasAccess('sop_signoffs', 'void') && !Auth::hasAccess('sop_signoffs', 'edit')
) {
    $pass('auth_void1_edit0_allows_void_denies_edit');
} else {
    $fail('auth_void1_edit0_allows_void_denies_edit', '');
}

$setRow($uid, 'training_matrix', 0, 1);
$setRow($uid, 'training_records', 0, 1);
$setRow($uid, 'sop_signoffs', 0, 1);
$cache->setValue(null, []);
if (!Auth::hasAccess('training_matrix', 'void') && Auth::hasAccess('training_matrix', 'edit')
    && !Auth::hasAccess('training_records', 'void') && Auth::hasAccess('training_records', 'edit')
    && !Auth::hasAccess('sop_signoffs', 'void') && Auth::hasAccess('sop_signoffs', 'edit')
) {
    $pass('auth_void0_edit1_denies_void_allows_edit');
} else {
    $fail('auth_void0_edit1_denies_void_allows_edit', '');
}

echo $failures === 0
    ? "\nALL PHASE 4A TRAINING VOID AUTH TESTS PASSED\n"
    : "\n{$failures} FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
