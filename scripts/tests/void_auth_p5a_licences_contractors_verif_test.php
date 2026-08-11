<?php
/**
 * Phase 5A — Supplier licences, site contractors, party-verification doc Void auth.
 * Run: php scripts/tests/void_auth_p5a_licences_contractors_verif_test.php
 *
 * Deferred: Party Contacts (ambiguous parent vs party_contacts void slug).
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

$licCtrl = file_get_contents($root . '/app/Controllers/SupplierLicenceController.php');
$scCtrl = file_get_contents($root . '/app/Controllers/SiteContractorController.php');
$verif = file_get_contents($root . '/app/Controllers/Concerns/HandlesPartyVerification.php');
$supView = file_get_contents($root . '/app/Views/suppliers/view.php');
$siteView = file_get_contents($root . '/app/Views/company_sites/site_view.php');
$verifPanel = file_get_contents($root . '/app/Views/partials/party_verification_panel.php');
$partyPanel = file_get_contents($root . '/app/Views/partials/party_contacts_panel.php');
$partyCtrl = file_get_contents($root . '/app/Controllers/PartyContactController.php');

if (preg_match('/function voidAction\(\): void\s*\{\s*\$this->requireAccess\(\'suppliers\', \'void\'\)/s', $licCtrl)
    && preg_match('/function advanceAction\(\): void\s*\{\s*\$this->requireAccess\(\'suppliers\', \'edit\'\)/s', $licCtrl)
) {
    $pass('supplier_licence_void_vs_advance');
} else {
    $fail('supplier_licence_void_vs_advance', '');
}

if (str_contains($supView, "hasAccess('suppliers', 'void')")
    && str_contains($supView, 'supplier_licence_void')
) {
    $pass('supplier_licence_ui_void');
} else {
    $fail('supplier_licence_ui_void', '');
}

if (preg_match('/function voidAction\(\): void\s*\{\s*\$this->requireAccess\(\'company_sites\', \'void\'\)/s', $scCtrl)
    && preg_match('/isset\(\$_POST\[\'advance_status\'\]\).*?requireAccess\(\'company_sites\', \'edit\'\)/s', $scCtrl)
) {
    $pass('site_contractor_void_vs_advance');
} else {
    $fail('site_contractor_void_vs_advance', '');
}

if (str_contains($siteView, "hasAccess('company_sites','void')")
    && str_contains($siteView, 'site-contractor/void')
) {
    $pass('site_contractor_ui_void');
} else {
    $fail('site_contractor_ui_void', '');
}

$verifSlice = '';
if (preg_match("/isset\(\\\$_POST\['void_verification_doc_id'\]\)(.{0,250})/s", $verif, $m)) {
    $verifSlice = $m[1];
}
if (str_contains($verifSlice, "requireAccess(\$module, 'void')")
    && !str_contains($verifSlice, "requireAccess(\$module, 'edit')")
) {
    $pass('party_verification_void_requires_parent_void');
} else {
    $fail('party_verification_void_requires_parent_void', $verifSlice);
}

if (str_contains($verifPanel, "hasAccess(\$moduleSlug, 'void')")
    && str_contains($verifPanel, '$canVoid')
    && str_contains($verifPanel, 'void_verification_doc_id')
) {
    $pass('party_verification_ui_void');
} else {
    $fail('party_verification_ui_void', '');
}

// Deferred party contacts still on delete/edit OR logic
if (str_contains($partyCtrl, "hasAccess(\$module, 'delete')")
    && str_contains($partyPanel, "hasAccess('party_contacts', 'delete')")
) {
    $pass('party_contacts_deferred_unchanged');
} else {
    $fail('party_contacts_deferred_unchanged', 'expected deferred ambiguous auth still present');
}

echo $failures === 0
    ? "\nALL PHASE 5A VOID AUTH TESTS PASSED\n"
    : "\n{$failures} FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
