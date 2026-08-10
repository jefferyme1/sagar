<?php
use App\Models\TaxCategory;
$allowedStatuses = $allowedStatuses ?? array_keys(TaxCategory::CREATE_STATUSES);
flash('flash_error');
?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<div class="form-card">
<form method="POST"><?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-5">
    <label>Name</label>
    <input name="name" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" value="<?= e($d['name'] ?? '') ?>">
    <?php if (!empty($errors['name'])): ?><div class="invalid-feedback d-block"><?= e($errors['name']) ?></div><?php endif; ?>
  </div>
  <div class="col-md-2">
    <label>Sort Order</label>
    <input type="number" name="sort_order" class="form-control" value="<?= e($d['sort_order'] ?? '0') ?>">
  </div>
  <div class="col-md-3">
    <label>Status</label>
    <select name="status" class="form-select <?= isset($errors['status']) ? 'is-invalid' : '' ?>">
      <?php foreach ($allowedStatuses as $k): ?>
      <option value="<?= e($k) ?>" <?= ($d['status'] ?? '') === $k ? 'selected' : '' ?>><?= e(TaxCategory::STATUSES[$k] ?? $k) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if (!empty($errors['status'])): ?><div class="invalid-feedback d-block"><?= e($errors['status']) ?></div><?php endif; ?>
    <div class="form-text">Illegal jumps blocked — use Advance on the view.</div>
  </div>
  <div class="col-12">
    <label>Description</label>
    <textarea name="description" class="form-control"><?= e($d['description'] ?? '') ?></textarea>
  </div>
</div>
<div class="mt-4 text-end"><button class="btn btn-primary">Save</button></div>
</form>
</div>
