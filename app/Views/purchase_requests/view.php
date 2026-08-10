<?php
use App\Models\PurchaseRequest;
function ukDatePR(?string $d): string { if (!$d || $d==='0000-00-00') return '—'; try { return (new DateTime($d))->format('d/m/Y'); } catch(Exception $e){ return htmlspecialchars($d);} }
$statusBadge = [
    'draft' => '<span class="badge bg-secondary">Draft</span>',
    'ordered' => '<span class="badge bg-primary">Ordered</span>',
    'part_received' => '<span class="badge bg-warning text-dark">Part Received</span>',
    'fully_received' => '<span class="badge bg-success">Fully Received</span>',
    'cancelled' => '<span class="badge bg-danger">Cancelled</span>',
];
$methodBadge = [
    'phone' => '<span class="badge bg-info">Phone</span>',
    'email' => '<span class="badge bg-primary">Email</span>',
    'text' => '<span class="badge bg-secondary">Text</span>',
    'web_portal' => '<span class="badge bg-success">Web Portal</span>',
    'sales_rep' => '<span class="badge bg-warning text-dark">Sales Rep</span>',
    'other' => '<span class="badge bg-dark">Other</span>',
];
?>
<?php flash('flash_success'); flash('flash_error'); ?>

<div class="page-header">
    <div>
        <h1><i class="bi bi-cart-plus me-2"></i><?= e($pr['request_number']) ?> <?= $statusBadge[$pr['status']] ?? '' ?> <?= $methodBadge[$pr['order_method']] ?? '' ?></h1>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/purchase-request">Purchase Requests</a></li>
            <li class="breadcrumb-item active"><?= e($pr['request_number']) ?></li>
        </ol></nav>
    </div>
    <div class="d-flex gap-2">
        <?php if (hasAccess('purchase_requests','edit') && !in_array($pr['status'],['fully_received','cancelled','void'], true)): ?>
        <a href="<?= \App\Core\Url::base() ?>/purchase-request/<?= $id ?>/edit" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <?php endif; ?>
        <a href="<?= \App\Core\Url::base() ?>/purchase-request" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-8">
        <div class="form-card">
            <div class="section-heading">Supplier & Order Method</div>
            <div class="row g-3" style="font-size:0.85rem;">
                <div class="col-md-6">
                    <div class="mb-2"><strong>Supplier:</strong> <a href="<?= \App\Core\Url::base() ?>/supplier/<?= $pr['supplier_id'] ?>" class="text-decoration-none fw-semibold" style="color:#1a3c5e;"><?= e($pr['supplier_name']) ?></a>
                        <?php if (!empty($pr['supplier_city'])): ?><div class="text-muted" style="font-size:0.78rem;"><?= e($pr['supplier_address'] ?? '') ?><?= $pr['supplier_city'] ? ', '.e($pr['supplier_city']) : '' ?> <?= e($pr['supplier_postcode'] ?? '') ?></div><?php endif; ?>
                        <?php if (!empty($pr['supplier_phone'])): ?><div><i class="bi bi-telephone me-1"></i><?= e($pr['supplier_phone']) ?></div><?php endif; ?>
                        <?php if (!empty($pr['supplier_email'])): ?><div><i class="bi bi-envelope me-1"></i><?= e($pr['supplier_email']) ?></div><?php endif; ?>
                    </div>
                    <div class="mb-2"><strong>Order Method:</strong> <?= $methodBadge[$pr['order_method']] ?? e($pr['order_method']) ?> <span class="text-muted" style="font-size:0.78rem;">— how the real order was placed for GDP internal control</span></div>
                    <div class="mb-2"><strong>Site:</strong> <?= e($pr['site_name'] ?? '—') ?><?php if (!empty($pr['site_code'])): ?> <span class="text-muted">(<?= e($pr['site_code']) ?>)</span><?php endif; ?></div>
                    <div class="mb-2"><strong>Order Date:</strong> <?= ukDatePR($pr['order_date']) ?></div>
                    <div class="mb-2"><strong>Expected Delivery:</strong> <?= ukDatePR($pr['expected_delivery_date']) ?></div>
                    <div class="mb-2"><strong>Payment Terms:</strong> <?= e($pr['payment_terms_label']??'30 days') ?> · due <?= e($pr['payment_due_date']??'—') ?></div>
                    <div class="mb-2"><strong>Ordered By:</strong> <?= e($pr['ordered_by_name'] ?? '—') ?></div>
                    <div class="mb-2"><strong>Created By:</strong> <?= e($pr['created_by_name'] ?? 'System') ?> on <?= ukDatePR($pr['created_at']) ?></div>
                </div>
                <div class="col-md-6">
                    <div class="mb-2"><strong>Supplier Confirmation File:</strong>
                        <?php if (!empty($pr['supplier_confirmation_file'])): ?><div class="mt-1"><a href="<?= \App\Core\Url::base() ?>/<?= e($pr['supplier_confirmation_file']) ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-paperclip me-1"></i>View Confirmation</a></div><?php else: ?>— No file<?php endif; ?>
                    </div>
                    <div class="mb-2"><strong>Supplier Invoice File:</strong>
                        <?php if (!empty($pr['supplier_invoice_file'])): ?><div class="mt-1"><a href="<?= \App\Core\Url::base() ?>/<?= e($pr['supplier_invoice_file']) ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-paperclip me-1"></i>View Invoice</a></div><?php else: ?>— No file<?php endif; ?>
                    </div>
                </div>
                <?php if (!empty($pr['notes'])): ?>
                <div class="col-12"><div class="mt-2"><strong>Notes:</strong><div class="p-2 bg-light rounded mt-1" style="font-size:0.82rem;white-space:pre-wrap;"><?= e($pr['notes']) ?></div></div></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-card">
            <div class="section-heading">Financial Summary</div>
            <div class="d-flex justify-content-between mb-2" style="font-size:0.85rem;"><span class="text-muted">Subtotal:</span><strong>£<?= number_format((float)$pr['subtotal'],2) ?></strong></div>
            <div class="d-flex justify-content-between mb-2" style="font-size:0.85rem;"><span class="text-muted">VAT Total:</span><strong>£<?= number_format((float)$pr['vat_amount'],2) ?></strong></div>
            <div class="d-flex justify-content-between" style="font-size:1.05rem;color:#1a3c5e;border-top:1px solid #e9ecef;padding-top:10px;"><span class="fw-semibold">Grand Total:</span><strong>£<?= number_format((float)$pr['total_amount'],2) ?></strong></div>
            <hr>
            <div style="font-size:0.8rem;">
                <div class="mb-2 d-flex justify-content-between"><span>Lines:</span><strong><?= count($items) ?></strong></div>
                <div class="mb-2 d-flex justify-content-between"><span>Total Qty Ordered:</span><strong><?= number_format(array_sum(array_column($items,'quantity_ordered')),2) ?></strong></div>
                <div class="mb-2 d-flex justify-content-between"><span>Total Qty Received:</span><strong><?= number_format(array_sum(array_column($items,'quantity_received')),2) ?></strong></div>
            </div>
        </div>
        <div class="form-card mt-3">
            <div class="section-heading">GDP Internal Control Note</div>
            <div style="font-size:0.80rem;">
                <p>This internal request exists for <strong>control</strong> — it does not need to be sent to the supplier unless business wants to send as document. It proves:</p>
                <ul class="mb-0 ps-3">
                    <li>How order was placed (phone/email/text/web portal/sales rep)</li>
                    <li>Supplier confirmation uploaded</li>
                    <li>Supplier invoice uploaded</li>
                    <li>Qty ordered vs received tracked</li>
                    <li>Link to Batch/Stock via Goods Receiving (next module)</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="section-heading">Request Lines — <?= count($items) ?> item(s)</div>
    <div class="table-responsive">
        <table class="table" style="font-size:0.83rem;min-width:1050px;">
            <thead><tr><th>Product</th><th>Qty</th><th>Received</th><th>List £</th><th>Invoice £</th><th>Disc %</th><th>Rebate/u £</th><th>Net cost/u £</th><th>VAT</th><th>Line £</th><th>Notes</th></tr></thead>
            <tbody>
            <?php foreach ($items as $it): ?>
            <tr>
                <td><strong><?= e($it['product_name']) ?></strong><?php if (!empty($it['sku'])): ?><div class="text-muted" style="font-size:0.72rem;"><?= e($it['sku']) ?> — Available: <?= number_format((float)($it['available_qty'] ?? $it['current_stock'] ?? 0), 2) ?></div><?php endif; ?></td>
                <td><?= number_format((float)$it['quantity_ordered'],2) ?></td>
                <td><?php if ((float)$it['quantity_received']>0): ?><span class="badge bg-success"><?= number_format((float)$it['quantity_received'],2) ?></span><?php else: ?><span class="badge bg-secondary">0</span><?php endif; ?></td>
                <td>£<?= number_format((float)($it['list_price'] ?? $it['unit_price']),2) ?></td>
                <td>£<?= number_format((float)$it['unit_price'],2) ?></td>
                <td><?= number_format((float)($it['discount_percent'] ?? 0),2) ?>%</td>
                <td>£<?= number_format((float)($it['rebate_per_unit'] ?? 0),4) ?></td>
                <td class="fw-semibold text-success">£<?= number_format((float)($it['net_unit_cost'] ?? $it['unit_price']),4) ?></td>
                <td><?= (float)$it['vat_rate'] ?>%</td>
                <td class="fw-semibold">£<?= number_format((float)$it['line_total'],2) ?></td>
                <td><?= e($it['notes'] ?? '') ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <?php $effectiveCost = array_sum(array_map(fn($i) => (float)$i['quantity_ordered'] * (float)($i['net_unit_cost'] ?? $i['unit_price']), $items)); ?>
                <tr class="fw-semibold" style="background:#f8fafc;"><td colspan="9" class="text-end">Invoice subtotal:</td><td>£<?= number_format((float)$pr['subtotal'],2) ?></td><td></td></tr>
                <tr class="fw-semibold text-success" style="background:#e8f5e9;"><td colspan="9" class="text-end">Effective cost after rebates:</td><td>£<?= number_format($effectiveCost,2) ?></td><td></td></tr>
                <tr class="fw-semibold" style="background:#f8fafc;"><td colspan="9" class="text-end">VAT Total:</td><td>£<?= number_format((float)$pr['vat_amount'],2) ?></td><td></td></tr>
                <tr class="fw-bold" style="background:#edf2f7;color:#1a3c5e;font-size:1rem;"><td colspan="9" class="text-end">Grand Total:</td><td>£<?= number_format((float)$pr['total_amount'],2) ?></td><td></td></tr>
            </tfoot>
        </table>
    </div>
</div>

<div class="d-flex justify-content-end gap-2 mt-3">
    <a href="<?= \App\Core\Url::base() ?>/purchase-request" class="btn btn-outline-secondary">Back to List</a>
    <?php if (hasAccess('purchase_requests','edit') && !in_array($pr['status'],['fully_received','cancelled','void'], true)): ?>
    <a href="<?= \App\Core\Url::base() ?>/purchase-request/<?= $id ?>/edit" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit Request</a>
    <?php endif; ?>
</div>

<?php $nextStatuses = $nextStatuses ?? []; ?>
<?php if (hasAccess('purchase_requests', 'edit') && !empty($nextStatuses)): ?>
<div class="form-card mt-3">
    <div class="section-heading">Advance status</div>
    <p class="small text-muted mb-2">Forward path only. part/fully received may also update from Goods Receiving. Void uses SoftLifecycle. No e-sign (commercial order path).</p>
    <?php foreach ($nextStatuses as $to): ?>
      <form method="POST" class="mb-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="<?= e($to) ?>">
        <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(PurchaseRequest::STATUSES[$to] ?? $to) ?></button>
      </form>
    <?php endforeach; ?>
</div>
<?php endif; ?>
