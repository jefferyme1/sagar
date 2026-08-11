<?php
/**
 * P0 stale site queries after migration 162 — source contract.
 * Run: php scripts/tests/p0_stale_site_queries_test.php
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

$assetPath = $root . '/app/Models/AssetPurchase.php';
$packPath = $root . '/app/Models/InspectionPack.php';
$gapPath = $root . '/app/Models/GdpGapAnalysis.php';

$asset = is_file($assetPath) ? (string)file_get_contents($assetPath) : '';
$pack = is_file($packPath) ? (string)file_get_contents($packPath) : '';
$gap = is_file($gapPath) ? (string)file_get_contents($gapPath) : '';

if ($asset === '' || $pack === '' || $gap === '') {
    $fail('source_files_readable');
    echo "FAILURES: {$failures}\n";
    exit(1);
}
$pass('source_files_readable');

// 1–3 AssetPurchase
if (!preg_match('/\bea\.site\b(?!_)/', $asset)
    && !preg_match('/FROM\s+equipment_assets[^;]*\bsite\b(?!_)/s', $asset)
    && !str_contains($asset, 'warranty_expiry,site FROM')
) {
    $pass('asset_purchase_no_ea_site_column');
} else {
    $fail('asset_purchase_no_ea_site_column', 'still references deleted equipment_assets.site');
}

if (str_contains($asset, 'LEFT JOIN site_profiles')
    || str_contains($asset, 'left join site_profiles')
) {
    $pass('asset_purchase_joins_site_profiles');
} else {
    $fail('asset_purchase_joins_site_profiles');
}

if (str_contains($asset, 'sp.site_name AS site')
    || str_contains($asset, 'sp.site_name as site')
) {
    $pass('asset_purchase_site_name_as_site');
} else {
    $fail('asset_purchase_site_name_as_site');
}

if (str_contains($asset, 'ea.site_id') || str_contains($asset, 'site_id')) {
    $pass('asset_purchase_preserves_site_id');
} else {
    $fail('asset_purchase_preserves_site_id');
}

// 4–5 InspectionPack — reject bare deleted column, allow sp.site_name AS site
$packBareDeleted = (bool)preg_match(
    '/SELECT\s+id,\s*inspection_number,\s*inspection_date,\s*site\s+FROM\s+mhra_inspections/i',
    $pack
) || (bool)preg_match(
    '/SELECT\s+[^;]*\binspection_date,\s*site\s+FROM\s+mhra_inspections/i',
    $pack
);
if (!$packBareDeleted) {
    $pass('inspection_pack_no_deleted_mhra_site');
} else {
    $fail('inspection_pack_no_deleted_mhra_site', 'still SELECTs deleted mhra_inspections.site');
}

if (str_contains($pack, 'LEFT JOIN site_profiles')
    || str_contains($pack, 'left join site_profiles')
) {
    $pass('inspection_pack_joins_site_profiles');
} else {
    $fail('inspection_pack_joins_site_profiles');
}

if (str_contains($pack, 'sp.site_name AS site')
    || str_contains($pack, 'sp.site_name as site')
) {
    $pass('inspection_pack_site_name_as_site');
} else {
    $fail('inspection_pack_site_name_as_site');
}

// 6 GdpGapAnalysis same safe pattern
if (preg_match('/SELECT\s+id,\s*inspection_number,\s*inspection_date,\s*site\s+FROM\s+mhra_inspections/i', $gap)) {
    $fail('gdp_gap_no_deleted_mhra_site', 'still SELECTs deleted mhra_inspections.site');
} else {
    $pass('gdp_gap_no_deleted_mhra_site');
}

if (str_contains($gap, 'LEFT JOIN site_profiles')
    || str_contains($gap, 'left join site_profiles')
) {
    $pass('gdp_gap_joins_site_profiles');
} else {
    $fail('gdp_gap_joins_site_profiles');
}

if (str_contains($gap, 'sp.site_name AS site')
    || str_contains($gap, 'sp.site_name as site')
) {
    $pass('gdp_gap_site_name_as_site');
} else {
    $fail('gdp_gap_site_name_as_site');
}

// 7 No migration/schema file changed in this branch vs main (when git available)
$gitDiff = [];
exec('git -C ' . escapeshellarg($root) . ' diff --name-only main...HEAD 2>/dev/null', $gitDiff, $gitCode);
if ($gitCode !== 0 || $gitDiff === []) {
    // Uncommitted / mid-work: check working tree vs HEAD for migrations
    exec('git -C ' . escapeshellarg($root) . ' status --porcelain -- migrations/ 2>/dev/null', $migStatus);
    if ($migStatus === []) {
        $pass('no_migration_schema_changes');
    } else {
        $fail('no_migration_schema_changes', implode(',', $migStatus));
    }
} else {
    $migTouched = array_filter($gitDiff, static function (string $f): bool {
        return str_starts_with($f, 'migrations/') || str_contains($f, 'schema');
    });
    if ($migTouched === []) {
        $pass('no_migration_schema_changes');
    } else {
        $fail('no_migration_schema_changes', implode(',', $migTouched));
    }
}

// 8 Branch diff only authorised files (working tree + vs main)
$allowed = [
    'app/Models/AssetPurchase.php',
    'app/Models/InspectionPack.php',
    'app/Models/GdpGapAnalysis.php',
    'scripts/tests/p0_stale_site_queries_test.php',
];
$changed = [];
exec('git -C ' . escapeshellarg($root) . ' diff --name-only main 2>/dev/null', $changedVsMain);
exec('git -C ' . escapeshellarg($root) . ' status --porcelain 2>/dev/null', $porcelain);
foreach ($porcelain as $line) {
    $path = trim(substr($line, 3));
    if ($path === '' || str_starts_with($path, 'docs/ux2')) {
        continue;
    }
    // rename "old -> new"
    if (str_contains($path, ' -> ')) {
        $path = trim(explode(' -> ', $path, 2)[1]);
    }
    $changed[] = $path;
}
$changed = array_values(array_unique(array_merge($changedVsMain ?: [], $changed)));
$extra = array_values(array_filter($changed, static function (string $f) use ($allowed): bool {
    return $f !== '' && !in_array($f, $allowed, true);
}));
if ($extra === []) {
    $pass('branch_diff_only_authorised_files');
} else {
    $fail('branch_diff_only_authorised_files', implode(',', $extra));
}

echo $failures === 0 ? "OK\n" : "FAILURES: {$failures}\n";
exit($failures === 0 ? 0 : 1);
