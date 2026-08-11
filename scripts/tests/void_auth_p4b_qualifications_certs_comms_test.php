<?php
/**
 * Phase 4B — Qualifications, External Certificates, Communication Logs, Transport Providers Void auth.
 * Run: php scripts/tests/void_auth_p4b_qualifications_certs_comms_test.php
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

$email = 'void-p4b-qual-certs@example.local';
$uid = (int)$db->query('SELECT id FROM users WHERE email=' . $db->quote($email))->fetchColumn();
if ($uid <= 0) {
    $db->prepare('INSERT INTO users (name, email, password, role, status) VALUES (?,?,?,?,?)')
        ->execute(['Void P4B Tester', $email, password_hash('x', PASSWORD_DEFAULT), 'staff', 'active']);
    $uid = (int)$db->lastInsertId();
}

$ref = new ReflectionClass(Auth::class);
$cache = $ref->getProperty('permCache');
$cache->setAccessible(true);

$setRow = static function (int $userId, string $module, int $canVoid, int $canEdit, int $canDelete = 0) use ($db): void {
    $db->prepare('DELETE FROM permissions WHERE user_id=? AND module_slug=?')->execute([$userId, $module]);
    $db->prepare(
        'INSERT INTO permissions
          (user_id, module_slug, can_view, can_create, can_edit, can_delete,
           can_submit, can_approve, can_release, can_sign, can_void, can_export, can_override)
         VALUES (?,?,1,0,?,?, 0,0,0,0,?,0,0)'
    )->execute([$userId, $module, $canEdit, $canDelete, $canVoid]);
};

Session::start();
Session::set('user_id', $uid);
Session::set('user_role', 'staff');
Session::set('user_name', 'Void P4B Tester');

$qualCtrl = file_get_contents($root . '/app/Controllers/QualificationController.php');
$extCtrl = file_get_contents($root . '/app/Controllers/ExternalCertificateController.php');
$contactCtrl = file_get_contents($root . '/app/Controllers/ContactDirectoryController.php');
$transportCtrl = file_get_contents($root . '/app/Controllers/TransportProviderController.php');

$qualIndex = file_get_contents($root . '/app/Views/qualifications/index.php');
$qualView = file_get_contents($root . '/app/Views/qualifications/view.php');
$extView = file_get_contents($root . '/app/Views/external_certificates/view.php');
$commsView = file_get_contents($root . '/app/Views/contact_directory/communications.php');
$transportView = file_get_contents($root . '/app/Views/transport_providers/view.php');

// Qualifications parent void: void not delete
if (substr_count($qualCtrl, "requireAccess('qualifications', 'void')") >= 3
    && !str_contains($qualCtrl, "requireAccess('qualifications', 'delete')")
    && preg_match("/isset\(\\\$_POST\['void_id'\]\).*?requireAccess\('qualifications', 'void'\)/s", $qualCtrl)
) {
    $pass('qualifications_void_handlers_require_void');
} else {
    $fail('qualifications_void_handlers_require_void', 'expected ≥3 void gates and no delete gate');
}

$voidDocSlice = '';
if (preg_match("/case 'void_doc':(.{0,200})/s", $qualCtrl, $mDoc)) {
    $voidDocSlice = $mDoc[1];
}
if (str_contains($voidDocSlice, "requireAccess('qualifications', 'void')")
    && !str_contains($voidDocSlice, "requireAccess('qualifications', 'edit')")
) {
    $pass('qualification_document_void_requires_void');
} else {
    $fail('qualification_document_void_requires_void', $voidDocSlice);
}

if (str_contains($qualIndex, "\$voidButtonRequiredAction = 'void'")
    && str_contains($qualView, "\$voidButtonRequiredAction = 'void'")
    && str_contains($qualView, '!empty($canVoid)')
    && str_contains($qualView, "qd_action\" value=\"void_doc\"")
) {
    $pass('qualifications_ui_void_gates');
} else {
    $fail('qualifications_ui_void_gates', '');
}

// External certificates
if (substr_count($extCtrl, "requireAccess('external_certificates', 'void')") >= 2
    && !str_contains($extCtrl, "requireAccess('external_certificates', 'delete')")
) {
    $pass('external_certificates_void_requires_void');
} else {
    $fail('external_certificates_void_requires_void', '');
}

if (str_contains($extView, "hasAccess('external_certificates', 'void')")
    && !str_contains($extView, "hasAccess('external_certificates', 'delete')")
) {
    $pass('external_certificates_ui_void_gate');
} else {
    $fail('external_certificates_ui_void_gate', '');
}

// Communication logs — server already processVoidPost; UI must use void
if (str_contains($contactCtrl, "processVoidPost(\n                'communication_logs'")
    || str_contains($contactCtrl, "processVoidPost(\r\n                'communication_logs'")
    || preg_match("/processVoidPost\(\s*'communication_logs'/s", $contactCtrl)
) {
    $pass('communication_logs_server_processVoidPost');
} else {
    $fail('communication_logs_server_processVoidPost', '');
}

if (str_contains($commsView, "hasAccess('communication_logs', 'void')")
    && str_contains($commsView, "\$voidButtonRequiredAction = 'void'")
    && !str_contains($commsView, "hasAccess('communication_logs', 'delete')")
) {
    $pass('communication_logs_ui_void_gate');
} else {
    $fail('communication_logs_ui_void_gate', '');
}

// Transport providers
if (preg_match("/isset\(\\\$_POST\['void_id'\]\).*?requireAccess\('transport_providers', 'void'\)/s", $transportCtrl)
    && preg_match("/isset\(\\\$_POST\['advance_status'\]\).*?requireAccess\('transport_providers', 'edit'\)/s", $transportCtrl)
) {
    $pass('transport_void_vs_advance_separated');
} else {
    $fail('transport_void_vs_advance_separated', '');
}

if (str_contains($transportView, "hasAccess('transport_providers','void')")
    && str_contains($transportView, '$canVoid')
    && str_contains($transportView, "name=\"void_id\"")
) {
    $pass('transport_ui_void_gate');
} else {
    $fail('transport_ui_void_gate', '');
}

// Auth matrix
foreach (['qualifications', 'external_certificates', 'communication_logs', 'transport_providers'] as $mod) {
    $setRow($uid, $mod, 1, 0, 1); // void=1 edit=0 delete=1 — delete alone must not imply void auth
}
$cache->setValue(null, []);
$ok = true;
foreach (['qualifications', 'external_certificates', 'communication_logs', 'transport_providers'] as $mod) {
    if (!Auth::hasAccess($mod, 'void') || Auth::hasAccess($mod, 'edit')) {
        $ok = false;
        break;
    }
}
if ($ok) {
    $pass('auth_void1_edit0_allows_void');
} else {
    $fail('auth_void1_edit0_allows_void', '');
}

foreach (['qualifications', 'external_certificates', 'communication_logs', 'transport_providers'] as $mod) {
    $setRow($uid, $mod, 0, 1, 1);
}
$cache->setValue(null, []);
$ok = true;
foreach (['qualifications', 'external_certificates', 'communication_logs', 'transport_providers'] as $mod) {
    if (Auth::hasAccess($mod, 'void') || !Auth::hasAccess($mod, 'edit') || !Auth::hasAccess($mod, 'delete')) {
        $ok = false;
        break;
    }
}
if ($ok) {
    $pass('auth_void0_edit1_delete1_denies_void');
} else {
    $fail('auth_void0_edit1_delete1_denies_void', '');
}

echo $failures === 0
    ? "\nALL PHASE 4B VOID AUTH TESTS PASSED\n"
    : "\n{$failures} FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
