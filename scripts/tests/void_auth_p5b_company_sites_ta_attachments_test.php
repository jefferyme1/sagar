<?php
/**
 * Phase 5B — Company site emergency contacts/docs + TA attachment Void auth.
 * Run: php scripts/tests/void_auth_p5b_company_sites_ta_attachments_test.php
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

$cs = file_get_contents($root . '/app/Controllers/CompanySiteController.php');
$ta = file_get_contents($root . '/app/Controllers/TechnicalAgreementController.php');
$index = file_get_contents($root . '/app/Views/company_sites/index.php');
$companyView = file_get_contents($root . '/app/Views/company_sites/company_view.php');
$siteView = file_get_contents($root . '/app/Views/company_sites/site_view.php');
$taView = file_get_contents($root . '/app/Views/technical_agreements/view.php');

$slice = static function (string $src, string $needle, int $len = 280): string {
    $pos = strpos($src, $needle);
    return $pos === false ? '' : substr($src, $pos, $len);
};

$contactSlice = $slice($cs, "isset(\$_POST['void_id'])");
if (str_contains($contactSlice, "requireAccess('company_sites', 'void')")
    && !str_contains($contactSlice, "requireAccess('company_sites', 'edit')")
) {
    $pass('emergency_contact_void_requires_void');
} else {
    $fail('emergency_contact_void_requires_void', $contactSlice);
}

$companyDocSlice = $slice($cs, "isset(\$_POST['void_company_doc_id'])");
if (str_contains($companyDocSlice, "requireAccess('company_sites', 'void')")
    && str_contains($companyDocSlice, 'verifyCsrf()')
) {
    $pass('company_doc_void_requires_void');
} else {
    $fail('company_doc_void_requires_void', $companyDocSlice);
}

$siteDocSlice = $slice($cs, "isset(\$_POST['void_site_doc_id'])");
if (str_contains($siteDocSlice, "requireAccess('company_sites', 'void')")
    && !str_contains($siteDocSlice, "requireAccess('company_sites', 'edit')")
) {
    $pass('site_doc_void_requires_void');
} else {
    $fail('site_doc_void_requires_void', $siteDocSlice);
}

$attSlice = $slice($ta, "isset(\$_POST['void_attachment_id'])");
if (str_contains($attSlice, "requireAccess('technical_agreements', 'void')")
    && !str_contains($attSlice, "requireAccess('technical_agreements', 'edit')")
) {
    $pass('ta_attachment_void_requires_void');
} else {
    $fail('ta_attachment_void_requires_void', $attSlice);
}

if (str_contains($index, "hasAccess('company_sites','void')")
    && str_contains($index, 'name="void_id"')
) {
    $pass('emergency_contact_ui_void');
} else {
    $fail('emergency_contact_ui_void', '');
}

if (str_contains($companyView, "hasAccess('company_sites', 'void')")
    && str_contains($companyView, 'void_company_doc_id')
    && str_contains($companyView, '$canVoid')
) {
    $pass('company_doc_ui_void');
} else {
    $fail('company_doc_ui_void', '');
}

if (str_contains($siteView, "hasAccess('company_sites', 'void')")
    && str_contains($siteView, 'void_site_doc_id')
) {
    $pass('site_doc_ui_void');
} else {
    $fail('site_doc_ui_void', '');
}

if (str_contains($taView, "hasAccess('technical_agreements', 'void')")
    && str_contains($taView, 'void_attachment_id')
    && str_contains($taView, '$canVoid')
) {
    $pass('ta_attachment_ui_void');
} else {
    $fail('ta_attachment_ui_void', '');
}

// Advance/upload still edit
if (str_contains($slice($cs, "isset(\$_POST['advance_company_status'])", 200), "requireAccess('company_sites', 'edit')")
    && str_contains($slice($cs, "isset(\$_POST['upload_site_doc'])", 200), "requireAccess('company_sites', 'edit')")
) {
    $pass('company_sites_advance_upload_still_edit');
} else {
    $fail('company_sites_advance_upload_still_edit', '');
}

echo $failures === 0
    ? "\nALL PHASE 5B VOID AUTH TESTS PASSED\n"
    : "\n{$failures} FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
