<?php
use App\Models\FalsifiedMedicine;
$statusBadge=['open'=>'secondary','quarantined'=>'warning','rp_review'=>'info','mhra_notified'=>'danger','capa_required'=>'dark','closed'=>'success','void'=>'secondary'];
function ukDateFMV(?string $d): string { if(!$d||$d==='0000-00-00') return '—'; try{return (new DateTime($d))->format('d/m/Y');}catch(Exception $e){return e($d);} }
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header"><div><h1><i class="bi bi-shield-slash me-2"></i><?= e($case['case_number']) ?></h1><nav aria-label="breadcrumb"><ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li><li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/falsified-medicine">Falsified Medicines</a></li><li class="breadcrumb-item active"><?= e($case['case_number']) ?></li></ol></nav></div><div class="d-flex gap-2"><?php if(hasAccess('falsified_medicines','edit') && !in_array($case['status'],['closed','void'],true)): ?><a href="<?= \App\Core\Url::base() ?>/falsified-medicine/<?= (int)$id ?>/edit" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit</a><?php endif; ?><a href="<?= \App\Core\Url::base() ?>/falsified-medicine" class="btn btn-outline-secondary">Back</a></div></div>
<?php if(!in_array($case['status'],['closed','void'],true)): ?><div class="alert alert-danger"><i class="bi bi-exclamation-octagon-fill me-2"></i><strong>Active suspected falsified medicine case.</strong> Stock must stay quarantined until RP decision is complete.</div><?php endif; ?>
<div class="row g-3"><div class="col-lg-8"><div class="form-card"><div class="section-heading">Case Details</div><dl class="row mb-0"><dt class="col-sm-4">Product</dt><dd class="col-sm-8"><a href="<?= \App\Core\Url::base() ?>/product/<?= (int)$case['product_id'] ?>"><?= e($case['product_name']) ?></a><?= $case['sku']?' · '.e($case['sku']):'' ?></dd><dt class="col-sm-4">Batch</dt><dd class="col-sm-8"><a href="<?= \App\Core\Url::base() ?>/batch/<?= (int)$case['batch_id'] ?>"><?= e($case['batch_number']) ?></a> · Batch status: <strong><?= e($case['batch_status']) ?></strong></dd><dt class="col-sm-4">Site</dt><dd class="col-sm-8"><?= e($case['site_name'] ?? '—') ?><?php if (!empty($case['site_code'])): ?> (<?= e($case['site_code']) ?>)<?php endif; ?></dd><dt class="col-sm-4">Supplier</dt><dd class="col-sm-8"><?= e($case['supplier_name'] ?: '—') ?></dd><dt class="col-sm-4">Suspicion Reason</dt><dd class="col-sm-8"><?= nl2br(e($case['suspicion_reason'])) ?></dd><dt class="col-sm-4">Quarantine Decision</dt><dd class="col-sm-8"><?= e(FalsifiedMedicine::DECISIONS[$case['quarantine_decision']] ?? $case['quarantine_decision']) ?></dd><dt class="col-sm-4">Status</dt><dd class="col-sm-8"><span class="badge bg-<?= $statusBadge[$case['status']]??'secondary' ?>"><?= e(FalsifiedMedicine::STATUSES[$case['status']] ?? $case['status']) ?></span></dd><dt class="col-sm-4">Linked CAPA</dt><dd class="col-sm-8"><?php if($case['capa_id']): ?><a href="<?= \App\Core\Url::base() ?>/capa/<?= (int)$case['capa_id'] ?>"><?= e($case['capa_number']) ?></a><?php else: ?>—<?php endif; ?></dd></dl></div></div><div class="col-lg-4"><div class="form-card"><div class="section-heading">RP / MHRA</div><dl class="row mb-0"><dt class="col-5">RP Review</dt><dd class="col-7"><?= e($case['rp_review_by_name'] ?: 'Pending') ?><?php if($case['rp_review_date']): ?><div class="text-muted"><?= ukDateFMV($case['rp_review_date']) ?></div><?php endif; ?></dd><dt class="col-5">RP Decision</dt><dd class="col-7"><?= e($case['rp_decision'] ?: '—') ?></dd><dt class="col-5">MHRA Required</dt><dd class="col-7"><?= $case['mhra_notification_required']?'Yes':'No' ?></dd><dt class="col-5">MHRA Ref</dt><dd class="col-7"><?= e($case['mhra_notification_reference'] ?: '—') ?></dd><dt class="col-5">MHRA Date</dt><dd class="col-7"><?= ukDateFMV($case['mhra_notification_date']) ?></dd></dl></div><div class="form-card mt-3"><div class="section-heading">Evidence</div><p><?php if($case['evidence_file']): ?><a href="<?= \App\Core\Url::base() ?>/<?= e($case['evidence_file']) ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-download me-1"></i>Evidence</a><?php else: ?>No evidence file.<?php endif; ?></p><p class="mb-0"><?php if($case['photos_file']): ?><a href="<?= \App\Core\Url::base() ?>/<?= e($case['photos_file']) ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-image me-1"></i>Photos</a><?php else: ?>No photos file.<?php endif; ?></p></div></div></div>

<?php $nextStatuses = $nextStatuses ?? []; ?>
<?php if (hasAccess('falsified_medicines', 'edit') && !empty($nextStatuses)): ?>
<div class="form-card mt-3">
    <div class="section-heading">Advance status</div>
    <p class="small text-muted mb-2">Forward path only. MHRA-required cases must notify MHRA before CAPA/close. Void uses SoftLifecycle.</p>
    <?php foreach ($nextStatuses as $to): ?>
      <?php if ($to === 'closed'): ?>
      <form method="POST" class="mb-2 border rounded p-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="closed">
        <p class="small mb-2">→ <strong>Closed</strong> — electronic signature required.</p>
        <label class="form-label small mb-0">RP decision</label>
        <textarea name="rp_decision" class="form-control form-control-sm mb-2" rows="3" required><?= e($case['rp_decision'] ?? '') ?></textarea>
        <?php $esignSignatures = $esignSignatures ?? []; require __DIR__ . '/../partials/esign_fields.php'; ?>
        <button class="btn btn-sm btn-success w-100">→ Closed</button>
      </form>
      <?php else: ?>
      <form method="POST" class="mb-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="<?= e($to) ?>">
        <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(FalsifiedMedicine::STATUSES[$to] ?? $to) ?></button>
      </form>
      <?php endif; ?>
    <?php endforeach; ?>
</div>
<?php endif; ?>
