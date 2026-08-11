<?php
/**
 * Convert NHS dm+d XML (from TRUD) → portal Product CSV for Data Imports.
 *
 * Usage:
 *   php scripts/dmd_to_portal_csv.php --in=/path/to/dmd/xml --out=/path/to/products.csv
 *
 * Options:
 *   --in=DIR            Directory containing f_amp*.xml, f_ampp*.xml, f_gtin*.xml
 *   --out=FILE          Output CSV path (default: storage/tmp/dmd_products.csv)
 *   --name-contains=X   Only rows whose pack name contains X (case-insensitive)
 *   --limit=N           Max rows (0 = all)
 *   --include-no-gtin   Include packs without a GTIN (barcode blank)
 *
 * Then: Data Imports → Products → paste/upload CSV → Validate → Imported.
 *
 * Licence: you must accept TRUD / OGL terms when downloading dm+d. Not FMD verification.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
ini_set('memory_limit', '512M');
require_once $root . '/app/bootstrap.php';

use App\Services\DmdProductCsvConverter;

$opts = [
    'in' => '',
    'out' => $root . '/storage/tmp/dmd_products.csv',
    'name-contains' => '',
    'limit' => '0',
    'include-no-gtin' => false,
];
foreach ($argv as $i => $arg) {
    if ($i === 0) {
        continue;
    }
    if ($arg === '--include-no-gtin') {
        $opts['include-no-gtin'] = true;
        continue;
    }
    if (preg_match('/^--([^=]+)=(.*)$/', $arg, $m)) {
        $opts[$m[1]] = $m[2];
    }
}

if ($opts['in'] === '' || !is_dir($opts['in'])) {
    fwrite(STDERR, "ERROR: provide --in=/path/to/dmd/xml directory\n");
    fwrite(STDERR, "Example: php scripts/dmd_to_portal_csv.php --in=~/Downloads/dmd --out=./products.csv --name-contains=Paracetamol\n");
    exit(1);
}

$outDir = dirname($opts['out']);
if (!is_dir($outDir)) {
    mkdir($outDir, 0775, true);
}

$converter = new DmdProductCsvConverter();
$result = $converter->convertDirectory($opts['in'], $opts['out'], [
    'require_gtin' => empty($opts['include-no-gtin']),
    'name_contains' => $opts['name-contains'],
    'limit' => (int)$opts['limit'],
]);

echo ($result['ok'] ? 'OK' : 'FAIL') . ': ' . $result['message'] . "\n";
if (!empty($result['path'])) {
    echo 'CSV: ' . $result['path'] . "\n";
}
exit($result['ok'] ? 0 : 1);
