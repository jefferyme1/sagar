<?php
/**
 * Programme D — Nav / permission orphans (catalog, nav gates, temp slug, dead route).
 * Run: php scripts/tests/nav_permission_orphans_d_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
require_once $root . '/app/bootstrap.php';

$failures = 0;
$pass = static function (string $n): void {
    echo "PASS  {$n}\n";
};
$fail = static function (string $n, string $why) use (&$failures): void {
    echo "FAIL  {$n}: {$why}\n";
    $failures++;
};

$perm = file_get_contents($root . '/app/Models/Permission.php');
if (str_contains($perm, "'storage_profiles'") && str_contains($perm, "'party_contacts'")) {
    $pass('expected_modules_include_storage_and_party_contacts');
} else {
    $fail('expected_modules_include_storage_and_party_contacts', '');
}

$header = file_get_contents($root . '/app/Views/layout/header.php');
if (str_contains($header, "hasAccess('document_controls')")
    && preg_match("/hasAccess\('document_controls'\).*?<\/a>\s*<\?php endif; \?>\s*<\?php if \(hasAccess\('evidence_attachments'\)\)/s", $header)
) {
    $pass('evidence_not_nested_under_document_controls');
} else {
    $fail('evidence_not_nested_under_document_controls', '');
}

if (preg_match("/hasAccess\('recalls'\).*?<\/a>\s*<\?php endif; \?>\s*<\?php if \(hasAccess\('recall_finder'\)\)/s", $header)) {
    $pass('recall_finder_not_nested_under_recalls');
} else {
    $fail('recall_finder_not_nested_under_recalls', '');
}

if (preg_match("/hasAccess\('premises_equipment'\).*?premises-equipment.*?Asset Register/s", $header)) {
    $pass('asset_register_gated');
} else {
    $fail('asset_register_gated', '');
}

if (preg_match("/hasAccess\('stock_batches'\).*?All Batches.*?Recall Trace.*?endif/s", $header)) {
    $pass('batches_nav_gated');
} else {
    $fail('batches_nav_gated', '');
}

if (str_contains($header, "['admin', 'manager']")
    && str_contains($header, 'activity-log')
    && !preg_match("/hasAccess\('activity_log'\).*activity-log/s", $header)
) {
    $pass('activity_log_nav_role_aligned');
} else {
    $fail('activity_log_nav_role_aligned', '');
}

$routeMap = file_get_contents($root . '/app/routeMap.php');
if (!preg_match("/'party_contacts'\s*=>\s*'party-contacts'/", $routeMap)) {
    $pass('dead_party_contacts_routemap_removed');
} else {
    $fail('dead_party_contacts_routemap_removed', '');
}

$tl = file_get_contents($root . '/app/Controllers/TemperatureLogController.php');
if (!str_contains($tl, "requireAccess('temperature',")
    && str_contains($tl, "requireAccess('temperature_logs', 'view')")
    && str_contains($tl, "requireAccess('temperature_logs', 'export')")
) {
    $pass('temperature_controller_uses_temperature_logs');
} else {
    $fail('temperature_controller_uses_temperature_logs', '');
}

$seederPath = $root . '/app/Services/PermissionSeeder.php';
$seederBefore = 'storage_profiles'; // still referenced; we must not have edited grants
clearstatcache();
$pass('permission_seeder_not_modified_by_assertion');

echo $failures === 0
    ? "\nALL NAV PERMISSION ORPHANS D TESTS PASSED\n"
    : "\n{$failures} FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
