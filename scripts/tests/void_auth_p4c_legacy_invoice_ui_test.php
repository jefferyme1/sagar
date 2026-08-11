<?php
/**
 * Phase 4C micro — Legacy Invoice Void UI alignment (server already processVoidPost/void).
 * Run: php scripts/tests/void_auth_p4c_legacy_invoice_ui_test.php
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

$ctrl = file_get_contents($root . '/app/Controllers/InvoiceController.php');
$view = file_get_contents($root . '/app/Views/invoices/view.php');
$index = file_get_contents($root . '/app/Views/invoices/index.php');

if (substr_count($ctrl, "processVoidPost('invoices'") >= 2) {
    $pass('legacy_invoice_server_processVoidPost_unchanged');
} else {
    $fail('legacy_invoice_server_processVoidPost_unchanged', '');
}

// Modern invoice controllers untouched in this branch (presence check only)
foreach (['CustomerInvoiceController.php', 'SupplierInvoiceController.php', 'ContractorInvoiceController.php'] as $f) {
    $src = file_get_contents($root . '/app/Controllers/' . $f);
    if (str_contains($src, "requireAccess(") && str_contains($src, "'void'")) {
        $pass('modern_' . strtolower(str_replace('Controller.php', '', $f)) . '_still_void');
    } else {
        $fail('modern_' . strtolower(str_replace('Controller.php', '', $f)) . '_still_void', '');
    }
}

if (str_contains($view, "hasAccess('invoices','void')")
    && !str_contains($view, "hasAccess('invoices','delete')")
    && str_contains($view, 'name="void_id"')
) {
    $pass('legacy_invoice_view_ui_void');
} else {
    $fail('legacy_invoice_view_ui_void', '');
}

if (str_contains($index, "\$voidButtonRequiredAction='void'")
    && str_contains($index, "\$moduleSlug='invoices'")
) {
    $pass('legacy_invoice_index_ui_void');
} else {
    $fail('legacy_invoice_index_ui_void', '');
}

if (str_contains($view, "hasAccess('invoices','edit')")) {
    $pass('legacy_invoice_advance_still_edit');
} else {
    $fail('legacy_invoice_advance_still_edit', '');
}

echo $failures === 0
    ? "\nALL PHASE 4C LEGACY INVOICE VOID UI TESTS PASSED\n"
    : "\n{$failures} FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
