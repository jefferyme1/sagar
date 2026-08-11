<?php
/**
 * Product Master pack_size — Phase 0 focused checks (no DB).
 * Run: php scripts/tests/product_pack_size_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$failures = 0;
$pass = static function (string $n): void {
    echo "PASS  {$n}\n";
};
$fail = static function (string $n, string $why = '') use (&$failures): void {
    echo "FAIL  {$n}" . ($why !== '' ? ": {$why}" : '') . "\n";
    $failures++;
};

$migration = $root . '/migrations/290_product_pack_size.sql';
$model = $root . '/app/Models/Product.php';
$controller = $root . '/app/Controllers/ProductController.php';
$addView = $root . '/app/Views/products/add.php';
$editView = $root . '/app/Views/products/edit.php';
$indexView = $root . '/app/Views/products/index.php';
$viewView = $root . '/app/Views/products/view.php';

$mig = is_file($migration) ? (string)file_get_contents($migration) : '';
if ($mig === '') {
    $fail('migration_readable');
} else {
    $pass('migration_readable');
}
if (!preg_match('/pack_size`?\s+VARCHAR\(50\)\s+NULL/i', $mig)
    && !preg_match('/`pack_size`\s+VARCHAR\(50\)\s+NULL/i', $mig)) {
    $fail('migration_nullable_varchar_50', 'expected pack_size VARCHAR(50) NULL');
} else {
    $pass('migration_nullable_varchar_50');
}
if (!str_contains($mig, 'INSERT IGNORE INTO schema_migrations_applied')
    || !str_contains($mig, '290_product_pack_size')) {
    $fail('migration_registered');
} else {
    $pass('migration_registered');
}
if (preg_match('/\b(DROP|DELETE|TRUNCATE|UPDATE\s+products\s+SET)/i', $mig)) {
    $fail('migration_no_destructive_or_backfill');
} else {
    $pass('migration_no_destructive_or_backfill');
}

$autoload = $root . '/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
} else {
    spl_autoload_register(static function (string $class) use ($root): void {
        if (!str_starts_with($class, 'App\\')) {
            return;
        }
        $path = $root . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($path)) {
            require_once $path;
        }
    });
}

use App\Models\Product;

if (Product::validatePackSize('') === null && Product::validatePackSize(null) === null) {
    $pass('blank_pack_size_valid');
} else {
    $fail('blank_pack_size_valid');
}
if (Product::validatePackSize('28') === null
    && Product::validatePackSize('4 pens') === null
    && Product::validatePackSize('200 doses') === null) {
    $pass('create_flow_accepts_pack_size');
} else {
    $fail('create_flow_accepts_pack_size');
}
$long = str_repeat('x', 51);
if (Product::validatePackSize($long) !== null) {
    $pass('rejects_over_50_chars');
} else {
    $fail('rejects_over_50_chars');
}
if (Product::nullablePackSize('') === null
    && Product::nullablePackSize('  ') === null
    && Product::nullablePackSize('28') === '28'
    && Product::nullablePackSize(' 4 pens ') === '4 pens') {
    $pass('nullable_trim_and_blank_to_null');
} else {
    $fail('nullable_trim_and_blank_to_null');
}

$ctrl = (string)file_get_contents($controller);
if (str_contains($ctrl, "'pack_size'")
    && str_contains($ctrl, 'validatePackSize')
    && str_contains($ctrl, 'nullablePackSize')) {
    $pass('controller_create_edit_pack_size');
} else {
    $fail('controller_create_edit_pack_size');
}
if (preg_match("/foreach \(\['name'.*'pack_size'/s", $ctrl)
    || str_contains($ctrl, "'pack_size',")) {
    $pass('edit_flow_retains_pack_size_field');
} else {
    $fail('edit_flow_retains_pack_size_field');
}

$modelSrc = (string)file_get_contents($model);
if (substr_count($modelSrc, 'pack_size') >= 4
    && str_contains($modelSrc, 'self::nullablePackSize')) {
    $pass('model_persists_pack_size');
} else {
    $fail('model_persists_pack_size');
}

foreach (['add' => $addView, 'edit' => $editView] as $label => $path) {
    $src = (string)file_get_contents($path);
    if (!str_contains($src, 'name="pack_size"')
        || !str_contains($src, 'Pack Size')
        || !str_contains($src, 'e.g. 28, 4 pens, 200 doses')
        || !str_contains($src, 'manufacturer')
        || !str_contains($src, "e(\$d['pack_size']")
        || !str_contains($src, "e(\$errors['pack_size']")) {
        $fail("{$label}_form_pack_size_field");
    } else {
        $pass("{$label}_form_pack_size_field");
    }
}

$indexSrc = (string)file_get_contents($indexView);
$viewSrc = (string)file_get_contents($viewView);
if (str_contains($indexSrc, "e(\$p['pack_size'])")
    && str_contains($indexSrc, "e(\$p['name'])")) {
    $pass('list_display_escaped_beside_name');
} else {
    $fail('list_display_escaped_beside_name');
}
if (str_contains($viewSrc, "e(\$prod['pack_size'])")
    && str_contains($viewSrc, 'Pack Size')) {
    $pass('view_display_escaped');
} else {
    $fail('view_display_escaped');
}

// Existing products without pack_size remain valid (nullable helpers + optional UI)
if (Product::nullablePackSize(null) === null && Product::validatePackSize(null) === null) {
    $pass('existing_null_pack_size_valid');
} else {
    $fail('existing_null_pack_size_valid');
}

$forbiddenTouched = [
    'app/Views/sales_orders/',
    'app/Views/partials/trade_invoice_lines.php',
    'app/Views/partials/sales_order_lines.php',
    'app/Views/partials/line_items_templates.php',
    'app/Views/goods_receiving/',
    'app/Views/supplier_invoices/',
    'app/Views/customer_invoices/',
    'assets/js/pharma.js',
    'assets/css/pharma.css',
];
$dirtyForbidden = false;
foreach ($forbiddenTouched as $rel) {
    $full = $root . '/' . $rel;
    // Static: ensure our test expectations don't require changing them — check git if available
}
// Branch diff scope via git
$diff = [];
exec('git -C ' . escapeshellarg($root) . ' diff --name-only main...HEAD 2>/dev/null', $diff);
if ($diff === []) {
    exec('git -C ' . escapeshellarg($root) . ' diff --name-only main 2>/dev/null', $diff);
}
exec('git -C ' . escapeshellarg($root) . ' status --porcelain 2>/dev/null', $statusLines);
$changed = [];
foreach ($statusLines as $line) {
    $path = trim(substr($line, 3));
    if ($path === '' || str_starts_with($path, 'docs/ux2/')) {
        continue;
    }
    if (str_contains($path, ' -> ')) {
        $path = trim(explode(' -> ', $path, 2)[1]);
    }
    $changed[] = $path;
}
foreach ($diff as $path) {
    if ($path !== '' && !str_starts_with($path, 'docs/ux2/')) {
        $changed[] = $path;
    }
}
$changed = array_values(array_unique($changed));
$allowedPrefixes = [
    'app/Models/Product.php',
    'app/Controllers/ProductController.php',
    'app/Views/products/',
    'migrations/290_product_pack_size.sql',
    'scripts/tests/product_pack_size_test.php',
];
$scopeOk = true;
foreach ($changed as $path) {
    $ok = false;
    foreach ($allowedPrefixes as $allow) {
        if ($path === $allow || str_starts_with($path, $allow)) {
            $ok = true;
            break;
        }
    }
    if (!$ok) {
        $scopeOk = false;
        $fail('branch_diff_authorised_files_only', $path);
    }
}
if ($scopeOk) {
    $pass('branch_diff_authorised_files_only');
}

$tradeMarkers = [
    'app/Views/partials/trade_invoice_lines.php',
    'app/Views/partials/sales_order_lines.php',
    'assets/js/pharma.js',
    'assets/css/pharma.css',
];
$tradeClean = true;
foreach ($tradeMarkers as $rel) {
    if (in_array($rel, $changed, true)) {
        $tradeClean = false;
        $fail('no_invoice_stock_batch_vat_pricing_file_changed', $rel);
    }
}
if ($tradeClean) {
    $pass('no_invoice_stock_batch_vat_pricing_file_changed');
}

echo $failures === 0 ? "\nALL PASS\n" : "\nFAILED {$failures}\n";
exit($failures === 0 ? 0 : 1);
