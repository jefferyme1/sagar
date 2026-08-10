<?php use App\Models\DefectiveStock; $badge=['open'=>'secondary','quarantined'=>'warning','qa_review'=>'info','awaiting_disposal'=>'primary','disposed'=>'dark','released'=>'success','capa_required'=>'danger','closed'=>'success','void'=>'secondary']; function ukDateDSV(?string $d): string { if(!$d||$d==='0000-00-00')return '—'; try{return (new DateTime($d))->format('d/m/Y');}catch(Exception $e){return e($d);} } ?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header"><div><h1><i class="bi bi-box-seam me-2"></i><?= e($defect['defect_number']) ?></h1><nav aria-label="breadcrumb"><ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li><li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/defective-stock">Defective Stock</a></li><li class="breadcrumb-item active"><?= e($defect['defect_number']) ?></li></ol></nav></div><div class="d-flex gap-2"><?php if(hasAccess('defective_stock','edit') && !in_array($defect['status'],['closed','void'],true)): ?><a href="<?= \App\Core\Url::base() ?>/defective-stock/<?= (int)$id ?>/edit" class="btn btn-primary">Edit</a><?php endif; ?><a href="<?= \App\Core\Url::base() ?>/defective-stock" class="btn btn-outline-secondary">Back</a></div></div>
<?php if(!in_array($defect['status'],['closed','void','disposed','released'],true)): ?><div class="alert alert-warning"><i class="bi bi-exclamation-triangle-fill me-2"></i><strong>Active defective stock record.</strong> Keep stock quarantined until QA/RP decision, disposal, return or release is documented.</div><?php endif; ?>
<div class="row g-3"><div class="col-lg-8"><div class="form-card"><div class="section-heading">Defect Details</div><dl class="row mb-0"><dt class="col-sm-4">Product</dt><dd class="col-sm-8"><a href="<?= \App\Core\Url::base() ?>/product/<?= (int)$defect['product_id'] ?>"><?= e($defect['product_name']) ?></a></dd><dt class="col-sm-4">Batch</dt><dd class="col-sm-8"><a href="<?= \App\Core\Url::base() ?>/batch/<?= (int)$defect['batch_id'] ?>"><?= e($defect['batch_number']) ?></a> · status <?= e($defect['batch_status']) ?></dd><dt class="col-sm-4">Site</dt><dd class="col-sm-8"><?= e($defect['site_name'] ?? '—') ?><?php if (!empty($defect['site_code'])): ?> (<?= e($defect['site_code']) ?>)<?php endif; ?></dd><dt class="col-sm-4">Supplier</dt><dd class="col-sm-8"><?= e($defect['supplier_name']?:'—') ?></dd><dt class="col-sm-4">Reported Date</dt><dd class="col-sm-8"><?= ukDateDSV($defect['reported_date']) ?></dd><dt class="col-sm-4">Description</dt><dd class="col-sm-8"><?= nl2br(e($defect['damage_description'])) ?></dd><dt class="col-sm-4">Quarantine Decision</dt><dd class="col-sm-8"><?= e(DefectiveStock::DECISIONS[$defect['quarantine_decision']]??$defect['quarantine_decision']) ?></dd><dt class="col-sm-4">Status</dt><dd class="col-sm-8"><span class="badge bg-<?= $badge[$defect['status']]??'secondary' ?>"><?= e(DefectiveStock::STATUSES[$defect['status']]??$defect['status']) ?></span></dd></dl></div></div><div class="col-lg-4"><div class="form-card"><div class="section-heading">QA / Disposal</div><dl class="row mb-0"><dt class="col-5">QA Review</dt><dd class="col-7"><?= e($defect['qa_review_by_name']?:'Pending') ?><div class="text-muted"><?= ukDateDSV($defect['qa_review_date']) ?></div></dd><dt class="col-5">QA Decision</dt><dd class="col-7"><?= e($defect['qa_decision']?:'—') ?></dd><dt class="col-5">Disposal</dt><dd class="col-7"><?= $defect['disposal_required']?'Required':'No' ?></dd><dt class="col-5">Method</dt><dd class="col-7"><?= e($defect['disposal_method']?:'—') ?></dd><dt class="col-5">Reference</dt><dd class="col-7"><?= e($defect['disposal_reference']?:'—') ?></dd></dl></div><div class="form-card mt-3"><div class="section-heading">Links / Evidence</div><?php if($defect['deviation_id']): ?><p>Deviation: <a href="<?= \App\Core\Url::base() ?>/deviation/<?= (int)$defect['deviation_id'] ?>"><?= e($defect['deviation_number']) ?></a></p><?php endif; ?><?php if($defect['capa_id']): ?><p>CAPA: <a href="<?= \App\Core\Url::base() ?>/capa/<?= (int)$defect['capa_id'] ?>"><?= e($defect['capa_number']) ?></a></p><?php endif; ?><?php if($defect['photos_file']): ?><a href="<?= \App\Core\Url::base() ?>/<?= e($defect['photos_file']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">View Photos/Evidence</a><?php else: ?><p class="text-muted mb-0">No photo/evidence file.</p><?php endif; ?></div></div></div>

<?php $nextStatuses = $nextStatuses ?? []; ?>
<?php if (hasAccess('defective_stock', 'edit') && !empty($nextStatuses)): ?>
<div class="form-card mt-3">
    <div class="section-heading">Advance status</div>
    <p class="small text-muted mb-2">Forward path only. Dispose/release/close require e-sign. Void uses SoftLifecycle.</p>
    <?php foreach ($nextStatuses as $to): ?>
      <?php if (in_array($to, ['closed', 'disposed', 'released'], true)): ?>
      <form method="POST" class="mb-2 border rounded p-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="<?= e($to) ?>">
        <p class="small mb-2">→ <strong><?= e(DefectiveStock::STATUSES[$to] ?? $to) ?></strong> — electronic signature required.</p>
        <?php if ($to === 'disposed'): ?>
        <label class="form-label small mb-0">Disposal method</label>
        <input type="text" name="disposal_method" class="form-control form-control-sm mb-2" value="<?= e($defect['disposal_method'] ?? '') ?>" required>
        <label class="form-label small mb-0">Disposal reference</label>
        <input type="text" name="disposal_reference" class="form-control form-control-sm mb-2" value="<?= e($defect['disposal_reference'] ?? '') ?>">
        <label class="form-label small mb-0">Disposal date</label>
        <input type="date" name="disposal_date" class="form-control form-control-sm mb-2" value="<?= e(substr((string)($defect['disposal_date'] ?? date('Y-m-d')), 0, 10)) ?>">
        <?php else: ?>
        <label class="form-label small mb-0">QA decision</label>
        <textarea name="qa_decision" class="form-control form-control-sm mb-2" rows="3" required><?= e($defect['qa_decision'] ?? '') ?></textarea>
        <?php endif; ?>
        <?php $esignSignatures = $esignSignatures ?? []; require __DIR__ . '/../partials/esign_fields.php'; ?>
        <button class="btn btn-sm btn-success w-100">→ <?= e(DefectiveStock::STATUSES[$to] ?? $to) ?></button>
      </form>
      <?php else: ?>
      <form method="POST" class="mb-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="<?= e($to) ?>">
        <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(DefectiveStock::STATUSES[$to] ?? $to) ?></button>
      </form>
      <?php endif; ?>
    <?php endforeach; ?>
</div>
<?php endif; ?>
