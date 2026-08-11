<?php
/**
 * RP Portal KPI Grid V2 — scoped source contract.
 * Run: php scripts/tests/rp_portal_kpi_grid_v2_test.php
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

$viewPath = $root . '/app/Views/rp_portal/index.php';
$cssPath = $root . '/assets/css/pharma.css';
$view = is_file($viewPath) ? (string)file_get_contents($viewPath) : '';
$css = is_file($cssPath) ? (string)file_get_contents($cssPath) : '';

if ($view === '' || $css === '') {
    $fail('source_files_readable');
    echo "FAILURES: {$failures}\n";
    exit(1);
}

if (str_contains($view, 'portal-kpi-grid-v2')
    && str_contains($view, 'aria-label="RP Portal key performance indicators"')
) {
    $pass('rp_portal_contains_scoped_grid');
} else {
    $fail('rp_portal_contains_scoped_grid');
}

$requiredClasses = [
    'portal-kpi-grid-v2',
    'portal-kpi-card-v2',
    'portal-kpi-card-v2--zero',
    'portal-kpi-card-v2__icon',
    'portal-kpi-card-v2__body',
    'portal-kpi-card-v2__value',
    'portal-kpi-card-v2__label',
];
$missingClass = [];
foreach ($requiredClasses as $c) {
    if (!str_contains($view, $c) || !str_contains($css, '.' . $c) && $c !== 'portal-kpi-card-v2--zero') {
        // zero class appears as .portal-kpi-card-v2--zero in CSS
    }
    if (!str_contains($view, $c)) {
        $missingClass[] = 'view:' . $c;
    }
}
foreach ($requiredClasses as $c) {
    if (!str_contains($css, $c)) {
        $missingClass[] = 'css:' . $c;
    }
}
if ($missingClass === []) {
    $pass('required_component_classes_present');
} else {
    $fail('required_component_classes_present', implode(',', $missingClass));
}

$kpiKeys = [
    'open_capas',
    'open_deviations',
    'open_recalls',
    'excursions_pending_rp',
    'training_overdue',
    'licence_expiry',
    'sop_signoffs_due',
];
$missingKeys = [];
foreach ($kpiKeys as $k) {
    if (!str_contains($view, "'" . $k . "'")) {
        $missingKeys[] = $k;
    }
}
if ($missingKeys === []) {
    $pass('seven_kpi_keys_present');
} else {
    $fail('seven_kpi_keys_present', implode(',', $missingKeys));
}

$labels = [
    'Open CAPAs',
    'Open Deviations',
    'Open Recalls',
    'Excursions Pending RP',
    'Training Overdue',
    'Licence Review ≤90d',
    'SOP Signoffs Due',
];
$missingLabels = [];
foreach ($labels as $label) {
    if (!str_contains($view, $label)) {
        $missingLabels[] = $label;
    }
}
if ($missingLabels === []) {
    $pass('kpi_labels_unchanged');
} else {
    $fail('kpi_labels_unchanged', implode(',', $missingLabels));
}

$destinations = [
    "/capa'",
    "/deviation'",
    "/recall'",
    "/temperature-excursion'",
    "/training-matrix'",
    "/company-sites'",
    "/sop-signoff'",
];
// Destinations are built as $base . '/path'
$destOk = true;
$destChecks = [
    "'href' => \$base . '/capa'",
    "'href' => \$base . '/deviation'",
    "'href' => \$base . '/recall'",
    "'href' => \$base . '/temperature-excursion'",
    "'href' => \$base . '/training-matrix'",
    "'href' => \$base . '/company-sites'",
    "'href' => \$base . '/sop-signoff'",
];
foreach ($destChecks as $d) {
    if (!str_contains($view, $d)) {
        $destOk = false;
        break;
    }
}
if ($destOk) {
    $pass('kpi_destinations_unchanged');
} else {
    $fail('kpi_destinations_unchanged');
}

if (!preg_match('/col-xl(?![a-zA-Z0-9_-])/', $view)
    && !str_contains($view, 'col-6 col-md-4 col-xl')
) {
    $pass('bare_col_xl_removed_from_kpi_loop');
} else {
    $fail('bare_col_xl_removed_from_kpi_loop');
}

if (!str_contains($view, 'stat-label')
    && !str_contains($view, 'stat-value')
    && !str_contains($view, 'stat-card')
) {
    $pass('legacy_stat_classes_not_used_in_new_kpi_cards');
} else {
    $fail('legacy_stat_classes_not_used_in_new_kpi_cards');
}

if (str_contains($view, 'aria-label="<?= e($ariaLabel) ?>"')
    || (str_contains($view, 'aria-label=') && str_contains($view, '$ariaLabel'))
) {
    $pass('link_aria_label_includes_label_and_value');
} else {
    $fail('link_aria_label_includes_label_and_value');
}

if (str_contains($view, 'aria-hidden="true"')) {
    $pass('decorative_icon_aria_hidden');
} else {
    $fail('decorative_icon_aria_hidden');
}

$pilotStart = strpos($css, 'RP PORTAL KPI GRID V2 PILOT');
if ($pilotStart === false) {
    $fail('scoped_css_pilot_block_missing');
    $pilotCss = '';
} else {
    $pilotCss = substr($css, $pilotStart);
    $pass('scoped_css_pilot_block_present');
}

$contracts = [
    'grid-template-columns: 1fr',
    'repeat(2, minmax(0, 1fr))',
    'repeat(3, minmax(0, 1fr))',
    'repeat(4, minmax(0, 1fr))',
];
$missingContracts = [];
foreach ($contracts as $c) {
    if (!str_contains($pilotCss, $c)) {
        $missingContracts[] = $c;
    }
}
if ($missingContracts === []
    && str_contains($pilotCss, '@media (min-width: 768px)')
    && str_contains($pilotCss, '@media (min-width: 1024px)')
    && str_contains($pilotCss, '@media (min-width: 1440px)')
    && (str_contains($pilotCss, '@media (max-width: 767.98px)') || str_contains($pilotCss, 'grid-template-columns: 1fr'))
) {
    $pass('scoped_css_four_breakpoint_contracts');
} else {
    $fail('scoped_css_four_breakpoint_contracts', implode(' | ', $missingContracts));
}

$labelBlockOk = str_contains($pilotCss, '.portal-kpi-card-v2__label')
    && str_contains($pilotCss, 'word-break: normal')
    && str_contains($pilotCss, 'overflow-wrap: normal')
    && str_contains($pilotCss, 'hyphens: none')
    && str_contains($pilotCss, 'text-transform: none')
    && str_contains($pilotCss, 'white-space: normal');
if ($labelBlockOk) {
    $pass('scoped_label_wrapping_contract');
} else {
    $fail('scoped_label_wrapping_contract');
}

$labelForbidden = false;
if (preg_match('/\.portal-kpi-card-v2__label\s*\{[^}]*\}/s', $pilotCss, $lm)) {
    $block = $lm[0];
    if (str_contains($block, 'anywhere')
        || str_contains($block, 'break-all')
        || str_contains($block, 'ellipsis')
        || str_contains($block, 'line-clamp')
    ) {
        $labelForbidden = true;
    }
}
if (!$labelForbidden
    && !preg_match('/\.portal-kpi-card-v2__label[^{]*\{[^}]*(overflow-wrap:\s*anywhere|word-break:\s*break-all|text-overflow:\s*ellipsis|line-clamp)/s', $pilotCss)
) {
    $pass('scoped_label_forbids_character_break_and_clamp');
} else {
    $fail('scoped_label_forbids_character_break_and_clamp');
}

// Global .stat-card / .stat-label / .stat-value / .dash-kpi-row must be unchanged vs base.
$base = 'dc2f2aeca33924e0ebe7fd028b36703e248a2e0c';
$diffCss = [];
exec('git -C ' . escapeshellarg($root) . ' diff ' . escapeshellarg($base) . ' -- assets/css/pharma.css', $diffCss);
$diffText = implode("\n", $diffCss);
$touchedGlobal = false;
foreach (preg_split("/\n/", $diffText) ?: [] as $line) {
    if (!str_starts_with($line, '+') && !str_starts_with($line, '-')) {
        continue;
    }
    if (str_starts_with($line, '+++') || str_starts_with($line, '---')) {
        continue;
    }
    // Only additions are expected (append). Any removal touching global rules is a fail.
    if (str_starts_with($line, '-')
        && (
            str_contains($line, '.stat-card')
            || str_contains($line, '.stat-label')
            || str_contains($line, '.stat-value')
            || str_contains($line, '.dash-kpi-row')
        )
    ) {
        $touchedGlobal = true;
        break;
    }
}
if (!$touchedGlobal) {
    $pass('global_stat_and_dash_kpi_rules_not_edited');
} else {
    $fail('global_stat_and_dash_kpi_rules_not_edited');
}

$changed = [];
exec('git -C ' . escapeshellarg($root) . ' diff --name-only ' . escapeshellarg($base) . '...HEAD', $changed);
exec('git -C ' . escapeshellarg($root) . ' status --porcelain', $statusLines);
$statusPaths = [];
foreach ($statusLines as $line) {
    $path = trim(substr($line, 3));
    if ($path === '' || str_starts_with($path, 'docs/ux2')) {
        continue;
    }
    if (str_contains($path, ' -> ')) {
        $path = trim(explode(' -> ', $path, 2)[1]);
    }
    $statusPaths[] = $path;
}
$allPaths = array_values(array_unique(array_merge($changed, $statusPaths)));
$allowed = [
    'app/Views/rp_portal/index.php',
    'assets/css/pharma.css',
    'scripts/tests/rp_portal_kpi_grid_v2_test.php',
];
$extra = array_values(array_diff($allPaths, $allowed));
$forbiddenPrefix = false;
foreach ($allPaths as $p) {
    if (preg_match('#^(app/Controllers/|app/Models/|app/Services/|app/routes\.php|app/routeMap\.php|migrations/|.*\.sql$)#', $p)) {
        $forbiddenPrefix = true;
        break;
    }
}
if ($extra === [] && !$forbiddenPrefix) {
    $pass('branch_diff_only_authorised_paths');
} else {
    $fail('branch_diff_only_authorised_paths', implode(',', $extra));
}

if (!preg_match('#(app/Controllers/|app/Models/|migrations/)#', implode("\n", $allPaths))) {
    $pass('no_controller_model_route_sql_changes');
} else {
    $fail('no_controller_model_route_sql_changes');
}

echo "\n";
if ($failures === 0) {
    echo "ALL PASS (rp_portal_kpi_grid_v2_test)\n";
    exit(0);
}
echo "FAILURES: {$failures}\n";
exit(1);
