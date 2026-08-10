<?php
use App\Models\PurchaseOrder;
$statusBadge = ['draft'=>'secondary','submitted'=>'primary','acknowledged'=>'info','partially_received'=>'warning','received'=>'success','cancelled'=>'dark','void'=>'secondary'];
function ukDateV(?string $d): string { if(!$d||$d==='0000-00-00') return '—'; try{return (new DateTime($d))->format('d/m/Y');}catch(Exception $e){return htmlspecialchars($d);} }
$nextStatuses = $nextStatuses ?? [];
$canAdvance = hasAccess('purchase_orders','edit') && !in_array($po['status'], ['received','cancelled','void','partially_received'], true);
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-cart-check me-2"></i><?= e($po['po_number']) ?></h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/purchase-order">Purchase Orders</a></li>
        <li class="breadcrumb-item active"><?= e($po['po_number']) ?></li>
    </ol></nav></div>
    <div class="d-flex gap-2">
        <button class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print</button>
        <a href="<?= \App\Core\Url::base() ?>/purchase-order" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <div class="form-card">
            <div class="d-flex justify-content-between align-items-start mb-4">
                <div>
                    <h3 class="mb-1" style="color:#1a3c5e;">PURCHASE ORDER</h3>
                    <div style="font-size:1.1rem;font-weight:600;"><?= e($po['po_number']) ?></div>
                </div>
                <span class="badge bg-<?= $statusBadge[$po['status']] ?? 'secondary' ?>" style="font-size:0.9rem;padding:0.5em 1em;"><?= ucwords(str_replace('_',' ',$po['status'])) ?></span>
            </div>
            <div class="row mb-4">
                <div class="col-sm-6">
                    <strong>Supplier:</strong>
                    <div class="mt-1"><?= e($po['company_name']) ?></div>
                    <?php if ($po['supplier_city']): ?><div class="text-muted" style="font-size:0.85rem;"><?= e($po['supplier_city']) ?><?= $po['supplier_postcode']?' '.e($po['supplier_postcode']):'' ?></div><?php endif; ?>
                    <?php if ($po['supplier_phone']): ?><div class="text-muted" style="font-size:0.85rem;"><?= e($po['supplier_phone']) ?></div><?php endif; ?>
                </div>
                <div class="col-sm-6 text-sm-end">
                    <div class="mb-1"><strong>PO Date:</strong> <?= ukDateV($po['po_date']) ?></div>
                    <div class="mb-1"><strong>Expected Delivery:</strong> <?= ukDateV($po['expected_delivery_date']) ?></div>
                    <div class="mb-1"><strong>Actual Delivery:</strong> <?= ukDateV($po['actual_delivery_date']) ?></div>
                    <div><strong>Ordered By:</strong> <?= e($po['ordered_by_name'] ?? '—') ?></div>
                    <?php if ($po['approved_by_name']): ?><div><strong>Approved By:</strong> <?= e($po['approved_by_name']) ?> on <?= ukDateV($po['approved_date']) ?></div><?php endif; ?>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table" style="font-size:0.86rem;">
                    <thead class="table-light"><tr><th>#</th><th>Product</th><th>SKU</th><th class="text-end">Qty Ordered</th><th class="text-end">Qty Received</th><th class="text-end">Unit Price</th><th class="text-end">VAT</th><th class="text-end">Line Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($lineItems as $i => $item): ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td><?= e($item['product_name']) ?></td>
                        <td><code style="font-size:0.76rem;"><?= e($item['sku'] ?? '—') ?></code></td>
                        <td class="text-end"><?= number_format((float)$item['quantity_ordered'],2) ?></td>
                        <td class="text-end"><?= number_format((float)$item['quantity_received'],2) ?></td>
                        <td class="text-end">£<?= number_format((float)$item['unit_price'],2) ?></td>
                        <td class="text-end"><?= number_format((float)$item['vat_rate'],0) ?>%</td>
                        <td class="text-end"><strong>£<?= number_format((float)$item['line_total'],2) ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr><td colspan="7" class="text-end fw-semibold">Subtotal:</td><td class="text-end">£<?= number_format((float)$po['subtotal'],2) ?></td></tr>
                        <tr><td colspan="7" class="text-end fw-semibold">VAT:</td><td class="text-end">£<?= number_format((float)$po['vat_amount'],2) ?></td></tr>
                        <tr class="table-active"><td colspan="7" class="text-end fw-bold" style="font-size:1.05rem;">TOTAL:</td><td class="text-end fw-bold" style="font-size:1.05rem;">£<?= number_format((float)$po['total_amount'],2) ?></td></tr>
                    </tfoot>
                </table>
            </div>
            <?php if ($po['notes']): ?><div class="mt-3 p-3 bg-light rounded"><strong>Notes:</strong> <?= e($po['notes']) ?></div><?php endif; ?>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header"><span><i class="bi bi-info-circle me-2"></i>PO Summary</span></div>
            <div class="card-body" style="font-size:0.86rem;">
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">PO Number:</span><strong><?= e($po['po_number']) ?></strong></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Supplier:</span><a href="<?= \App\Core\Url::base() ?>/supplier/<?= $po['supplier_id'] ?>"><?= e($po['company_name']) ?></a></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Line Items:</span><strong><?= count($lineItems) ?></strong></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Subtotal:</span><strong>£<?= number_format((float)$po['subtotal'],2) ?></strong></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">VAT:</span><strong>£<?= number_format((float)$po['vat_amount'],2) ?></strong></div>
                <div class="d-flex justify-content-between"><span class="text-muted fw-bold">Total:</span><strong style="font-size:1.1rem;">£<?= number_format((float)$po['total_amount'],2) ?></strong></div>
            </div>
        </div>
        <?php if ($canAdvance && !empty($nextStatuses)): ?>
        <div class="form-card mb-3">
            <div class="section-heading">Advance status</div>
            <p class="small text-muted mb-2">Manual path draft→submitted→acknowledged; cancel from early states. Receive statuses set by GRN/Delivery. Optional e-sign on submit.</p>
            <?php foreach ($nextStatuses as $to): ?>
              <?php if ($to === 'submitted'): ?>
              <form method="POST" class="mb-2 border rounded p-2">
                <?php csrfField(); ?>
                <input type="hidden" name="advance_status" value="submitted">
                <p class="small mb-2">→ <strong>Submitted</strong> — e-sign optional.</p>
                <?php $esignSignatures = $esignSignatures ?? []; $esignRequired = false; require __DIR__ . '/../partials/esign_fields.php'; ?>
                <button class="btn btn-sm btn-outline-primary w-100">→ Submitted</button>
              </form>
              <?php else: ?>
              <form method="POST" class="mb-2">
                <?php csrfField(); ?>
                <input type="hidden" name="advance_status" value="<?= e($to) ?>">
                <button class="btn btn-sm <?= $to === 'cancelled' ? 'btn-outline-danger' : 'btn-outline-primary' ?> w-100">→ <?= e(PurchaseOrder::STATUSES[$to] ?? $to) ?></button>
              </form>
              <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php if (hasAccess('purchase_orders','delete') && ($po['status'] ?? '') !== 'void'): ?>
        <div class="form-card">
            <div class="section-heading">Void</div>
            <form method="POST" onsubmit="var r=prompt('Void this purchase order?\nMandatory reason:'); if(!r||!r.trim()){alert('Reason required');return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;">
                <?php csrfField(); ?>
                <input type="hidden" name="void_id" value="<?= (int)$id ?>">
                <input type="hidden" name="void_reason" value="">
                <button type="submit" class="btn btn-sm btn-outline-danger w-100">Void purchase order</button>
            </form>
        </div>
        <?php endif; ?>
    </div>
</div>
