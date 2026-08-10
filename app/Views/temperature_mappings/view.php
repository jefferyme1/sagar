<?php
use App\Models\TemperatureMapping;
function tmv($d){return (!$d||$d==='0000-00-00')?'—':e(date('d/m/Y',strtotime($d)));}
$statusBadge = [
  'draft' => '<span class="badge bg-secondary">Draft</span>',
  'under_review' => '<span class="badge bg-warning text-dark">Under Review</span>',
  'approved' => '<span class="badge bg-success">Approved</span>',
  'failed' => '<span class="badge bg-danger">Failed</span>',
  'superseded' => '<span class="badge bg-dark">Superseded</span>',
  'void' => '<span class="badge bg-secondary">Void</span>',
];
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><?= e($row['mapping_number']) ?> <?= $statusBadge[$row['status']] ?? '' ?></h1>
    <p class="text-muted mb-0"><?= e($row['asset_tag'].' — '.$row['asset_name']) ?></p>
  </div>
  <div class="d-flex gap-2">
    <?php if (hasAccess('temperature_mappings','edit') && !in_array($row['status'], ['superseded','void'], true)): ?>
      <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/temperature-mapping/<?= (int)$id ?>/edit">Edit</a>
    <?php endif; ?>
    <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/temperature-mapping">Back</a>
  </div>
</div>
<div class="form-card">
  <dl class="row mb-0">
    <dt class="col-sm-3">Area</dt><dd class="col-sm-9"><?= e($row['fridge_area']) ?></dd>
    <dt class="col-sm-3">Mapping Date / Next Due</dt><dd class="col-sm-9"><?= tmv($row['mapping_date']) ?> / <?= tmv($row['next_mapping_due']) ?></dd>
    <dt class="col-sm-3">Result / Status</dt><dd class="col-sm-9"><?= e(TemperatureMapping::RESULTS[$row['result']] ?? $row['result']) ?> / <?= e(TemperatureMapping::STATUS[$row['status']] ?? $row['status']) ?></dd>
    <dt class="col-sm-3">Contractor</dt><dd class="col-sm-9"><?= e($row['contractor_name']?:'—') ?></dd>
    <dt class="col-sm-3">Approved By</dt><dd class="col-sm-9"><?= e($row['approved_by_name']?:'—') ?> on <?= tmv($row['approval_date']) ?></dd>
    <dt class="col-sm-3">Report</dt><dd class="col-sm-9"><?= e($row['mapping_report_file']?:'—') ?></dd>
    <dt class="col-sm-3">Notes</dt><dd class="col-sm-9"><?= nl2br(e($row['notes']?:'—')) ?></dd>
  </dl>
  <p class="small text-muted mt-3 mb-0"><i class="bi bi-info-circle me-1"></i>Next due is set by AARJAY risk assessment / SOP (and after significant change) — not a universal MHRA six-month remapping rule.</p>
</div>

<?php $nextStatuses = $nextStatuses ?? []; ?>
<?php if (hasAccess('temperature_mappings', 'edit') && !empty($nextStatuses)): ?>
<div class="form-card mt-3">
  <div class="section-heading">Advance status</div>
  <p class="small text-muted mb-2">Forward path only. Approve requires e-sign. Void uses SoftLifecycle.</p>
  <?php foreach ($nextStatuses as $to): ?>
    <?php if ($to === 'approved'): ?>
    <form method="POST" class="mb-2 border rounded p-2">
      <?php csrfField(); ?>
      <input type="hidden" name="advance_status" value="approved">
      <p class="small mb-2">→ <strong>Approved</strong> — electronic signature required.</p>
      <?php $esignSignatures = $esignSignatures ?? []; require __DIR__ . '/../partials/esign_fields.php'; ?>
      <button class="btn btn-sm btn-success w-100">→ Approved</button>
    </form>
    <?php else: ?>
    <form method="POST" class="mb-2">
      <?php csrfField(); ?>
      <input type="hidden" name="advance_status" value="<?= e($to) ?>">
      <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(TemperatureMapping::STATUS[$to] ?? $to) ?></button>
    </form>
    <?php endif; ?>
  <?php endforeach; ?>
</div>
<?php endif; ?>
