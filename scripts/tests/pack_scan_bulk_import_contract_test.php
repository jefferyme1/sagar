<?php
/**
 * Pack scan + live Data Import — source contract.
 * Run: php scripts/tests/pack_scan_bulk_import_contract_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$fail = 0;

function check(bool $ok, string $label): void
{
    global $fail;
    echo ($ok ? 'PASS' : 'FAIL') . "  {$label}\n";
    if (!$ok) {
        $fail++;
    }
}

check(is_file($root . '/app/Services/Gs1Parser.php'), 'Gs1Parser service exists');

$lookup = file_get_contents($root . '/app/Controllers/LookupController.php');
check(str_contains($lookup, 'function gs1PackAction'), 'LookupController gs1PackAction');
check(str_contains($lookup, 'findByBarcode'), 'Lookup resolves product by barcode');

$routes = file_get_contents($root . '/app/routeMap.php');
check(str_contains($routes, "'lookup_gs1_pack'"), 'routeMap lookup_gs1_pack');

$add = file_get_contents($root . '/app/Views/stock_batches/add.php');
check(str_contains($add, 'data-pack-scan'), 'Batch add pack scan field');

$js = file_get_contents($root . '/assets/js/pharma.js');
check(str_contains($js, 'PharmaUI.packScan'), 'pharma.js packScan module');
check(str_contains($js, '/lookup/gs1-pack'), 'JS calls gs1-pack endpoint');

$product = file_get_contents($root . '/app/Models/Product.php');
check(str_contains($product, 'function findByBarcode'), 'Product::findByBarcode');

$di = file_get_contents($root . '/app/Models/DataImport.php');
check(str_contains($di, "LIVE_TARGETS = ['products', 'stock_batches']"), 'DataImport LIVE_TARGETS');
check(str_contains($di, 'function commitLiveImportAndMark'), 'DataImport atomic commitLiveImportAndMark');
check(str_contains($di, 'liveImportPermissionGate'), 'DataImport RBAC gate for live write');
check(str_contains($di, "'products' => ['name', 'sku', 'category']"), 'product CSV requires category');
check(str_contains($di, 'site_code'), 'batch CSV requires site_code');
check(str_contains($di, 'importProductRow') && str_contains($di, 'importBatchRow'), 'live row importers');

$dic = file_get_contents($root . '/app/Controllers/DataImportController.php');
check(
    str_contains($dic, "requireAccess('products', 'create')")
    && str_contains($dic, "requireAccess('stock_batches', 'create')"),
    'DataImportController requires target create on import'
);

$pc = file_get_contents($root . '/app/Controllers/ProductController.php');
check(str_contains($pc, "\$_GET['barcode']"), 'Product add prefill barcode from query');

exit($fail > 0 ? 1 : 0);
