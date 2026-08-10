<?php
use App\Models\ExportHistory;
flash('flash_success'); flash('flash_error');
$st = (string)($row['status'] ?? 'generated');
$canEdit = hasAccess('export_history', 'edit');
$canVoid = hasAccess('export_history', 'delete');
$nextStatuses = $nextStatuses ?? [];
?>
<div class="page-header">
  <div>
    <h1><?= e($row['export_number']) ?></h1>
    <p class="text-muted mb-0"><?= e(ExportHistory::TYPES[$row['export_type']] ?? $row['export_type']) ?> · <?= e($row['export_format']) ?> · <?= e(ExportHistory::STATUS[$st] ?? $st) ?></p>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/export-history">Back</a>
    <?php if ($st !== 'void'): ?>
    <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/export-history/<?= (int)$id ?>/edit">Edit</a>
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
        <dt class="col-sm-3">Module / Format</dt><dd class="col-sm-9"><?= e($row['module_slug']?:'—') ?> / <?= e($row['export_format']) ?></dd>
        <dt class="col-sm-3">File</dt><dd class="col-sm-9"><?= e($row['file_path']?:'—') ?></dd>
        <dt class="col-sm-3">Rows / Status</dt><dd class="col-sm-9"><?= (int)$row['row_count'] ?> / <?= e(ExportHistory::STATUS[$st] ?? $st) ?><?php if (!empty($row['status_changed_at'])): ?> <span class="text-muted small">(changed <?= e($row['status_changed_at']) ?>)</span><?php endif; ?></dd>
        <dt class="col-sm-3">Filters</dt><dd class="col-sm-9"><code><?= e($row['filters_json']?:'{}') ?></code></dd>
        <dt class="col-sm-3">Notes</dt><dd class="col-sm-9"><?= nl2br(e($row['notes']?:'—')) ?></dd>
      </dl>
    </div>
  </div>
  <div class="col-lg-4">
    <?php if ($canEdit && !empty($nextStatuses)): ?>
    <div class="form-card">
      <div class="section-heading">Advance status</div>
      <p class="small text-muted mb-2">generated→downloaded|sent|failed. Void uses SoftLifecycle.</p>
      <?php foreach ($nextStatuses as $to): ?>
      <form method="POST" class="mb-2 border rounded p-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="<?= e($to) ?>">
        <p class="small mb-1">→ <?= e(ExportHistory::STATUS[$to] ?? $to) ?></p>
        <button class="btn btn-sm btn-outline-primary w-100">Advance</button>
      </form>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if ($canVoid && $st !== 'void'): ?>
    <div class="form-card mt-2">
      <form method="POST" onsubmit="var r=prompt('Void export?\nMandatory reason:'); if(!r||!r.trim()){alert('Reason required');return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;">
        <?php csrfField(); ?>
        <input type="hidden" name="void_id" value="<?= (int)$id ?>">
        <input type="hidden" name="void_reason" value="">
        <button type="submit" class="btn btn-sm btn-outline-warning w-100">Void</button>
      </form>
    </div>
    <?php endif; ?>
  </div>
</div>
