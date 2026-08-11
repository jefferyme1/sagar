<?php
/**
 * Programme C1 — Export permission gates (static source scan).
 * Verifies each listed export branch calls requireAccess(..., 'export')
 * before building/outputting CSV (or accountant export pack).
 *
 * Run: php scripts/tests/export_permission_c1_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$failures = 0;
$pass = static function (string $n): void {
    echo "PASS  {$n}\n";
};
$fail = static function (string $n, string $why) use (&$failures): void {
    echo "FAIL  {$n}: {$why}\n";
    $failures++;
};

/**
 * For each export=csv branch, require that requireAccess('<module>', 'export')
 * appears in the first ~400 chars after the branch open (before CSV build).
 *
 * @return list<array{0:int,1:string}> matched offsets and nearby slices
 */
$scanCsvExportGates = static function (string $src, string $module): array {
    $found = [];
    if (!preg_match_all("/isset\(\\\$_GET\['export'\]\)\s*&&\s*\\\$_GET\['export'\]\s*===\s*'csv'/", $src, $m, PREG_OFFSET_CAPTURE)) {
        return $found;
    }
    foreach ($m[0] as $hit) {
        $offset = (int)$hit[1];
        $slice = substr($src, $offset, 450);
        $found[] = [$offset, $slice];
    }
    return $found;
};

$expectExportInSlice = static function (string $slice, string $module): bool {
    return (bool)preg_match(
        "/requireAccess\(\s*'" . preg_quote($module, '/') . "'\s*,\s*'export'\s*\)/",
        $slice
    );
};

// Single-branch CSV list exports
$cases = [
    'CustomerController.php' => 'customers',
    'SupplierController.php' => 'suppliers',
    'ProductController.php' => 'products',
    'ActivityLogController.php' => 'activity_log',
    'DeviationController.php' => 'deviations',
    'ComplaintController.php' => 'complaints',
    'RecallController.php' => 'recalls',
    'AuditController.php' => 'audits',
    'DefectiveStockController.php' => 'defective_stock',
    'FalsifiedMedicineController.php' => 'falsified_medicines',
    'DocumentControlController.php' => 'document_controls',
    'SopController.php' => 'sops',
    'FormTemplateController.php' => 'forms_templates',
    'TemperatureLogController.php' => 'temperature_logs',
];

foreach ($cases as $file => $module) {
    $path = $root . '/app/Controllers/' . $file;
    if (!is_file($path)) {
        $fail($file, 'file missing');
        continue;
    }
    $src = (string)file_get_contents($path);
    $branches = $scanCsvExportGates($src, $module);
    if ($branches === []) {
        $fail($file, 'no export=csv branch found');
        continue;
    }
    // Sop / FormTemplate: only the list CSV branch (first export=csv) must gate;
    // historic import template / blank templates are separate and must not be required here.
    $ok = true;
    foreach ($branches as [$offset, $slice]) {
        if (!$expectExportInSlice($slice, $module)) {
            $ok = false;
            $fail("{$file}:{$module}", 'export=csv branch missing requireAccess(..., \'export\') near offset ' . $offset);
        }
    }
    if ($ok) {
        $pass("{$file}:{$module}");
    }

    // Activity log must keep role gate on export
    if ($file === 'ActivityLogController.php') {
        $exportSlice = $branches[0][1] ?? '';
        if (str_contains($exportSlice, "requireRole(['admin', 'manager'])")
            || str_contains($exportSlice, 'requireRole(["admin", "manager"])')) {
            $pass('ActivityLogController.php:role_gate_kept');
        } else {
            $fail('ActivityLogController.php:role_gate_kept', 'existing requireRole gate missing on export branch');
        }
    }
}

// AccountsFinance: payments CSV, vat CSV, and exportPackAction
$afPath = $root . '/app/Controllers/AccountsFinanceController.php';
$af = (string)file_get_contents($afPath);
$afBranches = $scanCsvExportGates($af, 'accounts_finance');
if (count($afBranches) < 2) {
    $fail('AccountsFinanceController.php:csv_branches', 'expected payments + vat export=csv branches, found ' . count($afBranches));
} else {
    $afOk = true;
    foreach ($afBranches as [$offset, $slice]) {
        if (!$expectExportInSlice($slice, 'accounts_finance')) {
            $afOk = false;
            $fail('AccountsFinanceController.php:csv', 'export=csv missing requireAccess(..., \'export\') near offset ' . $offset);
        }
    }
    if ($afOk) {
        $pass('AccountsFinanceController.php:payments_and_vat_csv');
    }
}

if (!preg_match(
    "/function\s+exportPackAction\s*\(\s*\)\s*:\s*void\s*\{(.{0,400})/s",
    $af,
    $packM
)) {
    $fail('AccountsFinanceController.php:exportPackAction', 'exportPackAction not found');
} elseif (!preg_match("/requireAccess\(\s*'accounts_finance'\s*,\s*'export'\s*\)/", $packM[1])) {
    $fail('AccountsFinanceController.php:exportPackAction', 'missing requireAccess(\'accounts_finance\', \'export\') at start of action');
} else {
    $pass('AccountsFinanceController.php:exportPackAction');
}

// Guard: Sop historic import template must NOT be gated as list CSV export permission
$sop = (string)file_get_contents($root . '/app/Controllers/SopController.php');
if (preg_match("/sop_historic_import_template\.csv/", $sop)
    && preg_match("/isset\(\\\$_GET\['template'\]\)\s*&&\s*\\\$_GET\['template'\]\s*===\s*'1'\s*\)\s*\{(.{0,350})/s", $sop, $tm)
) {
    if (preg_match("/requireAccess\(\s*'sops'\s*,\s*'export'\s*\)/", $tm[1])) {
        $fail('SopController.php:historic_template', 'historic import template must not require export permission');
    } else {
        $pass('SopController.php:historic_template_untouched');
    }
} else {
    $pass('SopController.php:historic_template_untouched');
}

echo $failures === 0 ? "\nALL PASS\n" : "\n{$failures} FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
