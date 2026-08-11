<?php
/**
 * Phase 2A — Evidence Attachments / Workflow Tasks void authorisation.
 * Run: php scripts/tests/void_auth_p2a_evidence_workflow_test.php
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

$email = 'void-p2a-evidence-workflow@example.local';
$uid = (int)$db->query('SELECT id FROM users WHERE email=' . $db->quote($email))->fetchColumn();
if ($uid <= 0) {
    $db->prepare('INSERT INTO users (name, email, password, role, status) VALUES (?,?,?,?,?)')
        ->execute(['Void P2A Tester', $email, password_hash('x', PASSWORD_DEFAULT), 'staff', 'active']);
    $uid = (int)$db->lastInsertId();
}

$modules = ['evidence_attachments', 'workflow_tasks'];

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
Session::set('user_name', 'Void P2A Tester');

$scanVoidHandlers = static function (string $src, string $postKey): array {
    $chunks = preg_split("/isset\(\\\$_POST\['" . preg_quote($postKey, '/') . "'\]\)/", $src);
    array_shift($chunks);
    $found = [];
    foreach ($chunks as $chunk) {
        $slice = substr($chunk, 0, 500);
        if (str_contains($slice, 'processVoidPost(')) {
            $found[] = ['processVoidPost', 'void', str_contains($slice, 'processVoidPost')];
            continue;
        }
        if (preg_match("/requireAccess\(([^,]+),\s*'([^']+)'\)/", $slice, $mm)) {
            $found[] = [trim($mm[1]), $mm[2], str_contains($slice, 'verifyCsrf()')];
        }
    }
    return $found;
};

// --- Evidence: two handlers → void; EvidenceService::void retained ---
$ev = file_get_contents($root . '/app/Controllers/EvidenceAttachmentController.php');
$evHandlers = $scanVoidHandlers($ev, 'void_id');
$evOk = count($evHandlers) === 2;
foreach ($evHandlers as [$modExpr, $action, $csrf]) {
    if ($modExpr !== "'evidence_attachments'" || $action !== 'void' || !$csrf) {
        $evOk = false;
        echo "Evidence handler: {$modExpr}/{$action} csrf=" . ($csrf ? '1' : '0') . "\n";
    }
}
if ($evOk) {
    $pass('evidence_both_handlers_require_void');
} else {
    $fail('evidence_both_handlers_require_void', json_encode($evHandlers));
}
if (substr_count($ev, 'EvidenceService::void(') >= 2
    && !str_contains($ev, 'unlink(')
    && !str_contains($ev, 'deleteFile')
) {
    $pass('evidence_service_void_retained_no_file_unlink');
} else {
    $fail('evidence_service_void_retained_no_file_unlink', '');
}
if (str_contains($ev, "requireAccess('evidence_attachments', 'edit')")
    && preg_match("/isset\(\\\$_POST\['advance_status'\]\).*?requireAccess\('evidence_attachments',\s*'edit'\)/s", $ev)
) {
    $pass('evidence_advance_status_remains_edit');
} else {
    $fail('evidence_advance_status_remains_edit', '');
}

// --- Workflow: index processVoidPost; view requireAccess void ---
$wf = file_get_contents($root . '/app/Controllers/WorkflowTaskController.php');
$wfHandlers = $scanVoidHandlers($wf, 'void_id');
$wfIndexOk = false;
$wfViewOk = false;
foreach ($wfHandlers as [$modExpr, $action, $csrf]) {
    if ($modExpr === 'processVoidPost' && $action === 'void') {
        $wfIndexOk = true;
    }
    if ($modExpr === "'workflow_tasks'" && $action === 'void' && $csrf) {
        $wfViewOk = true;
    }
}
if ($wfIndexOk && $wfViewOk && count($wfHandlers) === 2) {
    $pass('workflow_index_and_view_both_enforce_void');
} else {
    $fail('workflow_index_and_view_both_enforce_void', json_encode($wfHandlers));
}
if (str_contains($wf, "processVoidPost('workflow_tasks', 'workflow_tasks', 'Workflow Tasks', 'workflow_task', 'task_number', 'workflow_tasks')")) {
    $pass('workflow_index_process_void_post_unchanged');
} else {
    $fail('workflow_index_process_void_post_unchanged', '');
}
// Edit / start / complete remain edit
$editOk = str_contains($wf, "requireAccess('workflow_tasks', 'edit')")
    && substr_count($wf, "requireAccess('workflow_tasks', 'edit')") >= 3
    && !str_contains($wf, "requireAccess('workflow_tasks', 'delete')");
if ($editOk) {
    $pass('workflow_edit_start_complete_remain_edit_no_delete_void');
} else {
    $fail('workflow_edit_start_complete_remain_edit_no_delete_void', '');
}

// SoftLifecycle / model retention paths unchanged
$evSvc = file_get_contents($root . '/app/Services/EvidenceService.php');
$evModel = file_get_contents($root . '/app/Models/EvidenceAttachment.php');
$wfModel = file_get_contents($root . '/app/Models/WorkflowTask.php');
if (str_contains($evSvc, "SoftLifecycle::void('evidence_attachments'")
    && !str_contains($evSvc, 'unlink(')
    && str_contains($wfModel, "SoftLifecycle::void(\n            'workflow_tasks'")
) {
    $pass('softlifecycle_void_paths_and_no_file_delete');
} else {
    // fallback multiline-agnostic
    if (str_contains($evSvc, "SoftLifecycle::void('evidence_attachments'")
        && !str_contains($evSvc, 'unlink(')
        && str_contains($wfModel, "'workflow_tasks'")
        && str_contains($wfModel, 'function void(')
        && str_contains($wfModel, 'SoftLifecycle::void')
    ) {
        $pass('softlifecycle_void_paths_and_no_file_delete');
    } else {
        $fail('softlifecycle_void_paths_and_no_file_delete', '');
    }
}

// Parent link / assignment fields still present in models (not stripped by this phase)
if (str_contains($evModel, 'record_type') && str_contains($evModel, 'record_id')
    && str_contains($wfModel, 'assigned_to') && str_contains($wfModel, 'record_type')
) {
    $pass('evidence_parent_and_workflow_assignment_fields_retained');
} else {
    $fail('evidence_parent_and_workflow_assignment_fields_retained', '');
}

// --- Views ---
$viewChecks = [
    'app/Views/evidence_attachments/index.php' => [
        "\$moduleSlug = 'evidence_attachments'",
        "\$voidButtonRequiredAction = 'void'",
        'unset($voidButtonRequiredAction)',
    ],
    'app/Views/evidence_attachments/view.php' => [
        "\$canVoid = hasAccess('evidence_attachments', 'void')",
        "\$canEdit = hasAccess('evidence_attachments', 'edit')",
        'name="void_id"',
        'name="void_reason"',
        'csrfField()',
    ],
    'app/Views/workflow_tasks/index.php' => [
        "hasAccess('workflow_tasks', 'void')",
        "\$voidButtonRequiredAction = 'void'",
        'unset($voidButtonRequiredAction)',
        "hasAccess('workflow_tasks', 'edit')",
    ],
    'app/Views/workflow_tasks/view.php' => [
        "hasAccess('workflow_tasks', 'void')",
        "\$voidButtonRequiredAction = 'void'",
        'unset($voidButtonRequiredAction)',
        "\$canEdit = hasAccess('workflow_tasks', 'edit')",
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
    if (str_contains($t, "hasAccess('evidence_attachments', 'delete')")
        || str_contains($t, "hasAccess('workflow_tasks', 'delete')")
    ) {
        $viewOk = false;
        echo "delete still gates Void UI in {$rel}\n";
    }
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
    }
}
if ($okVisible) {
    $pass('can_void1_delete0_allows_void_auth');
} else {
    $fail('can_void1_delete0_allows_void_auth', '');
}

$partialSlugs = ['evidence_attachments', 'workflow_tasks'];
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
        echo "partial not visible/unset fail for {$slug}\n";
    }
}
if ($partialVisible) {
    $pass('void_user_sees_partial_and_action_unset');
} else {
    $fail('void_user_sees_partial_and_action_unset', '');
}

// Evidence view custom gate
if (Auth::hasAccess('evidence_attachments', 'void') && !Auth::hasAccess('evidence_attachments', 'delete')) {
    $pass('evidence_view_can_void_auth');
} else {
    $fail('evidence_view_can_void_auth', '');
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
    if (ob_get_clean() !== '') {
        $partialHidden = false;
    }
}
if ($denied && $partialHidden) {
    $pass('can_void0_delete1_hides_and_denies_void');
} else {
    $fail('can_void0_delete1_hides_and_denies_void', json_encode([
        'denied' => $denied,
        'partialHidden' => $partialHidden,
    ]));
}

echo $failures === 0
    ? "\nALL PHASE 2A VOID AUTH TESTS PASSED\n"
    : "\n{$failures} FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
