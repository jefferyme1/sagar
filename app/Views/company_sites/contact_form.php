<div class="page-header">
  <div>
    <h1><?= e($pageTitle) ?></h1>
    <p class="text-muted mb-0">Site emergency contact. Site via site_id picker only (SoftLifecycle void on list).</p>
  </div>
  <a href="<?= \App\Core\Url::base() ?>/company-sites" class="btn btn-outline-secondary">Back</a>
</div>
<?php if (!empty($errors)): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<div class="form-card">
<form method="POST"><?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-4">
    <label class="form-label">Site <span class="text-danger">*</span></label>
    <select name="site_id" class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>" required>
      <option value="">— Select site —</option>
      <?php foreach (($sites ?? []) as $s): ?>
      <option value="<?= (int)$s['id'] ?>" <?= (int)($d['site_id'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>><?= e(($s['site_code'] ? $s['site_code'] . ' — ' : '') . $s['site_name']) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if (isset($errors['site_id'])): ?><div class="invalid-feedback d-block"><?= e($errors['site_id']) ?></div><?php endif; ?>
    <div class="form-text">Snapshot synced via applySiteId — picker only.</div>
  </div>
  <div class="col-md-4">
    <label class="form-label">Contact name <span class="text-danger">*</span></label>
    <input name="contact_name" class="form-control <?= isset($errors['contact_name'])?'is-invalid':'' ?>" value="<?= e($d['contact_name'] ?? '') ?>" maxlength="150" required>
  </div>
  <div class="col-md-4">
    <label class="form-label">Role <span class="text-danger">*</span></label>
    <input name="role" class="form-control <?= isset($errors['role'])?'is-invalid':'' ?>" value="<?= e($d['role'] ?? '') ?>" maxlength="100" required>
  </div>
  <div class="col-md-3"><label class="form-label">Phone</label><input name="phone" class="form-control" value="<?= e($d['phone'] ?? '') ?>" maxlength="50"></div>
  <div class="col-md-3"><label class="form-label">Mobile</label><input name="mobile" class="form-control" value="<?= e($d['mobile'] ?? '') ?>" maxlength="50"></div>
  <div class="col-md-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= e($d['email'] ?? '') ?>" maxlength="150"></div>
  <div class="col-md-3"><label class="form-label">Availability</label><input name="availability" class="form-control" value="<?= e($d['availability'] ?? '') ?>" maxlength="100" placeholder="e.g. 24/7"></div>
  <div class="col-12"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2"><?= e($d['notes'] ?? '') ?></textarea></div>
</div>
<div class="mt-4 text-end">
  <a href="<?= \App\Core\Url::base() ?>/company-sites" class="btn btn-outline-secondary">Cancel</a>
  <button class="btn btn-primary">Save</button>
</div>
</form>
</div>
