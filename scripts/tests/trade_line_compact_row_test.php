<?php
/**
 * Trade line compact-row correction — structure / scoping checks (no DB, no network).
 * Run: php scripts/tests/trade_line_compact_row_test.php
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

$paths = [
    'trade' => $root . '/app/Views/partials/trade_invoice_lines.php',
    'sales' => $root . '/app/Views/partials/sales_order_lines.php',
    'tpl' => $root . '/app/Views/partials/line_items_templates.php',
    'picker' => $root . '/app/Views/partials/product_picker_cell.php',
    'css' => $root . '/assets/css/pharma.css',
    'js' => $root . '/assets/js/pharma.js',
];
$src = [];
foreach ($paths as $key => $file) {
    if (!is_file($file)) {
        $fail('file_exists', $file);
        continue;
    }
    $src[$key] = (string)file_get_contents($file);
}
if (count($src) !== count($paths)) {
    echo "FAILURES: {$failures}\n";
    exit(1);
}

$cssBlockStart = strpos($src['css'], 'TRADE LINE UI');
$cssBlock = $cssBlockStart === false ? '' : substr($src['css'], $cssBlockStart);
$mediaStart = strpos($cssBlock, '@media');
$cssDesktop = $mediaStart === false ? $cssBlock : substr($cssBlock, 0, $mediaStart);
$cssMedia = $mediaStart === false ? '' : substr($cssBlock, $mediaStart);

/** Extract the grid-template-areas row strings declared for one grid variant. */
$areasFor = static function (string $css, string $variant): array {
    preg_match_all('/([^{}]+)\{([^{}]*)\}/s', $css, $rules, PREG_SET_ORDER);
    $rows = [];
    foreach ($rules as $rule) {
        if (!preg_match('/\.trade-line-ui-grid--' . $variant . '\b/', $rule[1])) {
            continue;
        }
        if (!preg_match('/grid-template-areas:\s*(.*?);/s', $rule[2], $areas)) {
            continue;
        }
        preg_match_all('/"([^"]+)"/', $areas[1], $found);
        $rows = $found[1];
    }
    return $rows;
};

// 1. Compact single-row grid classes for all three transaction types.
$expected = [
    'si' => ['product', 'qty', 'batch', 'expiry', 'rate', 'vat', 'total', 'actions'],
    'ci' => ['product', 'batch', 'expiry', 'qty', 'rate', 'vat', 'total', 'actions'],
    'so' => ['product', 'batch', 'expiry', 'avail', 'qty', 'rate', 'vat', 'total', 'actions'],
];
foreach ($expected as $variant => $cells) {
    $rows = $areasFor($cssDesktop, $variant);
    if (count($rows) !== 1) {
        $fail("desktop_single_row_{$variant}", 'expected 1 grid row, got ' . count($rows));
        continue;
    }
    $actual = preg_split('/\s+/', trim($rows[0])) ?: [];
    if ($actual === $cells) {
        $pass("desktop_single_row_{$variant}");
    } else {
        $fail("desktop_single_row_{$variant}", implode(' ', $actual));
    }
}

// Product cell must be the widest desktop column (first minmax of each variant).
foreach (array_keys($expected) as $variant) {
    if (!preg_match('/\.trade-line-ui-grid--' . $variant . '\s*\{(.*?)\}/s', $cssDesktop, $m)
        || !preg_match_all('/minmax\(\s*(\d+)px\s*,\s*([\d.]+)fr\s*\)/', $m[1], $cols, PREG_SET_ORDER)) {
        $fail("product_widest_{$variant}", 'columns not parsed');
        continue;
    }
    $first = (float)$cols[0][2];
    $others = array_map(static fn(array $c): float => (float)$c[2], array_slice($cols, 1));
    if ($others && $first > max($others)) {
        $pass("product_widest_{$variant}");
    } else {
        $fail("product_widest_{$variant}", 'product column is not the widest');
    }
}

// Product cell and actions live inside the essential-field grid (not a separate stacked header).
foreach (['trade' => $src['trade'], 'sales' => $src['sales'], 'tpl' => $src['tpl']] as $label => $body) {
    if (str_contains($body, 'trade-line-ui-field--product')
        && str_contains($body, 'trade-line-ui-field--actions')
        && !str_contains($body, 'trade-line-ui-header')
        && !str_contains($body, 'trade-line-ui-identity')) {
        $pass("product_and_actions_in_row_{$label}");
    } else {
        $fail("product_and_actions_in_row_{$label}", 'rejected header/identity block still present');
    }
}

// 2. More Options closed by default (markup attribute + CSS + JS).
$hiddenPanels = 0;
foreach (['trade', 'sales', 'tpl'] as $key) {
    $hiddenPanels += preg_match_all('/class="trade-line-ui-more"\s+hidden/', $src[$key]);
}
$openPanels = 0;
foreach (['trade', 'sales', 'tpl'] as $key) {
    $openPanels += preg_match_all('/class="trade-line-ui-more"(?!\s+hidden)/', $src[$key]);
}
if ($hiddenPanels >= 4 && $openPanels === 0) {
    $pass('more_options_hidden_attribute');
} else {
    $fail('more_options_hidden_attribute', "hidden={$hiddenPanels} open={$openPanels}");
}
if (str_contains($cssBlock, '.trade-line-ui-more[hidden]')
    && !str_contains($cssBlock, '.trade-line-ui-more.is-open')
    && !preg_match('/\.trade-line-ui-more\s*\{[^}]*display:\s*(?!none)/s', $cssBlock)) {
    $pass('more_options_css_cannot_unhide');
} else {
    $fail('more_options_css_cannot_unhide');
}
if (str_contains($src['js'], 'morePanel.hidden = true')
    && str_contains($src['js'], 'morePanel.hidden = !open')
    && !str_contains($src['js'], "classList.toggle('is-open')")) {
    $pass('more_options_js_uses_hidden');
} else {
    $fail('more_options_js_uses_hidden');
}

// 3. Optional fields remain in the DOM and keep submitting.
$tradeOptional = ['name="discount_percent[]"', 'name="discount_rebate_per_unit[]"', 'name="item_notes[]"', 'vat-amount'];
$salesOptional = ['name="discount_percent[]"', 'name="item_notes[]"', 'name="list_price[]"', 'name="cost_basis[]"', 'name="rebate_per_unit[]"', 'name="net_unit_cost_display[]"'];
$missing = [];
foreach ($tradeOptional as $needle) {
    if (!str_contains($src['trade'], $needle)) {
        $missing[] = "trade:{$needle}";
    }
}
foreach ($salesOptional as $needle) {
    if (!str_contains($src['sales'], $needle)) {
        $missing[] = "sales:{$needle}";
    }
}
if (!$missing) {
    $pass('optional_fields_remain_in_dom');
} else {
    $fail('optional_fields_remain_in_dom', implode(', ', $missing));
}

// 4. Totals sit outside the per-line essential grids.
foreach (['trade', 'sales'] as $key) {
    $lastLine = strrpos($src[$key], '</article>');
    $subtotal = strpos($src[$key], 'subtotalDisplay');
    $lastGrid = strrpos($src[$key], 'trade-line-ui-grid');
    if ($lastLine !== false && $subtotal !== false && $lastGrid !== false
        && $lastGrid < $lastLine && $subtotal > $lastLine
        && str_contains($src[$key], 'trade-line-ui-totals')) {
        $pass("totals_outside_line_grid_{$key}");
    } else {
        $fail("totals_outside_line_grid_{$key}");
    }
}

// 5. No desktop rule that forces one field per full-width row.
$badDesktop = preg_match('/\.trade-line-ui-grid--(si|ci|so)\s*\{[^}]*grid-template-columns:\s*(1fr|100%|minmax\(0,\s*1fr\))\s*;/s', $cssDesktop)
    || preg_match('/\.trade-line-ui-field[^{]*\{[^}]*grid-column:\s*1\s*\/\s*-1/s', $cssDesktop);
if (!$badDesktop) {
    $pass('no_full_width_per_field_desktop_rule');
} else {
    $fail('no_full_width_per_field_desktop_rule');
}

// 6. No 1450px / 1560px minimum-width table anywhere in the trade line UI.
$wideHay = $src['trade'] . $src['sales'] . $src['tpl'] . $src['picker'] . $cssBlock;
if (!preg_match('/min-width:\s*1(450|560)/i', $wideHay)) {
    $pass('no_legacy_min_width_table');
} else {
    $fail('no_legacy_min_width_table');
}

// 7. Server-rendered rows and cloned template rows share the same structure.
$fieldsOf = static function (string $body, string $variant): array {
    if (!preg_match('/trade-line-ui-grid--' . $variant . '(.*?)<div class="trade-line-ui-more"/s', $body, $m)) {
        return [];
    }
    preg_match_all('/trade-line-ui-field--([a-z]+)/', $m[1], $f);
    $out = $f[1];
    sort($out);
    return array_values(array_unique($out));
};
$serverSo = $fieldsOf($src['sales'], 'so');
$cloneSo = $fieldsOf($src['tpl'], 'so');
$serverSi = $fieldsOf($src['trade'], 'si');
$cloneSi = $fieldsOf($src['tpl'], 'si');
if ($serverSo && $serverSo === $cloneSo) {
    $pass('cloned_rows_match_server_so');
} else {
    $fail('cloned_rows_match_server_so', implode(',', $serverSo) . ' vs ' . implode(',', $cloneSo));
}
if ($serverSi && $serverSi === $cloneSi) {
    $pass('cloned_rows_match_server_si');
} else {
    $fail('cloned_rows_match_server_si', implode(',', $serverSi) . ' vs ' . implode(',', $cloneSi));
}
if (str_contains($src['js'], "grid.classList.add(source === 'cost' ? 'trade-line-ui-grid--si' : 'trade-line-ui-grid--ci')")) {
    $pass('cloned_rows_get_correct_variant');
} else {
    $fail('cloned_rows_get_correct_variant');
}

// 8. POST names and calculation hooks unchanged.
$postNames = [
    'product_id[]', 'product_name[]', 'quantity[]', 'quantity_requested[]', 'quantity_reserved[]',
    'quantity_dispatched[]', 'unit_price[]', 'rate[]', 'vat_rate[]', 'batch_id[]', 'batch_mode[]',
    'stock_batch_id[]', 'batch_number[]', 'expiry_date[]', 'discount_percent[]',
    'discount_rebate_per_unit[]', 'rebate_per_unit[]', 'list_price[]', 'cost_basis[]',
    'net_unit_cost_display[]', 'item_notes[]',
];
$hooks = [
    'product-id-input', 'product-picker-input', 'qty-input', 'rate-input', 'price-input',
    'discount-input', 'adjustment-input', 'rebate-input', 'vat-input', 'vat-amount', 'line-total',
    'batch-mode-select', 'stock-batch-select', 'manual-batch-input', 'expiry-input', 'batch-select',
    'list-price-input', 'cost-basis-input', 'net-margin-input', 'remove-row-btn',
    'subtotalDisplay', 'vatTotalDisplay', 'grandTotalDisplay', 'data-margin-badge',
];
$hay = $src['trade'] . "\n" . $src['sales'] . "\n" . $src['tpl'] . "\n" . $src['picker'];
$missing = [];
foreach (array_merge($postNames, $hooks) as $needle) {
    if (!str_contains($hay, $needle)) {
        $missing[] = $needle;
    }
}
if (!$missing) {
    $pass('post_names_and_calc_hooks_present');
} else {
    $fail('post_names_and_calc_hooks_present', implode(', ', $missing));
}
if (str_contains($src['js'], 'calcRow:') && str_contains($src['js'], 'recalcAll:')
    && str_contains($src['js'], "row.querySelector('.line-total')")
    && str_contains($src['js'], 'afterDisc')) {
    $pass('calculation_core_untouched');
} else {
    $fail('calculation_core_untouched');
}

// 9. Scoped responsive breakpoints exist and stay inside trade-line-ui selectors.
foreach ([1024, 768, 390] as $bp) {
    if (preg_match('/@media\s*\(\s*max-width:\s*' . $bp . 'px\s*\)\s*\{/', $cssMedia)) {
        $pass("breakpoint_{$bp}_present");
    } else {
        $fail("breakpoint_{$bp}_present");
    }
}
preg_match_all('/^\s*([.#a-zA-Z\[][^{\n]*)\{/m', $cssBlock, $sel);
$unscoped = [];
foreach ($sel[1] as $selector) {
    $selector = trim($selector);
    if ($selector === '' || str_starts_with($selector, '@')) {
        continue;
    }
    foreach (explode(',', $selector) as $part) {
        $part = trim($part);
        if ($part !== '' && !str_contains($part, '.trade-line-ui')) {
            $unscoped[] = $part;
        }
    }
}
if (!$unscoped) {
    $pass('css_scoped_to_trade_line_ui');
} else {
    $fail('css_scoped_to_trade_line_ui', implode(' | ', array_slice($unscoped, 0, 5)));
}
/** Isolate one breakpoint block so each viewport is asserted independently. */
$breakpointCss = static function (string $css, int $bp): string {
    if (!preg_match('/@media\s*\(\s*max-width:\s*' . $bp . 'px\s*\)\s*\{/', $css, $m, PREG_OFFSET_CAPTURE)) {
        return '';
    }
    $start = $m[0][1];
    $next = preg_match('/@media/', $css, $n, PREG_OFFSET_CAPTURE, $start + strlen($m[0][0]))
        ? $n[0][1]
        : strlen($css);
    return substr($css, $start, $next - $start);
};
foreach (['si' => 2, 'ci' => 2, 'so' => 2] as $variant => $wantRows) {
    $rows = $areasFor($breakpointCss($cssMedia, 1024), $variant);
    if (count($rows) === $wantRows) {
        $pass("tablet_two_row_grid_{$variant}");
    } else {
        $fail("tablet_two_row_grid_{$variant}", 'rows=' . count($rows));
    }
}
foreach (['si', 'ci', 'so'] as $variant) {
    $rows = $areasFor($breakpointCss($cssMedia, 768), $variant);
    $twoCol = array_filter($rows, static fn(string $r): bool => count(preg_split('/\s+/', trim($r)) ?: []) === 2);
    if (count($rows) >= 4 && count($twoCol) === count($rows)) {
        $pass("mobile_two_column_card_{$variant}");
    } else {
        $fail("mobile_two_column_card_{$variant}", 'rows=' . count($rows));
    }
}

// 10. Only authorised files changed on this branch.
$authorised = [
    'app/Views/partials/trade_invoice_lines.php',
    'app/Views/partials/sales_order_lines.php',
    'app/Views/partials/line_items_templates.php',
    'app/Views/partials/product_picker_cell.php',
    'app/Views/layout/header.php',
    'assets/css/pharma.css',
    'assets/js/pharma.js',
    'scripts/tests/trade_line_compact_row_test.php',
    'scripts/tests/trade_line_phase_a_layout_test.php',
];
$changed = [];
$out = [];
$code = 0;
exec('cd ' . escapeshellarg($root) . ' && git diff --name-only main 2>/dev/null', $out, $code);
if ($code === 0) {
    foreach ($out as $line) {
        $line = trim($line);
        if ($line !== '') {
            $changed[$line] = true;
        }
    }
    $out2 = [];
    exec('cd ' . escapeshellarg($root) . ' && git ls-files --others --exclude-standard app assets scripts 2>/dev/null', $out2);
    foreach ($out2 as $line) {
        $line = trim($line);
        if ($line !== '') {
            $changed[$line] = true;
        }
    }
    $outside = array_values(array_diff(array_keys($changed), $authorised));
    if (!$outside) {
        $pass('only_authorised_files_changed');
    } else {
        $fail('only_authorised_files_changed', implode(', ', $outside));
    }
} else {
    $fail('only_authorised_files_changed', 'git unavailable');
}

echo $failures === 0 ? "ALL PASS\n" : "FAILURES: {$failures}\n";
exit($failures === 0 ? 0 : 1);
