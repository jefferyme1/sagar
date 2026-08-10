<?php
use App\Models\GoodsReceiving;
function ukDateGR(?string $d): string { if (!$d || $d==='0000-00-00') return '—'; try { return (new DateTime($d))->format('d/m/Y'); } catch(Exception $e){ return htmlspecialchars($d);} }
$statusBadge = [
    'draft' => '<span class="badge bg-secondary">Draft</span>',
    'inspected' => '<span class="badge bg-info">Inspected</span>',
    'accepted' => '<span class="badge bg-success">Accepted</span>',
    'rejected' => '<span class="badge bg-danger">Rejected</span>',
    'quarantined' => '<span class="badge bg-warning text-dark">Quarantined</span>',
];
?>
<?php flash('flash_success'); flash('flash_error'); ?>

<div class="page-header">
    <div>
        <h1><i class="bi bi-box-arrow-in-down me-2"></i><?= e($gr['receiving_number']) ?> <?= $statusBadge[$gr['status']] ?? '' ?></h1>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/goods-receiving">Goods Receiving</a></li>
            <li class="breadcrumb-item active"><?= e($gr['receiving_number']) ?></li>
        </ol></nav>
    </div>
    <div class="d-flex gap-2">
        <?php if (hasAccess('goods_receivings','edit') && !in_array($gr['status'],['accepted','inspected','quarantined','rejected'], true)): ?>
        <a href="<?= \App\Core\Url::base() ?>/goods-receiving/<?= $id ?>/edit" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <?php endif; ?>
        <a href="<?= \App\Core\Url::base() ?>/goods-receiving" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

<?php if ($gr['status']==='draft'): ?>
<div class="alert alert-warning" style="font-size:0.85rem;"><i class="bi bi-exclamation-triangle me-2"></i><strong>Draft GRN</strong> — no stock batches created yet. Change status to <strong>Accepted</strong> to auto-create stock_batches with receipt movement and update linked Purchase Request status.</div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-md-8">
        <div class="form-card">
            <div class="section-heading">GRN & Supplier Details</div>
            <div class="row g-3" style="font-size:0.85rem;">
                <div class="col-md-6">
                    <div class="mb-2"><strong>Purchase Request:</strong> <?php if (!empty($gr['purchase_request_id'])): ?><a href="<?= \App\Core\Url::base() ?>/purchase-request/<?= $gr['purchase_request_id'] ?>" class="text-decoration-none fw-semibold"><?= e($gr['purchase_request_number']) ?></a> (<?= e($gr['order_method']) ?>) <?php if (!empty($gr['pr_status'])): ?><span class="badge bg-info"><?= e($gr['pr_status']) ?></span><?php endif; ?><?php else: ?>—<?php endif; ?></div>
                    <div class="mb-2"><strong>Supplier:</strong> <a href="<?= \App\Core\Url::base() ?>/supplier/<?= $gr['supplier_id'] ?>" class="text-decoration-none fw-semibold" style="color:#1a3c5e;"><?= e($gr['supplier_name']) ?></a>
                        <?php if (!empty($gr['supplier_city'])): ?><div class="text-muted" style="font-size:0.78rem;"><?= e($gr['supplier_address'] ?? '') ?><?= $gr['supplier_city'] ? ', '.e($gr['supplier_city']) : '' ?> <?= e($gr['supplier_postcode'] ?? '') ?></div><?php endif; ?>
                    </div>
                    <div class="mb-2"><strong>Received Date:</strong> <?= ukDateGR($gr['received_date']) ?></div>
                    <div class="mb-2"><strong>Site:</strong> <?= e($gr['site_name'] ?? '—') ?><?php if (!empty($gr['site_code'])): ?> <span class="text-muted">(<?= e($gr['site_code']) ?>)</span><?php endif; ?></div>
                    <div class="mb-2"><strong>Received By:</strong> <?= e($gr['received_by_name'] ?? '—') ?></div>
                    <div class="mb-2"><strong>Created By:</strong> <?= e($gr['created_by_name'] ?? 'System') ?> on <?= ukDateGR($gr['created_at']) ?></div>
                </div>
                <div class="col-md-6">
                    <div class="mb-2"><strong>Supplier Invoice Ref:</strong> <?= e($gr['supplier_invoice_reference'] ?: '—') ?></div>
                    <div class="mb-2"><strong>Discrepancy Notes:</strong> <?= e($gr['discrepancy_notes'] ?: '—') ?></div>
                    <div class="mb-2"><strong>Notes:</strong> <?= e($gr['notes'] ?: '—') ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-card">
            <div class="section-heading">Status & Impact</div>
            <div style="font-size:0.84rem;">
                <div class="mb-2 d-flex justify-content-between"><span>Status:</span><?= $statusBadge[$gr['status']] ?? e($gr['status']) ?></div>
                <div class="mb-2 d-flex justify-content-between"><span>Lines:</span><strong><?= count($items) ?></strong></div>
                <div class="mb-2 d-flex justify-content-between"><span>Total Qty Received:</span><strong><?= number_format(array_sum(array_column($items,'quantity_received')),2) ?></strong></div>
                <div class="mb-2 d-flex justify-content-between"><span>Total Qty Accepted:</span><strong><?= number_format(array_sum(array_column($items,'quantity_accepted')),2) ?></strong></div>
                <div class="mb-2 d-flex justify-content-between"><span>Total Qty Rejected:</span><strong><?= number_format(array_sum(array_column($items,'quantity_rejected')),2) ?></strong></div>
            </div>
            <?php if (in_array($gr['status'], ['accepted','inspected'], true)): ?>
            <div class="alert alert-success mt-3 mb-0" style="font-size:0.78rem;"><i class="bi bi-check-circle me-1"></i>Accepted — stock_batches created with receipt movement, Purchase Request status auto-updated to part_received/fully_received, quantity_received tracked.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="section-heading">Receiving Lines — <?= count($items) ?> item(s)</div>
    <div class="table-responsive">
        <table class="table" style="font-size:0.83rem;">
            <thead><tr><th>Product</th><th>Batch #</th><th>Expiry</th><th>Qty Ordered</th><th>Qty Received</th><th>Qty Accepted</th><th>Qty Rejected</th><th>Storage</th><th>Notes</th></tr></thead>
            <tbody>
            <?php foreach ($items as $it): ?>
            <tr>
                <td><strong><?= e($it['product_name']) ?></strong><?php if (!empty($it['sku'])): ?><div class="text-muted" style="font-size:0.72rem;"><?= e($it['sku']) ?></div><?php endif; ?></td>
                <td class="fw-semibold"><?= e($it['batch_number']) ?></td>
                <td><?= ukDateGR($it['expiry_date']) ?></td>
                <td><?= number_format((float)$it['quantity_ordered'],2) ?></td>
                <td><?= number_format((float)$it['quantity_received'],2) ?></td>
                <td><span class="badge bg-success"><?= number_format((float)$it['quantity_accepted'],2) ?></span></td>
                <td><?php if ((float)$it['quantity_rejected']>0): ?><span class="badge bg-danger"><?= number_format((float)$it['quantity_rejected'],2) ?></span><div class="text-muted" style="font-size:0.70rem;"><?= e($it['rejection_reason'] ?? '') ?></div><?php else: ?><span class="badge bg-light text-dark border">0</span><?php endif; ?></td>
                <td><?= e($it['storage_location'] ?? '—') ?></td>
                <td><?= e($it['notes'] ?? '') ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (!empty($batchTrace)): ?>
<div class="form-card mb-3">
    <div class="section-heading">Batch Traceability — <?= count($batchTrace) ?> batch(es) created via this GRN</div>
    <div class="table-responsive">
        <table class="table table-sm" style="font-size:0.80rem;">
            <thead><tr><th>Batch #</th><th>Product</th><th>Expiry</th><th>Qty Available</th><th>Status</th><th>Site</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($batchTrace as $b): ?>
            <tr>
                <td><a href="<?= \App\Core\Url::base() ?>/batch/<?= $b['id'] ?>" class="fw-semibold text-decoration-none"><?= e($b['batch_number']) ?></a></td>
                <td><?= e($b['product_name'] ?? '—') ?></td>
                <td><?= ukDateGR($b['expiry_date']) ?></td>
                <td><?= number_format((float)$b['quantity_available'],2) ?></td>
                <td><span class="badge bg-success"><?= e($b['status']) ?></span></td>
                <td><?= e($b['site'] ?? '—') ?></td>
                <td><a href="<?= \App\Core\Url::base() ?>/batch/<?= $b['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="alert alert-info mb-0 mt-3" style="font-size:0.78rem;"><i class="bi bi-info-circle me-1"></i>These batches were auto-created from this GRN with receipt movement. They are now available for allocation to Sales Orders → Dispatch → Recall Trace.</div>
</div>
<?php endif; ?>

<?php $nextStatuses = $nextStatuses ?? []; ?>
<?php if (hasAccess('goods_receivings', 'edit') && !empty($nextStatuses)): ?>
<div class="form-card mt-3">
    <div class="section-heading">Advance status</div>
    <p class="small text-muted mb-2">Forward path only. Accept requires e-sign and creates stock batches. Void uses SoftLifecycle.</p>
    <?php foreach ($nextStatuses as $to): ?>
      <?php if ($to === 'accepted'): ?>
      <form method="POST" class="mb-2 border rounded p-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="<?= e($to) ?>">
        <p class="small mb-2">→ <strong><?= e(GoodsReceiving::STATUSES[$to] ?? $to) ?></strong> — electronic signature required (creates stock).</p>
        <?php $esignSignatures = $esignSignatures ?? []; require __DIR__ . '/../partials/esign_fields.php'; ?>
        <button class="btn btn-sm btn-success w-100">→ <?= e(GoodsReceiving::STATUSES[$to] ?? $to) ?></button>
      </form>
      <?php else: ?>
      <form method="POST" class="mb-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="<?= e($to) ?>">
        <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(GoodsReceiving::STATUSES[$to] ?? $to) ?></button>
      </form>
      <?php endif; ?>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="d-flex justify-content-end gap-2 mt-3">
    <a href="<?= \App\Core\Url::base() ?>/goods-receiving" class="btn btn-outline-secondary">Back to List</a>
    <?php if (hasAccess('goods_receivings','edit') && !in_array($gr['status'],['accepted','inspected','quarantined','rejected','void'], true)): ?>
    <a href="<?= \App\Core\Url::base() ?>/goods-receiving/<?= $id ?>/edit" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit GRN</a>
    <?php endif; ?>
</div>
