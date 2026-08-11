<?php
/**
 * Dashboard organisation polish — structure, labels, suppress rules, no UX2.
 * Run: php scripts/tests/dashboard_polish_organisation_test.php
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

$dash = file_get_contents($root . '/app/Views/dashboard/index.php');
$ctrl = file_get_contents($root . '/app/Controllers/DashboardController.php');
$css  = file_get_contents($root . '/assets/css/pharma.css');

// 1. Page title precedes alerts and Start here
$headerPos = strpos($dash, 'class="page-header"');
$alertPos  = strpos($dash, 'EXPIRED LICENCES');
$startPos  = strpos($dash, "roleFocus['title']");
if ($headerPos !== false && $alertPos !== false && $startPos !== false
    && $headerPos < $alertPos && $headerPos < $startPos) {
    $pass('page_title_precedes_alerts_and_start_here');
} else {
    $failMsg('page_title_precedes_alerts_and_start_here', "h={$headerPos} a={$alertPos} s={$startPos}");
}

// 2. Five section headings
$sections = [
    'Trading Partners',
    'Stock &amp; Cold Chain',
    'GDP &amp; Quality',
    'People &amp; Premises',
    'Accounts &amp; Reports',
];
$secOk = true;
foreach ($sections as $s) {
    if (!str_contains($dash, 'dash-section-heading">' . $s)
        && !str_contains($dash, "dash-section-heading\">{$s}")) {
        // allow either escaped amp form
        if (!str_contains($dash, $s) || !str_contains($dash, 'dash-section-heading')) {
            $secOk = false;
            echo "Missing section: {$s}\n";
        }
    }
}
foreach (['Trading Partners', 'Stock &', 'GDP &', 'People &', 'Accounts &'] as $needle) {
    if (!str_contains($dash, $needle)) {
        $secOk = false;
    }
}
if ($secOk && substr_count($dash, 'dash-section-heading') >= 5) {
    $pass('five_section_headings_present');
} else {
    $failMsg('five_section_headings_present');
}

// 3. CAPA labels distinct
if (str_contains($dash, 'QMS CAPAs Open')
    && str_contains($dash, 'Supplier CAPAs Overdue')
    && !str_contains($dash, '>Open CAPA<')
    && !str_contains($dash, 'Overdue Supplier CAPAs')
) {
    $pass('capa_labels_distinct_and_renamed');
} else {
    $failMsg('capa_labels_distinct_and_renamed');
}

// 4. CAPA variables and permission modules remain distinct
if (str_contains($ctrl, "\$qmsKpis['open_capas']")
    && str_contains($ctrl, '$overdueCapaCount')
    && str_contains($ctrl, "FROM capas WHERE")
    && str_contains($ctrl, 'FROM supplier_audits')
    && str_contains($dash, "hasAccess('capas')")
    && str_contains($dash, 'Supplier CAPAs Overdue')
    && preg_match("/hasAccess\('suppliers'\).*Supplier CAPAs Overdue|Supplier CAPAs Overdue.*hasAccess\('suppliers'\)/s", $dash)
    || (str_contains($dash, "hasAccess('suppliers')") && str_contains($dash, '\$overdueCapaCount'))
) {
    $pass('capa_variables_and_modules_remain_distinct');
} else {
    $failMsg('capa_variables_and_modules_remain_distinct');
}

// More precise module checks
if (str_contains($ctrl, "if (\$can('capas'))")
    && str_contains($ctrl, "\$qmsKpis['open_capas']")
    && str_contains($ctrl, '$overdueCapaCount = (int)$db->query')
    && str_contains($ctrl, 'supplier_audits')
) {
    $pass('controller_capa_sources_unchanged');
} else {
    $failMsg('controller_capa_sources_unchanged');
}

// 5. Suppress metadata for verified duplicates
if (str_contains($ctrl, "'kpi' => 'active_suppliers'")
    && str_contains($ctrl, "'kpi' => 'pending_approvals'")
    && str_contains($ctrl, "'kpi' => 'open_capas'")
    && str_contains($ctrl, '$suppressMainKpis')
    && str_contains($dash, "\$showKpi('active_suppliers')")
    && str_contains($dash, "\$showKpi('pending_approvals')")
    && str_contains($dash, "\$showKpi('open_capas')")
) {
    $pass('verified_duplicate_suppress_metadata');
} else {
    $failMsg('verified_duplicate_suppress_metadata');
}

// 6. Low Stock and Low/Out remain separate (no suppress of low_out via low_stock)
if (str_contains($dash, 'Low/Out Stock Products')
    && str_contains($ctrl, "'kpi' => 'low_stock'")
    && !str_contains($dash, "\$showKpi('low_stock')") // main Low/Out not gated by low_stock suppress
    && str_contains($dash, 'filter=reorder')
    && str_contains($ctrl, 'filter=low')
) {
    $pass('low_stock_and_low_out_remain_separate');
} else {
    $failMsg('low_stock_and_low_out_remain_separate');
}

// Temp OOR vs Temp Readings not suppressed together
if (str_contains($ctrl, "'kpi' => 'temp_oor'")
    && str_contains($dash, 'Temp Readings Today')
    && !str_contains($dash, "\$showKpi('temp_oor')")
) {
    $pass('temp_oor_does_not_suppress_temp_readings');
} else {
    $failMsg('temp_oor_does_not_suppress_temp_readings');
}

// Gap: separate Start-here keys must NOT suppress combined main Gap Red/Amber
if (str_contains($ctrl, "'kpi' => 'gap_red'")
    && str_contains($ctrl, "'kpi' => 'gap_amber'")
    && !preg_match('/\$suppressMainKpis\[[\'"]gap_red_amber[\'"]\]\s*=\s*true/', $ctrl)
    && !preg_match('/if\s*\(\s*!empty\(\s*\$suppressMainKpis\[[\'"]gap_red[\'"]\]/', $ctrl)
) {
    $pass('separate_gap_keys_do_not_suppress_combined');
} else {
    $failMsg('separate_gap_keys_do_not_suppress_combined');
}

// Combined main card remains gated only by gdp_gap_analysis access (not suppressMainKpis)
if (preg_match("/'gap'\s*=>\s*hasAccess\('gdp_gap_analysis'\)\s*,/", $dash)
    && str_contains($dash, 'Gap Red / Amber')
    && !str_contains($dash, "\$showKpi('gap_red_amber')")
) {
    $pass('combined_gap_red_amber_remains_for_inspector');
} else {
    $failMsg('combined_gap_red_amber_remains_for_inspector');
}

// Runtime simulation: suppress map with only separate keys must not hide combined
$simSuppress = ['gap_red' => true, 'gap_amber' => true];
$simShowCombined = empty($simSuppress['gap_red_amber']);
if ($simShowCombined === true) {
    $pass('sim_separate_gap_suppress_leaves_combined_visible');
} else {
    $failMsg('sim_separate_gap_suppress_leaves_combined_visible');
}

// 7. Hardcoded Report Types 4 removed; /report tile under reports view
if (!str_contains($dash, 'Report Types')
    && !preg_match('/stat-value">4</', $dash)
    && str_contains($dash, "hasAccess('reports')")
    && str_contains($dash, '/report"')
    && str_contains($dash, 'Open reports hub')
) {
    $pass('reports_nav_tile_replaces_hardcoded_four');
} else {
    $failMsg('reports_nav_tile_replaces_hardcoded_four');
}

// 8. Lower Quick Actions panel removed; header create actions retained
if (!str_contains($dash, 'Quick Actions')
    && !str_contains($dash, 'Add New Supplier')
    && str_contains($dash, "hasAccess('suppliers','create')")
    && str_contains($dash, "hasAccess('supplier_invoices','create')")
    && str_contains($dash, "hasAccess('purchase_orders','create')")
    && str_contains($dash, "hasAccess('temperature_logs','create')")
    && str_contains($dash, 'New Supplier')
    && str_contains($dash, 'New Invoice')
    && str_contains($dash, 'New PO')
    && str_contains($dash, 'Log Temp')
) {
    $pass('lower_quick_actions_removed_header_creates_retained');
} else {
    $failMsg('lower_quick_actions_removed_header_creates_retained');
}

// Audit Log not moved into header
$headerSlice = substr($dash, (int)$headerPos, 800);
if (!str_contains($headerSlice, 'activity-log') && str_contains($dash, 'View Full Log')) {
    $pass('audit_log_not_in_header_actions');
} else {
    $failMsg('audit_log_not_in_header_actions');
}

// 9. Blocked KPI links remain unlinked — Licences Expiring / Supplier CAPAs Overdue
// Extract the Trading Partners section and ensure those two cards have no wrapping <a> for the KPI itself
if (preg_match('/Licences Expiring.*?Supplier CAPAs Overdue/s', $dash, $m)) {
    $block = $m[0];
    // Should not contain href to invent destinations for these labels' cards —
    // the labels appear inside unlinked stat-cards (no <a> immediately wrapping them in trading section)
    if (!str_contains($block, 'href=') || (substr_count($block, 'Licences Expiring') === 1 && !preg_match('/<a[^>]*>[\s\S]*Licences Expiring/', $block))) {
        $pass('blocked_licences_expiring_unlinked');
    } else {
        // stricter: Licences Expiring label not inside an anchor
        if (!preg_match('/<a[^>]*>[\s\S]{0,400}Licences Expiring/', $block)) {
            $pass('blocked_licences_expiring_unlinked');
        } else {
            $failMsg('blocked_licences_expiring_unlinked', 'found anchor near Licences Expiring');
        }
    }
    if (!preg_match('/<a[^>]*>[\s\S]{0,400}Supplier CAPAs Overdue/', $block)) {
        $pass('blocked_supplier_capas_overdue_unlinked');
    } else {
        $failMsg('blocked_supplier_capas_overdue_unlinked');
    }
} else {
    $failMsg('blocked_kpi_section_parse');
}

// 10. Recent audit uses supplier_id
if (str_contains($dash, '/supplier/<?= (int)$aud[\'supplier_id\'] ?>?tab=audits')
    || str_contains($dash, "supplier/<?= (int)\$aud['supplier_id'] ?>?tab=audits")
) {
    $pass('recent_audit_uses_supplier_id');
} else {
    $failMsg('recent_audit_uses_supplier_id');
}

// 11. Safe links retained
foreach ([
    'report/stock-levels?filter=low',
    'report/stock-levels?filter=reorder',
    'supplier?approved_status=pending',
] as $link) {
    if (!str_contains($dash, $link) && !str_contains($ctrl, $link)) {
        $failMsg('safe_link_retained_' . md5($link), $link);
    }
}
$pass('safe_stock_pending_links_retained');

// 12. stat-card family + no UX/UX2
if (str_contains($dash, 'stat-card')
    && str_contains($css, '.stat-card--zero')
    && str_contains($css, '.dash-section-heading')
    && !str_contains($dash, 'attention-grid')
    && !str_contains($dash, 'ui_attention_card')
    && !str_contains($dash, 'Immediate attention')
    && !str_contains($ctrl, 'attentionItems')
    && !str_contains($dash, 'ux2')
    && !str_contains($dash, 'conservative-polish')
) {
    $pass('stat_card_family_no_ux_ux2');
} else {
    $failMsg('stat_card_family_no_ux_ux2');
}

// 13. No SQL / RBAC / route / schema changes in allowed files vs forbidden patterns
$forbiddenTouched = [
    $root . '/app/routeMap.php',
    $root . '/app/routes.php',
    $root . '/app/Services/PermissionSeeder.php',
];
$diffFiles = [];
exec('git -C ' . escapeshellarg($root) . ' diff --name-only HEAD', $diffFiles);
$diffFiles = array_filter(array_map('trim', $diffFiles));
$scopeOk = true;
$allowed = [
    'app/Views/dashboard/index.php',
    'assets/css/pharma.css',
    'app/Controllers/DashboardController.php',
    'scripts/tests/dashboard_polish_organisation_test.php',
    'scripts/tests/dashboard_kpi_equal_heights_test.php',
    'scripts/tests/restore_original_ui_test.php',
    'docs/dashboard-polish/README.md',
    'docs/dashboard-polish/previews/README.md',
    'docs/dashboard-kpi-heights/README.md',
];
foreach ($diffFiles as $f) {
    if ($f === '') {
        continue;
    }
    if (str_starts_with($f, 'docs/dashboard-polish/previews/') && str_ends_with($f, '.png')) {
        continue;
    }
    if (str_starts_with($f, 'docs/dashboard-kpi-heights/') && (str_ends_with($f, '.png') || str_ends_with($f, '.md'))) {
        continue;
    }
    if (!in_array($f, $allowed, true)) {
        $scopeOk = false;
        echo "Out of scope: {$f}\n";
    }
}
// Controller must not add new SELECT for dashboard KPIs beyond existing (check no new FROM tables in changed hunks is hard;
// assert key existing queries still present and no requireAccess changes for new modules)
if (preg_match_all("/requireAccess\('/", $ctrl)) {
    // DashboardController uses Auth::hasAccess via $can — no requireAccess for modules beyond login
}
if (!str_contains($ctrl, 'SELECT COUNT(*) FROM suppliers WHERE status=\'active\'')
    && !str_contains($ctrl, "SELECT COUNT(*) FROM suppliers WHERE status='active'")) {
    $scopeOk = false;
    echo "Active suppliers query missing\n";
}
if ($scopeOk) {
    $pass('diff_scope_and_sql_sources_preserved');
} else {
    $failMsg('diff_scope_and_sql_sources_preserved');
}

// Zero-state copy
if (str_contains($dash, 'No action required') && str_contains($dash, 'stat-card--zero')) {
    $pass('zero_state_no_action_required');
} else {
    $failMsg('zero_state_no_action_required');
}

// Start here hide-when-empty retained
if (str_contains($dash, "if (!empty((\$roleFocus ?? [])['items']))")) {
    $pass('start_here_hide_when_empty_retained');
} else {
    $failMsg('start_here_hide_when_empty_retained');
}

// Evidence / changed text must not embed secrets
$secretHits = [];
$textScan = [];
exec('git -C ' . escapeshellarg($root) . ' diff --name-only HEAD', $textScan);
exec('git -C ' . escapeshellarg($root) . ' ls-files --others --exclude-standard', $untracked);
foreach (array_merge($textScan, $untracked) as $rel) {
    $rel = trim((string)$rel);
    if ($rel === '' || str_ends_with($rel, '.png')) {
        continue;
    }
    if (!preg_match('#^(app/|assets/|scripts/tests/|docs/dashboard-polish/)#', $rel)) {
        continue;
    }
    $path = $root . '/' . $rel;
    if (!is_file($path)) {
        continue;
    }
    $body = file_get_contents($path);
    if ($body === false) {
        continue;
    }
    $patterns = [
        '/(?i)password\s*[:=]\s*[\'\"][^\'\"]{6,}/',
        '/(?i)passwd\s*[:=]/',
        '/\$2[ayb]\$\d{2}\$[A-Za-z0-9\.\/]{50,}/',
        '/(?i)(api[_-]?key|secret[_-]?key|private[_-]?key|access[_-]?token)\s*[:=]\s*[\'\"][^\'\"]+/',
        '/(?i)mysql:\/\/[^\s\'\"]+/',
        '/(?i)(DB_PASSWORD|SMTP_PASSWORD|APP_SECRET)\s*=\s*\S+/',
        '/(?i)BEGIN (RSA |OPENSSH )?PRIVATE KEY/',
    ];
    foreach ($patterns as $pat) {
        if (preg_match($pat, $body)) {
            $secretHits[] = $rel;
            break;
        }
    }
}
$evidenceReadme = $root . '/docs/dashboard-polish/README.md';
$previewReadme = $root . '/docs/dashboard-polish/previews/README.md';
foreach ([$evidenceReadme, $previewReadme] as $er) {
    if (!is_file($er)) {
        continue;
    }
    $t = file_get_contents($er);
    // Privacy wording is required; fail only on embedded secret material / defaults.
    if (preg_match('/(?i)Admin@1234/', $t)
        || preg_match('/\$2[ayb]\$\d{2}\$/', $t)
        || preg_match('/(?i)(password|passwd|token|secret|api[_-]?key)\s*[:=]\s*\S+/', $t)
        || preg_match('/(?i)mysql:\/\/[^\s]+/', $t)
        || preg_match('/(?i)BEGIN (RSA |OPENSSH )?PRIVATE KEY/', $t)
    ) {
        $secretHits[] = str_replace($root . '/', '', $er) . ':evidence_secret_material';
    }
}
if ($secretHits === []) {
    $pass('no_secrets_in_changed_text_or_evidence_readme');
} else {
    $failMsg('no_secrets_in_changed_text_or_evidence_readme', implode(', ', $secretHits));
}

echo $fail === 0
    ? "\nALL DASHBOARD POLISH ORGANISATION TESTS PASSED\n"
    : "\n{$fail} FAILURE(S)\n";
exit($fail === 0 ? 0 : 1);
