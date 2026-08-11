<?php
/**
 * Phase 1 Batch & Product Traceability — static safety + fixture reconciliation checks.
 * No database, network, stock mutation, or email.
 *
 * Run: php scripts/tests/batch_traceability_read_model_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$failures = 0;
$pass = static function (string $name): void {
    echo "PASS  {$name}\n";
};
$fail = static function (string $name, string $why = '') use (&$failures): void {
    echo "FAIL  {$name}" . ($why !== '' ? ": {$why}" : '') . "\n";
    $failures++;
};
$assert = static function (bool $condition, string $name, string $why = '') use ($pass, $fail): void {
    $condition ? $pass($name) : $fail($name, $why);
};

$paths = [
    'controller' => $root . '/app/Controllers/BatchTraceabilityController.php',
    'service' => $root . '/app/Services/BatchTraceabilityReadModel.php',
    'view' => $root . '/app/Views/batch_traceability/index.php',
    'routes' => $root . '/app/routes.php',
    'route_map' => $root . '/app/routeMap.php',
    'css' => $root . '/assets/css/pharma.css',
];
$src = [];
foreach ($paths as $key => $path) {
    if (!is_file($path)) {
        $fail('file_exists_' . $key, $path);
        continue;
    }
    $src[$key] = (string)file_get_contents($path);
}
if (count($src) !== count($paths)) {
    echo "FAILURES: {$failures}\n";
    exit(1);
}

// 1. Route is explicitly GET-only.
$assert(
    str_contains($src['controller'], "REQUEST_METHOD'] ?? 'GET') !== 'GET'")
        && str_contains($src['controller'], 'http_response_code(405)')
        && !preg_match('/function\s+\w*(create|add|edit|delete|void|send|post)\w*Action/i', $src['controller']),
    'route_get_only'
);

// 2. Controller contains no write operation.
$assert(
    !preg_match('/\b(INSERT|UPDATE|DELETE|REPLACE)\s+(INTO|FROM|[a-z_])/i', $src['controller'])
        && !preg_match('/recordMovement|StockLedgerService|SmtpMailer|SoftLifecycle/', $src['controller']),
    'controller_no_write_operation'
);

// 3. Read model uses prepared/parameterised SQL only.
$assert(
    substr_count($src['service'], '->prepare(') >= 10
        && !str_contains($src['service'], '->query(')
        && !str_contains($src['service'], '->quote(')
        && !preg_match('/\b(INSERT|UPDATE|DELETE|REPLACE)\s+(INTO|FROM|[a-z_])/i', $src['service']),
    'parameterised_select_queries_only'
);

// 4. Site scope is applied throughout search and bulk loaders.
$assert(
    substr_count($src['service'], 'Auth::siteScopeSql(') >= 14
        && str_contains($src['service'], "Auth::siteScopeSql('sb.site_id')")
        && str_contains($src['service'], "Auth::siteScopeSql('d.site_id')")
        && str_contains($src['service'], "Auth::siteScopeSql('gr.site_id')")
        && str_contains($src['service'], "Auth::siteScopeSql('r.site_id')"),
    'site_scope_applied'
);
$assert(
    str_contains($src['service'], 'AND ({$fromScope[\'sql\']} OR {$toScope[\'sql\']})')
        && str_contains($src['service'], "Auth::canAccessSite((int)(\$row['from_site_id']")
        && str_contains($src['service'], "\$row['from_site_name'] = 'RESTRICTED SITE'")
        && str_contains($src['service'], "\$row['to_site_name'] = 'RESTRICTED SITE'"),
    'cross_site_transfer_visible_with_opposite_site_redacted'
);

// 5/6. Physical downstream comes from dispatch_items.batch_id, never batch-header customer/SO/dispatch fields.
$assert(
    str_contains($src['service'], 'FROM dispatch_items di')
        && str_contains($src['service'], 'di.batch_id IN')
        && !preg_match('/sb\.(customer_id|sales_order_id|dispatch_id)/', $src['service']),
    'dispatch_items_are_downstream_truth'
);

// 7. GRN line is joined only by stable keys; no fuzzy batch/product matching.
$assert(
    str_contains($src['service'], 'gri.id = sb.goods_receiving_item_id')
        && str_contains($src['service'], 'gri.goods_receiving_id = gr.id')
        && !preg_match('/gri\.(batch_number|product_name|product_id)\s*=\s*sb\./', $src['service']),
    'no_fuzzy_batch_to_grn_inference'
);

// 8. Text supplier invoice references are never upgraded silently.
$assert(
    str_contains($src['service'], 'TEXT_REFERENCE_ONLY')
        && str_contains($src['view'], 'TEXT REFERENCE ONLY')
        && str_contains($src['view'], 'linked_purchase_invoice')
        && str_contains($src['view'], 'supplier_invoice_reference'),
    'text_invoice_reference_classified'
);

// 9. Return gaps prevent reconciled status.
$assert(
    str_contains($src['service'], 'RETURN RECORD EXISTS — QUANTITY NOT FULLY RECONCILED')
        && str_contains($src['service'], '$incompleteReturn = true;')
        && str_contains($src['view'], 'RETURN RECORD EXISTS — QUANTITY NOT FULLY RECONCILED'),
    'incomplete_return_not_reconciled'
);

// 10. Manufacturer-batch limitation is prominent in data and view.
$manufacturerNotice = 'AGGREGATED FROM EXISTING STOCK LOTS — MANUFACTURER BATCH IDENTITY NOT YET IMPLEMENTED';
$assert(
    str_contains($src['service'], $manufacturerNotice)
        && str_contains($src['view'], "manufacturer_batch_notice"),
    'manufacturer_batch_limitation_visible'
);

// 11. All required reconciliation statuses are explicit.
foreach ([
    'RECONCILED FROM AVAILABLE DATA',
    'PARTIALLY RECONCILED',
    'INVESTIGATION REQUIRED',
] as $status) {
    $assert(str_contains($src['service'], $status), 'reconciliation_status_' . strtolower(str_replace(' ', '_', $status)));
}

// 12. Movement order and running balance are deterministic.
$assert(
    str_contains($src['service'], 'ORDER BY sbm.batch_id, sbm.created_at, sbm.id')
        && str_contains($src['service'], "['created_at'")
        && str_contains($src['service'], "'running_balance'")
        && str_contains($src['service'], 'annotateMovementSources'),
    'movement_order_deterministic'
);

// 13. No stock, recall, email, or write service is called.
// Comments are stripped first so documenting the portal's proven write semantics never
// counts as calling them.
$stripComments = static function (string $code): string {
    $out = '';
    foreach (token_get_all($code) as $token) {
        if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
            continue;
        }
        $out .= is_array($token) ? $token[1] : $token;
    }
    return $out;
};
$combinedRuntime = $stripComments($src['controller']) . "\n" . $stripComments($src['service']);
$assert(
    !preg_match('/new\s+(StockBatch|Recall|ReturnRecord|Dispatch|GoodsReceiving)\b/', $combinedRuntime)
        && !preg_match('/recordMovement|StockLedgerService|SmtpMailer|OutboundCommunication|markBatchRecalled/', $combinedRuntime),
    'no_write_or_email_service_called'
);

// 14. Dynamic view values are escaped. Numeric ids are cast.
$assert(
    substr_count($src['view'], 'e(') >= 60
        && str_contains($src['view'], '(int)$row')
        && !str_contains($src['view'], '<?= $row['),
    'view_output_escaped'
);

// Search safety: no empty scan and partial batch minimum length enforced.
$assert(
    str_contains($src['service'], "\$q === '' && \$siteId <= 0")
        && str_contains($src['controller'], "mb_strlen(\$filters['q']) < 3")
        && str_contains($src['service'], 'escapeLike')
        && str_contains($src['service'], "'%' => '\\\\%'")
        && str_contains($src['service'], "'_' => '\\\\_'"),
    'search_safety'
);

// Invoice permission gates and commercial-only wording.
$assert(
    str_contains($src['controller'], "hasAccess('supplier_invoices', 'view')")
        && str_contains($src['controller'], "hasAccess('customer_invoices', 'view')")
        && str_contains($src['view'], 'COMMERCIAL EVIDENCE')
        && str_contains($src['view'], 'commercial evidence only'),
    'invoice_permissions_and_honesty'
);
$assert(
    str_contains($src['service'], "'expiry_conflict' => count(\$expiries) > 1")
        && str_contains($src['service'], '$status = self::STATUS_INVESTIGATE;')
        && str_contains($src['view'], 'CONFLICT ACROSS LOTS'),
    'conflicting_lot_expiry_requires_investigation'
);

// Responsive view uses controlled table containers and strictly scoped CSS.
$assert(
    substr_count($src['view'], 'table-responsive') >= 6
        && str_contains($src['view'], 'flex-wrap')
        && str_contains($src['view'], 'traceability-ui-page')
        && str_contains($src['css'], '.traceability-ui-page .table-responsive'),
    'responsive_existing_portal_classes'
);
$cssMarker = strpos($src['css'], "\n.traceability-ui-page {");
$traceCss = $cssMarker === false ? '' : substr($src['css'], $cssMarker + 1);
preg_match_all('/([^{}]+)\{[^{}]*\}/s', $traceCss, $cssRules);
$badCssSelectors = [];
foreach ($cssRules[1] ?? [] as $selectorList) {
    foreach (explode(',', trim($selectorList)) as $selector) {
        if (!str_starts_with(trim($selector), '.traceability-ui-')) {
            $badCssSelectors[] = trim($selector);
        }
    }
}
$assert(
    $traceCss !== '' && $badCssSelectors === [],
    'css_exclusively_traceability_scoped',
    implode(', ', $badCssSelectors)
);

// Routes are registered under the approved name/path.
$assert(
    str_contains($src['routes'], "batch_product_traceability")
        && str_contains($src['routes'], 'BatchTraceabilityController::class')
        && str_contains($src['route_map'], "'batch_product_traceability'=> 'traceability'"),
    'route_registered'
);

// Pure fixture checks for the required safety scenarios.
require_once $paths['service'];
use App\Services\BatchTraceabilityReadModel;

$baseLot = [
    'lot_id' => 101,
    'quantity_available' => 4.0,
    'linked_purchase_invoice' => null,
];
$verifiedReceipt = [
    'goods_receiving_item_id' => 501,
    'grn_line_confidence' => BatchTraceabilityReadModel::VERIFIED_FK,
    'quantity_accepted' => 10.0,
    'supplier_invoice_reference' => null,
];
$movements = [
    ['movement_id' => 1, 'created_at' => '2026-01-01 10:00:00', 'movement_type' => 'receipt', 'quantity_change' => 10.0, 'status' => 'active', 'reference' => 'GRN-1'],
    ['movement_id' => 2, 'created_at' => '2026-01-02 10:00:00', 'movement_type' => 'sale', 'quantity_change' => -6.0, 'status' => 'active', 'reference' => 'DSP-1'],
];
$single = BatchTraceabilityReadModel::reconcileLot($baseLot, $movements, $verifiedReceipt, [], false);
$assert(
    $single['difference'] === 0.0
        && $single['totals']['dispatched'] === 6.0
        && $single['status'] === BatchTraceabilityReadModel::STATUS_PARTIAL,
    'fixture_single_lot_partial_stock',
    json_encode($single)
);

$transfer = BatchTraceabilityReadModel::reconcileLot(
    ['lot_id' => 202, 'quantity_available' => 3.0, 'linked_purchase_invoice' => null],
    [
        ['movement_id' => 7, 'created_at' => '2026-02-01 09:00:00', 'movement_type' => 'receipt', 'quantity_change' => 5.0, 'status' => 'active', 'reference' => 'TR-1'],
        ['movement_id' => 8, 'created_at' => '2026-02-02 09:00:00', 'movement_type' => 'sale', 'quantity_change' => -2.0, 'status' => 'active', 'reference' => 'DSP-2'],
    ],
    null,
    [],
    true
);
$assert(
    $transfer['totals']['transfer_in'] === 5.0 && $transfer['difference'] === 0.0,
    'fixture_transfer_destination_partial_remaining',
    json_encode($transfer)
);

$returnGap = BatchTraceabilityReadModel::reconcileLot(
    ['lot_id' => 303, 'quantity_available' => 4.0, 'linked_purchase_invoice' => 'SUP-TEXT-9'],
    array_merge($movements, [
        ['movement_id' => 3, 'created_at' => '2026-01-03 10:00:00', 'movement_type' => 'quarantine', 'quantity_change' => 0.0, 'status' => 'active', 'reference' => 'RET-1'],
    ]),
    array_merge($verifiedReceipt, ['supplier_invoice_reference' => 'SUP-TEXT-9']),
    [['return_number' => 'RET-1', 'quantity' => 2.0]],
    false
);
$assert(
    $returnGap['incomplete_return'] === true
        && $returnGap['status'] === BatchTraceabilityReadModel::STATUS_PARTIAL
        && in_array('RETURN RECORD EXISTS — QUANTITY NOT FULLY RECONCILED', $returnGap['gaps'], true),
    'fixture_zero_quantity_return_and_text_invoice',
    json_encode($returnGap)
);

$discrepancy = BatchTraceabilityReadModel::reconcileLot(
    ['lot_id' => 404, 'quantity_available' => 9.0, 'linked_purchase_invoice' => null],
    $movements,
    $verifiedReceipt,
    [],
    false
);
$assert(
    $discrepancy['difference'] === 5.0
        && $discrepancy['status'] === BatchTraceabilityReadModel::STATUS_INVESTIGATE,
    'fixture_quantity_discrepancy',
    json_encode($discrepancy)
);

$negative = BatchTraceabilityReadModel::reconcileLot(
    ['lot_id' => 505, 'quantity_available' => 0.0, 'linked_purchase_invoice' => null],
    [
        ['movement_id' => 1, 'created_at' => '2026-01-02 00:00:00', 'movement_type' => 'sale', 'quantity_change' => -2.0, 'status' => 'active', 'reference' => 'DSP-X'],
        ['movement_id' => 2, 'created_at' => '2026-01-03 00:00:00', 'movement_type' => 'receipt', 'quantity_change' => 2.0, 'status' => 'active', 'reference' => 'GRN-X'],
    ],
    null,
    [],
    false
);
$assert(
    $negative['first_negative_movement_id'] === 1
        && $negative['status'] === BatchTraceabilityReadModel::STATUS_INVESTIGATE,
    'fixture_negative_running_balance',
    json_encode($negative)
);

// Void / compensation / dispatch-reversal fixtures. These execute the real read-model
// calculation; they are not source-text searches.
$dispatchContext = ['by_id' => [77 => 'DSP-77', 88 => 'DSP-88']];
$receiptOf = static fn(float $accepted): array => [
    'goods_receiving_item_id' => 501,
    'grn_line_confidence' => BatchTraceabilityReadModel::VERIFIED_FK,
    'quantity_accepted' => $accepted,
    'supplier_invoice_reference' => null,
];
$receiptRow = ['movement_id' => 1, 'created_at' => '2026-03-01 09:00:00', 'movement_type' => 'receipt', 'quantity_change' => 10.0, 'status' => 'active', 'reference' => 'GRN-77'];
$lotOf = static fn(int $id, float $available): array => [
    'lot_id' => $id,
    'quantity_available' => $available,
    'linked_purchase_invoice' => null,
];
$hasConflict = static function (array $recon, string $needle): bool {
    foreach ($recon['conflicts'] as $message) {
        if (str_contains($message, $needle)) {
            return true;
        }
    }
    return false;
};

$f1 = BatchTraceabilityReadModel::reconcileLot($lotOf(1001, 10.0), [$receiptRow], $receiptOf(10.0), [], false, $dispatchContext);
$assert(
    $f1['calculated_expected'] === 10.0
        && $f1['totals']['dispatched'] === 0.0
        && $f1['difference'] === 0.0
        && $f1['conflicts'] === [],
    'fixture1_normal_receipt',
    json_encode($f1)
);

$f2Movements = [
    $receiptRow,
    ['movement_id' => 2, 'created_at' => '2026-03-02 09:00:00', 'movement_type' => 'sale', 'quantity_change' => -4.0, 'status' => 'active', 'reference' => 'DSP-77', 'idempotency_key' => 'dispatch-77-batch-1-sale'],
];
$f2 = BatchTraceabilityReadModel::reconcileLot($lotOf(1002, 6.0), $f2Movements, $receiptOf(10.0), [], false, $dispatchContext);
$assert(
    $f2['calculated_expected'] === 6.0
        && $f2['totals']['gross_dispatched'] === 4.0
        && $f2['totals']['reversed_dispatch'] === 0.0
        && $f2['totals']['dispatched'] === 4.0
        && $f2['conflicts'] === [],
    'fixture2_active_dispatch',
    json_encode($f2)
);

$f3Movements = [
    $receiptRow,
    ['movement_id' => 2, 'created_at' => '2026-03-02 09:00:00', 'movement_type' => 'sale', 'quantity_change' => -4.0, 'status' => 'void', 'reference' => 'DSP-77', 'idempotency_key' => 'dispatch-77-batch-1-sale', 'voided_by_movement_id' => 3, 'void_reason' => 'Keyed in error'],
    ['movement_id' => 3, 'created_at' => '2026-03-03 09:00:00', 'movement_type' => 'adjustment', 'quantity_change' => 4.0, 'status' => 'active', 'reference' => 'VOID-MOV-2'],
];
$f3 = BatchTraceabilityReadModel::reconcileLot($lotOf(1003, 10.0), $f3Movements, $receiptOf(10.0), [], false, $dispatchContext);
$f3Analysis = BatchTraceabilityReadModel::analyseLotMovements($f3Movements, $dispatchContext);
$f3Balances = array_column($f3Analysis['movements'], 'running_balance');
$f3Roles = array_column($f3Analysis['movements'], 'pair_role');
$assert(
    $f3['calculated_expected'] === 10.0
        && $f3['totals']['dispatched'] === 0.0
        && $f3['difference'] === 0.0
        && $f3['status'] !== BatchTraceabilityReadModel::STATUS_INVESTIGATE
        && $f3['conflicts'] === []
        && $f3Balances === [10.0, 6.0, 10.0]
        && $f3Roles === [
            BatchTraceabilityReadModel::ROLE_NORMAL,
            BatchTraceabilityReadModel::ROLE_VOIDED_ORIGINAL,
            BatchTraceabilityReadModel::ROLE_VOID_COMPENSATION,
        ],
    'fixture3_voided_sale_with_compensation',
    json_encode([$f3, $f3Balances, $f3Roles])
);

$f4Movements = [
    $receiptRow,
    ['movement_id' => 2, 'created_at' => '2026-03-02 09:00:00', 'movement_type' => 'sale', 'quantity_change' => -4.0, 'status' => 'active', 'reference' => 'DSP-77', 'idempotency_key' => 'dispatch-77-batch-1-sale'],
    ['movement_id' => 3, 'created_at' => '2026-03-04 09:00:00', 'movement_type' => 'adjustment', 'quantity_change' => 4.0, 'status' => 'active', 'reference' => 'DSP-77', 'idempotency_key' => 'dispatch-77-batch-1-revert'],
];
$f4 = BatchTraceabilityReadModel::reconcileLot($lotOf(1004, 10.0), $f4Movements, $receiptOf(10.0), [], false, $dispatchContext);
$assert(
    $f4['calculated_expected'] === 10.0
        && $f4['totals']['gross_dispatched'] === 4.0
        && $f4['totals']['reversed_dispatch'] === 4.0
        && $f4['totals']['dispatched'] === 0.0
        && $f4['difference'] === 0.0
        && $f4['conflicts'] === [],
    'fixture4_dispatch_revert_reduces_net_dispatched',
    json_encode($f4)
);

$f5Movements = [
    $receiptRow,
    ['movement_id' => 2, 'created_at' => '2026-03-02 09:00:00', 'movement_type' => 'sale', 'quantity_change' => -4.0, 'status' => 'void', 'reference' => 'DSP-77', 'void_reason' => 'Voided without compensation'],
];
$f5 = BatchTraceabilityReadModel::reconcileLot($lotOf(1005, 6.0), $f5Movements, $receiptOf(10.0), [], false, $dispatchContext);
$assert(
    $f5['status'] === BatchTraceabilityReadModel::STATUS_INVESTIGATE
        && $hasConflict($f5, 'reversal link incomplete'),
    'fixture5_broken_void_pair_not_reconciled',
    json_encode($f5)
);

$f6Movements = [
    $receiptRow,
    ['movement_id' => 2, 'created_at' => '2026-03-02 09:00:00', 'movement_type' => 'adjustment', 'quantity_change' => 4.0, 'status' => 'active', 'reference' => 'VOID-MOV-999'],
];
$f6 = BatchTraceabilityReadModel::reconcileLot($lotOf(1006, 14.0), $f6Movements, $receiptOf(10.0), [], false, $dispatchContext);
$assert(
    $f6['status'] === BatchTraceabilityReadModel::STATUS_INVESTIGATE
        && $hasConflict($f6, 'no provable voided original')
        && $f6['totals']['positive_adjustments'] === 0.0
        && $f6['totals']['unmatched_reversal_quantity'] === 4.0,
    'fixture6_unmatched_compensation_flagged',
    json_encode($f6)
);

$f7Movements = [
    $receiptRow,
    ['movement_id' => 2, 'created_at' => '2026-03-02 09:00:00', 'movement_type' => 'sale', 'quantity_change' => -6.0, 'status' => 'active', 'reference' => 'DSP-88', 'idempotency_key' => 'dispatch-88-batch-1-sale'],
    ['movement_id' => 3, 'created_at' => '2026-03-04 09:00:00', 'movement_type' => 'adjustment', 'quantity_change' => 2.0, 'status' => 'active', 'reference' => 'DSP-88', 'idempotency_key' => 'dispatch-88-batch-1-revert'],
];
$f7 = BatchTraceabilityReadModel::reconcileLot($lotOf(1007, 6.0), $f7Movements, $receiptOf(10.0), [], false, $dispatchContext);
$assert(
    $f7['calculated_expected'] === 6.0
        && $f7['totals']['gross_dispatched'] === 6.0
        && $f7['totals']['reversed_dispatch'] === 2.0
        && $f7['totals']['dispatched'] === 4.0
        && $f7['status'] === BatchTraceabilityReadModel::STATUS_INVESTIGATE
        && $hasConflict($f7, 'Partial dispatch reversal'),
    'fixture7_partial_reversal_flagged_unsupported',
    json_encode($f7)
);

$f8Movements = [
    $receiptRow,
    ['movement_id' => 2, 'created_at' => '2026-03-02 09:00:00', 'movement_type' => 'sale', 'quantity_change' => -4.0, 'status' => 'active', 'reference' => 'DSP-77'],
    ['movement_id' => 3, 'created_at' => '2026-03-04 09:00:00', 'movement_type' => 'adjustment', 'quantity_change' => 4.0, 'status' => 'active', 'reference' => 'DSP-77'],
];
$f8 = BatchTraceabilityReadModel::reconcileLot($lotOf(1008, 10.0), $f8Movements, $receiptOf(10.0), [], false, $dispatchContext);
$assert(
    $f8['totals']['dispatched'] === 4.0
        && $f8['totals']['reversed_dispatch'] === 0.0
        && in_array(BatchTraceabilityReadModel::DISPATCH_REVERSAL_UNPROVEN, $f8['gaps'], true),
    'fixture8_unproven_reversal_never_netted_silently',
    json_encode($f8)
);

// ---------------------------------------------------------------------------
// Strict compensation pairing fixtures (executed calculation, not text search).
// ---------------------------------------------------------------------------
$mv = static function (int $id, string $when, string $type, float $qty, array $extra = []): array {
    return array_merge([
        'movement_id' => $id,
        'created_at' => $when,
        'movement_type' => $type,
        'quantity_change' => $qty,
        'status' => 'active',
        'reference' => null,
    ], $extra);
};
$openReceipt = $mv(1, '2026-04-01 09:00:00', 'receipt', 10.0, ['reference' => 'GRN-1']);
$modernLot = static fn(int $id, float $available): array => [
    'lot_id' => $id,
    'quantity_available' => $available,
    'quantity_received' => 10.0,
    'goods_receiving_id' => 900,
    'goods_receiving_item_id' => 901,
    'linked_purchase_invoice' => null,
];
$legacyLot = static fn(int $id, float $available, float $received = 0.0): array => [
    'lot_id' => $id,
    'quantity_available' => $available,
    'quantity_received' => $received,
    'goods_receiving_id' => null,
    'goods_receiving_item_id' => null,
    'linked_purchase_invoice' => null,
];
$recon = static fn(array $lot, array $movements, ?array $receipt = null, bool $dest = false): array
    => BatchTraceabilityReadModel::reconcileLot($lot, $movements, $receipt, [], $dest, $dispatchContext);

// C1 — valid back-linked compensation.
$c1 = $recon($modernLot(2001, 10.0), [
    $openReceipt,
    $mv(2, '2026-04-02 09:00:00', 'sale', -4.0, ['status' => 'void', 'reference' => 'DSP-77', 'voided_by_movement_id' => 3]),
    $mv(3, '2026-04-03 09:00:00', 'adjustment', 4.0, ['reference' => 'VOID-MOV-2']),
]);
$assert(
    $c1['conflicts'] === [] && $c1['calculated_expected'] === 10.0 && $c1['totals']['dispatched'] === 0.0,
    'pair1_backlinked_compensation_valid',
    json_encode($c1)
);

// C2 — no back-link, exactly one exact fallback candidate.
$c2 = $recon($modernLot(2002, 10.0), [
    $openReceipt,
    $mv(2, '2026-04-02 09:00:00', 'sale', -4.0, ['status' => 'void', 'reference' => 'DSP-77']),
    $mv(3, '2026-04-03 09:00:00', 'adjustment', 4.0, ['reference' => 'VOID-MOV-2']),
]);
$assert($c2['conflicts'] === [] && $c2['calculated_expected'] === 10.0, 'pair2_single_fallback_candidate_valid', json_encode($c2));

// C3 — two VOID-MOV candidates for one original.
$c3 = $recon($modernLot(2003, 14.0), [
    $openReceipt,
    $mv(2, '2026-04-02 09:00:00', 'sale', -4.0, ['status' => 'void', 'reference' => 'DSP-77']),
    $mv(3, '2026-04-03 09:00:00', 'adjustment', 4.0, ['reference' => 'VOID-MOV-2']),
    $mv(4, '2026-04-04 09:00:00', 'adjustment', 4.0, ['reference' => 'VOID-MOV-2']),
]);
$assert(
    $c3['status'] === BatchTraceabilityReadModel::STATUS_INVESTIGATE
        && $hasConflict($c3, BatchTraceabilityReadModel::DUPLICATE_COMPENSATION),
    'pair3_duplicate_compensation_conflict',
    json_encode($c3)
);

// C4 — two originals claiming one compensation.
$c4 = $recon($modernLot(2004, 12.0), [
    $openReceipt,
    $mv(2, '2026-04-02 09:00:00', 'sale', -4.0, ['status' => 'void', 'reference' => 'DSP-77', 'voided_by_movement_id' => 4]),
    $mv(3, '2026-04-02 10:00:00', 'sale', -4.0, ['status' => 'void', 'reference' => 'DSP-78', 'voided_by_movement_id' => 4]),
    $mv(4, '2026-04-03 09:00:00', 'adjustment', 4.0, ['reference' => 'VOID-MOV-2']),
]);
$assert(
    $c4['status'] === BatchTraceabilityReadModel::STATUS_INVESTIGATE
        && $hasConflict($c4, BatchTraceabilityReadModel::REUSED_COMPENSATION),
    'pair4_reused_compensation_conflict',
    json_encode($c4)
);

// C5 — wrong sign.
$c5 = $recon($modernLot(2005, 2.0), [
    $openReceipt,
    $mv(2, '2026-04-02 09:00:00', 'sale', -4.0, ['status' => 'void', 'reference' => 'DSP-77', 'voided_by_movement_id' => 3]),
    $mv(3, '2026-04-03 09:00:00', 'adjustment', -4.0, ['reference' => 'VOID-MOV-2']),
]);
$assert(
    $c5['status'] === BatchTraceabilityReadModel::STATUS_INVESTIGATE && $hasConflict($c5, 'does not exactly cancel'),
    'pair5_wrong_sign_mismatch',
    json_encode($c5)
);

// C6 — wrong quantity.
$c6 = $recon($modernLot(2006, 9.0), [
    $openReceipt,
    $mv(2, '2026-04-02 09:00:00', 'sale', -4.0, ['status' => 'void', 'reference' => 'DSP-77', 'voided_by_movement_id' => 3]),
    $mv(3, '2026-04-03 09:00:00', 'adjustment', 3.0, ['reference' => 'VOID-MOV-2']),
]);
$assert(
    $c6['status'] === BatchTraceabilityReadModel::STATUS_INVESTIGATE && $hasConflict($c6, 'does not exactly cancel'),
    'pair6_wrong_quantity_mismatch',
    json_encode($c6)
);

// C7 — compensation recorded before the original.
$c7 = $recon($modernLot(2007, 10.0), [
    $openReceipt,
    $mv(2, '2026-04-01 10:00:00', 'adjustment', 4.0, ['reference' => 'VOID-MOV-3']),
    $mv(3, '2026-04-02 09:00:00', 'sale', -4.0, ['status' => 'void', 'reference' => 'DSP-77', 'voided_by_movement_id' => 2]),
]);
$assert(
    $c7['status'] === BatchTraceabilityReadModel::STATUS_INVESTIGATE && $hasConflict($c7, 'recorded before voided movement'),
    'pair7_compensation_before_original_invalid',
    json_encode($c7)
);

// C8 — extra unmatched VOID-MOV row alongside a valid pair.
$c8 = $recon($modernLot(2008, 14.0), [
    $openReceipt,
    $mv(2, '2026-04-02 09:00:00', 'sale', -4.0, ['status' => 'void', 'reference' => 'DSP-77', 'voided_by_movement_id' => 3]),
    $mv(3, '2026-04-03 09:00:00', 'adjustment', 4.0, ['reference' => 'VOID-MOV-2']),
    $mv(4, '2026-04-04 09:00:00', 'adjustment', 4.0, ['reference' => 'VOID-MOV-99']),
]);
$assert(
    $c8['status'] === BatchTraceabilityReadModel::STATUS_INVESTIGATE
        && $hasConflict($c8, 'no provable voided original'),
    'pair8_extra_unmatched_compensation',
    json_encode($c8)
);

// Duplicate ledger events must never collapse into one movement.
$dupKey = $recon($modernLot(2009, 2.0), [
    $openReceipt,
    $mv(2, '2026-04-02 09:00:00', 'sale', -4.0, ['reference' => 'DSP-77', 'idempotency_key' => 'dispatch-77-batch-1-sale']),
    $mv(3, '2026-04-02 09:05:00', 'sale', -4.0, ['reference' => 'DSP-77', 'idempotency_key' => 'dispatch-77-batch-1-sale']),
]);
$assert(
    $dupKey['status'] === BatchTraceabilityReadModel::STATUS_INVESTIGATE
        && $hasConflict($dupKey, 'Duplicate ledger event')
        && $dupKey['totals']['gross_dispatched'] === 8.0,
    'duplicate_idempotency_key_conflict',
    json_encode($dupKey)
);

// ---------------------------------------------------------------------------
// Legacy baseline fixtures.
// ---------------------------------------------------------------------------

// L9 — legacy lot, zero movements, recorded stock backed by quantity_received.
$l9 = $recon($legacyLot(3001, 5.0, 5.0), []);
$assert(
    $l9['ledger_coverage'] === BatchTraceabilityReadModel::COVERAGE_LEGACY
        && $l9['status'] === BatchTraceabilityReadModel::STATUS_PARTIAL
        && $l9['difference'] === 0.0
        && $l9['authoritative_opening'] === 5.0
        && $l9['conflicts'] === [],
    'legacy9_zero_movement_lot_partial',
    json_encode($l9)
);

// L10 — legacy lot with movements and an authoritative opening quantity.
$l10 = $recon($legacyLot(3002, 8.0, 10.0), [
    $mv(1, '2026-04-02 09:00:00', 'sale', -2.0, ['reference' => 'DSP-77']),
]);
$assert(
    $l10['ledger_coverage'] === BatchTraceabilityReadModel::COVERAGE_LEGACY
        && $l10['authoritative_opening'] === 10.0
        && $l10['calculated_expected'] === 8.0
        && $l10['difference'] === 0.0
        && $l10['status'] === BatchTraceabilityReadModel::STATUS_PARTIAL
        && $l10['first_negative_movement_id'] === null,
    'legacy10_authoritative_opening_used',
    json_encode($l10)
);

// L11 — legacy lot needing a snapshot-derived baseline.
$l11 = $recon($legacyLot(3003, 8.0, 0.0), [
    $mv(1, '2026-04-02 09:00:00', 'sale', -2.0, ['reference' => 'DSP-77']),
]);
$assert(
    $l11['derived_opening_baseline'] === 10.0
        && $l11['difference'] === 0.0
        && $l11['status'] === BatchTraceabilityReadModel::STATUS_PARTIAL
        && $l11['status'] !== BatchTraceabilityReadModel::STATUS_RECONCILED
        && in_array(BatchTraceabilityReadModel::DERIVED_BASELINE_LABEL, $l11['gaps'], true),
    'legacy11_snapshot_derived_baseline',
    json_encode($l11)
);

// L12 — snapshot-derived baseline would be negative.
$l12 = $recon($legacyLot(3004, 1.0, 0.0), [
    $mv(1, '2026-04-02 09:00:00', 'adjustment', 5.0, ['reference' => 'ADJ-1']),
]);
$assert(
    $l12['ledger_coverage'] === BatchTraceabilityReadModel::COVERAGE_CONFLICT
        && $l12['status'] === BatchTraceabilityReadModel::STATUS_INVESTIGATE,
    'legacy12_negative_derived_baseline_investigation',
    json_encode($l12)
);

// L13 — modern lot with no movement coverage at all.
$l13 = $recon($modernLot(3005, 10.0), []);
$assert(
    $l13['ledger_coverage'] === BatchTraceabilityReadModel::COVERAGE_MODERN_GAP
        && $l13['status'] === BatchTraceabilityReadModel::STATUS_INVESTIGATE
        && $hasConflict($l13, 'no opening receipt movement'),
    'legacy13_modern_lot_missing_coverage',
    json_encode($l13)
);

// L14 — modern lot whose snapshot drifted from its complete ledger.
$l14 = $recon($modernLot(3006, 9.0), [$openReceipt]);
$assert(
    $l14['ledger_coverage'] === BatchTraceabilityReadModel::COVERAGE_COMPLETE
        && $l14['status'] === BatchTraceabilityReadModel::STATUS_INVESTIGATE
        && $l14['difference'] === -1.0,
    'legacy14_modern_movement_mismatch',
    json_encode($l14)
);

// L15 — legacy baseline plus duplicate compensation: conflict wins.
$l15 = $recon($legacyLot(3007, 10.0, 10.0), [
    $mv(1, '2026-04-02 09:00:00', 'sale', -4.0, ['status' => 'void', 'reference' => 'DSP-77']),
    $mv(2, '2026-04-03 09:00:00', 'adjustment', 4.0, ['reference' => 'VOID-MOV-1']),
    $mv(3, '2026-04-04 09:00:00', 'adjustment', 4.0, ['reference' => 'VOID-MOV-1']),
]);
$assert(
    $l15['status'] === BatchTraceabilityReadModel::STATUS_INVESTIGATE
        && $hasConflict($l15, BatchTraceabilityReadModel::DUPLICATE_COMPENSATION),
    'legacy15_conflict_takes_priority_over_baseline',
    json_encode($l15)
);

// Legacy treatment must never be reachable for a lot whose opening movement exists.
$completeCoverage = BatchTraceabilityReadModel::classifyLedgerCoverage(
    $legacyLot(3008, 10.0, 10.0),
    [$openReceipt]
);
$assert(
    $completeCoverage['coverage'] === BatchTraceabilityReadModel::COVERAGE_COMPLETE
        && $completeCoverage['opening_baseline'] === 0.0,
    'coverage_opening_movement_blocks_baseline',
    json_encode($completeCoverage)
);

// ---------------------------------------------------------------------------
// Dispatch history fixtures. Physical distribution must survive header status,
// and every quantity comes from the executed ledger analysis.
// ---------------------------------------------------------------------------
$dspContext = ['by_id' => [77 => 'DSP-77', 88 => 'DSP-88'], 'transfer_numbers' => ['TRF-100']];
$dspReceipt = $mv(1, '2026-05-01 09:00:00', 'receipt', 12.0, ['reference' => 'GRN-77']);
$dspLedger = static function (array $movements) use ($dspContext): array {
    return BatchTraceabilityReadModel::analyseLotMovements($movements, $dspContext)['dispatch_ledger'];
};
$history = static fn(string $header, array $ledger, int $dispatchId): array
    => BatchTraceabilityReadModel::classifyDispatchHistory($header, $ledger[$dispatchId] ?? null);

$d1 = $history('dispatched', $dspLedger([
    $dspReceipt,
    $mv(2, '2026-05-02 09:00:00', 'sale', -4.0, ['reference' => 'DSP-77', 'idempotency_key' => 'dispatch-77-batch-1-sale']),
]), 77);
$assert(
    $d1['physical_state'] === BatchTraceabilityReadModel::DISPATCH_ACTIVE
        && $d1['gross_dispatched'] === 4.0 && $d1['reversed_quantity'] === 0.0
        && $d1['net_dispatched'] === 4.0 && $d1['counts_as_physical'] === true,
    'dispatch1_active_visible',
    json_encode($d1)
);

$reversedMovements = [
    $dspReceipt,
    $mv(2, '2026-05-02 09:00:00', 'sale', -4.0, ['reference' => 'DSP-77', 'idempotency_key' => 'dispatch-77-batch-1-sale']),
    $mv(3, '2026-05-03 09:00:00', 'adjustment', 4.0, ['reference' => 'DSP-77', 'idempotency_key' => 'dispatch-77-batch-1-revert']),
];
$d2 = $history('dispatched', $dspLedger($reversedMovements), 77);
$assert(
    $d2['physical_state'] === BatchTraceabilityReadModel::DISPATCH_REVERSED
        && $d2['gross_dispatched'] === 4.0 && $d2['reversed_quantity'] === 4.0
        && $d2['net_dispatched'] === 0.0 && $d2['counts_as_physical'] === true
        && str_contains((string)$d2['note'], 'retained as physical distribution evidence'),
    'dispatch2_full_reversal_remains_visible',
    json_encode($d2)
);

$d3 = $history('cancelled', $dspLedger($reversedMovements), 77);
$assert(
    $d3['physical_state'] === BatchTraceabilityReadModel::DISPATCH_REVERSED
        && $d3['gross_dispatched'] === 4.0 && $d3['net_dispatched'] === 0.0
        && $d3['counts_as_physical'] === true,
    'dispatch3_cancelled_header_after_reversal_visible',
    json_encode($d3)
);

$d4 = $history('void', $dspLedger([
    $dspReceipt,
    $mv(2, '2026-05-02 09:00:00', 'sale', -4.0, ['status' => 'void', 'reference' => 'DSP-77', 'idempotency_key' => 'dispatch-77-batch-1-sale', 'voided_by_movement_id' => 3]),
    $mv(3, '2026-05-03 09:00:00', 'adjustment', 4.0, ['reference' => 'VOID-MOV-2']),
]), 77);
$assert(
    $d4['physical_state'] === BatchTraceabilityReadModel::DISPATCH_REVERSED
        && $d4['gross_dispatched'] === 4.0 && $d4['reversed_quantity'] === 4.0
        && $d4['net_dispatched'] === 0.0,
    'dispatch4_voided_header_history_visible',
    json_encode($d4)
);

$d5 = $history('cancelled', $dspLedger([$dspReceipt]), 77);
$assert(
    $d5['physical_state'] === BatchTraceabilityReadModel::DISPATCH_CANCELLED_BEFORE
        && $d5['gross_dispatched'] === 0.0 && $d5['net_dispatched'] === 0.0
        && $d5['counts_as_physical'] === false,
    'dispatch5_cancelled_before_physical_dispatch',
    json_encode($d5)
);

$d6Movements = [
    $dspReceipt,
    $mv(2, '2026-05-02 09:00:00', 'sale', -6.0, ['reference' => 'DSP-88', 'idempotency_key' => 'dispatch-88-batch-1-sale']),
    $mv(3, '2026-05-03 09:00:00', 'adjustment', 2.0, ['reference' => 'DSP-88', 'idempotency_key' => 'dispatch-88-batch-1-revert']),
];
$d6 = $history('dispatched', $dspLedger($d6Movements), 88);
$d6Recon = BatchTraceabilityReadModel::reconcileLot($lotOf(4006, 8.0), $d6Movements, $receiptOf(12.0), [], false, $dspContext);
$assert(
    $d6['physical_state'] === BatchTraceabilityReadModel::DISPATCH_PARTIALLY_REVERSED
        && $d6['gross_dispatched'] === 6.0 && $d6['reversed_quantity'] === 2.0 && $d6['net_dispatched'] === 4.0
        && $d6Recon['status'] === BatchTraceabilityReadModel::STATUS_INVESTIGATE
        && $hasConflict($d6Recon, 'Partial dispatch reversal'),
    'dispatch6_partial_reversal_visible_and_flagged',
    json_encode([$d6, $d6Recon['conflicts']])
);

$d7Movements = [
    $dspReceipt,
    $mv(2, '2026-05-02 09:00:00', 'sale', -4.0, ['reference' => 'DSP-77']),
    $mv(3, '2026-05-03 09:00:00', 'adjustment', 4.0, ['reference' => 'DSP-77']),
];
$d7 = $history('cancelled', $dspLedger($d7Movements), 77);
$d7Recon = BatchTraceabilityReadModel::reconcileLot($lotOf(4007, 12.0), $d7Movements, $receiptOf(12.0), [], false, $dspContext);
$assert(
    $d7['net_dispatched'] === 4.0 && $d7['unproven_reversal'] === true
        && in_array(BatchTraceabilityReadModel::DISPATCH_REVERSAL_UNPROVEN, $d7Recon['gaps'], true)
        && $d7Recon['status'] === BatchTraceabilityReadModel::STATUS_INVESTIGATE
        && $hasConflict($d7Recon, BatchTraceabilityReadModel::DISPATCH_REVERSAL_UNPROVEN),
    'dispatch7_unproven_reversal_keeps_gross_effective',
    json_encode([$d7, $d7Recon['status'], $d7Recon['conflicts']])
);

// 8 — ledger net dispatched with no matching downstream rows must be surfaced.
$mismatchRecon = BatchTraceabilityReadModel::reconcileLot(
    $lotOf(4008, 8.0),
    [
        $dspReceipt,
        $mv(2, '2026-05-02 09:00:00', 'sale', -4.0, ['reference' => 'DSP-77', 'idempotency_key' => 'dispatch-77-batch-1-sale']),
    ],
    $receiptOf(12.0),
    [],
    false,
    $dspContext
);
$aggregate = new ReflectionMethod(BatchTraceabilityReadModel::class, 'aggregateSummary');
$aggregate->setAccessible(true);
$summaryFor = static function (array $downstreamTotals) use ($aggregate, $mismatchRecon): array {
    return $aggregate->invoke(
        null,
        [['lot_id' => 4008, 'quantity_available' => 8.0, 'expiry_date' => '2027-01-31', 'status' => 'available']],
        [],
        [],
        [],
        [4008 => $mismatchRecon],
        $downstreamTotals
    );
};
$mismatchSummary = $summaryFor([
    'gross_dispatched' => 0.0,
    'reversed_quantity' => 0.0,
    'net_dispatched' => 0.0,
    'active_item_quantity' => 0.0,
    'void_item_quantity' => 0.0,
]);
$matchedSummary = $summaryFor([
    'gross_dispatched' => 4.0,
    'reversed_quantity' => 0.0,
    'net_dispatched' => 4.0,
    'active_item_quantity' => 4.0,
    'void_item_quantity' => 0.0,
]);
$assert(
    $mismatchSummary['downstream_ledger_mismatch'] === true
        && in_array(BatchTraceabilityReadModel::DOWNSTREAM_LEDGER_MISMATCH, $mismatchSummary['downstream_mismatches'], true)
        && in_array(BatchTraceabilityReadModel::DOWNSTREAM_GROSS_MISMATCH, $mismatchSummary['downstream_mismatches'], true)
        && $mismatchSummary['reconciliation_status'] === BatchTraceabilityReadModel::STATUS_INVESTIGATE
        && $matchedSummary['downstream_ledger_mismatch'] === false
        && $matchedSummary['net_dispatched'] === 4.0,
    'dispatch8_downstream_ledger_mismatch_reported',
    json_encode([$mismatchSummary['downstream_mismatches'], $matchedSummary['downstream_mismatches']])
);

$d9Ledger = $dspLedger([
    $dspReceipt,
    $mv(2, '2026-05-02 09:00:00', 'sale', -4.0, ['reference' => 'DSP-77', 'idempotency_key' => 'dispatch-77-batch-1-sale']),
    $mv(3, '2026-05-04 09:00:00', 'sale', -2.0, ['reference' => 'DSP-88', 'idempotency_key' => 'dispatch-88-batch-1-sale']),
]);
$assert(
    count($d9Ledger) === 2
        && $d9Ledger[77]['net_dispatched'] === 4.0
        && $d9Ledger[88]['net_dispatched'] === 2.0,
    'dispatch9_multiple_customers_kept_separate',
    json_encode($d9Ledger)
);

$d10Ledger = $dspLedger([
    $dspReceipt,
    $mv(2, '2026-05-02 09:00:00', 'sale', -3.0, ['reference' => 'DSP-77', 'idempotency_key' => 'dispatch-77-batch-1-sale']),
    $mv(3, '2026-05-06 09:00:00', 'sale', -3.0, ['reference' => 'DSP-88', 'idempotency_key' => 'dispatch-88-batch-1-sale']),
    $mv(4, '2026-05-07 09:00:00', 'adjustment', 3.0, ['reference' => 'DSP-88', 'idempotency_key' => 'dispatch-88-batch-1-revert']),
]);
$assert(
    $d10Ledger[77]['net_dispatched'] === 3.0
        && $d10Ledger[88]['gross_dispatched'] === 3.0
        && $d10Ledger[88]['net_dispatched'] === 0.0,
    'dispatch10_same_customer_two_dispatches_traceable',
    json_encode($d10Ledger)
);

// 11 — transfer legs must be provable against an authorised stock-transfer record.
$transferMovements = [
    $dspReceipt,
    $mv(2, '2026-05-05 09:00:00', 'transfer', -5.0, ['reference' => 'TRF-999']),
];
$unpairedTransfer = BatchTraceabilityReadModel::reconcileLot($lotOf(4011, 7.0), $transferMovements, $receiptOf(12.0), [], false, $dspContext);
$pairedTransfer = BatchTraceabilityReadModel::reconcileLot(
    $lotOf(4012, 7.0),
    [$dspReceipt, $mv(2, '2026-05-05 09:00:00', 'transfer', -5.0, ['reference' => 'TRF-100'])],
    $receiptOf(12.0),
    [],
    false,
    $dspContext
);
$assert(
    in_array(BatchTraceabilityReadModel::TRANSFER_COUNTER_MOVEMENT_UNVERIFIED, $unpairedTransfer['gaps'], true)
        && $unpairedTransfer['status'] !== BatchTraceabilityReadModel::STATUS_RECONCILED
        && !in_array(BatchTraceabilityReadModel::TRANSFER_COUNTER_MOVEMENT_UNVERIFIED, $pairedTransfer['gaps'], true),
    'transfer11_counter_movement_not_verified',
    json_encode([$unpairedTransfer['gaps'], $pairedTransfer['gaps']])
);

// ---------------------------------------------------------------------------
// One quantity model: historical gross, proven reversed, net effective.
// Every fixture below runs the real read-model calculation.
// ---------------------------------------------------------------------------
$itemRow = static function (int $itemId, int $lotId, int $dispatchId, float $qty, array $extra = []): array {
    return array_merge([
        'dispatch_item_id' => $itemId,
        'batch_id' => $lotId,
        'dispatch_id' => $dispatchId,
        'quantity_dispatched' => $qty,
        'dispatch_item_status' => 'active',
        'dispatch_status' => 'dispatched',
    ], $extra);
};

// G1 — voided sale: reconciliation and downstream must agree on 4 / 4 / 0.
$g1Movements = [
    $dspReceipt,
    $mv(2, '2026-06-02 09:00:00', 'sale', -4.0, ['status' => 'void', 'reference' => 'DSP-77', 'idempotency_key' => 'dispatch-77-batch-1-sale', 'voided_by_movement_id' => 3]),
    $mv(3, '2026-06-03 09:00:00', 'adjustment', 4.0, ['reference' => 'VOID-MOV-2']),
];
$g1Recon = BatchTraceabilityReadModel::reconcileLot($lotOf(5001, 12.0), $g1Movements, $receiptOf(12.0), [], false, $dspContext);
$g1Ledger = BatchTraceabilityReadModel::analyseLotMovements($g1Movements, $dspContext)['dispatch_ledger'];
$g1Rows = BatchTraceabilityReadModel::annotateDispatchHistory(
    [$itemRow(1, 5001, 77, 4.0, ['dispatch_status' => 'void'])],
    [5001 => $g1Ledger]
);
$g1Down = BatchTraceabilityReadModel::downstreamGroupTotals($g1Rows);
$assert(
    $g1Recon['totals']['gross_dispatched'] === 4.0
        && $g1Recon['totals']['reversed_dispatch'] === 4.0
        && $g1Recon['totals']['dispatched'] === 0.0
        && $g1Recon['totals']['voided_dispatch_quantity'] === 4.0
        && $g1Down['gross_dispatched'] === 4.0
        && $g1Down['reversed_quantity'] === 4.0
        && $g1Down['net_dispatched'] === 0.0
        && $g1Recon['conflicts'] === []
        && str_contains((string)$g1Rows[0]['note'], 'fully compensated in the stock ledger'),
    'g1_voided_sale_gross_consistent_across_panels',
    json_encode([$g1Recon['totals'], $g1Down, $g1Rows[0]['note']])
);

// G2 — one dispatch, one lot, two item lines, a single sale movement of 4.
$g2Ledger = $dspLedger([
    $dspReceipt,
    $mv(2, '2026-06-02 09:00:00', 'sale', -4.0, ['reference' => 'DSP-77', 'idempotency_key' => 'dispatch-77-batch-1-sale']),
]);
$g2Rows = BatchTraceabilityReadModel::annotateDispatchHistory(
    [$itemRow(11, 5002, 77, 2.0), $itemRow(12, 5002, 77, 2.0)],
    [5002 => $g2Ledger]
);
$g2Down = BatchTraceabilityReadModel::downstreamGroupTotals($g2Rows);
$g2Leaders = array_values(array_filter(array_column($g2Rows, 'is_group_leader')));
// Reversed input order must not move the deterministic leader.
$g2Reordered = BatchTraceabilityReadModel::annotateDispatchHistory(
    [$itemRow(12, 5002, 77, 2.0), $itemRow(11, 5002, 77, 2.0)],
    [5002 => $g2Ledger]
);
$g2LeaderId = 0;
foreach ($g2Reordered as $row) {
    if ($row['is_group_leader']) {
        $g2LeaderId = (int)$row['dispatch_item_id'];
    }
}
$assert(
    count($g2Rows) === 2
        && count($g2Leaders) === 1
        && $g2LeaderId === 11
        && $g2Down['gross_dispatched'] === 4.0
        && $g2Down['net_dispatched'] === 4.0
        && $g2Down['active_item_quantity'] === 4.0,
    'g2_multiple_item_lines_count_ledger_once',
    json_encode([$g2Down, $g2LeaderId])
);

// G3 — one dispatch spanning two batches; a reversal on batch A must not touch batch B.
$g3LotA = $dspLedger([
    $mv(1, '2026-06-01 09:00:00', 'receipt', 10.0, ['reference' => 'GRN-A']),
    $mv(2, '2026-06-02 09:00:00', 'sale', -4.0, ['reference' => 'DSP-77', 'idempotency_key' => 'dispatch-77-batch-501-sale']),
    $mv(3, '2026-06-03 09:00:00', 'adjustment', 4.0, ['reference' => 'DSP-77', 'idempotency_key' => 'dispatch-77-batch-501-revert']),
]);
$g3LotB = $dspLedger([
    $mv(1, '2026-06-01 09:00:00', 'receipt', 10.0, ['reference' => 'GRN-B']),
    $mv(2, '2026-06-02 09:00:00', 'sale', -6.0, ['reference' => 'DSP-77', 'idempotency_key' => 'dispatch-77-batch-502-sale']),
]);
$g3Rows = BatchTraceabilityReadModel::annotateDispatchHistory(
    [$itemRow(21, 501, 77, 4.0), $itemRow(22, 502, 77, 6.0)],
    [501 => $g3LotA, 502 => $g3LotB]
);
$g3Down = BatchTraceabilityReadModel::downstreamGroupTotals($g3Rows);
$assert(
    $g3Rows[0]['gross_dispatched'] === 4.0 && $g3Rows[0]['reversed_quantity'] === 4.0 && $g3Rows[0]['net_dispatched'] === 0.0
        && $g3Rows[1]['gross_dispatched'] === 6.0 && $g3Rows[1]['reversed_quantity'] === 0.0 && $g3Rows[1]['net_dispatched'] === 6.0
        && $g3Down['gross_dispatched'] === 10.0
        && $g3Down['reversed_quantity'] === 4.0
        && $g3Down['net_dispatched'] === 6.0,
    'g3_multi_batch_dispatch_isolated',
    json_encode([$g3Rows[0]['net_dispatched'], $g3Rows[1]['net_dispatched'], $g3Down])
);

// G4 — voided dispatch item with no sale movement is workflow evidence only.
$g4Rows = BatchTraceabilityReadModel::annotateDispatchHistory(
    [$itemRow(31, 5004, 77, 4.0, ['dispatch_item_status' => 'void'])],
    [5004 => []]
);
$g4Down = BatchTraceabilityReadModel::downstreamGroupTotals($g4Rows);
$assert(
    $g4Rows[0]['physical_state'] === BatchTraceabilityReadModel::DISPATCH_VOIDED_ITEM_UNPROVEN
        && $g4Rows[0]['counts_as_physical'] === false
        && $g4Rows[0]['gross_dispatched'] === 0.0
        && $g4Rows[0]['reversed_quantity'] === 0.0
        && $g4Rows[0]['net_dispatched'] === 0.0
        && $g4Down['active_item_quantity'] === 0.0
        && $g4Down['void_item_quantity'] === 0.0
        && str_contains((string)$g4Rows[0]['note'], 'physical dispatch is not proven'),
    'g4_voided_item_without_sale_not_physical',
    json_encode([$g4Rows[0]['physical_state'], $g4Down])
);

// G5 — two authorised dispatches share one dispatch number: no attribution at all.
$ambiguousContext = ['by_id' => [77 => 'DSP-DUP', 88 => 'DSP-DUP'], 'transfer_numbers' => []];
$g5Movements = [
    $dspReceipt,
    $mv(2, '2026-06-02 09:00:00', 'sale', -4.0, ['reference' => 'DSP-DUP']),
];
$g5Analysis = BatchTraceabilityReadModel::analyseLotMovements($g5Movements, $ambiguousContext);
$g5Recon = BatchTraceabilityReadModel::reconcileLot($lotOf(5005, 8.0), $g5Movements, $receiptOf(12.0), [], false, $ambiguousContext);
$assert(
    $g5Analysis['dispatch_ledger'] === []
        && $g5Recon['status'] === BatchTraceabilityReadModel::STATUS_INVESTIGATE
        && $hasConflict($g5Recon, BatchTraceabilityReadModel::AMBIGUOUS_DISPATCH_REFERENCE)
        && $hasConflict($g5Recon, BatchTraceabilityReadModel::AMBIGUOUS_DISPATCH_DETAIL),
    'g5_ambiguous_dispatch_reference_not_attributed',
    json_encode([$g5Analysis['dispatch_ledger'], $g5Recon['conflicts']])
);

// G6 — a unique exact dispatch number may still prove attribution, exactly once.
$g6Analysis = BatchTraceabilityReadModel::analyseLotMovements([
    $dspReceipt,
    $mv(2, '2026-06-02 09:00:00', 'sale', -4.0, ['reference' => 'DSP-77']),
], $dspContext);
$assert(
    count($g6Analysis['dispatch_ledger']) === 1
        && $g6Analysis['dispatch_ledger'][77]['gross_dispatched'] === 4.0
        && $g6Analysis['dispatch_ledger'][77]['net_dispatched'] === 4.0
        && $g6Analysis['ambiguous_dispatch_references'] === [],
    'g6_unique_dispatch_reference_attributed_once',
    json_encode($g6Analysis['dispatch_ledger'])
);

// G7 — nets agree at zero while gross and reversed disagree: must still investigate.
$g7Recon = BatchTraceabilityReadModel::reconcileLot(
    $lotOf(5007, 12.0),
    $g1Movements,
    $receiptOf(12.0),
    [],
    false,
    $dspContext
);
$g7Summary = $aggregate->invoke(
    null,
    [['lot_id' => 5007, 'quantity_available' => 12.0, 'expiry_date' => '2027-01-31', 'status' => 'available']],
    [],
    [],
    [],
    [5007 => $g7Recon],
    ['gross_dispatched' => 0.0, 'reversed_quantity' => 0.0, 'net_dispatched' => 0.0, 'active_item_quantity' => 0.0, 'void_item_quantity' => 0.0]
);
$assert(
    $g7Summary['net_dispatched'] === 0.0
        && $g7Summary['downstream_net_dispatched'] === 0.0
        && in_array(BatchTraceabilityReadModel::DOWNSTREAM_GROSS_MISMATCH, $g7Summary['downstream_mismatches'], true)
        && in_array(BatchTraceabilityReadModel::DOWNSTREAM_REVERSAL_MISMATCH, $g7Summary['downstream_mismatches'], true)
        && !in_array(BatchTraceabilityReadModel::DOWNSTREAM_LEDGER_MISMATCH, $g7Summary['downstream_mismatches'], true)
        && $g7Summary['reconciliation_status'] === BatchTraceabilityReadModel::STATUS_INVESTIGATE,
    'g7_gross_mismatch_detected_when_net_matches',
    json_encode($g7Summary['downstream_mismatches'])
);

// G8 — a repeated display row for the same item must not multiply any total.
$g8Rows = BatchTraceabilityReadModel::annotateDispatchHistory(
    [$itemRow(41, 5008, 77, 4.0), $itemRow(41, 5008, 77, 4.0)],
    [5008 => $dspLedger([
        $dspReceipt,
        $mv(2, '2026-06-02 09:00:00', 'sale', -4.0, ['reference' => 'DSP-77', 'idempotency_key' => 'dispatch-77-batch-1-sale']),
    ])]
);
$g8Down = BatchTraceabilityReadModel::downstreamGroupTotals($g8Rows);
$assert(
    $g8Down['gross_dispatched'] === 4.0
        && $g8Down['reversed_quantity'] === 0.0
        && $g8Down['net_dispatched'] === 4.0
        && $g8Down['active_item_quantity'] === 4.0,
    'g8_duplicate_display_rows_do_not_inflate_totals',
    json_encode($g8Down)
);

// G9 — one voided sale claimed by both a compensation and a dispatch revert.
$g9Movements = [
    $dspReceipt,
    $mv(2, '2026-06-02 09:00:00', 'sale', -4.0, ['status' => 'void', 'reference' => 'DSP-77', 'idempotency_key' => 'dispatch-77-batch-1-sale', 'voided_by_movement_id' => 3]),
    $mv(3, '2026-06-03 09:00:00', 'adjustment', 4.0, ['reference' => 'VOID-MOV-2']),
    $mv(4, '2026-06-04 09:00:00', 'adjustment', 4.0, ['reference' => 'DSP-77', 'idempotency_key' => 'dispatch-77-batch-1-revert']),
];
$g9Recon = BatchTraceabilityReadModel::reconcileLot($lotOf(5009, 16.0), $g9Movements, $receiptOf(12.0), [], false, $dspContext);
$assert(
    $g9Recon['status'] === BatchTraceabilityReadModel::STATUS_INVESTIGATE
        && $hasConflict($g9Recon, BatchTraceabilityReadModel::MULTIPLE_REVERSAL_METHODS),
    'g9_multiple_reversal_methods_conflict',
    json_encode($g9Recon['conflicts'])
);

// The downstream query must not drop dispatch history because of its header status.
$assert(
    !str_contains($src['service'], "d.status NOT IN ('cancelled','void')")
        && str_contains($src['service'], 'di.batch_id IN')
        && str_contains($src['view'], 'DISPATCH_CANCELLED_BEFORE')
        && str_contains($src['view'], 'downstream_mismatches')
        && str_contains($src['view'], 'Physical state'),
    'downstream_header_status_never_filters_history'
);

// Effective-balance rule is applied consistently: voided rows are never dropped from the sum.
$assert(
    str_contains($src['service'], 'analyseLotMovements')
        && !preg_match('/if\s*\(\(\$movement\[.status.\]\s*\?\?\s*.active.\)\s*===\s*.void.\)\s*\{\s*continue;/', $src['service'])
        && str_contains($src['view'], 'Net effective dispatched')
        && str_contains($src['view'], 'Historical gross dispatched')
        && str_contains($src['view'], 'Proven reversed'),
    'effective_balance_single_strategy'
);

// 15. Changed-file guard. Pre-existing docs/ux2 untracked files are explicitly ignored.
$allowed = [
    'app/Controllers/BatchTraceabilityController.php',
    'app/Services/BatchTraceabilityReadModel.php',
    'app/Views/batch_traceability/index.php',
    'scripts/tests/batch_traceability_read_model_test.php',
    'app/routes.php',
    'app/routeMap.php',
    'assets/css/pharma.css',
];
$changed = [];
$commands = [
    'git -C ' . escapeshellarg($root) . ' diff --name-only',
    'git -C ' . escapeshellarg($root) . ' ls-files --others --exclude-standard',
];
foreach ($commands as $command) {
    $output = [];
    $code = 0;
    exec($command, $output, $code);
    if ($code !== 0) {
        $fail('authorised_file_scope', 'git command failed');
        break;
    }
    foreach ($output as $file) {
        if ($file === 'docs/ux2' || str_starts_with($file, 'docs/ux2/')) {
            continue;
        }
        $changed[$file] = true;
    }
}
$unexpected = array_values(array_diff(array_keys($changed), $allowed));
$assert($unexpected === [], 'authorised_file_scope', implode(', ', $unexpected));

echo $failures === 0 ? "ALL PASS\n" : "FAILURES: {$failures}\n";
exit($failures === 0 ? 0 : 1);
