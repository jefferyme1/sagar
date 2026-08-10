<?php
use App\Models\EvidenceAttachment;
flash('flash_success'); flash('flash_error');
$canEdit = hasAccess('evidence_attachments', 'edit');
$canVoid = hasAccess('evidence_attachments', 'delete');
$nextStatuses = $nextStatuses ?? [];
$st = (string)($row['status'] ?? 'active');
?>
<div class="page-header">
  <div>
    <h1><?= e($row['attachment_number']) ?></h1>
    <p class="text-muted mb-0"><?= e($row['title']) ?> · <?= e(EvidenceAttachment::STATUS[$st] ?? $st) ?></p>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/evidence-attachment">Back</a>
    <?php if ($canEdit && $st !== 'void'): ?>
    <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/evidence-attachment/<?= (int)$id ?>/edit">Edit</a>
    <?php endif; ?>
  </div>
</div>
<?php if ($st === 'void'): ?>
<div class="alert alert-secondary">Voided<?= !empty($row['void_reason']) ? ': ' . e($row['void_reason']) : '' ?>. Retained for audit.</div>
<?php endif; ?>
<div class="row g-3">
  <div class="col-lg-8">
    <div class="form-card">
      <dl class="row mb-0">
        <dt class="col-sm-3">Record</dt><dd class="col-sm-9"><?= e(EvidenceAttachment::RECORD_TYPES[$row['record_type']] ?? $row['record_type']) ?> #<?= e($row['record_id'] ?: '—') ?></dd>
        <dt class="col-sm-3">Category</dt><dd class="col-sm-9"><?= e(EvidenceAttachment::CATEGORIES[$row['category']] ?? $row['category']) ?></dd>
        <dt class="col-sm-3">Status</dt><dd class="col-sm-9"><?= e(EvidenceAttachment::STATUS[$st] ?? $st) ?><?php if (!empty($row['status_changed_at'])): ?> <span class="text-muted small">(changed <?= e($row['status_changed_at']) ?>)</span><?php endif; ?></dd>
        <dt class="col-sm-3">File</dt><dd class="col-sm-9"><a href="<?= e(fileUrl($row['file_path'])) ?>" target="_blank"><?= e($row['original_filename'] ?: basename($row['file_path'])) ?></a></dd>
        <dt class="col-sm-3">Uploaded By</dt><dd class="col-sm-9"><?= e($row['uploaded_by_name'] ?: '—') ?></dd>
        <dt class="col-sm-3">Notes</dt><dd class="col-sm-9"><?= nl2br(e($row['notes'] ?: '—')) ?></dd>
      </dl>
    </div>
  </div>
  <div class="col-lg-4">
    <?php if ($canEdit && !empty($nextStatuses)): ?>
    <div class="form-card">
      <div class="section-heading">Advance status</div>
      <p class="small text-muted mb-2">Path active→superseded. Void uses SoftLifecycle.</p>
      <?php foreach ($nextStatuses as $to): ?>
      <form method="POST" class="mb-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="<?= e($to) ?>">
        <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(EvidenceAttachment::STATUS[$to] ?? $to) ?></button>
      </form>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if ($canVoid && $st !== 'void'): ?>
    <div class="form-card mt-2">
      <form method="POST" onsubmit="var r=prompt('Void evidence?\nMandatory reason:'); if(!r||!r.trim()){alert('Reason required');return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;">
        <?php csrfField(); ?>
        <input type="hidden" name="void_id" value="<?= (int)$id ?>">
        <input type="hidden" name="void_reason" value="">
        <button type="submit" class="btn btn-sm btn-outline-warning w-100">Void</button>
      </form>
    </div>
    <?php endif; ?>
  </div>
</div>
