<?php
function ukDateP(?string $d): string {
    if (!$d || $d === '0000-00-00') return '—';
    try { return (new DateTime($d))->format('d/m/Y'); } catch (Exception $e) { return e($d); }
}
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div>
        <h1><i class="bi bi-capsule me-2"></i><?= e($prod['name']) ?><?php if (trim((string)($prod['pack_size'] ?? '')) !== ''): ?> <span class="text-muted fw-normal">(<?= e($prod['pack_size']) ?>)</span><?php endif; ?></h1>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/product">Products</a></li>
            <li class="breadcrumb-item active"><?= e($prod['name']) ?></li>
        </ol></nav>
    </div>
    <div class="d-flex gap-2">
        <?php if (hasAccess('products', 'edit')): ?>
        <a href="<?= \App\Core\Url::base() ?>/product/<?= $id ?>/edit" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <?php endif; ?>
        <a href="<?= \App\Core\Url::base() ?>/product" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

<?php if ($isOut): ?>
<div class="alert alert-danger"><i class="bi bi-exclamation-octagon-fill me-2"></i><strong>OUT OF STOCK</strong> — This product has zero stock. Please create a Purchase Order.</div>
<?php elseif ($isLow): ?>
<div class="alert alert-warning"><i class="bi bi-exclamation-triangle-fill me-2"></i><strong>LOW STOCK</strong> — Available from batches (<?= number_format((float)$prod['available_qty'], 2) ?>) is at or below reorder level (<?= number_format((float)$prod['reorder_level'], 2) ?>).</div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="form-card mb-3">
            <div class="section-heading">Product Details</div>
            <div class="row g-3" style="font-size:0.88rem;">
                <div class="col-sm-6"><strong>Generic Name:</strong><div class="text-muted"><?= e($prod['generic_name'] ?? '—') ?></div></div>
                <div class="col-sm-6"><strong>Brand:</strong><div class="text-muted"><?= e($prod['brand'] ?? '—') ?></div></div>
                <div class="col-sm-6"><strong>Manufacturer:</strong><div class="text-muted"><?= e($prod['manufacturer'] ?? '—') ?></div></div>
                <div class="col-sm-6"><strong>Category:</strong><div><?= ucfirst(e($prod['category'])) ?></div></div>
                <div class="col-sm-4"><strong>Form:</strong><div class="text-muted"><?= e($prod['form'] ?? '—') ?></div></div>
                <div class="col-sm-4"><strong>Strength:</strong><div class="text-muted"><?= e($prod['strength'] ?? '—') ?></div></div>
                <div class="col-sm-4"><strong>Unit:</strong><div class="text-muted"><?= ucfirst(e($prod['unit'])) ?></div></div>
                <div class="col-sm-4"><strong>Pack Size:</strong><div class="text-muted"><?= trim((string)($prod['pack_size'] ?? '')) !== '' ? e($prod['pack_size']) : '—' ?></div></div>
                <div class="col-sm-4"><strong>SKU:</strong><div><code><?= e($prod['sku'] ?? '—') ?></code></div></div>
                <div class="col-sm-4"><strong>Barcode:</strong><div><code><?= e($prod['barcode'] ?? '—') ?></code></div></div>
                <div class="col-sm-4"><strong>Supplier:</strong><div><?php if ($prod['supplier_id']): ?><a href="<?= \App\Core\Url::base() ?>/supplier/<?= $prod['supplier_id'] ?>"><?= e($prod['supplier_name'] ?? '—') ?></a><?php else: ?>—<?php endif; ?></div></div>
                <div class="col-sm-6"><strong>Last Batch #:</strong><div><?= e($prod['last_batch_number'] ?? '—') ?></div></div>
                <div class="col-sm-6"><strong>Last Expiry Date:</strong><div><?= ukDateP($prod['last_expiry_date']) ?></div></div>
            </div>
        </div>
        <div class="form-card mb-3">
            <div class="section-heading">UK Regulatory</div>
            <div class="row g-3" style="font-size:0.88rem;">
                <div class="col-sm-6"><strong>Licence Number:</strong><div><?= e($prod['licence_number'] ?? '—') ?></div></div>
                <div class="col-sm-6"><strong>Controlled Drug Schedule:</strong><div>
                    <?php if ($prod['controlled_drug_schedule'] !== 'none'): ?>
                    <span class="badge bg-danger">Schedule <?= e($prod['controlled_drug_schedule']) ?></span>
                    <?php else: ?><span class="text-muted">None</span><?php endif; ?>
                </div></div>
                <div class="col-sm-6"><strong>Storage Profile:</strong><div>
                    <?php if (!empty($prod['storage_profile_label'])): ?>
                    <a href="<?= \App\Core\Url::base() ?>/storage-profile/<?= (int)($prod['storage_profile_id'] ?? 0) ?>"><?= e($prod['storage_profile_label']) ?></a>
                    <span class="text-muted">(<?= e($prod['storage_profile_code'] ?? '') ?>)</span>
                    <?php else: ?><span class="text-warning">Not assigned</span><?php endif; ?>
                </div></div>
                <div class="col-sm-6"><strong>Profile instructions:</strong><div class="text-muted" style="white-space:pre-wrap;"><?= e($prod['storage_profile_instructions'] ?: '—') ?></div></div>
                <div class="col-sm-4"><strong>Refrigeration Required:</strong><div><?= $prod['refrigeration_required'] ? '<span class="badge bg-info">Yes</span>' : '<span class="text-muted">No</span>' ?></div></div>
                <div class="col-sm-4"><strong>Cold Chain Required:</strong><div><?= $prod['cold_chain_required'] ? '<span class="badge bg-info">Yes</span>' : '<span class="text-muted">No</span>' ?></div></div>
                <div class="col-sm-4"><strong>Temp Range:</strong><div class="text-muted">
                    <?= $prod['min_temp_celsius'] !== null ? e($prod['min_temp_celsius']) . '°C' : '—' ?> to <?= $prod['max_temp_celsius'] !== null ? e($prod['max_temp_celsius']) . '°C' : '—' ?>
                </div></div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header"><span><i class="bi bi-boxes me-2"></i>Stock Status</span></div>
            <div class="card-body">
                <div class="text-center mb-3">
                    <div style="font-size:2.5rem;font-weight:700;color:<?= $isOut ? '#dc3545' : ($isLow ? '#ffc107' : '#198754') ?>;"><?= number_format((float)$prod['available_qty'], 2) ?></div>
                    <div class="text-muted" style="font-size:0.85rem;"><?= ucfirst(e($prod['unit'])) ?>s available (batches)</div>
                    <?php if ($isOut): ?><span class="badge bg-danger mt-1">OUT OF STOCK</span>
                    <?php elseif ($isLow): ?><span class="badge bg-warning text-dark mt-1">LOW STOCK</span>
                    <?php else: ?><span class="badge bg-success mt-1">OK</span><?php endif; ?>
                </div>
                <hr>
                <div class="d-flex justify-content-between mb-2" style="font-size:0.85rem;"><span class="text-muted">Reorder Level:</span><strong><?= number_format((float)$prod['reorder_level'], 2) ?></strong></div>
                <div class="d-flex justify-content-between mb-2" style="font-size:0.85rem;"><span class="text-muted">Reorder Qty:</span><strong><?= number_format((float)$prod['reorder_quantity'], 2) ?></strong></div>
                <div class="d-flex justify-content-between" style="font-size:0.85rem;"><span class="text-muted">Max Stock:</span><strong><?= $prod['max_stock'] !== null ? number_format((float)$prod['max_stock'], 2) : '—' ?></strong></div>
            </div>
        </div>
        <div class="card mb-3">
            <div class="card-header"><span><i class="bi bi-currency-pound me-2"></i>Pricing</span></div>
            <div class="card-body" style="font-size:0.88rem;">
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Cost Price:</span><strong>£<?= number_format((float)$prod['cost_price'], 2) ?></strong></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Selling Price:</span><strong>£<?= number_format((float)$prod['selling_price'], 2) ?></strong></div>
                <div class="d-flex justify-content-between"><span class="text-muted">VAT Rate:</span><strong><?= number_format((float)$prod['vat_rate'], 0) ?>%</strong></div>
                <?php if ($prod['cost_price'] > 0 && $prod['selling_price'] > 0): ?>
                <hr><div class="d-flex justify-content-between"><span class="text-muted">Margin:</span><strong class="text-success">£<?= number_format((float)$prod['selling_price'] - (float)$prod['cost_price'], 2) ?> (<?= number_format((($prod['selling_price'] - $prod['cost_price']) / $prod['cost_price']) * 100, 1) ?>%)</strong></div>
                <?php endif; ?>
            </div>
        </div>
        <div class="card mb-3">
            <div class="card-body p-3" style="font-size:0.83rem;">
                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Status:</span><span class="badge bg-<?= $prod['status'] === 'active' ? 'success' : ($prod['status'] === 'inactive' ? 'secondary' : 'dark') ?>"><?= e(\App\Models\Product::STATUSES[$prod['status']] ?? ucfirst($prod['status'])) ?></span></div>
                <?php if (!empty($prod['status_changed_at'])): ?>
                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Status changed:</span><span><?= e($prod['status_changed_at']) ?></span></div>
                <?php endif; ?>
                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Added:</span><span><?= ukDateP($prod['created_at']) ?></span></div>
                <div class="d-flex justify-content-between"><span class="text-muted">Updated:</span><span><?= ukDateP($prod['updated_at']) ?></span></div>
            </div>
        </div>
        <?php
        $nextStatuses = $nextStatuses ?? [];
        $canEdit = hasAccess('products', 'edit');
        if ($canEdit && !empty($nextStatuses)):
        ?>
        <div class="form-card mb-3">
            <div class="section-heading">Advance status</div>
            <p class="small text-muted mb-2">active↔inactive→discontinued. Stock is batch-derived. Void uses SoftLifecycle.</p>
            <?php foreach ($nextStatuses as $to): ?>
            <form method="POST" class="mb-2">
                <?php csrfField(); ?>
                <input type="hidden" name="advance_status" value="<?= e($to) ?>">
                <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(\App\Models\Product::STATUSES[$to] ?? $to) ?></button>
            </form>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
