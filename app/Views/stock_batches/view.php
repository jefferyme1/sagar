<?php
$statusBadge = ['available'=>'success','quarantined'=>'warning','sold'=>'secondary','transferred'=>'info','expired'=>'danger','damaged'=>'dark','dead_stock'=>'dark','recalled'=>'danger'];
$moveBadge   = ['receipt'=>'success','sale'=>'primary','transfer'=>'info','adjustment'=>'secondary','quarantine'=>'warning','release'=>'success','write_off'=>'dark','recall'=>'danger'];
function ukDateSBV(?string $d): string { if(!$d||$d==='0000-00-00') return '—'; try{return (new DateTime($d))->format('d/m/Y');}catch(Exception $e){return htmlspecialchars($d);} }
function ukDateTimeSBV(?string $d): string { if(!$d) return '—'; try{return (new DateTime($d))->format('d/m/Y H:i');}catch(Exception $e){return htmlspecialchars($d);} }
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-box-seam me-2"></i><?= e($batch['batch_number']) ?></h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/batch">Batch / Stock</a></li>
        <li class="breadcrumb-item active"><?= e($batch['batch_number']) ?></li>
    </ol></nav></div>
    <div class="d-flex gap-2">
        <?php if (hasAccess('stock_batches','edit')): ?>
        <a href="<?= \App\Core\Url::base() ?>/batch/<?= $id ?>/edit" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <?php endif; ?>
        <button class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print</button>
        <a href="<?= \App\Core\Url::base() ?>/batch" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

<?php if ($isExpired): ?><div class="alert alert-danger"><i class="bi bi-exclamation-octagon-fill me-2"></i><strong>BATCH EXPIRED</strong> — This batch expired on <?= ukDateSBV($batch['expiry_date']) ?>.<?= $batch['status']==='available'?' It is still marked available — consider quarantining or writing it off.':'' ?></div><?php endif; ?>
<?php if ($isExpiring && !$isExpired): ?><div class="alert alert-warning"><i class="bi bi-exclamation-triangle-fill me-2"></i><strong>Expiring Soon</strong> — This batch expires on <?= ukDateSBV($batch['expiry_date']) ?>.</div><?php endif; ?>
<?php if ($batch['status'] === 'recalled'): ?><div class="alert alert-danger"><i class="bi bi-radioactive me-2"></i><strong>RECALLED</strong> — <?= e($batch['status_reason'] ?: 'This batch has been recalled.') ?> <a href="<?= \App\Core\Url::base() ?>/batch/recall?product_id=<?= $batch['product_id'] ?>&batch_number=<?= rawurlencode($batch['batch_number']) ?>" class="alert-link">View full recall trace &raquo;</a></div><?php endif; ?>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="form-card mb-3">
            <div class="d-flex justify-content-between align-items-start mb-4">
                <div>
                    <h4 class="mb-0"><?= e($batch['product_name'] ?? '—') ?></h4>
                    <div class="text-muted"><?= e($batch['sku'] ?? '') ?> &middot; <?= e(ucwords(str_replace('_',' ',$batch['category'] ?? ''))) ?> <?= e($batch['form'] ?? '') ?> <?= e($batch['strength'] ?? '') ?></div>
                </div>
                <span class="badge bg-<?= $statusBadge[$batch['status']] ?? 'secondary' ?>" style="font-size:0.9rem;padding:0.5em 1em;"><?= e($statuses[$batch['status']] ?? ucfirst($batch['status'])) ?></span>
            </div>
            <div class="row mb-3" style="font-size:0.88rem;">
                <div class="col-sm-6">
                    <strong>Supplier:</strong><div><?php if ($batch['supplier_id']): ?><a href="<?= \App\Core\Url::base() ?>/supplier/<?= $batch['supplier_id'] ?>"><?= e($batch['supplier_name']) ?></a><?php else: ?>—<?php endif; ?></div>
                    <strong>Purchase Date:</strong><div class="text-muted"><?= ukDateSBV($batch['purchase_date']) ?></div>
                    <strong>Linked Purchase Invoice:</strong><div class="text-muted"><?= e($batch['linked_purchase_invoice'] ?: '—') ?></div>
                    <?php if ($batch['po_number']): ?><strong>Purchase Order:</strong><div class="text-muted"><?= e($batch['po_number']) ?></div><?php endif; ?>
                    <?php if ($batch['delivery_reference']): ?><strong>Delivery Record:</strong><div class="text-muted"><?= e($batch['delivery_reference']) ?></div><?php endif; ?>
                </div>
                <div class="col-sm-6">
                    <strong>Site / Storage:</strong><div class="text-muted"><?= e($batch['site_name'] ?? $batch['site_profile_name'] ?? '—') ?><?= !empty($batch['site_code']) ? ' <span class="text-muted">('.e($batch['site_code']).')</span>' : '' ?><?= $batch['storage_location'] ? ' — '.e($batch['storage_location']) : '' ?></div>
                    <strong>Quantity Received:</strong><div><?= number_format((float)$batch['quantity_received'],2) ?></div>
                    <strong>Quantity Available:</strong><div class="fw-bold"><?= number_format((float)$batch['quantity_available'],2) ?></div>
                </div>
            </div>
            <?php if ($batch['status_reason']): ?>
            <div class="mb-3"><strong>Status Reason:</strong><div class="text-muted mt-1" style="font-size:0.88rem;"><?= nl2br(e($batch['status_reason'])) ?></div></div>
            <?php endif; ?>
            <?php if ($batch['sold_to_customer']): ?>
            <div class="mb-3 p-3 bg-light rounded"><strong>Sold To:</strong> <?= e($batch['sold_to_customer']) ?> on <?= ukDateSBV($batch['sale_date']) ?>
                <?php if ($batch['linked_sales_invoice']): ?> &middot; Sales Invoice: <?= e($batch['linked_sales_invoice']) ?><?php endif; ?>
                <?php if ($batch['linked_dispatch_reference']): ?> &middot; Dispatch Ref: <?= e($batch['linked_dispatch_reference']) ?><?php endif; ?>
            </div>
            <?php endif; ?>
            <?php if ($batch['notes']): ?>
            <div class="mb-3"><strong>Notes:</strong><div class="text-muted mt-1" style="font-size:0.88rem;white-space:pre-wrap;"><?= e($batch['notes']) ?></div></div>
            <?php endif; ?>
        </div>

        <div class="table-card mb-3">
            <div class="card-header"><span><i class="bi bi-clock-history me-2"></i>Movement History (Audit Trail)</span></div>
            <div class="table-responsive">
                <table class="table" style="font-size:0.82rem;">
                    <thead><tr><th>Date/Time</th><th>Type</th><th>Qty Change</th><th>Reference</th><th>Notes</th><th>By</th><th></th></tr></thead>
                    <tbody>
                    <?php if (empty($movements)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No movements recorded.</td></tr>
                    <?php else: foreach ($movements as $m): ?>
                    <tr>
                        <td><?= ukDateTimeSBV($m['created_at']) ?></td>
                        <td><span class="badge bg-<?= $moveBadge[$m['movement_type']]??'secondary' ?>"><?= ucwords(str_replace('_',' ',$m['movement_type'])) ?></span></td>
                        <td class="<?= $m['quantity_change']<0?'text-danger':($m['quantity_change']>0?'text-success':'') ?> fw-semibold"><?= $m['quantity_change']>0?'+':'' ?><?= number_format((float)$m['quantity_change'],2) ?></td>
                        <td><?= e($m['reference'] ?: '—') ?></td>
                        <td><?= e($m['notes'] ?: '—') ?></td>
                        <td><?= e($m['created_by_name'] ?? '—') ?></td>
                        <td class="text-nowrap">
                          <?php if (hasAccess('stock_batches','edit') && ($batch['status'] ?? '') !== 'void'): ?>
                            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#voidMov<?= (int)$m['id'] ?>">Void</button>
                            <div class="modal fade" id="voidMov<?= (int)$m['id'] ?>" tabindex="-1">
                              <div class="modal-dialog"><div class="modal-content">
                                <form method="POST">
                                  <?php csrfField(); ?>
                                  <input type="hidden" name="void_movement_id" value="<?= (int)$m['id'] ?>">
                                  <div class="modal-header"><h5 class="modal-title">Void movement</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                  <div class="modal-body">
                                    <p class="small">Soft-voids this movement (never hard-deletes). If qty ≠ 0, a compensating reverse adjustment is posted so available quantity stays consistent.</p>
                                    <label class="form-label">Reason <span class="text-danger">*</span></label>
                                    <textarea name="void_reason" class="form-control" required rows="3"></textarea>
                                  </div>
                                  <div class="modal-footer">
                                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-danger">Void movement</button>
                                  </div>
                                </form>
                              </div></div>
                            </div>
                          <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if (hasAccess('stock_batches','edit')): ?>
        <div class="form-card">
            <div class="section-heading">Record Movement</div>
            <form method="POST" action="<?= \App\Core\Url::base() ?>/batch/<?= $id ?>/movement" class="row g-3">
                <?php csrfField(); ?>
                <div class="col-md-3"><label class="form-label">Movement Type</label>
                    <select class="form-select" name="movement_type" required>
                        <option value="sale">Sale</option>
                        <option value="transfer">Transfer (to another site)</option>
                        <option value="adjustment">Adjustment (correction)</option>
                        <option value="quarantine">Quarantine</option>
                        <option value="release">Release from Quarantine</option>
                        <option value="write_off">Write-off / Destroy</option>
                        <option value="recall">Recall</option>
                    </select>
                </div>
                <div class="col-md-2"><label class="form-label">Quantity</label><input type="number" step="0.01" min="0.01" class="form-control" name="quantity" required></div>
                <div class="col-md-3"><label class="form-label">Reference</label><input type="text" class="form-control" name="reference" placeholder="e.g. sales invoice / dispatch ref"></div>
                <div class="col-md-4"><label class="form-label">Sold To (if Sale)</label><input type="text" class="form-control" name="sold_to_customer" placeholder="Customer name"></div>
                <div class="col-12"><label class="form-label">Notes</label><textarea class="form-control" name="notes" rows="2"></textarea></div>
                <?php if (($batch['status'] ?? '') === 'quarantined'): ?>
                <div class="col-12 border rounded p-2 bg-light">
                    <p class="small mb-2 mb-0"><strong>Release from quarantine</strong> requires e-sign when Movement Type = Release.</p>
                    <?php $esignSignatures = $esignSignatures ?? []; $esignRequired = false; require __DIR__ . '/../partials/esign_fields.php'; ?>
                </div>
                <?php endif; ?>
                <div class="col-12 text-end"><button type="submit" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>Record Movement</button></div>
            </form>
        </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-4">
        <?php
          $nextStatuses = $nextStatuses ?? [];
          $canEditBatch = hasAccess('stock_batches', 'edit');
        ?>
        <?php if ($canEditBatch && !empty($nextStatuses)): ?>
        <div class="form-card mb-3">
            <div class="section-heading">Advance status</div>
            <p class="small text-muted mb-2">available↔quarantined; available→damaged/dead_stock/expired. Qty stays via Record Movement. Release from quarantine requires e-sign. Void uses SoftLifecycle.</p>
            <?php foreach ($nextStatuses as $to): ?>
              <?php if ($to === 'available' && ($batch['status'] ?? '') === 'quarantined'): ?>
              <form method="POST" class="mb-2 border rounded p-2">
                <?php csrfField(); ?>
                <input type="hidden" name="advance_status" value="available">
                <p class="small mb-2">→ <strong>Available</strong> — electronic signature required (quarantine release).</p>
                <input type="text" name="status_reason" class="form-control form-control-sm mb-2" placeholder="Release reason (optional)">
                <?php $esignSignatures = $esignSignatures ?? []; $esignRequired = true; require __DIR__ . '/../partials/esign_fields.php'; ?>
                <button class="btn btn-sm btn-success w-100">→ Available (e-sign)</button>
              </form>
              <?php else: ?>
              <form method="POST" class="mb-2">
                <?php csrfField(); ?>
                <input type="hidden" name="advance_status" value="<?= e($to) ?>">
                <input type="text" name="status_reason" class="form-control form-control-sm mb-1" placeholder="Status reason (optional)">
                <button class="btn btn-sm btn-outline-primary w-100">→ <?= e($statuses[$to] ?? $to) ?></button>
              </form>
              <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <div class="card mb-3">
            <div class="card-header"><span><i class="bi bi-calendar3 me-2"></i>Key Dates</span></div>
            <div class="card-body" style="font-size:0.86rem;">
                <div class="d-flex justify-content-between mb-2 <?= $isExpired?'text-danger':'' ?>"><span class="<?= $isExpired?'text-danger':($isExpiring?'text-warning':'text-muted') ?>">Expiry Date:</span><strong><?= ukDateSBV($batch['expiry_date']) ?></strong></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Purchase Date:</span><strong><?= ukDateSBV($batch['purchase_date']) ?></strong></div>
                <div class="d-flex justify-content-between"><span class="text-muted">Recorded:</span><strong><?= ukDateSBV($batch['created_at']) ?></strong></div>
            </div>
        </div>
        <div class="card mb-3">
            <div class="card-header"><span><i class="bi bi-box2-heart me-2"></i>Other Batches of This Product</span></div>
            <div class="card-body p-0">
                <?php if (empty($otherBatches)): ?>
                <div class="p-3 text-muted" style="font-size:0.85rem;">No other batches.</div>
                <?php else: ?>
                <ul class="list-group list-group-flush" style="font-size:0.82rem;">
                    <?php foreach ($otherBatches as $ob): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <a href="<?= \App\Core\Url::base() ?>/batch/<?= $ob['id'] ?>"><?= e($ob['batch_number']) ?></a>
                        <span class="text-muted"><?= ukDateSBV($ob['expiry_date']) ?> &middot; <?= number_format((float)$ob['quantity_available'],2) ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>
        <div class="card">
            <div class="card-body p-3" style="font-size:0.83rem;">
                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Created By:</span><span><?= e($batch['created_by_name']??'—') ?></span></div>
                <div class="d-flex justify-content-between"><span class="text-muted">Last Updated:</span><span><?= ukDateSBV($batch['updated_at']) ?></span></div>
            </div>
        </div>
    </div>
</div>
