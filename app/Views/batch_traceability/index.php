<?php
use App\Services\BatchTraceabilityReadModel;

$filters = $filters ?? [];
$results = $results ?? [];
$trace = $trace ?? [];
$sites = $sites ?? [];
$errors = $errors ?? [];
$fmtQty = static fn($value): string => number_format((float)$value, 2);
$fmtDate = static function ($value, bool $withTime = false): string {
    if (!$value) {
        return '—';
    }
    try {
        return (new DateTime((string)$value))->format($withTime ? 'd/m/Y H:i' : 'd/m/Y');
    } catch (Throwable $e) {
        return '—';
    }
};
$confidenceClass = static function (string $confidence): string {
    return match ($confidence) {
        BatchTraceabilityReadModel::VERIFIED_FK => 'bg-primary',
        BatchTraceabilityReadModel::VERIFIED_TRANSACTION_REFERENCE => 'bg-info text-dark',
        BatchTraceabilityReadModel::TEXT_REFERENCE_ONLY => 'bg-warning text-dark',
        default => 'bg-secondary',
    };
};
$coverageLabels = [
    BatchTraceabilityReadModel::COVERAGE_COMPLETE => ['Complete ledger', 'bg-success'],
    BatchTraceabilityReadModel::COVERAGE_LEGACY => ['Legacy baseline incomplete', 'bg-warning text-dark'],
    BatchTraceabilityReadModel::COVERAGE_MODERN_GAP => ['Modern ledger gap', 'bg-danger'],
    BatchTraceabilityReadModel::COVERAGE_CONFLICT => ['Conflicting evidence', 'bg-danger'],
];
$coverageBadge = static function (?string $coverage) use ($coverageLabels): string {
    [$label, $class] = $coverageLabels[$coverage ?? ''] ?? ['Coverage unknown', 'bg-secondary'];
    return '<span class="badge ' . $class . '">' . e($label) . '</span>';
};
$reconClass = static function (string $status): string {
    return match ($status) {
        BatchTraceabilityReadModel::STATUS_INVESTIGATE => 'bg-danger',
        BatchTraceabilityReadModel::STATUS_PARTIAL => 'bg-warning text-dark',
        default => 'bg-info text-dark',
    };
};
$modeLabels = [
    'product' => 'Product',
    'sku' => 'SKU',
    'exact_batch' => 'Exact batch',
    'partial_batch' => 'Partial batch',
    'supplier' => 'Supplier',
    'customer' => 'Customer',
    'supplier_invoice' => 'Supplier invoice reference',
    'grn' => 'GRN reference',
    'sales_order' => 'Sales Order reference',
    'customer_invoice' => 'Customer invoice reference',
    'dispatch' => 'Dispatch / consignment reference',
    'site' => 'Site name / code',
];
?>
<?php flash('flash_success'); flash('flash_error'); ?>

<div class="traceability-ui-page">
<div class="page-header">
    <div>
        <h1><i class="bi bi-diagram-3 me-2"></i>Batch &amp; Product Traceability</h1>
        <p class="text-muted mb-0">Read-only trace across existing stock lots and stable transaction links. No stock or workflow actions are available here.</p>
    </div>
</div>

<div class="alert alert-warning py-2">
    <strong>Important:</strong> this Phase 1 read model is not an inspector-grade manufacturer-batch ledger.
    Relationships and reconciliation are limited to stable keys already present in the current database.
</div>

<?php foreach ($errors as $error): ?>
<div class="alert alert-danger py-2"><?= e($error) ?></div>
<?php endforeach; ?>

<section id="search" class="filter-bar mb-3">
    <form method="GET" action="<?= e(\App\Core\Url::base() . '/traceability') ?>" class="traceability-ui-search-grid">
        <div class="traceability-ui-search-field">
            <label class="form-label traceability-ui-search-label" for="trace-search-mode">Search mode</label>
            <div class="traceability-ui-search-control">
                <select id="trace-search-mode" name="mode" class="form-select">
                    <?php foreach ($modeLabels as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= ($filters['mode'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="traceability-ui-search-help"></div>
        </div>
        <div class="traceability-ui-search-field">
            <label class="form-label traceability-ui-search-label" for="trace-search-value">Search value</label>
            <div class="traceability-ui-search-control">
                <input id="trace-search-value" name="q" class="form-control" value="<?= e($filters['q'] ?? '') ?>" placeholder="Product, batch, invoice or reference">
            </div>
            <div class="traceability-ui-search-help">
                <span class="form-text">Partial batch requires at least 3 characters.</span>
            </div>
        </div>
        <div class="traceability-ui-search-field">
            <label class="form-label traceability-ui-search-label" for="trace-search-site">Site</label>
            <div class="traceability-ui-search-control">
                <select id="trace-search-site" name="site_id" class="form-select">
                    <option value="">All authorised sites</option>
                    <?php foreach ($sites as $site): ?>
                    <option value="<?= (int)$site['id'] ?>" <?= (int)($filters['site_id'] ?? 0) === (int)$site['id'] ? 'selected' : '' ?>>
                        <?= e(trim(($site['site_code'] ? $site['site_code'] . ' — ' : '') . $site['site_name'])) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="traceability-ui-search-help"></div>
        </div>
        <div class="traceability-ui-search-field">
            <label class="form-label traceability-ui-search-label" for="trace-search-date-from">From</label>
            <div class="traceability-ui-search-control">
                <input type="date" id="trace-search-date-from" name="date_from" class="form-control" value="<?= e($filters['date_from'] ?? '') ?>">
            </div>
            <div class="traceability-ui-search-help"></div>
        </div>
        <div class="traceability-ui-search-field">
            <label class="form-label traceability-ui-search-label" for="trace-search-date-to">To</label>
            <div class="traceability-ui-search-control">
                <input type="date" id="trace-search-date-to" name="date_to" class="form-control" value="<?= e($filters['date_to'] ?? '') ?>">
            </div>
            <div class="traceability-ui-search-help"></div>
        </div>
        <div class="traceability-ui-search-field traceability-ui-search-field--actions">
            <span class="form-label traceability-ui-search-label" aria-hidden="true"></span>
            <div class="traceability-ui-search-control traceability-ui-search-actions">
                <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i>Search</button>
            </div>
            <div class="traceability-ui-search-help" aria-hidden="true"></div>
        </div>
    </form>
</section>

<?php if ($results): ?>
<section id="results" class="table-card mb-3">
    <div class="card-header">
        <span>Search results <span class="badge bg-secondary"><?= count($results) ?></span></span>
        <span class="text-muted" style="font-size:.78rem">Select one result to load its complete authorised trace</span>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0" style="font-size:.82rem">
            <thead><tr><th>Product</th><th>SKU</th><th>Batch / Expiry</th><th>Lot / Site</th><th>Recorded stock</th><th>Match confidence</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($results as $row): ?>
                <?php
                $selectQuery = http_build_query(array_merge($filters, [
                    'product_id' => (int)$row['product_id'],
                    'batch_number' => (string)$row['batch_number'],
                ]));
                ?>
                <tr>
                    <td><strong><?= e($row['product_name']) ?></strong></td>
                    <td><code><?= e($row['sku'] ?: '—') ?></code></td>
                    <td><strong><?= e($row['batch_number']) ?></strong><br><span class="text-muted"><?= e($fmtDate($row['expiry_date'])) ?></span></td>
                    <td>#<?= (int)$row['lot_id'] ?><br><span class="text-muted"><?= e(trim(($row['site_code'] ? $row['site_code'] . ' — ' : '') . ($row['site_name'] ?: 'Site unavailable'))) ?></span></td>
                    <td><?= e($fmtQty($row['quantity_available'])) ?> / <?= e($fmtQty($row['quantity_received'])) ?> received</td>
                    <td><span class="badge <?= e($confidenceClass($row['match_confidence'])) ?>"><?= e($row['match_confidence']) ?></span></td>
                    <td><a class="btn btn-sm btn-outline-primary" href="<?= e(\App\Core\Url::base() . '/traceability?' . $selectQuery) ?>">Select</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php elseif (($filters['q'] ?? '') !== '' && !$errors): ?>
<div class="alert alert-info">No authorised stock-lot results matched the selected search.</div>
<?php endif; ?>

<?php if ($trace): ?>
<?php
$lots = $trace['lots'];
$first = $lots[0];
$summary = $trace['summary'];
$productParts = array_filter([
    $first['product_name'] ?? '',
    $first['strength'] ?? '',
    $first['form'] ?? '',
    $first['unit'] ?? '',
]);
$productDescription = implode(' · ', array_unique($productParts));

$supplierInvoicesByLot = [];
$supplierInvoicesByGrn = [];
foreach ($trace['supplier_invoices'] as $invoice) {
    if (!empty($invoice['stock_batch_id'])) {
        $supplierInvoicesByLot[(int)$invoice['stock_batch_id']][] = $invoice;
    }
    if (!empty($invoice['goods_receiving_id'])) {
        $supplierInvoicesByGrn[(int)$invoice['goods_receiving_id']][] = $invoice;
    }
}
$customerInvoicesBySo = [];
$customerInvoicesByLot = [];
foreach ($trace['customer_invoices'] as $invoice) {
    if (!empty($invoice['sales_order_id'])) {
        $customerInvoicesBySo[(int)$invoice['sales_order_id']][] = $invoice;
    }
    if (!empty($invoice['stock_batch_id'])) {
        $customerInvoicesByLot[(int)$invoice['stock_batch_id']][] = $invoice;
    }
}
$evidenceByRecord = [];
foreach ($trace['evidence'] as $item) {
    $evidenceByRecord[$item['record_type'] . ':' . (int)$item['record_id']][] = $item;
}
$receiptByLot = [];
foreach ($trace['receipts'] as $receipt) {
    $receiptByLot[(int)$receipt['lot_id']] = $receipt;
}
$movementsByLot = [];
foreach ($trace['movements'] as $movement) {
    $movementsByLot[(int)$movement['batch_id']][] = $movement;
}
$legacyLots = [];
foreach ($trace['lot_reconciliation'] as $lotId => $recon) {
    if (($recon['ledger_coverage'] ?? '') === BatchTraceabilityReadModel::COVERAGE_LEGACY) {
        $legacyLots[(int)$lotId] = $recon;
    }
}
$dispatchStateLabel = static function (string $state): string {
    return [
        BatchTraceabilityReadModel::DISPATCH_ACTIVE => 'Active',
        BatchTraceabilityReadModel::DISPATCH_REVERSED => 'Reversed',
        BatchTraceabilityReadModel::DISPATCH_PARTIALLY_REVERSED => 'Partially reversed',
        BatchTraceabilityReadModel::DISPATCH_INCONSISTENT => 'Inconsistent',
        BatchTraceabilityReadModel::DISPATCH_CANCELLED_BEFORE => 'Cancelled before dispatch',
        BatchTraceabilityReadModel::DISPATCH_COMMERCIAL_ONLY => 'Commercial record only',
        BatchTraceabilityReadModel::DISPATCH_VOIDED_ITEM_UNPROVEN => 'Voided item — not proven',
    ][$state] ?? $state;
};
$dispatchStateClass = static function (string $state): string {
    return [
        BatchTraceabilityReadModel::DISPATCH_ACTIVE => 'bg-success',
        BatchTraceabilityReadModel::DISPATCH_REVERSED => 'bg-warning text-dark',
        BatchTraceabilityReadModel::DISPATCH_PARTIALLY_REVERSED => 'bg-warning text-dark',
        BatchTraceabilityReadModel::DISPATCH_INCONSISTENT => 'bg-danger',
        BatchTraceabilityReadModel::DISPATCH_CANCELLED_BEFORE => 'bg-secondary',
        BatchTraceabilityReadModel::DISPATCH_COMMERCIAL_ONLY => 'bg-secondary',
        BatchTraceabilityReadModel::DISPATCH_VOIDED_ITEM_UNPROVEN => 'bg-secondary',
    ][$state] ?? 'bg-secondary';
};
$dispatchGroups = [];
foreach ($trace['dispatches'] as $dispatch) {
    $address = trim((string)(($dispatch['trading_address'] ?? '') ?: ($dispatch['address'] ?? '')));
    $key = (int)$dispatch['customer_id'] . '|' . $address;
    $dispatchGroups[$key]['customer'] = $dispatch['customer_name'];
    $dispatchGroups[$key]['trading_name'] = $dispatch['trading_name'];
    $dispatchGroups[$key]['address'] = trim($address . ' ' . ($dispatch['city'] ?? '') . ' ' . ($dispatch['postcode'] ?? ''));
    $dispatchGroups[$key]['rows'][] = $dispatch;
}
?>

<nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Traceability sections">
    <a class="btn btn-sm btn-outline-primary" href="#summary">Summary</a>
    <a class="btn btn-sm btn-outline-primary" href="#upstream">Upstream</a>
    <a class="btn btn-sm btn-outline-primary" href="#timeline">Timeline</a>
    <a class="btn btn-sm btn-outline-primary" href="#downstream">Downstream</a>
    <a class="btn btn-sm btn-outline-primary" href="#reconciliation">Reconciliation</a>
    <a class="btn btn-sm btn-outline-secondary" href="#limitations">Known limitations</a>
</nav>

<section id="summary" class="form-card mb-3">
    <div class="section-heading">Batch summary</div>
    <div class="alert alert-warning py-2 mb-3"><strong><?= e($trace['manufacturer_batch_notice']) ?></strong></div>
    <div class="row g-3">
        <div class="col-lg-4 col-md-6"><span class="text-muted">Product</span><div class="fw-semibold"><?= e($productDescription) ?></div><code><?= e($first['sku'] ?: 'SKU unavailable') ?></code></div>
        <div class="col-lg-2 col-md-3 col-6"><span class="text-muted">Exact batch</span><div class="fw-semibold"><?= e($first['batch_number']) ?></div></div>
        <div class="col-lg-2 col-md-3 col-6">
            <span class="text-muted">Expiry</span>
            <div class="fw-semibold"><?= e(implode(', ', array_map(static fn($d) => $fmtDate($d), $summary['expiries']))) ?></div>
            <?php if ($summary['expiry_conflict']): ?><span class="badge bg-danger">CONFLICT ACROSS LOTS</span><?php endif; ?>
        </div>
        <div class="col-lg-2 col-md-3 col-6"><span class="text-muted">Stock lots</span><div class="fw-semibold"><?= count($lots) ?></div></div>
        <div class="col-lg-2 col-md-3 col-6"><span class="text-muted">Restriction</span><div><span class="badge <?= $summary['restricted'] ? 'bg-danger' : 'bg-secondary' ?>"><?= $summary['restricted'] ? 'RESTRICTED / RECALLED LOT PRESENT' : 'No restricted lot status found' ?></span></div></div>
        <div class="col-lg-3 col-md-4 col-6"><span class="text-muted">Accepted receipts</span><div class="fw-semibold"><?= e($fmtQty($summary['accepted_receipts'])) ?></div><a href="#upstream" class="small">Source rows</a></div>
        <div class="col-lg-3 col-md-4 col-6">
            <span class="text-muted">Net effective dispatched</span>
            <div class="fw-semibold"><?= e($fmtQty($summary['net_dispatched'])) ?></div>
            <div class="small text-muted">
                Historical gross dispatched <?= e($fmtQty($summary['gross_dispatched_ledger'])) ?>
                · proven reversed <?= e($fmtQty($summary['reversed_dispatch_ledger'])) ?>
                · recorded dispatch item quantity <?= e($fmtQty($summary['dispatched_from_items'])) ?>
            </div>
            <div class="small text-muted">
                Voided original sale quantity (subset of historical gross): <?= e($fmtQty($summary['voided_original_sale_quantity'])) ?>
            </div>
            <a href="#downstream" class="small">Dispatch item rows</a>
        </div>
        <div class="col-lg-3 col-md-4 col-6"><span class="text-muted">Current recorded stock</span><div class="fw-semibold"><?= e($fmtQty($summary['recorded_current_stock'])) ?></div><a href="#reconciliation" class="small">Lot rows</a></div>
        <div class="col-lg-3 col-md-4 col-6"><span class="text-muted">Reconciliation</span><div><span class="badge <?= e($reconClass($summary['reconciliation_status'])) ?>"><?= e($summary['reconciliation_status']) ?></span></div></div>
        <div class="col-12"><span class="text-muted">Affected authorised sites:</span> <?= e($summary['sites'] ? implode(', ', $summary['sites']) : 'SOURCE LINK NOT AVAILABLE') ?></div>
    </div>
</section>

<section id="upstream" class="table-card mb-3">
    <div class="card-header"><span>Upstream receipts</span><span class="text-muted" style="font-size:.78rem">One row per selected stock lot</span></div>
    <div class="table-responsive">
        <table class="table align-middle mb-0" style="font-size:.8rem">
            <thead><tr><th>Lot / source confidence</th><th>Supplier</th><th>GRN / date / site</th><th>PR / PO</th><th>Ordered / received / accepted / rejected</th><th>Supplier invoice evidence</th><th>Documents / evidence</th></tr></thead>
            <tbody>
            <?php foreach ($lots as $lot): ?>
                <?php
                $lotId = (int)$lot['lot_id'];
                $receipt = $receiptByLot[$lotId] ?? null;
                $verifiedInvoices = array_merge(
                    $supplierInvoicesByLot[$lotId] ?? [],
                    $receipt ? ($supplierInvoicesByGrn[(int)($receipt['goods_receiving_id'] ?? 0)] ?? []) : []
                );
                $uniqueInvoices = [];
                foreach ($verifiedInvoices as $invoice) {
                    $uniqueInvoices[(int)$invoice['supplier_invoice_id']] = $invoice;
                }
                $textRefs = $canViewSupplierInvoices
                    ? array_values(array_unique(array_filter([
                        $lot['linked_purchase_invoice'] ?? null,
                        $receipt['supplier_invoice_reference'] ?? null,
                    ])))
                    : [];
                $lotEvidence = $evidenceByRecord['batch:' . $lotId] ?? [];
                ?>
                <tr>
                    <td>
                        <strong>#<?= $lotId ?> · <?= e($lot['batch_number']) ?></strong><br>
                        <span class="badge <?= e($confidenceClass($receipt['grn_line_confidence'] ?? BatchTraceabilityReadModel::SOURCE_LINK_NOT_AVAILABLE)) ?>">
                            <?= e($receipt['grn_line_confidence'] ?? BatchTraceabilityReadModel::SOURCE_LINK_NOT_AVAILABLE) ?>
                        </span>
                    </td>
                    <td><?= e($lot['supplier_name'] ?: 'SOURCE LINK NOT AVAILABLE') ?><br><span class="small text-muted"><?= $lot['supplier_id'] ? 'VERIFIED_FK' : 'No supplier FK' ?></span></td>
                    <td>
                        <?php if ($receipt && $receipt['receiving_number']): ?>
                        <strong><?= e($receipt['receiving_number']) ?></strong><br><?= e($fmtDate($receipt['received_date'])) ?><br><?= e(trim(($receipt['site_code'] ? $receipt['site_code'] . ' — ' : '') . ($receipt['site_name'] ?: 'Site unavailable'))) ?>
                        <?php else: ?><span class="badge bg-secondary">SOURCE LINK NOT AVAILABLE</span><?php endif; ?>
                    </td>
                    <td>PR: <?= e($receipt['request_number'] ?? '—') ?><br>PO: <?= e($receipt['po_number'] ?? '—') ?></td>
                    <td>
                        <?php if (($receipt['grn_line_confidence'] ?? '') === BatchTraceabilityReadModel::VERIFIED_FK): ?>
                        <?= e($fmtQty($receipt['quantity_ordered'])) ?> / <?= e($fmtQty($receipt['quantity_received'])) ?> /
                        <strong><?= e($fmtQty($receipt['quantity_accepted'])) ?></strong> / <?= e($fmtQty($receipt['quantity_rejected'])) ?>
                        <?php else: ?><span class="badge bg-secondary">SOURCE LINK NOT AVAILABLE</span><?php endif; ?>
                    </td>
                    <td>
                        <?php foreach ($uniqueInvoices as $invoice): ?>
                        <div><span class="badge bg-primary">VERIFIED_FK</span> <?= e($invoice['supplier_invoice_number'] ?: $invoice['invoice_number']) ?></div>
                        <?php endforeach; ?>
                        <?php foreach ($textRefs as $textRef): ?>
                        <div><span class="badge bg-warning text-dark">TEXT REFERENCE ONLY</span> <?= e($textRef) ?></div>
                        <?php endforeach; ?>
                        <?php if (!$uniqueInvoices && !$textRefs): ?><span class="badge bg-secondary">SOURCE LINK NOT AVAILABLE</span><?php endif; ?>
                        <?php if (!$canViewSupplierInvoices): ?><div class="small text-muted">Invoice details restricted by permission.</div><?php endif; ?>
                    </td>
                    <td>
                        <?php if ($receipt && ($receipt['supplier_confirmation_file'] || $receipt['supplier_invoice_file'])): ?>
                        <div>PR document recorded <span class="badge bg-primary">VERIFIED_FK</span></div>
                        <?php endif; ?>
                        <?php foreach ($lotEvidence as $item): ?>
                        <div><?= e($item['title']) ?> · <?= e($item['original_filename']) ?></div>
                        <?php endforeach; ?>
                        <?php if ((!$receipt || (!$receipt['supplier_confirmation_file'] && !$receipt['supplier_invoice_file'])) && !$lotEvidence): ?>
                        <span class="badge bg-secondary">SOURCE LINK NOT AVAILABLE</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="px-3 py-2 small text-muted">GRN lines are never inferred from product name or batch text. Goods-receiving evidence attachments have no supported record type in the current attachment catalogue; batch/PR evidence is shown only where keyed.</div>
</section>

<section id="timeline" class="table-card mb-3">
    <div class="card-header"><span>Movement timeline</span><span class="text-muted" style="font-size:.78rem">Deterministic order: lot, created_at, movement_id</span></div>
    <div class="table-responsive">
        <table class="table align-middle mb-0" style="font-size:.8rem">
            <thead><tr><th>Time / lot</th><th>Type / direction</th><th>Raw signed qty</th><th>Running effective balance</th><th>Site / route</th><th>Source module / reference</th><th>Actor</th><th>Reversal relationship</th></tr></thead>
            <tbody>
            <?php foreach ($lots as $timelineLot): ?>
                <?php
                $timelineLotId = (int)$timelineLot['lot_id'];
                $timelineRecon = $trace['lot_reconciliation'][$timelineLotId] ?? [];
                $baseline = (float)($timelineRecon['opening_baseline'] ?? 0);
                ?>
                <?php if (abs($baseline) > 0.009 && !($timelineRecon['has_opening_movement'] ?? true)): ?>
                <tr class="table-warning fst-italic">
                    <td>Lot #<?= $timelineLotId ?></td>
                    <td colspan="2"><?= e(BatchTraceabilityReadModel::TIMELINE_BASELINE_ROW) ?></td>
                    <td><?= e($fmtQty($baseline)) ?></td>
                    <td colspan="3">
                        <?= $timelineRecon['authoritative_opening'] !== null
                            ? 'Authoritative opening quantity from ' . e((string)$timelineRecon['authoritative_opening_source'])
                            : e(BatchTraceabilityReadModel::DERIVED_BASELINE_LABEL) ?>
                    </td>
                    <td><span class="badge bg-warning text-dark">NOT A LEDGER MOVEMENT</span></td>
                </tr>
                <?php endif; ?>
                <?php foreach ($movementsByLot[$timelineLotId] ?? [] as $movement): ?>
                <?php
                $ref = (string)($movement['reference'] ?? '');
                $sourceModule = (string)($movement['source_module'] ?? 'Stock ledger');
                $routeLabel = (string)($movement['source_route'] ?? '—');
                $role = (string)($movement['pair_role'] ?? BatchTraceabilityReadModel::ROLE_NORMAL);
                $roleClass = [
                    BatchTraceabilityReadModel::ROLE_VOIDED_ORIGINAL => 'bg-warning text-dark',
                    BatchTraceabilityReadModel::ROLE_VOID_COMPENSATION => 'bg-info text-dark',
                    BatchTraceabilityReadModel::ROLE_DISPATCH_REVERSAL => 'bg-info text-dark',
                    BatchTraceabilityReadModel::ROLE_REVERSAL_INCOMPLETE => 'bg-danger',
                ][$role] ?? 'bg-secondary';
                ?>
                <tr class="<?= ($movement['status'] ?? '') === 'void' ? 'text-muted' : '' ?>">
                    <td><?= e($fmtDate($movement['created_at'], true)) ?><br><span class="small">Lot #<?= (int)$movement['batch_id'] ?> · movement #<?= (int)$movement['movement_id'] ?></span></td>
                    <td><strong><?= e($movement['movement_type']) ?></strong><br><span class="badge bg-secondary"><?= e($movement['direction']) ?></span></td>
                    <td class="<?= (float)$movement['quantity_change'] < 0 ? 'text-danger' : 'text-success' ?>"><?= e(number_format((float)$movement['quantity_change'], 2, '.', '')) ?></td>
                    <td><?= e($fmtQty($movement['running_balance'])) ?></td>
                    <td><?= e(trim(($movement['site_code'] ? $movement['site_code'] . ' — ' : '') . ($movement['site_name'] ?: 'Site unavailable'))) ?><br><span class="small text-muted"><?= e($routeLabel) ?></span></td>
                    <td><?= e($sourceModule) ?><br><?= e($ref ?: 'SOURCE LINK NOT AVAILABLE') ?><br><span class="badge <?= e($confidenceClass($movement['source_confidence'])) ?>"><?= e($movement['source_confidence']) ?></span></td>
                    <td><?= e($movement['actor_name'] ?: 'Actor unavailable') ?></td>
                    <td>
                        <span class="badge <?= e($roleClass) ?>"><?= e($role) ?></span>
                        <?php if (!empty($movement['pair_partner_movement_id'])): ?><br>Linked movement #<?= (int)$movement['pair_partner_movement_id'] ?><?php endif; ?>
                        <?php if ($movement['voided_by_movement_id']): ?><br>Compensated by #<?= (int)$movement['voided_by_movement_id'] ?><?php endif; ?>
                        <?php if ($movement['void_reason']): ?><br><?= e($movement['void_reason']) ?><?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endforeach; ?>
            <?php if (!$trace['movements']): ?><tr><td colspan="8" class="text-center text-muted">No movement rows are recorded for the selected lots.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="px-3 py-2 small text-muted">
        The audit timeline keeps every ledger row. Voiding a movement never reversed the stored quantity by itself —
        the linked compensating movement did — so both sides are shown and both are included in the running effective balance.
    </div>
</section>

<section id="downstream" class="table-card mb-3">
    <div class="card-header"><span>Downstream physical distribution</span><span class="text-muted" style="font-size:.78rem">Source of truth: dispatch_items.batch_id</span></div>
    <?php if (!empty($summary['downstream_ledger_mismatch'])): ?>
    <div class="px-3 pt-3">
        <div class="alert alert-danger py-2 mb-0 small">
            <?php foreach ($summary['downstream_mismatches'] as $mismatch): ?>
            <div><strong><?= e((string)$mismatch) ?></strong></div>
            <?php endforeach; ?>
            Downstream rows total historical gross <?= e($fmtQty($summary['downstream_gross_dispatched'])) ?>,
            proven reversed <?= e($fmtQty($summary['downstream_reversed_quantity'])) ?>,
            net effective <?= e($fmtQty($summary['downstream_net_dispatched'])) ?>, while the reconciliation ledger
            reports <?= e($fmtQty($summary['gross_dispatched_ledger'])) ?> / <?= e($fmtQty($summary['reversed_dispatch_ledger'])) ?>
            / <?= e($fmtQty($summary['net_dispatched'])) ?>.
        </div>
    </div>
    <?php endif; ?>
    <?php if (!empty($summary['dispatch_item_vs_ledger_gap'])): ?>
    <div class="px-3 pt-3">
        <div class="alert alert-warning py-2 mb-0 small">
            Grouped active dispatch item quantity totals <?= e($fmtQty($summary['dispatched_from_items'])) ?> but proven
            physical sale movements total only <?= e($fmtQty($summary['gross_dispatched_ledger'])) ?>.
            Rows below stay visible so the physical distribution history is not lost.
        </div>
    </div>
    <?php endif; ?>
    <div class="table-responsive">
        <table class="table align-middle mb-0" style="font-size:.8rem">
            <thead><tr><th>Customer / delivery location</th><th>Sales Order</th><th>Customer invoice (commercial only)</th><th>Dispatch / date / header</th><th>Physical state</th><th>Historical gross dispatched</th><th>Proven reversed</th><th>Net effective dispatched</th><th>Transport / consignment</th><th>Evidence</th></tr></thead>
            <tbody>
            <?php foreach ($dispatchGroups as $group): ?>
                <?php
                $groupNet = 0.0;
                $groupGross = 0.0;
                foreach ($group['rows'] as $groupRow) {
                    if (!empty($groupRow['is_group_leader'])) {
                        $groupGross += (float)($groupRow['gross_dispatched'] ?? 0);
                        $groupNet += (float)($groupRow['net_dispatched'] ?? 0);
                    }
                }
                ?>
                <tr class="table-light"><td colspan="10"><strong><?= e($group['customer']) ?></strong><?= $group['trading_name'] ? ' · ' . e($group['trading_name']) : '' ?> — <?= e($group['address'] ?: 'Delivery branch/site SOURCE LINK NOT AVAILABLE') ?></td></tr>
                <?php foreach ($group['rows'] as $dispatch): ?>
                    <?php
                    $invoices = array_merge(
                        $customerInvoicesBySo[(int)($dispatch['sales_order_id'] ?? 0)] ?? [],
                        $customerInvoicesByLot[(int)$dispatch['batch_id']] ?? []
                    );
                    $uniqueCustomerInvoices = [];
                    foreach ($invoices as $invoice) {
                        $uniqueCustomerInvoices[(int)$invoice['customer_invoice_id']] = $invoice;
                    }
                    $dispatchEvidence = $evidenceByRecord['dispatch:' . (int)$dispatch['dispatch_id']] ?? [];
                    $state = (string)($dispatch['physical_state'] ?? BatchTraceabilityReadModel::DISPATCH_ACTIVE);
                    $leader = !empty($dispatch['is_group_leader']);
                    ?>
                    <tr>
                        <td><?= e($dispatch['customer_name']) ?><br><span class="badge bg-primary">VERIFIED_FK</span></td>
                        <td><?= e($dispatch['sales_order_number'] ?: 'SOURCE LINK NOT AVAILABLE') ?></td>
                        <td>
                            <?php foreach ($uniqueCustomerInvoices as $invoice): ?>
                            <div><?= e($invoice['invoice_number']) ?> (<?= e($invoice['invoice_type']) ?>) <span class="badge bg-info text-dark">COMMERCIAL EVIDENCE</span></div>
                            <?php endforeach; ?>
                            <?php if (!$uniqueCustomerInvoices): ?><?= $canViewCustomerInvoices ? 'SOURCE LINK NOT AVAILABLE' : 'Restricted by invoice permission' ?><?php endif; ?>
                        </td>
                        <td>
                            <strong><?= e($dispatch['dispatch_number']) ?></strong><br><?= e($fmtDate($dispatch['dispatch_date'])) ?><br>
                            <span class="small text-muted">Header: <?= e((string)$dispatch['dispatch_status']) ?><?= ($dispatch['dispatch_item_status'] ?? 'active') === 'void' ? ' · line voided' : '' ?></span>
                            <?php if (!empty($dispatch['reversal_date'])): ?><br><span class="small">Reversed <?= e($fmtDate($dispatch['reversal_date'], true)) ?></span><?php endif; ?>
                            <?php if (!empty($dispatch['dispatch_void_reason'])): ?><br><span class="small text-muted"><?= e((string)$dispatch['dispatch_void_reason']) ?></span><?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?= e($dispatchStateClass($state)) ?>"><?= e($dispatchStateLabel($state)) ?></span>
                            <?php if (!empty($dispatch['unproven_reversal'])): ?>
                            <br><span class="badge bg-danger">DISPATCH REVERSAL NOT FULLY RECONCILED</span>
                            <?php endif; ?>
                            <?php if (!empty($dispatch['note'])): ?><br><span class="small text-muted"><?= e((string)$dispatch['note']) ?></span><?php endif; ?>
                            <?php if (!$leader): ?><br><span class="small text-muted">Ledger quantities shown on the first line of this dispatch.</span><?php endif; ?>
                        </td>
                        <td><strong><?= e($fmtQty($leader ? ($dispatch['gross_dispatched'] ?? 0) : 0)) ?></strong><br><span class="small">recorded item qty <?= e($fmtQty($dispatch['quantity_dispatched'])) ?> · line #<?= (int)$dispatch['dispatch_item_id'] ?></span></td>
                        <td><?= e($fmtQty($leader ? ($dispatch['reversed_quantity'] ?? 0) : 0)) ?></td>
                        <td>
                            <strong><?= e($fmtQty($leader ? ($dispatch['net_dispatched'] ?? 0) : 0)) ?></strong>
                            <?php if ($leader && !empty($dispatch['net_inconsistent'])): ?>
                            <br><span class="badge bg-danger">Raw calculated net <?= e($fmtQty($dispatch['net_dispatched_raw'])) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?= e($dispatch['transport_company'] ?: '—') ?><br><?= e($dispatch['consignment_note'] ?: $dispatch['collection_reference'] ?: 'SOURCE LINK NOT AVAILABLE') ?></td>
                        <td>
                            <?= $dispatch['signed_consignment_file'] ? 'Signed consignment recorded' : 'No signed consignment field' ?>
                            <?php if (!empty($dispatch['sale_reference'])): ?><br><span class="small">Movement ref <?= e((string)$dispatch['sale_reference']) ?></span><?php endif; ?>
                            <?php foreach ($dispatchEvidence as $item): ?><br><?= e($item['title']) ?> · <?= e($item['original_filename']) ?><?php endforeach; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <tr>
                    <td colspan="5" class="text-end small text-muted">Customer total (dispatch rows above remain individually traceable)</td>
                    <td><strong><?= e($fmtQty($groupGross)) ?></strong></td>
                    <td>—</td>
                    <td><strong><?= e($fmtQty($groupNet)) ?></strong></td>
                    <td colspan="2"></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$dispatchGroups): ?><tr><td colspan="10" class="text-center text-muted">No authorised dispatch-item rows are linked to the selected stock lots.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="px-3 py-2 small text-muted">
        Dispatch records are never hidden because of their header status. Cancelled, void, draft and ready dispatches stay
        visible; only proven sale movements count as gross dispatched quantity, and only proven reversal movements reduce it.
    </div>

    <div class="px-3 pt-3 fw-semibold">Linked return records</div>
    <div class="table-responsive">
        <table class="table align-middle mb-0" style="font-size:.8rem">
            <thead><tr><th>Return</th><th>Lot</th><th>Date</th><th>Recorded record qty</th><th>Disposition / status</th><th>Quantity confidence</th></tr></thead>
            <tbody>
            <?php foreach ($trace['returns'] as $return): ?>
                <?php $lotRecon = $trace['lot_reconciliation'][(int)$return['batch_id']] ?? []; ?>
                <tr>
                    <td><?= e($return['return_number']) ?><br><span class="badge bg-primary">VERIFIED_FK</span></td>
                    <td>#<?= (int)$return['batch_id'] ?></td>
                    <td><?= e($fmtDate($return['return_date'])) ?></td>
                    <td><?= e($fmtQty($return['quantity'])) ?></td>
                    <td><?= e($return['quarantine_decision']) ?> / <?= e($return['status']) ?></td>
                    <td>
                        <?php if (!empty($lotRecon['incomplete_return'])): ?>
                        <span class="badge bg-warning text-dark">RETURN RECORD EXISTS — QUANTITY NOT FULLY RECONCILED</span>
                        <?php else: ?><span class="badge bg-info text-dark">Recorded movement reference found</span><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$trace['returns']): ?><tr><td colspan="6" class="text-center text-muted">No return record with a verified returns.batch_id link was found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section id="reconciliation" class="table-card mb-3">
    <div class="card-header">
        <span>Lot-first reconciliation</span>
        <span>
            <?= $coverageBadge($summary['ledger_coverage'] ?? null) ?>
            <span class="badge <?= e($reconClass($summary['reconciliation_status'])) ?>"><?= e($summary['reconciliation_status']) ?></span>
        </span>
    </div>
    <?php if ($legacyLots): ?>
    <div class="px-3 pt-3">
        <div class="alert alert-warning py-2 mb-0 small">
            <strong><?= e(BatchTraceabilityReadModel::LEGACY_BASELINE_NOTICE) ?></strong> —
            <?= e(BatchTraceabilityReadModel::LEGACY_BASELINE_DETAIL) ?>
            This is a historical evidence limitation on <?= count($legacyLots) ?> lot(s), not a detected stock corruption.
        </div>
    </div>
    <?php endif; ?>
    <div class="table-responsive">
        <table class="table align-middle mb-0" style="font-size:.8rem">
            <thead><tr><th>Lot</th><th>Accepted receipt</th><th>Transfer in</th><th>Transfer out</th><th>Historical gross dispatched</th><th>Proven reversed</th><th>Net effective dispatched</th><th>Recorded return movements</th><th>Adjustments + / −</th><th>Void compensations</th><th>Other net</th><th>Raw movement balance</th><th>Opening baseline</th><th>Adjusted expected</th><th>Recorded current qty</th><th>Difference</th><th>Ledger coverage</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($lots as $lot): ?>
                <?php $recon = $trace['lot_reconciliation'][(int)$lot['lot_id']]; $totals = $recon['totals']; ?>
                <tr>
                    <td><strong>#<?= (int)$lot['lot_id'] ?></strong><br><?= e(trim(($lot['site_code'] ? $lot['site_code'] . ' — ' : '') . ($lot['site_name'] ?: ''))) ?></td>
                    <td><?= e($fmtQty($totals['accepted_receipt'])) ?><br><span class="small text-muted">GRN line</span></td>
                    <td><?= e($fmtQty($totals['transfer_in'])) ?></td>
                    <td><?= e($fmtQty($totals['transfer_out'])) ?></td>
                    <td><?= e($fmtQty($totals['gross_dispatched'])) ?><br><span class="small text-muted">voided original sale <?= e($fmtQty($totals['voided_dispatch_quantity'])) ?></span></td>
                    <td><?= e($fmtQty($totals['reversed_dispatch'])) ?></td>
                    <td class="fw-semibold">
                        <?= e($fmtQty($totals['dispatched'])) ?>
                        <?php if (($totals['net_dispatched_raw'] ?? 0) < -0.009): ?>
                        <br><span class="badge bg-danger">Raw calculated net <?= e($fmtQty($totals['net_dispatched_raw'])) ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?= e($fmtQty($totals['recorded_return_movements'])) ?></td>
                    <td><?= e($fmtQty($totals['positive_adjustments'])) ?> / <?= e($fmtQty($totals['negative_adjustments'])) ?></td>
                    <td><?= e($fmtQty($totals['void_compensations'])) ?></td>
                    <td><?= e($fmtQty($totals['other_movement_net'])) ?></td>
                    <td><?= e($fmtQty($recon['raw_movement_balance'])) ?><br><span class="small text-muted">sum of every movement row</span></td>
                    <td>
                        <?php if ($recon['authoritative_opening'] !== null): ?>
                        <?= e($fmtQty($recon['authoritative_opening'])) ?><br><span class="small text-muted">Authoritative: <?= e((string)$recon['authoritative_opening_source']) ?></span>
                        <?php elseif ($recon['derived_opening_baseline'] !== null): ?>
                        <?= e($fmtQty($recon['derived_opening_baseline'])) ?><br><span class="badge bg-warning text-dark"><?= e(BatchTraceabilityReadModel::DERIVED_BASELINE_LABEL) ?></span>
                        <?php else: ?>
                        <span class="small text-muted">In ledger</span>
                        <?php endif; ?>
                    </td>
                    <td class="fw-semibold"><?= e($fmtQty($recon['calculated_expected'])) ?></td>
                    <td><?= e($fmtQty($recon['recorded_available'])) ?></td>
                    <td class="<?= abs((float)$recon['difference']) > 0.009 ? 'text-danger fw-bold' : '' ?>"><?= e($fmtQty($recon['difference'])) ?></td>
                    <td><?= $coverageBadge($recon['ledger_coverage'] ?? null) ?></td>
                    <td><span class="badge <?= e($reconClass($recon['status'])) ?>"><?= e($recon['status']) ?></span><br><span class="small text-muted"><?= e((string)($recon['status_reason'] ?? '')) ?></span></td>
                </tr>
                <?php if ($recon['conflicts'] || $recon['gaps']): ?>
                <tr><td colspan="19" class="small">
                    <?php foreach ($recon['conflicts'] as $message): ?><div class="text-danger"><i class="bi bi-exclamation-octagon me-1"></i><?= e($message) ?></div><?php endforeach; ?>
                    <?php foreach ($recon['gaps'] as $message): ?><div class="text-muted"><i class="bi bi-info-circle me-1"></i><?= e($message) ?></div><?php endforeach; ?>
                </td></tr>
                <?php endif; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="px-3 py-2 small text-muted">
        Adjusted expected = opening baseline + raw movement balance. The opening baseline is zero whenever the lot's opening
        receipt movement exists in the ledger. Where it does not, an authoritative lot-origin quantity is preferred, and a
        snapshot-derived legacy baseline is used only when no authoritative value exists — that derived figure is presentation
        only, is never written to the database or the movement ledger, and always keeps the lot at partially reconciled.
        Formula used: raw movement balance = sum of every signed movement quantity for each lot, including a voided original
        together with its compensating movement, because the portal reverses stock with the compensating movement and not with the void flag itself.
        Difference = current database quantity − calculated expected. Historical gross dispatched keeps every proven original sale movement,
        including sales later voided or reverted; proven reversed counts only a valid dispatch revert key or a one-to-one void compensation;
        net effective dispatched = historical gross − proven reversed, so a fully reversed dispatch keeps its history but is no longer counted as dispatched. Transfers are reconciled per source and destination lot before aggregation, so company stock is not double-counted.
        Allocation is not presented as a proven ledger quantity.
    </div>
</section>

<section id="limitations" class="form-card mb-3">
    <div class="section-heading">Known limitations — visible by design</div>
    <ul class="mb-0">
        <li><strong>Manufacturer-batch identity is not yet separate from receipt lot.</strong> Exact product_id + batch_number aggregation is not a formal manufacturer-batch record.</li>
        <li>Allocation is not fully ledger-backed and is excluded from proven quantity totals.</li>
        <li>Supplier invoice values may be free-text rather than FK-linked; these are labelled <strong>TEXT REFERENCE ONLY</strong>.</li>
        <li>Return quantity movements may be missing or zero; affected lots cannot be labelled reconciled.</li>
        <li>Cost reconciliation is not reliable and no internal cost values are shown in this phase.</li>
        <li>Multi-lot recall grouping is not implemented.</li>
        <li>A dispatch reversal is only netted when the ledger row carries the generated dispatch revert key. Any other positive adjustment that merely quotes a dispatch reference is reported as <strong>DISPATCH REVERSAL NOT FULLY RECONCILED</strong> and is never netted silently.</li>
        <li>Partial reversals are not produced by existing dispatch or void logic; if one is found it is reported for investigation rather than accepted as normal.</li>
        <li>Older or migrated lots may hold a legitimate quantity snapshot without a complete historical opening movement. Those lots are shown as <strong><?= e(BatchTraceabilityReadModel::LEGACY_BASELINE_NOTICE) ?></strong> and stay partially reconciled; they are not reported as stock corruption.</li>
        <li>A snapshot-derived legacy opening balance is a presentation figure only. It is never inserted into the database and never appears as a real movement.</li>
        <li>A customer invoice is commercial evidence only; physical distribution is sourced solely from <code>dispatch_items.batch_id</code>.</li>
        <li>Cancelled, void, draft and ready dispatch headers never remove a dispatch from this history. A cancelled dispatch with no sale movement is shown as <strong><?= e(BatchTraceabilityReadModel::DISPATCH_CANCELLED_BEFORE) ?></strong> and contributes no gross or net dispatched quantity.</li>
        <li>A dispatch number proves physical attribution only when it resolves to exactly one authorised dispatch. Where a reference matches more than one record the page reports <strong><?= e(BatchTraceabilityReadModel::AMBIGUOUS_DISPATCH_REFERENCE) ?></strong> — <?= e(BatchTraceabilityReadModel::AMBIGUOUS_DISPATCH_DETAIL) ?></li>
        <li>A voided dispatch item with no proven sale movement stays visible as <strong><?= e(BatchTraceabilityReadModel::DISPATCH_VOIDED_ITEM_UNPROVEN) ?></strong> and contributes nothing to historical gross, proven reversed or net effective quantities.</li>
        <li>Where one original sale carries both a void compensation and a dispatch revert, the page reports <strong><?= e(BatchTraceabilityReadModel::MULTIPLE_REVERSAL_METHODS) ?></strong> rather than reversing the same quantity twice.</li>
        <li>Transfer legs are only accepted when the movement reference matches an authorised stock-transfer record. Otherwise the lot carries <strong><?= e(BatchTraceabilityReadModel::TRANSFER_COUNTER_MOVEMENT_UNVERIFIED) ?></strong> and cannot reach a reconciled status; transfer pairing is never inferred from reference text.</li>
        <li>Customer branch identity is not separately modelled; the displayed delivery location is existing customer/dispatch address evidence, not a verified branch master.</li>
    </ul>
</section>
<?php endif; ?>
</div>
