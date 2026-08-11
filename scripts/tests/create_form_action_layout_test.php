<?php
/**
 * Create form action layout — trade override / e-sign above Cancel+Save row.
 * Run: php scripts/tests/create_form_action_layout_test.php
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

$views = [
    'sales_orders' => $root . '/app/Views/sales_orders/add.php',
    'purchase_requests' => $root . '/app/Views/purchase_requests/add.php',
    'dispatches' => $root . '/app/Views/dispatches/add.php',
];
$partial = $root . '/app/Views/partials/trade_override_fields.php';
$esignPartial = $root . '/app/Views/partials/esign_fields.php';

$partialSrc = is_file($partial) ? (string)file_get_contents($partial) : '';
$esignSrc = is_file($esignPartial) ? (string)file_get_contents($esignPartial) : '';

if ($partialSrc === '' || $esignSrc === '') {
    $fail('shared_partials_readable');
} else {
    $pass('shared_partials_readable');
}

$esignNeedles = ['signature_id', 'signature_phrase', 'esign_password', 'mfa_code'];
$overrideNeedles = ['trade_override_reason', 'esign_fields.php'];
$partialIntact = true;
foreach (array_merge($overrideNeedles, $esignNeedles) as $needle) {
    $hay = str_contains($needle, '.php') ? $partialSrc : ($needle === 'trade_override_reason' ? $partialSrc : $esignSrc);
    if ($needle === 'esign_fields.php') {
        $hay = $partialSrc;
    } elseif ($needle === 'trade_override_reason') {
        $hay = $partialSrc;
    } else {
        $hay = $esignSrc;
    }
    if (!str_contains($hay, $needle)) {
        $partialIntact = false;
        $fail('esign_and_override_fields_preserved_in_partials', $needle);
    }
}
if ($partialIntact) {
    $pass('esign_and_override_fields_preserved_in_partials');
}

$actionClass = 'd-flex justify-content-end gap-2 flex-wrap mt-3';

foreach ($views as $label => $path) {
    $src = is_file($path) ? (string)file_get_contents($path) : '';
    if ($src === '') {
        $fail("{$label}_readable");
        continue;
    }
    $pass("{$label}_readable");

    if (!str_contains($src, "require __DIR__ . '/../partials/trade_override_fields.php'")) {
        $fail("{$label}_trade_override_require_present");
    } else {
        $pass("{$label}_trade_override_require_present");
    }

    $overridePos = strpos($src, "require __DIR__ . '/../partials/trade_override_fields.php'");
    $actionPos = strpos($src, $actionClass);
    if ($overridePos === false || $actionPos === false || $overridePos >= $actionPos) {
        $fail("{$label}_trade_override_before_action_row");
    } else {
        $pass("{$label}_trade_override_before_action_row");
    }

    if (!str_contains($src, 'flex-wrap') || !preg_match('/class="d-flex justify-content-end gap-2 flex-wrap mt-3"/', $src)) {
        $fail("{$label}_action_row_flex_wrap_mt3");
    } else {
        $pass("{$label}_action_row_flex_wrap_mt3");
    }

    // Final action row: only Cancel link + submit button (no require / form fields inside).
    if (!preg_match(
        '/<div class="d-flex justify-content-end gap-2 flex-wrap mt-3">\s*'
        . '<a href="[^"]*" class="btn btn-outline-secondary">Cancel<\/a>\s*'
        . '<button type="submit" class="btn btn-primary">[\s\S]*?<\/button>\s*'
        . '<\/div>/',
        $src
    )) {
        $fail("{$label}_action_row_only_cancel_and_submit");
    } else {
        $pass("{$label}_action_row_only_cancel_and_submit");
    }

    // Ensure override require is not nested inside the action row.
    if (preg_match(
        '/<div class="d-flex justify-content-end gap-2 flex-wrap mt-3">[\s\S]*?trade_override_fields\.php[\s\S]*?<\/div>/',
        $src
    )) {
        $fail("{$label}_override_not_inside_action_row");
    } else {
        $pass("{$label}_override_not_inside_action_row");
    }
}

$allowed = [
    'app/Views/sales_orders/add.php',
    'app/Views/purchase_requests/add.php',
    'app/Views/dispatches/add.php',
    'scripts/tests/create_form_action_layout_test.php',
];

$changed = [];
exec('git -C ' . escapeshellarg($root) . ' diff --name-only HEAD', $changed);
$changed = array_values(array_filter(array_map('trim', $changed)));
$porcelain = [];
exec('git -C ' . escapeshellarg($root) . ' status --porcelain', $porcelain);
foreach ($porcelain as $line) {
    if (preg_match('/^\?\?\s+(.+)$/', $line, $m)) {
        $path = trim($m[1]);
        // Pre-existing untracked trees outside this fix are ignored.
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
    $abs = $root . '/' . $must;
    if (!is_file($abs)) {
        $scopeOk = false;
        echo "Missing authorised file: {$must}\n";
    }
}
if ($scopeOk) {
    $pass('scope_four_authorised_files_only');
} else {
    $fail('scope_four_authorised_files_only');
}

echo $failures === 0 ? "OK create_form_action_layout_test\n" : "FAILURES: {$failures}\n";
exit($failures === 0 ? 0 : 1);
