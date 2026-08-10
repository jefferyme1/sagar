<?php
use App\Models\TemperatureReview;
function tv($d){return (!$d||$d==='0000-00-00')?'—':e(date('d/m/Y',strtotime($d)));}
$statusBadge = [
  'draft' => '<span class="badge bg-secondary">Draft</span>',
  'reviewed' => '<span class="badge bg-info text-dark">Reviewed</span>',
  'deviation_required' => '<span class="badge bg-warning text-dark">Deviation Required</span>',
  'closed' => '<span class="badge bg-success">Closed</span>',
  'void' => '<span class="badge bg-secondary">Void</span>',
];
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><?= e($row['review_number']) ?> <?= $statusBadge[$row['status']] ?? '' ?></h1>
    <p class="text-muted mb-0"><?= e($row['site_name'] ?? $row['site_profile_name'] ?? '—') ?> · <?= e($row['asset_tag']?:'') ?></p>
  </div>
  <div class="d-flex gap-2">
    <?php if (hasAccess('temperature_reviews','edit') && !in_array($row['status'], ['closed','void'], true)): ?>
      <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/temperature-review/<?= (int)$id ?>/edit">Edit</a>
    <?php endif; ?>
    <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/temperature-review">Back</a>
  </div>
</div>
<div class="form-card">
  <dl class="row mb-0">
    <dt class="col-sm-3">Period</dt><dd class="col-sm-9"><?= tv($row['period_start']) ?> to <?= tv($row['period_end']) ?></dd>
    <dt class="col-sm-3">Min / Max</dt><dd class="col-sm-9"><?= number_format((float)$row['min_temp'],1) ?> / <?= number_format((float)$row['max_temp'],1) ?>°C</dd>
    <dt class="col-sm-3">Alarms</dt><dd class="col-sm-9"><?= (int)$row['alarm_count'] ?></dd>
    <dt class="col-sm-3">Status</dt><dd class="col-sm-9"><?= e(TemperatureReview::STATUS[$row['status']] ?? $row['status']) ?></dd>
    <dt class="col-sm-3">Reviewed By</dt><dd class="col-sm-9"><?= e($row['reviewed_by_name']?:'—') ?> on <?= tv($row['reviewed_date']) ?></dd>
    <dt class="col-sm-3">Deviation / CAPA</dt><dd class="col-sm-9"><?= e($row['deviation_number']?:'—') ?> / <?= e($row['capa_number']?:'—') ?></dd>
    <dt class="col-sm-3">Notes</dt><dd class="col-sm-9"><?= nl2br(e($row['notes']?:'—')) ?></dd>
  </dl>
</div>

<?php $nextStatuses = $nextStatuses ?? []; ?>
<?php if (hasAccess('temperature_reviews', 'edit') && !empty($nextStatuses)): ?>
<div class="form-card mt-3">
  <div class="section-heading">Advance status</div>
  <p class="small text-muted mb-2">Forward path only. Deviation-required reviews cannot close without a linked deviation. Close requires e-sign. Void uses SoftLifecycle.</p>
  <?php foreach ($nextStatuses as $to): ?>
    <?php if ($to === 'closed'): ?>
    <form method="POST" class="mb-2 border rounded p-2">
      <?php csrfField(); ?>
      <input type="hidden" name="advance_status" value="closed">
      <p class="small mb-2">→ <strong>Closed</strong> — electronic signature required.</p>
      <?php $esignSignatures = $esignSignatures ?? []; require __DIR__ . '/../partials/esign_fields.php'; ?>
      <button class="btn btn-sm btn-success w-100">→ Closed</button>
    </form>
    <?php else: ?>
    <form method="POST" class="mb-2">
      <?php csrfField(); ?>
      <input type="hidden" name="advance_status" value="<?= e($to) ?>">
      <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(TemperatureReview::STATUS[$to] ?? $to) ?></button>
    </form>
    <?php endif; ?>
  <?php endforeach; ?>
</div>
<?php endif; ?>
