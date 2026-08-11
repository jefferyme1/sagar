<?php
/**
 * Portal UX Batch 1 — shared foundation contract.
 * Run: php scripts/tests/portal_ux_batch1_foundation_test.php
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

$headerPath = $root . '/app/Views/layout/header.php';
$loginPath = $root . '/app/Views/auth/login.php';
$cssPath = $root . '/assets/css/pharma.css';

$header = is_file($headerPath) ? (string)file_get_contents($headerPath) : '';
$login = is_file($loginPath) ? (string)file_get_contents($loginPath) : '';
$css = is_file($cssPath) ? (string)file_get_contents($cssPath) : '';

if ($header === '' || $login === '' || $css === '') {
    $fail('source_files_readable');
    echo "FAILURES: {$failures}\n";
    exit(1);
}
$pass('source_files_readable');

$remoteFontNeedles = [
    'fonts.googleapis.com',
    'fonts.gstatic.com',
    'googleapis.com/css',
    '@import url(',
];
$remoteHits = [];
foreach (['header' => $header, 'login' => $login, 'css' => $css] as $label => $src) {
    foreach ($remoteFontNeedles as $needle) {
        if (stripos($src, $needle) !== false) {
            $remoteHits[] = "{$label}:{$needle}";
        }
    }
}
if ($remoteHits === []) {
    $pass('google_fonts_absent_from_authorised_views_and_css');
} else {
    $fail('google_fonts_absent_from_authorised_views_and_css', implode(',', $remoteHits));
}

$systemStack = 'system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif';
if (str_contains($css, '--font-family:')
    && str_contains($css, $systemStack)
    && str_contains($login, $systemStack)
) {
    $pass('system_font_stack_configured');
} else {
    $fail('system_font_stack_configured');
}

$requiredTokens = [
    '--portal-ui-space-1',
    '--portal-ui-space-2',
    '--portal-ui-space-3',
    '--portal-ui-space-4',
    '--portal-ui-space-5',
    '--portal-ui-space-6',
    '--portal-ui-content-width',
    '--portal-ui-content-wide',
    '--portal-ui-page-pad-x',
    '--portal-ui-radius-card',
    '--portal-ui-radius-control',
    '--portal-ui-shadow',
    '--portal-ui-text',
    '--portal-ui-text-secondary',
    '--portal-ui-text-muted',
    '--portal-ui-status-success',
    '--portal-ui-font-body',
    '--portal-ui-font-heading',
    '--portal-ui-font-label',
    '--portal-ui-font-table',
    '--portal-ui-font-kpi',
    '--portal-ui-line-body',
    '--portal-ui-line-compact',
    '--portal-ui-control-height',
    '--portal-ui-target-min',
    '--portal-ui-focus-ring',
    '--portal-ui-table-density',
    '--portal-ui-section-gap',
];
$missingTokens = [];
foreach ($requiredTokens as $t) {
    if (!str_contains($css, $t)) {
        $missingTokens[] = $t;
    }
}
if ($missingTokens === []) {
    $pass('foundation_tokens_present');
} else {
    $fail('foundation_tokens_present', implode(',', $missingTokens));
}

$requiredClasses = [
    'portal-ui-page-header',
    'portal-ui-page-title',
    'portal-ui-page-subtitle',
    'portal-ui-page-actions',
    'portal-ui-filter-bar',
    'portal-ui-section-card',
    'portal-ui-empty-state',
    'portal-ui-status',
    'portal-ui-sticky-actions',
    'portal-ui-table-wrap',
    'portal-ui-form-section',
    'portal-ui-validation-summary',
    'portal-ui-action-group',
];
$missingClasses = [];
foreach ($requiredClasses as $c) {
    if (!str_contains($css, '.' . $c)) {
        $missingClasses[] = $c;
    }
}
if ($missingClasses === []) {
    $pass('foundation_component_classes_present');
} else {
    $fail('foundation_component_classes_present', implode(',', $missingClasses));
}

$partials = [
    'app/Views/partials/ui/page_header.php',
    'app/Views/partials/ui/filter_bar.php',
    'app/Views/partials/ui/empty_state.php',
    'app/Views/partials/ui/status_badge.php',
    'app/Views/partials/ui/section_card.php',
    'app/Views/partials/ui/sticky_actions.php',
];
$missingPartials = [];
foreach ($partials as $p) {
    if (!is_file($root . '/' . $p)) {
        $missingPartials[] = $p;
    }
}
if ($missingPartials === []) {
    $pass('authorised_ui_partials_present');
} else {
    $fail('authorised_ui_partials_present', implode(',', $missingPartials));
}

$base = '040f0dc2cf78057710e86371bbd0f2bb7f414166';
$diffCss = [];
exec('git -C ' . escapeshellarg($root) . ' diff ' . escapeshellarg($base) . ' -- assets/css/pharma.css', $diffCss);
$diffText = implode("\n", $diffCss);
$protectedTouched = false;
$protectedNeedles = [
    '.stat-card',
    '.stat-label',
    '.stat-value',
    '.dash-kpi-row',
    '.portal-kpi-grid-v2',
    '.portal-kpi-card-v2',
];
foreach (preg_split("/\n/", $diffText) ?: [] as $line) {
    if (!str_starts_with($line, '+') && !str_starts_with($line, '-')) {
        continue;
    }
    if (str_starts_with($line, '+++') || str_starts_with($line, '---')) {
        continue;
    }
    // Removals or edits of protected selectors are forbidden.
    // Allow mention only inside Batch 1 comment lines that do not define rules.
    foreach ($protectedNeedles as $needle) {
        if (str_contains($line, $needle)) {
            // Additive comment-only mention is OK; actual rule/property lines are not.
            $body = substr($line, 1);
            if (str_starts_with($line, '-')
                || preg_match('/^\s*\.[a-zA-Z0-9_-]/', $body)
                || (str_contains($body, '{') || str_contains($body, '}'))
                || preg_match('/^\s*(background|color|display|grid|flex|height|width|padding|margin|font)/i', $body)
            ) {
                // Comment lines starting with /* or * mentioning protected names are OK on additions
                if (str_starts_with($line, '+') && preg_match('/^\s*(\/\*|\*)/', $body)) {
                    continue;
                }
                $protectedTouched = true;
                break 2;
            }
        }
    }
}
if (!$protectedTouched) {
    $pass('protected_kpi_selectors_not_altered');
} else {
    $fail('protected_kpi_selectors_not_altered');
}

$changed = [];
exec('git -C ' . escapeshellarg($root) . ' diff --name-only ' . escapeshellarg($base) . '...HEAD', $changed);
$statusLines = [];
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
    // Directory entries like app/Views/partials/ui/ expand to files via name-only/status
    if (str_ends_with($path, '/')) {
        continue;
    }
    $statusPaths[] = $path;
}
$allPaths = array_values(array_unique(array_merge($changed, $statusPaths)));

$allowed = [
    'assets/css/pharma.css',
    'app/Views/layout/header.php',
    'app/Views/auth/login.php',
    'app/Views/partials/ui/page_header.php',
    'app/Views/partials/ui/filter_bar.php',
    'app/Views/partials/ui/empty_state.php',
    'app/Views/partials/ui/status_badge.php',
    'app/Views/partials/ui/section_card.php',
    'app/Views/partials/ui/sticky_actions.php',
    'scripts/tests/portal_ux_batch1_foundation_test.php',
    'app/Views/dashboard/index.php',
    'app/Views/suppliers/index.php',
    'app/Views/capas/add.php',
    'app/Views/capas/edit.php',
    'app/Views/capas/view.php',
    'app/Views/stock_batches/index.php',
];
$extra = array_values(array_diff($allPaths, $allowed));
$forbidden = false;
foreach ($allPaths as $p) {
    if (preg_match('#^(app/Controllers/|app/Models/|app/Services/|app/routes\.php|app/routeMap\.php|migrations/|.*\.sql$)#', $p)) {
        $forbidden = true;
        break;
    }
}
if ($extra === [] && !$forbidden) {
    $pass('branch_diff_only_authorised_paths');
} else {
    $fail('branch_diff_only_authorised_paths', implode(',', $extra));
}

if (!$forbidden && !preg_match('#(app/Controllers/|app/Models/|app/Services/|migrations/)#', implode("\n", $allPaths))) {
    $pass('no_controller_model_service_route_sql_changes');
} else {
    $fail('no_controller_model_service_route_sql_changes');
}

if (!str_contains($css, 'https://fonts')
    && !str_contains($header, 'https://fonts')
    && !str_contains($login, 'https://fonts')
) {
    $pass('no_remote_font_dependency_introduced');
} else {
    $fail('no_remote_font_dependency_introduced');
}

// ── Corrective Pass 1 guards ───────────────────────────────────────────────
$capaAdd = (string)file_get_contents($root . '/app/Views/capas/add.php');
$capaEdit = (string)file_get_contents($root . '/app/Views/capas/edit.php');
$capaView = (string)file_get_contents($root . '/app/Views/capas/view.php');

if (str_contains($capaAdd, 'portal-ui-form--sticky-actions')
    && str_contains($capaEdit, 'portal-ui-form--sticky-actions')
    && str_contains($capaAdd, 'portal-ui-sticky-actions-clearance')
    && str_contains($capaEdit, 'portal-ui-sticky-actions-clearance')
    && str_contains($capaAdd, 'portal-ui-sticky-dock')
    && str_contains($capaEdit, 'portal-ui-sticky-dock')
    && str_contains($capaAdd, "partials/ui/sticky_actions.php")
    && str_contains($capaEdit, "partials/ui/sticky_actions.php")
) {
    $pass('capa_add_edit_use_sticky_clearance_structure');
} else {
    $fail('capa_add_edit_use_sticky_clearance_structure');
}

if (str_contains($css, '--portal-ui-sticky-actions-clearance')
    && str_contains($css, '.portal-ui-form--sticky-actions')
    && str_contains($css, '.portal-ui-sticky-actions-clearance')
    && str_contains($css, '.portal-ui-sticky-dock')
    && str_contains($css, 'scroll-margin-bottom')
) {
    $pass('sticky_clearance_css_present');
} else {
    $fail('sticky_clearance_css_present');
}

if (preg_match('/\.portal-ui-form--sticky-actions\s*\{[^}]*--portal-ui-sticky-actions-clearance/s', $css)
    && str_contains($css, '.portal-ui-form--sticky-actions .portal-ui-sticky-actions-clearance')
    && !preg_match('/^(html|body)\s*\{[^}]*overflow-x\s*:\s*hidden/m', $css)
) {
    $pass('sticky_clearance_css_scoped_to_portal_ui');
} else {
    $fail('sticky_clearance_css_scoped_to_portal_ui');
}

$headerEditCount = preg_match_all('/btn-primary[^>]*>\s*<i class="bi bi-pencil[^"]*"><\/i>\s*Edit\s*<\/a>/', $capaView)
    + (str_contains($capaView, '><i class="bi bi-pencil me-1"></i>Edit</a>') ? 1 : 0);
// Count explicit primary Edit affordances
$primaryEditLinks = 0;
if (preg_match_all('/href="[^"]*\/capa\/[^"]*\/edit"[^>]*class="[^"]*btn-primary[^"]*"/', $capaView, $m1)) {
    $primaryEditLinks += count($m1[0]);
}
if (preg_match_all('/class="[^"]*btn-primary[^"]*"[^>]*href="[^"]*\/capa\/[^"]*\/edit"/', $capaView, $m2)) {
    $primaryEditLinks += count($m2[0]);
}
// Also count btn-primary containing Edit text near edit URL in header block
$editPrimaryText = substr_count($capaView, 'bi-pencil me-1"></i>Edit</a>');
$editCapaText = substr_count($capaView, 'Edit CAPA');
if ($primaryEditLinks === 1 && $editPrimaryText === 1 && $editCapaText === 0
    && !str_contains($capaView, "partials/ui/sticky_actions.php")
) {
    $pass('capa_view_single_primary_edit_action');
} else {
    $fail('capa_view_single_primary_edit_action', "primaryEditLinks={$primaryEditLinks} editText={$editPrimaryText} editCapa={$editCapaText}");
}

if (!str_contains($capaView, 'Edit CAPA')
    && !preg_match('/sticky_actions\.php[\s\S]{0,200}Edit CAPA|Edit CAPA[\s\S]{0,200}sticky_actions/', $capaView)
) {
    $pass('capa_view_sticky_edit_capa_removed');
} else {
    $fail('capa_view_sticky_edit_capa_removed');
}

$partialUsage = [
    'page_header.php' => false,
    'filter_bar.php' => false,
    'empty_state.php' => false,
    'status_badge.php' => false,
    'section_card.php' => false,
    'sticky_actions.php' => false,
];
$repPages = [
    $root . '/app/Views/dashboard/index.php',
    $root . '/app/Views/suppliers/index.php',
    $root . '/app/Views/capas/add.php',
    $root . '/app/Views/capas/edit.php',
    $root . '/app/Views/capas/view.php',
    $root . '/app/Views/stock_batches/index.php',
];
foreach ($repPages as $pagePath) {
    $src = is_file($pagePath) ? (string)file_get_contents($pagePath) : '';
    foreach ($partialUsage as $partial => $_) {
        if (str_contains($src, 'partials/ui/' . $partial)) {
            $partialUsage[$partial] = true;
        }
    }
}
// dashboard may use page-header classes without require; ensure page_header still used elsewhere
$unusedPartials = array_keys(array_filter($partialUsage, static fn(bool $used): bool => !$used));
if ($unusedPartials === []) {
    $pass('all_six_ui_partials_still_used');
} else {
    $fail('all_six_ui_partials_still_used', implode(',', $unusedPartials));
}

$fakeOverflow = false;
if (preg_match('/(?:^|\n)\s*(html|body)\s*\{[^}]*overflow-x\s*:\s*hidden/i', $css)) {
    $fakeOverflow = true;
}
if (preg_match('/\.portal-ui-page\s*\{[^}]*overflow-x\s*:\s*hidden/i', $css)) {
    $fakeOverflow = true;
}
if (preg_match('/\.pharma-content\s*\{[^}]*overflow-x\s*:\s*hidden/i', $css)
    && str_contains(implode("\n", $diffCss), 'overflow-x: hidden')
) {
    // only fail if Batch 1 diff introduced it
    foreach (preg_split("/\n/", $diffText) ?: [] as $line) {
        if (str_starts_with($line, '+') && str_contains($line, 'overflow-x') && str_contains($line, 'hidden')
            && (str_contains($line, 'html') || str_contains($line, 'body') || str_contains($line, 'portal-ui-page') || str_contains($line, 'pharma-content') || str_contains($line, 'pharma-main'))
        ) {
            $fakeOverflow = true;
        }
    }
}
// Explicit check: corrective CSS must not add overflow-x:hidden on broad containers
foreach (preg_split("/\n/", $diffText) ?: [] as $line) {
    if (!str_starts_with($line, '+') || str_starts_with($line, '+++')) {
        continue;
    }
    if (str_contains($line, 'overflow-x') && str_contains($line, 'hidden')) {
        if (preg_match('/html|body|pharma-main|pharma-content|portal-ui-page[^-]/', $line)) {
            $fakeOverflow = true;
        }
    }
}
if (!$fakeOverflow
    && str_contains($css, 'overflow-x: auto')
    && (str_contains($css, '.portal-ui-page .form-card:has(table)') || str_contains($css, '.portal-ui-embedded-panel'))
) {
    $pass('no_fake_page_overflow_hidden_fix');
} else {
    $fail('no_fake_page_overflow_hidden_fix');
}

$correctiveBase = '07a674f8783cb2c3d6badc4a02dcee23f1a97516';
$correctiveChanged = [];
exec('git -C ' . escapeshellarg($root) . ' diff --name-only ' . escapeshellarg($correctiveBase), $correctiveChanged);
$correctiveStatus = [];
foreach ($statusLines as $line) {
    $path = trim(substr($line, 3));
    if ($path === '' || str_starts_with($path, 'docs/ux2') || str_ends_with($path, '/')) {
        continue;
    }
    if (str_contains($path, ' -> ')) {
        $path = trim(explode(' -> ', $path, 2)[1]);
    }
    $correctiveStatus[] = $path;
}
$correctivePaths = array_values(array_unique(array_merge($correctiveChanged, $correctiveStatus)));
$correctiveAllowed = [
    'assets/css/pharma.css',
    'app/Views/capas/add.php',
    'app/Views/capas/edit.php',
    'app/Views/capas/view.php',
    'scripts/tests/portal_ux_batch1_foundation_test.php',
];
$correctiveExtra = array_values(array_diff($correctivePaths, $correctiveAllowed));
if ($correctiveExtra === []) {
    $pass('corrective_pass_only_five_authorised_files');
} else {
    $fail('corrective_pass_only_five_authorised_files', implode(',', $correctiveExtra));
}

$fieldNeedles = [
    'name="title"',
    'name="priority"',
    'name="status"',
    'name="description"',
    'name="source_type"',
    'name="root_cause"',
    'name="corrective_action"',
    'name="preventive_action"',
    'csrfField()',
    'method="POST"',
];
$fieldsOk = true;
$missingFields = [];
foreach (['add' => $capaAdd, 'edit' => $capaEdit] as $label => $src) {
    foreach ($fieldNeedles as $needle) {
        if (!str_contains($src, $needle)) {
            $fieldsOk = false;
            $missingFields[] = "{$label}:{$needle}";
        }
    }
}
if (!str_contains($capaAdd, '/capa/create') || !str_contains($capaEdit, '/edit"')) {
    $fieldsOk = false;
    $missingFields[] = 'form-action';
}
if ($fieldsOk) {
    $pass('capa_form_actions_csrf_fields_preserved');
} else {
    $fail('capa_form_actions_csrf_fields_preserved', implode(',', $missingFields));
}

echo "\n";
if ($failures === 0) {
    echo "ALL PASS (portal_ux_batch1_foundation_test)\n";
    exit(0);
}
echo "FAILURES: {$failures}\n";
exit(1);
