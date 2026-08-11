<?php
use App\Models\PremisesEquipment;
function pdate(?string $d){return (!$d||$d==='0000-00-00')?'—':e(date('d/m/Y',strtotime($d)));}
$canEdit = hasAccess('premises_equipment', 'edit');
$nextStatuses = $nextStatuses ?? [];
$terminal = in_array($asset['status'] ?? '', ['removed', 'sold', 'replaced'], true);
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><?= e($asset['asset_tag']) ?> — <?= e($asset['asset_name']) ?></h1>
    <p class="text-muted mb-0"><?= e($asset['site_name'] ?? '—') ?> / <?= e($asset['location']) ?> · <?= e(PremisesEquipment::STATUSES[$asset['status']] ?? $asset['status']) ?></p>
  </div>
  <div class="d-flex gap-2">
    <?php if ($canEdit && !$terminal): ?>
    <a href="<?= \App\Core\Url::base() ?>/premises-equipment/<?= (int)$id ?>/edit" class="btn btn-primary">Edit</a>
    <?php endif; ?>
    <a href="<?= \App\Core\Url::base() ?>/calibration/create?asset_id=<?= (int)$id ?>" class="btn btn-outline-primary">Add Calibration</a>
  </div>
</div>
<div class="row g-3">
  <div class="col-lg-7">
    <div class="form-card">
      <div class="section-heading">Asset Details</div>
      <dl class="row">
        <dt class="col-sm-4">Type</dt><dd class="col-sm-8"><?= e(PremisesEquipment::ASSET_TYPES[$asset['asset_type']] ?? $asset['asset_type']) ?></dd>
        <dt class="col-sm-4">Serial</dt><dd class="col-sm-8"><?= e($asset['serial_number']?:'—') ?></dd>
        <dt class="col-sm-4">Make/Model</dt><dd class="col-sm-8"><?= e($asset['make_model']?:'—') ?></dd>
        <dt class="col-sm-4">Qualification / Mapping</dt><dd class="col-sm-8"><?= e($asset['qualification_status']?:'—') ?> / <?= e($asset['mapping_status']?:'—') ?></dd>
        <dt class="col-sm-4">Logger</dt><dd class="col-sm-8"><?= e($asset['logger_id']?:'—') ?></dd>
        <dt class="col-sm-4">Status</dt><dd class="col-sm-8"><?= e(PremisesEquipment::STATUSES[$asset['status']] ?? $asset['status']) ?></dd>
        <dt class="col-sm-4">Emergency Plan</dt><dd class="col-sm-8"><?= nl2br(e($asset['emergency_plan']?:'—')) ?></dd>
      </dl>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="form-card">
      <div class="section-heading">Service / Purchase</div>
      <dl class="row mb-0">
        <dt class="col-5">Purchase</dt><dd class="col-7"><?= pdate($asset['purchase_date']) ?></dd>
        <dt class="col-5">Warranty</dt><dd class="col-7"><?= pdate($asset['warranty_expiry']) ?></dd>
        <dt class="col-5">Service Date</dt><dd class="col-7"><?= pdate($asset['service_date']) ?></dd>
        <dt class="col-5">Contractor</dt><dd class="col-7"><?= e($asset['contractor_name']?:'—') ?></dd>
      </dl>
    </div>
    <?php if ($canEdit && !empty($nextStatuses)): ?>
    <div class="form-card mt-3">
      <div class="section-heading">Advance status</div>
      <p class="small text-muted mb-2">Forward path only. Removed/Sold may include optional e-sign. Hard delete disabled.</p>
      <?php foreach ($nextStatuses as $to): ?>
        <?php if (in_array($to, ['removed', 'sold'], true)): ?>
        <form method="POST" class="mb-2 border rounded p-2">
          <?php csrfField(); ?>
          <input type="hidden" name="advance_status" value="<?= e($to) ?>">
          <p class="small mb-2">→ <strong><?= e(PremisesEquipment::STATUSES[$to] ?? $to) ?></strong> — e-sign optional.</p>
          <?php $esignSignatures = $esignSignatures ?? []; $esignRequired = false; require __DIR__ . '/../partials/esign_fields.php'; ?>
          <button class="btn btn-sm btn-outline-danger w-100">→ <?= e(PremisesEquipment::STATUSES[$to] ?? $to) ?></button>
        </form>
        <?php else: ?>
        <form method="POST" class="mb-2">
          <?php csrfField(); ?>
          <input type="hidden" name="advance_status" value="<?= e($to) ?>">
          <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(PremisesEquipment::STATUSES[$to] ?? $to) ?></button>
        </form>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
<div class="table-card mt-3"><div class="card-header">Calibration Certificates</div>
<table class="table"><thead><tr><th>Date</th><th>Next Due</th><th>Result</th><th>Contractor</th><th>Notes</th><th></th></tr></thead>
<tbody><?php foreach($calibrations as $c): ?><tr>
<td><?= pdate($c['calibration_date']) ?></td>
<td><?= pdate($c['next_due_date']) ?></td>
<td><?= e($c['result']) ?></td>
<td><?= e($c['contractor_name']?:'—') ?></td>
<td><?= e($c['notes']?:'—') ?></td>
<td class="text-end">
<?php if (($c['status'] ?? 'active') !== 'void'): ?>
  <?php
  $moduleSlug = 'premises_equipment';
  $recordId = (int)$c['id'];
  $recordLabel = 'Calibration #' . $c['id'] . ' ' . ($c['calibration_date'] ?? '');
  $voidButtonRequiredAction = 'void';
  require __DIR__ . '/../partials/void_button.php';
  unset($voidButtonRequiredAction);
  ?>
<?php endif; ?>
</td>
</tr><?php endforeach; ?></tbody></table></div>
