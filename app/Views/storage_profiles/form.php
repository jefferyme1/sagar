<?php use App\Models\StorageProfile; flash('flash_error'); ?>
<div class="page-header"><div><h1><?= e($pageTitle) ?></h1></div>
<a href="<?= \App\Core\Url::base() ?>/storage-profile" class="btn btn-outline-secondary">Back</a></div>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="form-card">
<form method="POST"><?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-3"><label class="form-label">Code *</label><input name="code" class="form-control <?= isset($errors['code'])?'is-invalid':'' ?>" value="<?= e($d['code']??'') ?>" placeholder="refrigerated" required></div>
  <div class="col-md-5"><label class="form-label">Label *</label><input name="label" class="form-control <?= isset($errors['label'])?'is-invalid':'' ?>" value="<?= e($d['label']??'') ?>" required></div>
  <div class="col-md-2"><label class="form-label">Sort</label><input type="number" name="sort_order" class="form-control" value="<?= e($d['sort_order']??'0') ?>"></div>
  <div class="col-md-2"><label class="form-label">Status</label>
    <?php $allowedStatuses = $allowedStatuses ?? array_keys(StorageProfile::CREATE_STATUSES); ?>
    <select name="status" class="form-select <?= isset($errors['status']) ? 'is-invalid' : '' ?>">
      <?php foreach ($allowedStatuses as $k): ?>
      <option value="<?= e($k) ?>" <?= ($d['status']??'')===$k?'selected':'' ?>><?= e(StorageProfile::STATUSES[$k] ?? $k) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if (!empty($errors['status'])): ?><div class="invalid-feedback d-block"><?= e($errors['status']) ?></div><?php endif; ?>
  </div>
  <div class="col-md-3"><label class="form-label">Icon (Bootstrap)</label><input name="icon" class="form-control" value="<?= e($d['icon']??'thermometer-half') ?>"></div>
  <div class="col-md-3"><label class="form-label">Colour</label><input name="colour" type="color" class="form-control form-control-color" value="<?= e($d['colour']??'#0d6efd') ?>"></div>
  <div class="col-md-3"><label class="form-label">Min °C</label><input name="min_temp_celsius" type="number" step="0.1" class="form-control" value="<?= e($d['min_temp_celsius']??'') ?>"></div>
  <div class="col-md-3"><label class="form-label">Max °C</label><input name="max_temp_celsius" type="number" step="0.1" class="form-control <?= isset($errors['max_temp_celsius'])?'is-invalid':'' ?>" value="<?= e($d['max_temp_celsius']??'') ?>"></div>
  <div class="col-md-3"><label class="form-label">Alarm low °C</label><input name="alarm_low_celsius" type="number" step="0.1" class="form-control" value="<?= e($d['alarm_low_celsius']??'') ?>"></div>
  <div class="col-md-3"><label class="form-label">Alarm high °C</label><input name="alarm_high_celsius" type="number" step="0.1" class="form-control" value="<?= e($d['alarm_high_celsius']??'') ?>"></div>
  <div class="col-md-6"><label class="form-label">Source / SmPC reference</label><input name="source_reference" class="form-control" value="<?= e($d['source_reference']??'') ?>"></div>
  <div class="col-12"><label class="form-label">Special instructions</label><textarea name="special_instructions" class="form-control" rows="3"><?= e($d['special_instructions']??'') ?></textarea></div>
</div>
<div class="mt-4 text-end">
  <a href="<?= \App\Core\Url::base() ?>/storage-profile<?= $id?'/'.(int)$id:'' ?>" class="btn btn-outline-secondary">Cancel</a>
  <button class="btn btn-primary">Save Profile</button>
</div>
</form>
</div>
