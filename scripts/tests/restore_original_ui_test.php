<?php
/**
 * Confirms runtime UI matches pre-UX baseline 0863c33 (not the rejected pilots).
 * Also asserts search base-path + permissions can_* fixes remain present.
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$fail = 0;

function assertTrue(bool $cond, string $msg) {
    global $fail;
    if ($cond) {
        echo "PASS: $msg\n";
    } else {
        echo "FAIL: $msg\n";
        $fail++;
    }
}

function assertFalse(bool $cond, string $msg) {
    assertTrue(!$cond, $msg);
}

$dash = file_get_contents($root . '/app/Views/dashboard/index.php');
$soAdd = file_get_contents($root . '/app/Views/sales_orders/add.php');
$soLines = file_get_contents($root . '/app/Views/partials/sales_order_lines.php');
$js = file_get_contents($root . '/assets/js/pharma.js');
$css = file_get_contents($root . '/assets/css/pharma.css');
$dashCtrl = file_get_contents($root . '/app/Controllers/DashboardController.php');

echo "=== Original Dashboard structure ===\n";
assertTrue(str_contains($dash, 'stat-card'), 'Dashboard uses original stat-card KPI layout');
assertTrue(str_contains($dash, 'page-header'), 'Dashboard uses original page-header');
assertTrue(str_contains($dash, 'dash-section-heading'), 'Dashboard polish keeps restrained section headings');
assertFalse(str_contains($dash, 'attention-grid'), 'Dashboard does not use UX attention-grid');
assertFalse(str_contains($dash, 'ui_attention_card'), 'Dashboard does not include ui_attention_card');
assertFalse(str_contains($dash, 'Immediate attention'), 'Dashboard does not use UX Immediate attention heading');
assertFalse(str_contains($dashCtrl, 'attentionItems'), 'DashboardController does not build attentionItems');
assertFalse(str_contains($dash, 'Report Types'), 'Dashboard does not hardcode Report Types');
assertTrue(str_contains($dash, 'QMS CAPAs Open') || str_contains($dashCtrl, 'QMS CAPAs Open'), 'QMS CAPA terminology present');
assertTrue(str_contains($dash, 'Supplier CAPAs Overdue'), 'Supplier CAPA terminology present');

echo "=== Original Sales Order structure ===\n";
assertTrue(str_contains($soAdd, 'Transport & Collection'), 'SO add has original Transport & Collection section');
assertTrue(str_contains($soAdd, 'Customer & Order Details'), 'SO add has original Customer & Order Details heading');
assertTrue(str_contains($soAdd, 'Order Lines') || str_contains($soLines, 'Order Lines'), 'SO has Order Lines heading');
$transportPos = strpos($soAdd, 'Transport & Collection');
$linesPos = strpos($soAdd, 'sales_order_lines.php');
assertTrue($transportPos !== false && $linesPos !== false && $transportPos < $linesPos, 'Transport section appears before order lines include (original order)');
assertTrue(str_contains($soLines, 'min-width:1560'), 'SO lines restore original wide table min-width');
assertFalse(str_contains($soAdd, 'ui_workflow_steps'), 'SO add does not use ui_workflow_steps');
assertFalse(str_contains($soAdd, 'data-so-wizard'), 'SO add does not use UX wizard flag');
assertFalse(str_contains($soAdd, 'delivery_method_ui'), 'SO add does not use delivery_method_ui helper');
assertFalse(str_contains($soLines, 'line-pricing-toggle'), 'SO lines do not use UX pricing toggle');

echo "=== UX pilot artefacts removed ===\n";
foreach ([
    'ui_attention_card.php',
    'ui_empty_state.php',
    'ui_page_header.php',
    'ui_status_badge.php',
    'ui_workflow_steps.php',
] as $partial) {
    assertFalse(is_file($root . '/app/Views/partials/' . $partial), "Removed $partial");
}
assertFalse(str_contains($css, '.attention-card__value'), 'pharma.css without UX attention-card value styles');
assertFalse(str_contains($js, 'bindPricingToggle'), 'pharma.js without UX bindPricingToggle');

echo "=== Security / functional fixes retained ===\n";
assertTrue(str_contains($js, 'resolveAppUrl'), 'Search base-path resolveAppUrl remains');
$permView = file_get_contents($root . '/app/Views/permissions/index.php');
$userForm = is_file($root . '/app/Views/users/form.php')
    ? file_get_contents($root . '/app/Views/users/form.php')
    : (is_file($root . '/app/Views/users/edit.php') ? file_get_contents($root . '/app/Views/users/edit.php') : '');
assertTrue(
    str_contains($permView, '?? false') || str_contains($permView, "['can_submit'] ??"),
    'Permissions view still guards missing can_* keys'
);

$auth = '';
foreach (['app/Core/Auth.php', 'app/Helpers/Permission.php', 'app/Models/Permission.php'] as $p) {
    if (is_file($root . '/' . $p)) {
        $auth .= file_get_contents($root . '/' . $p);
    }
}
assertTrue(
    str_contains(file_get_contents($root . '/app/Models/Permission.php'), 'forUser')
    || str_contains($auth, 'forUser'),
    'Permission::forUser still present'
);

if ($fail > 0) {
    echo "\nFAILED: $fail assertion(s)\n";
    exit(1);
}
echo "\nALL PASS\n";
exit(0);
