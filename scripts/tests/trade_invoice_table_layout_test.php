<?php
/**
 * Trade invoice line table overflow layout contract.
 * Run: php scripts/tests/trade_invoice_table_layout_test.php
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

$partialPath = $root . '/app/Views/partials/trade_invoice_lines.php';
$cssPath = $root . '/assets/css/pharma.css';
$partial = is_file($partialPath) ? (string)file_get_contents($partialPath) : '';
$css = is_file($cssPath) ? (string)file_get_contents($cssPath) : '';

if ($partial === '' || $css === '') {
    $fail('authorised_sources_readable');
    echo "FAILURES: {$failures}\n";
    exit(1);
}
$pass('authorised_sources_readable');

if (str_contains($partial, 'invoice-line-table-scroll')
    && preg_match('/class="table-responsive invoice-line-table-scroll"/', $partial)
) {
    $pass('scoped_wrapper_exists');
} else {
    $fail('scoped_wrapper_exists');
}

if (str_contains($partial, 'Scroll horizontally to view all invoice columns')
    && str_contains($partial, 'invoice-line-table-scroll-hint')
) {
    $pass('scroll_instruction_present');
} else {
    $fail('scroll_instruction_present');
}

if (preg_match('/<th[^>]*class="invoice-line-table-action"/', $partial)
    && preg_match('/<td class="invoice-line-table-action"><button[^>]*remove-row-btn/', $partial)
) {
    $pass('final_action_cells_have_sticky_class');
} else {
    $fail('final_action_cells_have_sticky_class');
}

$tplPath = $root . '/app/Views/partials/line_items_templates.php';
$tpl = is_file($tplPath) ? (string)file_get_contents($tplPath) : '';
if ($tpl === '') {
    $fail('trade_clone_template_readable');
} elseif (!preg_match('/<template id="pharma-line-tpl-trade">([\s\S]*?)<\/template>/', $tpl, $m)) {
    $fail('trade_clone_template_present');
} else {
    $pass('trade_clone_template_present');
    $tradeTpl = $m[1];
    if (preg_match('/<td class="invoice-line-table-action"><button[^>]*remove-row-btn/', $tradeTpl)) {
        $pass('cloned_row_template_has_sticky_action_class');
    } else {
        $fail('cloned_row_template_has_sticky_action_class');
    }
    if (preg_match('/<td class="invoice-line-table-action"><button[^>]*remove-row-btn/', $partial)
        && preg_match('/<td class="invoice-line-table-action"><button[^>]*remove-row-btn/', $tradeTpl)
    ) {
        $pass('sticky_action_on_server_and_clone_template');
    } else {
        $fail('sticky_action_on_server_and_clone_template');
    }
}

if (preg_match('/style="min-width:1450px;"/', $partial)
    || preg_match("/style='min-width:1450px;'/", $partial)
) {
    $pass('table_min_width_preserved');
} else {
    $fail('table_min_width_preserved');
}

$requiredInputs = [
    'product_id[]',
    'product_name[]',
    'quantity[]',
    'batch_mode[]',
    'stock_batch_id[]',
    'batch_number[]',
    'expiry_date[]',
    'rate[]',
    'discount_percent[]',
    'discount_rebate_per_unit[]',
    'vat_rate[]',
    'item_notes[]',
    'line-total',
    'vat-amount',
    'subtotalDisplay',
    'vatTotalDisplay',
    'grandTotalDisplay',
    'vatBreakdown',
];
$missingInputs = [];
foreach ($requiredInputs as $needle) {
    if (!str_contains($partial, $needle)) {
        $missingInputs[] = $needle;
    }
}
if ($missingInputs === [] && str_contains($partial, 'foreach ([0,5,20] as $rate)')) {
    $pass('invoice_inputs_and_totals_preserved');
} else {
    if ($missingInputs === []) {
        $fail('invoice_inputs_and_totals_preserved', 'vat breakdown loop missing');
    } else {
        $fail('invoice_inputs_and_totals_preserved', implode(',', $missingInputs));
    }
}

$headerOrder = [
    'Product description',
    'Qty',
    'Batch no.',
    'Expiry',
    'Rate £',
    'Disc %',
    'Disc/Rebate £',
    'VAT %',
    'VAT £',
    'Notes',
    'Value ex VAT £',
];
$headerOk = true;
$pos = 0;
foreach ($headerOrder as $label) {
    $found = strpos($partial, $label, $pos);
    if ($found === false) {
        $headerOk = false;
        $fail('column_order_preserved', $label);
        break;
    }
    $pos = $found + strlen($label);
}
if ($headerOk) {
    $pass('column_order_preserved');
}

$calcNeedles = [
    '$effective=max(0,$rate*(1-$discount/100)-$adjust)',
    'round($qty*$effective,2)',
    'round($net*$vatRate/100,2)',
];
$calcOk = true;
foreach ($calcNeedles as $needle) {
    if (!str_contains($partial, $needle)) {
        $calcOk = false;
        $fail('calculations_preserved', $needle);
    }
}
if ($calcOk) {
    $pass('calculations_preserved');
}

$requiredCss = [
    '.invoice-line-table-scroll {',
    'width: 100%;',
    'max-width: 100%;',
    'min-width: 0;',
    'overflow-x: auto;',
    '-webkit-overflow-scrolling: touch;',
    'scrollbar-gutter: stable;',
    '.invoice-line-table-action',
    'position: sticky;',
    'right: 0;',
    '.invoice-line-table-scroll-hint',
    '@media (max-width: 1799.98px)',
];
$cssMissing = [];
foreach ($requiredCss as $needle) {
    if (!str_contains($css, $needle)) {
        $cssMissing[] = $needle;
    }
}
if ($cssMissing === []) {
    $pass('scoped_css_contract_present');
} else {
    $fail('scoped_css_contract_present', implode(' | ', $cssMissing));
}

// body.pharma-body overflow-x:hidden must remain unchanged
if (preg_match('/body\.pharma-body\s*\{[^}]*overflow-x:\s*hidden;/s', $css)) {
    $pass('body_overflow_x_hidden_unchanged');
} else {
    $fail('body_overflow_x_hidden_unchanged');
}

// New rules must not redefine global .table / .btn blocks as the change vehicle.
// Compare that invoice-scoped sticky rules exist and are not written as bare ".table {" / ".btn {" overrides.
if (str_contains($css, '.invoice-line-table-scroll .invoice-line-table-action')
    && str_contains($css, '.invoice-line-table-scroll .invoice-line-table-action .btn')
) {
    $pass('sticky_rules_are_scoped');
} else {
    $fail('sticky_rules_are_scoped');
}

$allowed = [
    'assets/css/pharma.css',
    'app/Views/partials/trade_invoice_lines.php',
    'app/Views/partials/line_items_templates.php',
    'scripts/tests/trade_invoice_table_layout_test.php',
];

$changed = [];
exec('git -C ' . escapeshellarg($root) . ' diff --name-only HEAD', $changed);
$changed = array_values(array_filter(array_map('trim', $changed)));
$porcelain = [];
exec('git -C ' . escapeshellarg($root) . ' status --porcelain', $porcelain);
foreach ($porcelain as $line) {
    if (preg_match('/^\?\?\s+(.+)$/', $line, $m)) {
        $path = trim($m[1]);
        if (str_starts_with($path, 'docs/ux2/')) {
            continue;
        }
        $changed[] = rtrim($path, '/');
    }
}
$changed = array_values(array_unique($changed));

$scopeOk = true;
foreach ($changed as $f) {
    if ($f === '') {
        continue;
    }
    if (!in_array($f, $allowed, true)) {
        $scopeOk = false;
        echo "Out of scope: {$f}\n";
    }
}
foreach ($allowed as $must) {
    if (!is_file($root . '/' . $must)) {
        $scopeOk = false;
        echo "Missing authorised file: {$must}\n";
    }
}
if ($scopeOk) {
    $pass('scope_authorised_files_only');
} else {
    $fail('scope_authorised_files_only');
}

echo $failures === 0 ? "OK trade_invoice_table_layout_test\n" : "FAILURES: {$failures}\n";
exit($failures === 0 ? 0 : 1);
