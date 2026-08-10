<?php use App\Models\TemperatureExcursion; ?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><?= e($pageTitle) ?></h1>
    <p class="text-muted mb-0">Link affected batches now. Quarantine and RP disposition happen on the record view.</p>
  </div>
  <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/temperature-excursion">Back</a>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="form-card">
<form method="POST">
<?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-3"><label class="form-label">Site *</label>
    <select name="site_id" class="form-select <?= isset($errors['site_id']) ? 'is-invalid' : '' ?>" required>
      <option value="">— Select site —</option>
      <?php foreach (($sites ?? []) as $st): ?>
      <option value="<?= (int)$st['id'] ?>" <?= (int)($d['site_id'] ?? 0) === (int)$st['id'] ? 'selected' : '' ?>><?= e($st['site_name']) ?><?= !empty($st['site_code']) ? ' (' . e($st['site_code']) . ')' : '' ?></option>
      <?php endforeach; ?>
    </select>
    <?php if (isset($errors['site_id'])): ?><div class="invalid-feedback d-block"><?= e($errors['site_id']) ?></div><?php endif; ?>
  </div>
  <div class="col-md-5"><label class="form-label">Area / Equipment *</label><input name="area_equipment" class="form-control" value="<?= e($d['area_equipment'] ?? '') ?>" required placeholder="Fridge 2 / Vehicle / Room"></div>
  <div class="col-md-4"><label class="form-label">Asset</label>
    <select name="asset_id" class="form-select">
      <option value="">—</option>
      <?php foreach ($assets as $a): ?>
      <option value="<?= (int)$a['id'] ?>" <?= (int)($d['asset_id'] ?? 0) === (int)$a['id'] ? 'selected' : '' ?>><?= e($a['asset_tag'] . ' — ' . $a['asset_name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="col-md-3"><label class="form-label">Logger ID</label><input name="logger_id" class="form-control" value="<?= e($d['logger_id'] ?? '') ?>"></div>
  <div class="col-md-3"><label class="form-label">Logger serial</label><input name="logger_serial" class="form-control" value="<?= e($d['logger_serial'] ?? '') ?>"></div>
  <div class="col-md-3"><label class="form-label">Storage requirement</label><input name="storage_requirement" class="form-control" value="<?= e($d['storage_requirement'] ?? '2-8C') ?>"></div>
  <div class="col-md-3"><label class="form-check mt-4"><input type="checkbox" class="form-check-input" name="logger_calibrated" value="1" <?= !empty($d['logger_calibrated']) ? 'checked' : '' ?>> Logger calibrated</label></div>

  <div class="col-md-3"><label class="form-label">Alarm low (°C)</label><input type="number" step="0.01" name="alarm_threshold_low" class="form-control" value="<?= e($d['alarm_threshold_low'] ?? '') ?>"></div>
  <div class="col-md-3"><label class="form-label">Alarm high (°C)</label><input type="number" step="0.01" name="alarm_threshold_high" class="form-control" value="<?= e($d['alarm_threshold_high'] ?? '') ?>"></div>
  <div class="col-md-3"><label class="form-label">Detected at *</label><input type="datetime-local" name="detected_at" class="form-control" value="<?= e($d['detected_at'] ?? '') ?>" required></div>
  <div class="col-md-3"><label class="form-label">Detection method</label>
    <select name="detection_method" class="form-select">
      <?php foreach ($detectionMethods as $k => $v): ?>
      <option value="<?= e($k) ?>" <?= ($d['detection_method'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="col-md-3"><label class="form-label">Excursion start *</label><input type="datetime-local" name="excursion_start" class="form-control" value="<?= e($d['excursion_start'] ?? '') ?>" required></div>
  <div class="col-md-3"><label class="form-label">Excursion end</label><input type="datetime-local" name="excursion_end" class="form-control" value="<?= e($d['excursion_end'] ?? '') ?>"></div>
  <div class="col-md-3"><label class="form-label">Min temp (°C) *</label><input type="number" step="0.01" name="min_temp" class="form-control" value="<?= e($d['min_temp'] ?? '') ?>" required></div>
  <div class="col-md-3"><label class="form-label">Max temp (°C) *</label><input type="number" step="0.01" name="max_temp" class="form-control" value="<?= e($d['max_temp'] ?? '') ?>" required></div>

  <div class="col-md-3"><label class="form-label">Affected readings</label><input type="number" name="affected_readings" class="form-control" value="<?= e($d['affected_readings'] ?? '0') ?>"></div>
  <div class="col-md-3"><label class="form-label">Status</label>
    <?php $allowedStatuses = $allowedStatuses ?? array_keys(\App\Models\TemperatureExcursion::CREATE_STATUSES); ?>
    <select name="status" class="form-select <?= isset($errors['status'])?'is-invalid':'' ?>">
      <?php foreach ($allowedStatuses as $k): ?>
      <option value="<?= e($k) ?>" <?= ($d['status'] ?? '') === $k ? 'selected' : '' ?>><?= e($statuses[$k] ?? $k) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if (isset($errors['status'])): ?><div class="invalid-feedback d-block"><?= e($errors['status']) ?></div><?php endif; ?>
    <div class="form-text">One step only. Prefer <strong>Advance status</strong> on the view. Close via RP disposition.</div>
  </div>
  <div class="col-md-6"><label class="form-label">Suspected cause</label><input name="suspected_cause" class="form-control" value="<?= e($d['suspected_cause'] ?? '') ?>"></div>

  <div class="col-12"><label class="form-label">Immediate action</label><textarea name="immediate_action" class="form-control" rows="2"><?= e($d['immediate_action'] ?? '') ?></textarea></div>
  <?php if ($id): ?>
  <div class="col-12"><label class="form-label">Root cause</label><textarea name="root_cause" class="form-control" rows="2"><?= e($d['root_cause'] ?? '') ?></textarea></div>
  <div class="col-md-6"><label class="form-check"><input type="checkbox" class="form-check-input" name="manufacturer_contacted" value="1" <?= !empty($d['manufacturer_contacted']) ? 'checked' : '' ?>> Manufacturer contacted</label></div>
  <div class="col-md-6"><label class="form-check"><input type="checkbox" class="form-check-input" name="supplier_contacted" value="1" <?= !empty($d['supplier_contacted']) ? 'checked' : '' ?>> Supplier contacted</label></div>
  <div class="col-12"><label class="form-label">Stability evidence</label><textarea name="stability_evidence" class="form-control" rows="2"><?= e($d['stability_evidence'] ?? '') ?></textarea></div>
  <div class="col-md-6"><label class="form-label">Quality impact</label><textarea name="quality_impact" class="form-control" rows="2"><?= e($d['quality_impact'] ?? '') ?></textarea></div>
  <div class="col-md-6"><label class="form-label">Patient safety impact</label><textarea name="patient_safety_impact" class="form-control" rows="2"><?= e($d['patient_safety_impact'] ?? '') ?></textarea></div>
  <?php endif; ?>
  <div class="col-12"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2"><?= e($d['notes'] ?? '') ?></textarea></div>
</div>

<hr class="my-4">
<h5>Affected batches *</h5>
<p class="text-muted small">Select every batch that may have been exposed. Stock is not saleable until RP disposition after quarantine.</p>
<?php if (!empty($errors['batches'])): ?><div class="text-danger small mb-2"><?= e($errors['batches']) ?></div><?php endif; ?>

<div id="batch-rows">
<?php
$selIds = [];
foreach ($selectedBatches as $sb) {
    $selIds[(int)($sb['batch_id'] ?? 0)] = $sb;
}
?>
<?php foreach ($availableBatches as $b):
    $bid = (int)$b['id'];
    $sel = $selIds[$bid] ?? null;
    $checked = $sel !== null;
?>
  <div class="row g-2 align-items-center mb-2 border-bottom pb-2">
    <div class="col-md-1">
      <input type="checkbox" class="form-check-input batch-check" name="batch_id[]" value="<?= $bid ?>" <?= $checked ? 'checked' : '' ?> data-row="<?= $bid ?>">
    </div>
    <div class="col-md-5">
      <strong><?= e($b['product_name'] ?: 'Product') ?></strong>
      <br><small><?= e($b['batch_number']) ?> · Exp <?= e($b['expiry_date']) ?> · <?= e($b['status']) ?> · Qty <?= e($b['quantity_available']) ?></small>
    </div>
    <div class="col-md-3">
      <input type="number" step="0.01" name="quantity_affected[]" class="form-control form-control-sm" placeholder="Qty affected" value="<?= e($sel['quantity_affected'] ?? $b['quantity_available']) ?>" <?= $checked ? '' : 'disabled' ?> data-qty="<?= $bid ?>">
    </div>
    <div class="col-md-3">
      <input name="batch_storage_location[]" class="form-control form-control-sm" placeholder="Location" value="<?= e($sel['storage_location'] ?? $b['storage_location'] ?? '') ?>" <?= $checked ? '' : 'disabled' ?> data-loc="<?= $bid ?>">
    </div>
  </div>
<?php endforeach; ?>
<?php if (empty($availableBatches)): ?>
  <p class="text-muted">No available or quarantined batches found.</p>
<?php endif; ?>
</div>

<div class="mt-4 text-end">
  <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/temperature-excursion">Cancel</a>
  <button class="btn btn-primary">Save Excursion</button>
</div>
</form>
</div>

<script>
document.querySelectorAll('.batch-check').forEach(function(cb){
  cb.addEventListener('change', function(){
    var id = this.getAttribute('data-row');
    var qty = document.querySelector('[data-qty="'+id+'"]');
    var loc = document.querySelector('[data-loc="'+id+'"]');
    if (qty) qty.disabled = !this.checked;
    if (loc) loc.disabled = !this.checked;
  });
});
// Ensure unchecked boxes do not submit empty array holes — rebuild before submit
document.querySelector('form').addEventListener('submit', function(){
  document.querySelectorAll('.batch-check').forEach(function(cb){
    if (!cb.checked) {
      var id = cb.getAttribute('data-row');
      var qty = document.querySelector('[data-qty="'+id+'"]');
      var loc = document.querySelector('[data-loc="'+id+'"]');
      if (qty) qty.disabled = true;
      if (loc) loc.disabled = true;
      cb.disabled = true; // prevent submitting unchecked values
    }
  });
});
</script>
