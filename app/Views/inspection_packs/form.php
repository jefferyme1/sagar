<?php
use App\Models\InspectionPack;
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div><h1><?= e($pageTitle) ?></h1></div>
  <a href="<?= \App\Core\Url::base() ?>/inspection-pack" class="btn btn-outline-secondary">Back</a>
</div>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><?= e(implode(' ', array_values($errors))) ?></div><?php endif; ?>
<div class="form-card">
  <form method="POST">
    <?php csrfField(); ?>
    <div class="row g-3">
      <div class="col-md-6"><label class="form-label">Title</label><input name="title" class="form-control" value="<?= e($d['title'] ?? '') ?>" required></div>
      <div class="col-md-6"><label class="form-label">Context</label><input name="inspection_context" class="form-control" value="<?= e($d['inspection_context'] ?? '') ?>"></div>
      <div class="col-md-3"><label class="form-label">Period Start</label><input type="date" name="period_start" class="form-control" value="<?= e(substr($d['period_start'] ?? '', 0, 10)) ?>"></div>
      <div class="col-md-3"><label class="form-label">Period End</label><input type="date" name="period_end" class="form-control" value="<?= e(substr($d['period_end'] ?? '', 0, 10)) ?>"></div>
      <div class="col-md-3">
        <label class="form-label">Prepared By</label>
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
          <?php foreach (($sites ?? []) as $st): ?>
            <option value="<?= (int)$st['id'] ?>" <?= (int)($d['site_id'] ?? 0)===(int)$st['id']?'selected':'' ?>><?= e($st['site_name']) ?><?= !empty($st['site_code']) ? ' ('.e($st['site_code']).')' : '' ?></option>
          <?php endforeach; ?>
        </select>
        <?php if (isset($errors['site_id'])): ?><div class="invalid-feedback"><?= e($errors['site_id']) ?></div><?php endif; ?>
      </div>
      <div class="col-md-3">
        <label class="form-label">Status</label>
        <select name="status" class="form-select">
          <?php foreach (InspectionPack::STATUS as $k => $v): if ($k === 'void') continue; ?>
            <option value="<?= e($k) ?>" <?= ($d['status'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">Linked MHRA inspection</label>
        <select name="mhra_inspection_id" class="form-select">
          <option value="">— Optional —</option>
          <?php foreach (($inspections ?? []) as $ins): ?>
            <option value="<?= (int)$ins['id'] ?>" <?= (int)($d['mhra_inspection_id'] ?? 0) === (int)$ins['id'] ? 'selected' : '' ?>>
              <?= e($ins['inspection_number']) ?> · <?= e($ins['site'] ?? '') ?> · <?= e(substr($ins['inspection_date'] ?? '', 0, 10)) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-12"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="3"><?= e($d['notes'] ?? '') ?></textarea></div>
    </div>
    <div class="mt-4 text-end"><button class="btn btn-primary">Save</button></div>
  </form>
</div>
<p class="text-muted small mt-2 mb-0">This pack is an internal evidence checklist only — it does not certify GDP compliance or MHRA approval.</p>
