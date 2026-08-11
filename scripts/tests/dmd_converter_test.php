<?php
/**
 * dm+d → portal CSV converter + scan card contract.
 * Run: php scripts/tests/dmd_converter_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
require_once $root . '/app/bootstrap.php';

use App\Services\DmdProductCsvConverter;

$fail = 0;
function check(bool $ok, string $label): void
{
    global $fail;
    echo ($ok ? 'PASS' : 'FAIL') . "  {$label}\n";
    if (!$ok) {
        $fail++;
    }
}

$conv = new DmdProductCsvConverter();
$parsed = $conv->parsePackName('Paracetamol 500mg tablets (Demo) 28 tablet');
check($parsed['strength'] === '500mg', 'parsePackName strength');
check($parsed['category'] === 'tablet', 'parsePackName category');
check($parsed['pack_size'] !== '', 'parsePackName pack_size');

$fixture = $root . '/scripts/tests/fixtures/dmd';
$out = sys_get_temp_dir() . '/dmd_portal_test_' . getmypid() . '.csv';
$result = $conv->convertDirectory($fixture, $out, ['require_gtin' => true]);
check($result['ok'] === true, 'convert fixture ok');
check($result['rows'] === 2, 'two packs with GTIN (100-pack skipped)');
check(is_file($out), 'csv written');

$csv = file_get_contents($out) ?: '';
check(str_contains($csv, 'name,sku,category,barcode,manufacturer'), 'csv headers');
check(str_contains($csv, '05037563003235') || str_contains($csv, '5037563003235'), 'gtin present');
check(str_contains($csv, 'Demo Pharma Ltd'), 'manufacturer from lookup');
check(str_contains($csv, '37365911000001107'), 'sku = AMPP id');

@unlink($out);

$js = file_get_contents($root . '/assets/js/pharma.js');
check(str_contains($js, 'packScanResultCard') || str_contains($js, 'showCard'), 'packScan showCard');
$add = file_get_contents($root . '/app/Views/stock_batches/add.php');
check(str_contains($add, 'packScanResultCard'), 'New Batch scan result card markup');
$lookup = file_get_contents($root . '/app/Controllers/LookupController.php');
check(str_contains($lookup, "'strength'") && str_contains($lookup, "'pack_size'"), 'gs1-pack returns strength/pack');

exit($fail > 0 ? 1 : 0);
