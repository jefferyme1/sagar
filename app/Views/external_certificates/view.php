<?php
use App\Models\ExternalCertificate;
flash('flash_success'); flash('flash_error');
$canEdit = hasAccess('external_certificates', 'edit');
$canVoid = hasAccess('external_certificates', 'void');
$nextStatuses = $nextStatuses ?? [];
$st = (string)($row['status'] ?? 'valid');
?>
<div class="page-header">
  <div>
    <h1><?= e($row['certificate_number']) ?></h1>
    <p class="text-muted mb-0"><?= e($row['user_name']) ?> · <?= e(ExternalCertificate::STATUS[$st] ?? $st) ?></p>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/external-certificate">Back</a>
    <?php if ($canEdit && $st !== 'void'): ?>
    <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/external-certificate/<?= (int)$id ?>/edit">Edit</a>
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
        <dt class="col-sm-3">Type</dt><dd class="col-sm-9"><?= e(ExternalCertificate::TYPES[$row['certificate_type']] ?? $row['certificate_type']) ?></dd>
        <dt class="col-sm-3">Issuing Body</dt><dd class="col-sm-9"><?= e($row['issuing_body']) ?></dd>
        <dt class="col-sm-3">Issue / Expiry</dt><dd class="col-sm-9"><?php
          $ecv = function ($d) { return (!$d || $d === '0000-00-00') ? '—' : e(date('d/m/Y', strtotime($d))); };
          echo $ecv($row['issue_date']) . ' / ' . $ecv($row['expiry_date']);
        ?></dd>
        <dt class="col-sm-3">Status</dt><dd class="col-sm-9"><?= e(ExternalCertificate::STATUS[$st] ?? $st) ?><?php if (!empty($row['status_changed_at'])): ?> <span class="text-muted small">(changed <?= e($row['status_changed_at']) ?>)</span><?php endif; ?></dd>
        <dt class="col-sm-3">File</dt><dd class="col-sm-9"><?= e($row['certificate_file'] ?: '—') ?></dd>
        <dt class="col-sm-3">Links</dt><dd class="col-sm-9">Matrix: <?= e($row['matrix_title'] ?: '—') ?> · Record: <?= e($row['record_title'] ?: '—') ?></dd>
        <dt class="col-sm-3">Notes</dt><dd class="col-sm-9"><?= nl2br(e($row['notes'] ?: '—')) ?></dd>
      </dl>
    </div>
  </div>
  <div class="col-lg-4">
    <?php if ($canEdit && !empty($nextStatuses)): ?>
    <div class="form-card">
      <div class="section-heading">Advance status</div>
      <p class="small text-muted mb-2">Path valid→expiring→expired; →superseded (e-sign optional). Void uses SoftLifecycle.</p>
      <?php foreach ($nextStatuses as $to): ?>
      <form method="POST" class="mb-2 border rounded p-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="<?= e($to) ?>">
        <p class="small mb-1">→ <?= e(ExternalCertificate::STATUS[$to] ?? $to) ?><?= $to === 'superseded' ? ' (e-sign optional)' : '' ?></p>
        <?php if ($to === 'superseded'): ?>
          <?php $esignSignatures = $esignSignatures ?? []; require __DIR__ . '/../partials/esign_fields.php'; ?>
        <?php endif; ?>
        <button class="btn btn-sm btn-outline-primary w-100">Advance</button>
      </form>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if ($canVoid && $st !== 'void'): ?>
    <div class="form-card mt-2">
      <form method="POST" onsubmit="var r=prompt('Void certificate?\nMandatory reason:'); if(!r||!r.trim()){alert('Reason required');return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;">
        <?php csrfField(); ?>
        <input type="hidden" name="void_id" value="<?= (int)$id ?>">
        <input type="hidden" name="void_reason" value="">
        <button type="submit" class="btn btn-sm btn-outline-warning w-100">Void</button>
      </form>
    </div>
    <?php endif; ?>
  </div>
</div>
