<?php
use App\Models\ValidationPack;
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div><h1><?= e($pageTitle) ?></h1></div>
  <a href="<?= \App\Core\Url::base() ?>/validation-pack" class="btn btn-outline-secondary">Back</a>
</div>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><?= e(implode(' ', array_values($errors))) ?></div><?php endif; ?>
<div class="alert alert-light border small">Internal validation evidence only — does not constitute MHRA approval or GDP certification.</div>
<div class="form-card">
  <form method="POST">
    <?php csrfField(); ?>
    <div class="row g-3">
      <div class="col-md-6"><label class="form-label">Title *</label><input name="title" class="form-control" required value="<?= e($d['title'] ?? '') ?>"></div>
      <div class="col-md-6"><label class="form-label">System under test *</label><input name="system_name" class="form-control" required value="<?= e($d['system_name'] ?? '') ?>"></div>
      <div class="col-md-4">
        <label class="form-label">Validation type</label>
        <select name="validation_type" class="form-select">
          <?php foreach (ValidationPack::TYPES as $k => $v): ?>
            <option value="<?= e($k) ?>" <?= ($d['validation_type'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4"><label class="form-label">Version under test</label><input name="version_under_test" class="form-control" value="<?= e($d['version_under_test'] ?? '') ?>"></div>
      <div class="col-md-4">
        <label class="form-label">Status</label>
        <select name="status" class="form-select">
          <?php foreach (ValidationPack::STATUS as $k => $v): if ($k === 'void' || $k === 'approved') continue; ?>
            <option value="<?= e($k) ?>" <?= ($d['status'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3"><label class="form-label">Period start</label><input type="date" name="period_start" class="form-control" value="<?= e(substr($d['period_start'] ?? '', 0, 10)) ?>"></div>
      <div class="col-md-3"><label class="form-label">Period end</label><input type="date" name="period_end" class="form-control" value="<?= e(substr($d['period_end'] ?? '', 0, 10)) ?>"></div>
      <div class="col-md-3">
        <label class="form-label">Prepared by</label>
        <select name="prepared_by" class="form-select">
          <option value="">—</option>
          <?php foreach ($users as $u): ?>
            <option value="<?= (int)$u['id'] ?>" <?= (int)($d['prepared_by'] ?? 0) === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">Site <span class="text-danger">*</span></label>
        <select name="site_id" class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>" required>
          <option value="">— Select site —</option>
          <?php foreach ($sites as $s): ?>
            <option value="<?= (int)$s['id'] ?>" <?= (int)($d['site_id'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['site_name']) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if (isset($errors['site_id'])): ?><div class="invalid-feedback"><?= e($errors['site_id']) ?></div><?php endif; ?>
      </div>
      <div class="col-md-6">
        <label class="form-label">Linked Change Control</label>
        <select name="change_control_id" class="form-select">
          <option value="">— Optional —</option>
          <?php foreach ($changeControls as $cc): ?>
            <option value="<?= (int)$cc['id'] ?>" <?= (int)($d['change_control_id'] ?? 0) === (int)$cc['id'] ? 'selected' : '' ?>><?= e($cc['change_number']) ?> — <?= e($cc['title'] ?? '') ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-12"><label class="form-label">Scope</label><textarea name="scope" class="form-control" rows="3"><?= e($d['scope'] ?? '') ?></textarea></div>
      <div class="col-12"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2"><?= e($d['notes'] ?? '') ?></textarea></div>
    </div>
    <div class="mt-4 text-end"><button class="btn btn-primary">Save</button></div>
  </form>
</div>
