<?php
use App\Models\Training;
$statusOptions = $statusOptions ?? Training::RECORD_STATUSES;
$nextStatuses = $nextStatuses ?? [];
$esignSignatures = $esignSignatures ?? [];
$id = (int)($id ?? 0);
?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><?= e(reset($errors) ?: 'Please fix required fields.') ?></div><?php endif; ?>
<div class="form-card">
<form method="POST"><?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-4"><label>Staff</label>
    <select name="user_id" class="form-select">
      <?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= (int)($d['user_id'] ?? 0) === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-4"><label>Matrix Link</label>
    <select name="matrix_id" class="form-select"><option value="">— none —</option>
    <?php foreach ($matrix as $m): ?><option value="<?= $m['id'] ?>" <?= (int)($d['matrix_id'] ?? 0) === (int)$m['id'] ? 'selected' : '' ?>><?= e($m['training_title']) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-4"><label>Site</label>
    <select name="site_id" class="form-select <?= isset($errors['site_id']) ? 'is-invalid' : '' ?>">
      <option value="">— Unassigned —</option>
      <?php foreach (($sites ?? []) as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)($d['site_id'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['site_name']) ?></option><?php endforeach; ?>
    </select>
    <?php if (isset($errors['site_id'])): ?><div class="invalid-feedback"><?= e($errors['site_id']) ?></div><?php endif; ?>
  </div>
  <div class="col-md-4"><label>Title</label><input name="training_title" class="form-control" value="<?= e($d['training_title'] ?? '') ?>"></div>
  <div class="col-md-3"><label>Date</label><input type="date" name="training_date" class="form-control" value="<?= e(substr($d['training_date'] ?? '', 0, 10)) ?>"></div>
  <div class="col-md-3"><label>Trainer</label><input name="trainer_name" class="form-control" value="<?= e($d['trainer_name'] ?? '') ?>"></div>
  <div class="col-md-2"><label>Type</label>
    <select name="training_type" class="form-select">
      <option value="internal" <?= ($d['training_type'] ?? '') === 'internal' ? 'selected' : '' ?>>Internal</option>
      <option value="external" <?= ($d['training_type'] ?? '') === 'external' ? 'selected' : '' ?>>External</option>
    </select>
  </div>
  <div class="col-md-4"><label>Certificate File Path</label><input name="certificate_file" class="form-control" value="<?= e($d['certificate_file'] ?? '') ?>"></div>
  <div class="col-md-4"><label>Signature (legacy free-text)</label><input name="signature" class="form-control" value="<?= e($d['signature'] ?? '') ?>"></div>
  <div class="col-md-4"><label>Next Review</label><input type="date" name="next_review_date" class="form-control" value="<?= e(substr($d['next_review_date'] ?? '', 0, 10)) ?>"></div>
  <div class="col-md-4"><label>Status</label>
    <select name="status" class="form-select <?= isset($errors['status']) ? 'is-invalid' : '' ?>">
      <?php foreach ($statusOptions as $k => $v): ?><option value="<?= e($k) ?>" <?= ($d['status'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
    </select>
    <?php if (isset($errors['status'])): ?><div class="invalid-feedback d-block"><?= e($errors['status']) ?></div><?php endif; ?>
    <p class="small text-muted mb-0">Evidence record (varchar status). Distinct from Matrix requirement and SOP Read &amp; Sign.</p>
  </div>
</div>
<div class="mt-4 text-end">
  <a href="<?= \App\Core\Url::base() ?>/training-record" class="btn btn-outline-secondary">Cancel</a>
  <button class="btn btn-primary">Save</button>
</div>
</form>
</div>

<?php if ($id && hasAccess('training_records', 'edit') && !empty($nextStatuses)): ?>
<div class="form-card mt-3">
  <div class="section-heading">Advance status</div>
  <p class="small text-muted mb-2">Training Record evidence path only. Complete requires e-sign. Void uses SoftLifecycle.</p>
  <?php foreach ($nextStatuses as $to): ?>
    <?php if ($to === 'completed'): ?>
    <form method="POST" class="mb-2 border rounded p-2">
      <?php csrfField(); ?>
      <input type="hidden" name="advance_status" value="completed">
      <p class="small mb-2">→ <strong>Completed</strong> — electronic signature required.</p>
      <?php require __DIR__ . '/../partials/esign_fields.php'; ?>
      <button class="btn btn-sm btn-success w-100">→ Completed</button>
    </form>
    <?php else: ?>
    <form method="POST" class="mb-2">
      <?php csrfField(); ?>
      <input type="hidden" name="advance_status" value="<?= e($to) ?>">
      <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(Training::RECORD_STATUSES[$to] ?? $to) ?></button>
    </form>
    <?php endif; ?>
  <?php endforeach; ?>
</div>
<?php endif; ?>
