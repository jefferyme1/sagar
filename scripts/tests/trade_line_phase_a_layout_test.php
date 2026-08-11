<?php
/**
 * Trade Line Phase A — compact-row layout / structure focused checks (no DB).
 * Supersedes the original Phase A assertions that required the clipped
 * trade-line-ui-sr-input product-name field. The compact-row contract is:
 * one horizontal essential-field grid including Product + Actions, More Options
 * closed via the HTML hidden attribute, and product_name[] submitted via a
 * hidden input (not a second visible/clipped product box).
 *
 * Run: php scripts/tests/trade_line_phase_a_layout_test.php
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

$trade = $root . '/app/Views/partials/trade_invoice_lines.php';
$sales = $root . '/app/Views/partials/sales_order_lines.php';
$tpl = $root . '/app/Views/partials/line_items_templates.php';
$picker = $root . '/app/Views/partials/product_picker_cell.php';
$css = $root . '/assets/css/pharma.css';
$js = $root . '/assets/js/pharma.js';
$header = $root . '/app/Views/layout/header.php';
$footer = $root . '/app/Views/layout/footer.php';
$productModel = $root . '/app/Models/Product.php';
$productCtrl = $root . '/app/Controllers/ProductController.php';

foreach ([$trade, $sales, $tpl, $picker, $css, $js, $header, $footer] as $f) {
    if (!is_file($f)) {
        $fail('file_exists', $f);
    }
}

$tradeSrc = (string)file_get_contents($trade);
$salesSrc = (string)file_get_contents($sales);
$tplSrc = (string)file_get_contents($tpl);
$pickerSrc = (string)file_get_contents($picker);
$cssSrc = (string)file_get_contents($css);
$jsSrc = (string)file_get_contents($js);
$headerSrc = (string)file_get_contents($header);
$footerSrc = (string)file_get_contents($footer);
$modelSrc = (string)file_get_contents($productModel);
$ctrlSrc = (string)file_get_contents($productCtrl);

// 1. Structures present — compact grid variants for all three transaction types
if (str_contains($tradeSrc, 'trade-line-ui-line')
    && str_contains($tradeSrc, 'trade-line-ui-grid--si')
    && str_contains($tradeSrc, 'trade-line-ui-grid--ci')
    && str_contains($tradeSrc, 'data-pharma-line-items="trade"')) {
    $pass('trade_invoice_structure');
} else {
    $fail('trade_invoice_structure');
}
if (str_contains($salesSrc, 'trade-line-ui-line')
    && str_contains($salesSrc, 'trade-line-ui-grid--so')
    && str_contains($salesSrc, 'data-pharma-line-items="sell"')) {
    $pass('sales_order_structure');
} else {
    $fail('sales_order_structure');
}

// 2. Product description once — search / selected swap; no second visible product-name box.
// Compact contract: product_name[] is a hidden .product-name-hidden (picker) or the trade
// picker input itself; the clipped trade-line-ui-sr-input approach is retired.
if (str_contains($tradeSrc, 'trade-line-ui-selected')
    && str_contains($tradeSrc, 'trade-line-ui-search')
    && !str_contains($tradeSrc, 'trade-line-ui-sr-input')
    && !preg_match('/class="[^"]*product-name-input[^"]*"/', $tradeSrc)) {
    $pass('trade_no_duplicate_product_field');
} else {
    $fail('trade_no_duplicate_product_field');
}
if (str_contains($salesSrc, 'trade-line-ui-selected')
    && str_contains($salesSrc, 'trade-line-ui-search')
    && !str_contains($salesSrc, 'trade-line-ui-sr-input')
    && preg_match('/\$useHiddenProductName\s*=\s*true/', $salesSrc)
    && str_contains($pickerSrc, 'product-name-hidden')
    && str_contains($tplSrc, 'product-name-hidden')) {
    $pass('sales_hidden_stored_name');
} else {
    $fail('sales_hidden_stored_name', 'expected hidden product_name[] via product-name-hidden, not clipped sr-input');
}

// Product + Actions must live inside the essential-field grid (not a stacked header band).
foreach (['trade' => $tradeSrc, 'sales' => $salesSrc, 'tpl' => $tplSrc] as $label => $body) {
    if (str_contains($body, 'trade-line-ui-field--product')
        && str_contains($body, 'trade-line-ui-field--actions')
        && !str_contains($body, 'trade-line-ui-header')
        && !str_contains($body, 'trade-line-ui-identity')) {
        $pass("product_and_actions_in_row_{$label}");
    } else {
        $fail("product_and_actions_in_row_{$label}");
    }
}

// 3. pack_size in suggest + compose helpers
if (str_contains($modelSrc, 'pack_size')
    && str_contains($ctrlSrc, "'pack_size'")
    && str_contains($jsSrc, 'composeProductDescription')
    && str_contains($jsSrc, 'pack_size')) {
    $pass('pack_size_in_suggest_and_compose');
} else {
    $fail('pack_size_in_suggest_and_compose');
}

// 4. Essential fields present
$tradeEssentials = ['name="quantity[]"', 'name="batch_mode[]"', 'name="stock_batch_id[]"', 'name="batch_number[]"', 'name="expiry_date[]"', 'name="rate[]"', 'name="vat_rate[]"', 'line-total', 'qty-input', 'rate-input', 'vat-input'];
$missingTrade = [];
foreach ($tradeEssentials as $needle) {
    if (!str_contains($tradeSrc, $needle)) {
        $missingTrade[] = $needle;
    }
}
if (!$missingTrade) {
    $pass('trade_essential_fields');
} else {
    $fail('trade_essential_fields', implode(', ', $missingTrade));
}

$salesEssentials = ['name="batch_id[]"', 'name="quantity_requested[]"', 'name="unit_price[]"', 'name="vat_rate[]"', 'trade-line-ui-available-display', 'trade-line-ui-expiry-display', 'line-total'];
$missingSales = [];
foreach ($salesEssentials as $needle) {
    if (!str_contains($salesSrc, $needle)) {
        $missingSales[] = $needle;
    }
}
if (!$missingSales) {
    $pass('sales_essential_fields');
} else {
    $fail('sales_essential_fields', implode(', ', $missingSales));
}

// 5. Optional fields in More options — closed by default via HTML hidden attribute
$hiddenPanels = 0;
foreach ([$tradeSrc, $salesSrc, $tplSrc] as $body) {
    $hiddenPanels += preg_match_all('/class="trade-line-ui-more"\s+hidden/', $body);
}
$openPanels = 0;
foreach ([$tradeSrc, $salesSrc, $tplSrc] as $body) {
    $openPanels += preg_match_all('/class="trade-line-ui-more"(?!\s+hidden)/', $body);
}
if ($hiddenPanels >= 4 && $openPanels === 0) {
    $pass('more_options_hidden_by_default');
} else {
    $fail('more_options_hidden_by_default', "hidden={$hiddenPanels} open={$openPanels}");
}
if (str_contains($tradeSrc, 'trade-line-ui-more')
    && str_contains($tradeSrc, 'name="discount_percent[]"')
    && str_contains($tradeSrc, 'name="discount_rebate_per_unit[]"')
    && str_contains($tradeSrc, 'name="item_notes[]"')
    && str_contains($tradeSrc, 'vat-amount')) {
    $pass('trade_optional_in_more');
} else {
    $fail('trade_optional_in_more');
}
if (str_contains($salesSrc, 'trade-line-ui-more')
    && str_contains($salesSrc, 'name="discount_percent[]"')
    && str_contains($salesSrc, 'name="item_notes[]"')
    && str_contains($salesSrc, 'name="list_price[]"')
    && str_contains($salesSrc, 'name="cost_basis[]"')
    && str_contains($salesSrc, 'name="rebate_per_unit[]"')
    && str_contains($salesSrc, 'net-margin-input')) {
    $pass('sales_optional_in_more');
} else {
    $fail('sales_optional_in_more');
}

// 6. POST names / calculation hooks unchanged
$hooks = [
    'product-id-input', 'product-picker-input', 'qty-input', 'rate-input', 'price-input',
    'discount-input', 'adjustment-input', 'rebate-input', 'vat-input', 'vat-amount',
    'line-total', 'batch-mode-select', 'stock-batch-select', 'manual-batch-input',
    'expiry-input', 'batch-select', 'list-price-input', 'cost-basis-input', 'net-margin-input',
    'remove-row-btn', 'subtotalDisplay', 'vatTotalDisplay', 'grandTotalDisplay',
];
$hookHay = $tradeSrc . "\n" . $salesSrc . "\n" . $tplSrc;
$missingHooks = [];
foreach ($hooks as $h) {
    if (!str_contains($hookHay, $h)) {
        $missingHooks[] = $h;
    }
}
if (!$missingHooks) {
    $pass('calculation_hooks_present');
} else {
    $fail('calculation_hooks_present', implode(', ', $missingHooks));
}

// 7. Templates share classes with server rows
if (str_contains($tplSrc, 'id="pharma-line-tpl-trade"')
    && str_contains($tplSrc, 'id="pharma-line-tpl-sell"')
    && str_contains($tplSrc, 'trade-line-ui-line')
    && str_contains($tplSrc, 'trade-line-ui-more')
    && str_contains($tplSrc, 'trade-line-ui-change-product')
    && str_contains($tplSrc, 'trade-line-ui-field--product')
    && str_contains($tplSrc, 'trade-line-ui-field--actions')) {
    $pass('templates_share_classes');
} else {
    $fail('templates_share_classes');
}

// 8. No 1450px / 1560px min-width in trade UI
if (!preg_match('/min-width:\s*1(450|560)/i', $cssSrc)
    && !str_contains($tradeSrc, 'min-width:1450')
    && !str_contains($salesSrc, 'min-width:1560')
    && !str_contains($salesSrc, 'min-width:1450')) {
    $pass('no_1450_min_width');
} else {
    $fail('no_1450_min_width');
}

// 9. Scoped CSS — no global .btn/.table/.form-control redefinition inside trade-line block
$tradeCssStart = strpos($cssSrc, 'TRADE LINE UI');
if ($tradeCssStart === false) {
    $fail('scoped_css_block_missing');
} else {
    $tradeCss = substr($cssSrc, $tradeCssStart);
    if (!preg_match('/^\s*\.btn\s*\{/m', $tradeCss)
        && !preg_match('/^\s*\.table\s*\{/m', $tradeCss)
        && !preg_match('/^\s*\.form-control\s*\{/m', $tradeCss)
        && !preg_match('/^\s*\.row\s*\{/m', $tradeCss)
        && str_contains($tradeCss, '.trade-line-ui-more[hidden]')
        && !str_contains($tradeCss, '.trade-line-ui-more.is-open')) {
        $pass('no_global_style_override');
    } else {
        $fail('no_global_style_override');
    }
}

// Desktop grids must be single-row with product as the first (widest) area
$cssDesktop = $tradeCssStart === false ? '' : substr($cssSrc, $tradeCssStart);
$mediaStart = strpos($cssDesktop, '@media');
if ($mediaStart !== false) {
    $cssDesktop = substr($cssDesktop, 0, $mediaStart);
}
$expectedAreas = [
    'si' => 'product qty batch expiry rate vat total actions',
    'ci' => 'product batch expiry qty rate vat total actions',
    'so' => 'product batch expiry avail qty rate vat total actions',
];
foreach ($expectedAreas as $variant => $want) {
    if (!preg_match('/\.trade-line-ui-grid--' . $variant . '\s*\{(.*?)\}/s', $cssDesktop, $m)
        || !preg_match('/grid-template-areas:\s*"([^"]+)"/', $m[1], $a)) {
        $fail("desktop_single_row_{$variant}", 'areas not found');
        continue;
    }
    if (trim($a[1]) === $want) {
        $pass("desktop_single_row_{$variant}");
    } else {
        $fail("desktop_single_row_{$variant}", $a[1]);
    }
}

// 10. Responsive breakpoints
foreach ([1024, 768, 390] as $bp) {
    if (preg_match('/@media\s*\(\s*max-width:\s*' . $bp . 'px\s*\)/', $cssSrc)
        && str_contains($cssSrc, 'trade-line-ui-grid')) {
        $pass("breakpoint_{$bp}");
    } else {
        $fail("breakpoint_{$bp}");
    }
}

// 11. JS UI helpers present without replacing calc core markers
if (str_contains($jsSrc, 'bindTradeLineUi')
    && str_contains($jsSrc, 'setTradeLineSelection')
    && str_contains($jsSrc, 'trade-line-ui-body')
    && str_contains($jsSrc, 'morePanel.hidden')
    && str_contains($jsSrc, 'calcRow:')
    && str_contains($jsSrc, 'recalcAll:')
    && !str_contains($jsSrc, "classList.toggle('is-open')")) {
    $pass('js_ui_helpers');
} else {
    $fail('js_ui_helpers');
}

// 12. Asset cache versioning — same filemtime pattern as existing pharma.js in footer
if (preg_match('/pharma\.css\?v=<\?=\s*\(int\)@filemtime\(/', $headerSrc)
    && preg_match('/pharma\.js\?v=<\?=\s*\(int\)@filemtime\(/', $footerSrc)) {
    $pass('asset_cache_versioning');
} else {
    $fail('asset_cache_versioning', 'pharma.css/js must use filemtime ?v= query params');
}

// Authorised file hint — Product files only for pack_size suggest
if (str_contains($ctrlSrc, 'pack_size') && str_contains($modelSrc, 'form, strength, pack_size')) {
    $pass('product_suggest_pack_size_only_extension');
} else {
    $fail('product_suggest_pack_size_only_extension');
}

echo $failures === 0 ? "ALL PASS\n" : "FAILURES: {$failures}\n";
exit($failures === 0 ? 0 : 1);
