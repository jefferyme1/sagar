<?php use App\Models\PremisesEquipment;
$allowedStatuses = $allowedStatuses ?? array_keys(PremisesEquipment::CREATE_STATUSES);
?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<?php if(!empty($errors)): ?><div class="alert alert-danger">Please fix required fields.<?php if (!empty($errors['status'])): ?> <?= e($errors['status']) ?><?php endif; ?></div><?php endif; ?>
<div class="form-card"><form method="POST"><?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-4"><label>Asset Name</label><input name="asset_name" class="form-control" value="<?= e($d['asset_name']??'') ?>"></div>
  <div class="col-md-3"><label>Type</label><select name="asset_type" class="form-select"><?php foreach(PremisesEquipment::ASSET_TYPES as $k=>$v): ?><option value="<?= e($k) ?>" <?= ($d['asset_type']??'')===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><label>Status</label>
    <select name="status" class="form-select <?= isset($errors['status'])?'is-invalid':'' ?>">
      <?php foreach($allowedStatuses as $k): ?>
      <option value="<?= e($k) ?>" <?= ($d['status']??'')===$k?'selected':'' ?>><?= e(PremisesEquipment::STATUSES[$k] ?? $k) ?></option>
      <?php endforeach; ?>
    </select>
    <div class="form-text">Use Advance on the view for further steps.</div>
  </div>
  <div class="col-md-2"><label>Cal Req</label><select name="calibration_required" class="form-select"><option value="1" <?= !empty($d['calibration_required'])?'selected':'' ?>>Yes</option><option value="0" <?= empty($d['calibration_required'])?'selected':'' ?>>No</option></select></div>
  <div class="col-md-3"><label>Serial</label><input name="serial_number" class="form-control" value="<?= e($d['serial_number']??'') ?>"></div>
  <div class="col-md-3"><label>Site <span class="text-danger">*</span></label><select name="site_id" class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>" required><option value="">— Select site —</option><?php foreach(($sites??[]) as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)($d['site_id']??0)===(int)$s['id']?'selected':'' ?>><?= e($s['site_name']) ?></option><?php endforeach; ?></select><?php if(isset($errors['site_id'])): ?><div class="invalid-feedback"><?= e($errors['site_id']) ?></div><?php endif; ?></div>
  <div class="col-md-3"><label>Location</label><input name="location" class="form-control" value="<?= e($d['location']??'') ?>"></div>
  <div class="col-md-3"><label>Make/Model</label><input name="make_model" class="form-control" value="<?= e($d['make_model']??'') ?>"></div>
  <div class="col-md-3"><label>Purchase Date</label><input type="date" name="purchase_date" class="form-control" value="<?= e(substr($d['purchase_date']??'',0,10)) ?>"></div>
  <div class="col-md-3"><label>Invoice</label><input name="purchase_invoice" class="form-control" value="<?= e($d['purchase_invoice']??'') ?>"></div>
  <div class="col-md-3"><label>Warranty Expiry</label><input type="date" name="warranty_expiry" class="form-control" value="<?= e(substr($d['warranty_expiry']??'',0,10)) ?>"></div>
  <div class="col-md-3"><label>Logger ID</label><input name="logger_id" class="form-control" value="<?= e($d['logger_id']??'') ?>"></div>
  <div class="col-md-3"><label>Qualification</label><input name="qualification_status" class="form-control" value="<?= e($d['qualification_status']??'') ?>"></div>
  <div class="col-md-3"><label>Mapping</label><input name="mapping_status" class="form-control" value="<?= e($d['mapping_status']??'') ?>"></div>
  <div class="col-md-3"><label>Service Date</label><input type="date" name="service_date" class="form-control" value="<?= e(substr($d['service_date']??'',0,10)) ?>"></div>
  <div class="col-md-3"><label>Contractor</label><select name="contractor_id" class="form-select"><option value="">— none —</option><?php foreach($contractors as $c): ?><option value="<?= $c['id'] ?>" <?= (int)($d['contractor_id']??0)===(int)$c['id']?'selected':'' ?>><?= e($c['contractor_name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-6"><label>Emergency Plan</label><textarea name="emergency_plan" class="form-control"><?= e($d['emergency_plan']??'') ?></textarea></div>
  <div class="col-md-6"><label>Notes</label><textarea name="notes" class="form-control"><?= e($d['notes']??'') ?></textarea></div>
</div>
<p class="small text-muted mt-3 mb-2">Removed / Sold may include an optional electronic signature.</p>
<?php $esignSignatures = $esignSignatures ?? []; $esignRequired = false; require __DIR__ . '/../partials/esign_fields.php'; ?>
<div class="mt-4 text-end"><a href="<?= \App\Core\Url::base() ?>/premises-equipment" class="btn btn-outline-secondary">Cancel</a><button class="btn btn-primary">Save</button></div>
</form></div>
