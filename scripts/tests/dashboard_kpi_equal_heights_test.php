<?php
/**
 * Dashboard KPI equal-height structure — CSS contract for aligned card rows.
 * Run: php scripts/tests/dashboard_kpi_equal_heights_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$fail = 0;
$pass = static function (string $n): void {
    echo "PASS  {$n}\n";
};
$failMsg = static function (string $n, string $why = '') use (&$fail): void {
    echo "FAIL  {$n}" . ($why !== '' ? ": {$why}" : '') . "\n";
    $fail++;
};

$css = file_get_contents($root . '/assets/css/pharma.css');
$dash = file_get_contents($root . '/app/Views/dashboard/index.php');

if (str_contains($css, '.dash-kpi-row > [class*="col-"]')
    && str_contains($css, 'align-items: stretch')
) {
    $pass('kpi_columns_stretch');
} else {
    $failMsg('kpi_columns_stretch');
}

if (preg_match('/\.dash-kpi-row\s*>\s*\[class\*="col-"\]\s*>\s*a[\s\S]*?flex:\s*1/s', $css)
    && preg_match('/\.dash-kpi-row\s*>\s*\[class\*="col-"\]\s*>\s*a\s*>\s*\.stat-card[\s\S]*?height:\s*100%/s', $css)
    && str_contains($css, '.dash-kpi-row.row')
) {
    $pass('kpi_cards_fill_column_height');
} else {
    $failMsg('kpi_cards_fill_column_height');
}

if (str_contains($css, '.stat-zero-note.is-empty')
    && str_contains($css, 'visibility: hidden')
    && str_contains($dash, '$dashZeroNote')
    && str_contains($dash, 'No action required')
    && str_contains($dash, 'is-empty')
) {
    $pass('zero_note_reserved_space_without_removal');
} else {
    $failMsg('zero_note_reserved_space_without_removal');
}

if (str_contains($css, '-webkit-line-clamp: 2')
    && str_contains($css, 'min-height: calc(1.25em * 2)')
) {
    $pass('label_two_line_clamp_for_row_stability');
} else {
    $failMsg('label_two_line_clamp_for_row_stability');
}

if (preg_match('/min-height:\s*112px/', $css)
    && preg_match('/max-width:\s*767\.98px[\s\S]*min-height:\s*104px/', $css)
) {
    $pass('consistent_min_heights_desktop_and_mobile');
} else {
    $failMsg('consistent_min_heights_desktop_and_mobile');
}

// No controller / SQL / route edits in this fix scope
$diff = [];
exec('git -C ' . escapeshellarg($root) . ' diff --name-only HEAD', $diff);
$diff = array_values(array_filter(array_map('trim', $diff)));
exec('git -C ' . escapeshellarg($root) . ' status --porcelain', $porcelain);
foreach ($porcelain as $line) {
    if (preg_match('/^\?\?\s+(.+)$/', $line, $m)) {
        $diff[] = trim($m[1]);
    }
}
$allowed = [
    'assets/css/pharma.css',
    'app/Views/dashboard/index.php',
    'scripts/tests/dashboard_kpi_equal_heights_test.php',
    'scripts/tests/dashboard_polish_organisation_test.php',
    'docs/dashboard-kpi-heights/',
];
$scopeOk = true;
foreach (array_unique($diff) as $f) {
    if ($f === '') {
        continue;
    }
    $ok = false;
    foreach ($allowed as $a) {
        if ($f === $a || str_starts_with($f, rtrim($a, '/'))) {
            $ok = true;
            break;
        }
    }
    if (!$ok) {
        $scopeOk = false;
        echo "Out of scope: {$f}\n";
    }
}
if (in_array('app/Controllers/DashboardController.php', $diff, true)
    || in_array('app/routeMap.php', $diff, true)
    || in_array('app/routes.php', $diff, true)
) {
    $scopeOk = false;
}
if ($scopeOk) {
    $pass('scope_css_and_tests_only_no_logic');
} else {
    $failMsg('scope_css_and_tests_only_no_logic');
}

// Markup still uses dash-kpi-row across sections
foreach (['Trading Partners', 'Stock &', 'GDP &', 'People &', 'Accounts &', 'dash-kpi-row'] as $needle) {
    if (!str_contains($dash, $needle)) {
        $failMsg('dashboard_sections_still_present', $needle);
    }
}
if ($fail === 0 || str_contains($dash, 'dash-kpi-row')) {
    // count rows
    if (substr_count($dash, 'dash-kpi-row') >= 5) {
        $pass('all_kpi_sections_use_dash_kpi_row');
    } else {
        $failMsg('all_kpi_sections_use_dash_kpi_row');
    }
}

echo $fail === 0
    ? "\nALL DASHBOARD KPI EQUAL HEIGHT TESTS PASSED\n"
    : "\n{$fail} FAILURE(S)\n";
exit($fail === 0 ? 0 : 1);
