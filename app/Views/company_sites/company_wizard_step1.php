<?php
use App\Models\CompanySite;
flash('flash_error');
?>
<div class="page-header">
  <div>
    <h1><?= e($pageTitle) ?></h1>
    <p class="text-muted mb-0">Step 1 of 2 — choose company type, then enter legal details.</p>
  </div>
  <a href="<?= \App\Core\Url::base() ?>/company-sites" class="btn btn-outline-secondary">Back</a>
</div>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="form-card">
<form method="POST"><?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-6">
    <label class="form-label">Company name *</label>
    <input name="company_name" class="form-control <?= isset($errors['company_name'])?'is-invalid':'' ?>" value="<?= e($d['company_name']??'') ?>" required>
  </div>
  <div class="col-md-4">
    <label class="form-label">Company type *</label>
    <select name="company_type" class="form-select <?= isset($errors['company_type'])?'is-invalid':'' ?>" required>
      <?php foreach (CompanySite::COMPANY_TYPES as $k=>$v): ?>
      <option value="<?= e($k) ?>" <?= ($d['company_type']??'')===$k?'selected':'' ?>><?= e($v) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-2">
    <label class="form-label">Status</label>
    <select name="status" class="form-select">
      <?php foreach (CompanySite::COMPANY_CREATE_STATUSES as $k=>$v): ?>
      <option value="<?= e($k) ?>" <?= ($d['status']??'')===$k?'selected':'' ?>><?= e($v) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
</div>
<div class="mt-4 text-end">
  <a href="<?= \App\Core\Url::base() ?>/company-sites" class="btn btn-outline-secondary">Cancel</a>
  <button class="btn btn-primary">Continue to details →</button>
</div>
</form>
</div>
