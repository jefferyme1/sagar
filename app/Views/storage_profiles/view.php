<?php use App\Models\StorageProfile; flash('flash_success'); flash('flash_error');
$canEdit = hasAccess('storage_profiles', 'edit');
$nextStatuses = $nextStatuses ?? [];
?>
<div class="page-header">
  <div>
    <h1><i class="bi bi-<?= e($row['icon'] ?: 'thermometer-half') ?> me-2" style="color:<?= e($row['colour'] ?: '#0d6efd') ?>"></i><?= e($row['label']) ?></h1>
    <p class="text-muted mb-0"><code><?= e($row['code']) ?></code> · <?= e(StorageProfile::STATUSES[$row['status']] ?? $row['status']) ?> · Used by <?= (int)$usage ?> product<?= (int)$usage !== 1 ? 's' : '' ?></p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= \App\Core\Url::base() ?>/storage-profile" class="btn btn-outline-secondary">Back</a>
    <?php if ($canEdit && ($row['status'] ?? '') !== 'void'): ?>
    <a href="<?= \App\Core\Url::base() ?>/storage-profile/<?= (int)$id ?>/edit" class="btn btn-primary">Edit</a>
    <?php endif; ?>
  </div>
</div>
<?php if (($row['status'] ?? '') === 'void'): ?>
<div class="alert alert-secondary">Voided<?= !empty($row['void_reason']) ? ': ' . e($row['void_reason']) : '' ?>. Retained for audit; cannot be selected on new products.</div>
<?php endif; ?>
<div class="row g-3">
  <div class="col-lg-8">
    <div class="form-card">
      <dl class="row mb-0" style="font-size:0.9rem;">
        <dt class="col-sm-3">Temp band</dt>
        <dd class="col-sm-9"><?= e($row['min_temp_celsius'] ?? '—') ?> °C → <?= e($row['max_temp_celsius'] ?? '—') ?> °C</dd>
        <dt class="col-sm-3">Alarm band</dt>
        <dd class="col-sm-9"><?= e($row['alarm_low_celsius'] ?? '—') ?> / <?= e($row['alarm_high_celsius'] ?? '—') ?></dd>
        <dt class="col-sm-3">Source</dt>
        <dd class="col-sm-9"><?= e($row['source_reference'] ?: '—') ?></dd>
        <dt class="col-sm-3">Instructions</dt>
        <dd class="col-sm-9" style="white-space:pre-wrap;"><?= e($row['special_instructions'] ?: '—') ?></dd>
      </dl>
    </div>
  </div>
  <div class="col-lg-4">
    <?php if ($canEdit && !empty($nextStatuses)): ?>
    <div class="form-card">
      <div class="section-heading">Advance status</div>
      <p class="small text-muted mb-2">Active ↔ Inactive. Void uses SoftLifecycle.</p>
      <?php foreach ($nextStatuses as $to): ?>
      <form method="POST" class="mb-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="<?= e($to) ?>">
        <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(StorageProfile::STATUSES[$to] ?? $to) ?></button>
      </form>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
