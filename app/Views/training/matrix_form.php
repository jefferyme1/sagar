<?php
use App\Models\Training;
$statusOptions = $statusOptions ?? Training::MATRIX_STATUSES;
$nextStatuses = $nextStatuses ?? [];
$esignSignatures = $esignSignatures ?? [];
$id = (int)($id ?? 0);
?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<?php if ($errors): ?><div class="alert alert-danger"><?= e(reset($errors) ?: 'Please fix required fields.') ?></div><?php endif; ?>
<div class="form-card">
<form method="POST"><?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-4"><label class="form-label">Staff</label>
    <select name="user_id" class="form-select"><option value="">— select —</option>
    <?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= (int)($d['user_id'] ?? 0) === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-4"><label class="form-label">Role Snapshot</label><input name="role_snapshot" class="form-control" value="<?= e($d['role_snapshot'] ?? '') ?>"></div>
  <div class="col-md-4"><label class="form-label">Site</label>
    <select name="site_id" class="form-select <?= isset($errors['site_id']) ? 'is-invalid' : '' ?>">
      <option value="">— Unassigned —</option>
      <?php foreach (($sites ?? []) as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)($d['site_id'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['site_name']) ?></option><?php endforeach; ?>
    </select>
    <?php if (isset($errors['site_id'])): ?><div class="invalid-feedback"><?= e($errors['site_id']) ?></div><?php endif; ?>
    <?php /* site snapshot synced via applySiteId from site_id — no free-text input */ ?>
  </div>
  <div class="col-md-3"><label class="form-label">Type</label>
    <select name="requirement_type" class="form-select">
      <option value="sop" <?= ($d['requirement_type'] ?? '') === 'sop' ? 'selected' : '' ?>>SOP</option>
      <option value="training" <?= ($d['requirement_type'] ?? '') === 'training' ? 'selected' : '' ?>>Training</option>
      <option value="certificate" <?= ($d['requirement_type'] ?? '') === 'certificate' ? 'selected' : '' ?>>Certificate</option>
    </select>
  </div>
  <div class="col-md-5"><label class="form-label">SOP</label>
    <select name="sop_id" class="form-select"><option value="">— none —</option>
    <?php foreach ($sops as $s): ?><option value="<?= $s['id'] ?>" <?= (int)($d['sop_id'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['sop_number'] . ' v' . $s['version'] . ' — ' . $s['title']) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-4"><label class="form-label">Training Title</label><input name="training_title" class="form-control" value="<?= e($d['training_title'] ?? '') ?>"></div>
  <div class="col-md-3"><label>Due</label><input type="date" name="due_date" class="form-control" value="<?= e(substr($d['due_date'] ?? '', 0, 10)) ?>"></div>
  <div class="col-md-3"><label>Completed</label><input type="date" name="completed_date" class="form-control" value="<?= e(substr($d['completed_date'] ?? '', 0, 10)) ?>"></div>
  <div class="col-md-3"><label>Refresher Due</label><input type="date" name="refresher_due_date" class="form-control" value="<?= e(substr($d['refresher_due_date'] ?? '', 0, 10)) ?>"></div>
  <div class="col-md-3"><label>Status</label>
    <select name="status" class="form-select <?= isset($errors['status']) ? 'is-invalid' : '' ?>">
      <?php foreach ($statusOptions as $k => $v): ?><option value="<?= e($k) ?>" <?= ($d['status'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
    </select>
    <?php if (isset($errors['status'])): ?><div class="invalid-feedback d-block"><?= e($errors['status']) ?></div><?php endif; ?>
  </div>
  <div class="col-md-4"><label>Provider</label><input name="training_provider" class="form-control" value="<?= e($d['training_provider'] ?? '') ?>"></div>
  <div class="col-md-4"><label>Certificate File Path</label><input name="certificate_file" class="form-control" value="<?= e($d['certificate_file'] ?? '') ?>"></div>
  <div class="col-md-4"><label>Certificate Expiry</label><input type="date" name="certificate_expiry" class="form-control" value="<?= e(substr($d['certificate_expiry'] ?? '', 0, 10)) ?>"></div>
</div>
<div class="mt-4 text-end">
  <a href="<?= \App\Core\Url::base() ?>/training-matrix" class="btn btn-outline-secondary">Cancel</a>
  <button class="btn btn-primary">Save</button>
</div>
</form>
</div>

<?php if ($id && hasAccess('training_matrix', 'edit') && !empty($nextStatuses)): ?>
<div class="form-card mt-3">
  <div class="section-heading">Advance status</div>
  <p class="small text-muted mb-2">Matrix requirement path only (not Training Record / SOP Signoff). Complete requires e-sign. Void uses SoftLifecycle.</p>
  <?php foreach ($nextStatuses as $to): ?>
    <?php if ($to === 'completed'): ?>
    <form method="POST" class="mb-2 border rounded p-2">
      <?php csrfField(); ?>
      <input type="hidden" name="advance_status" value="completed">
      <p class="small mb-2">→ <strong>Completed</strong> — electronic signature required. SOP-type rows need Read &amp; Sign done first.</p>
      <?php require __DIR__ . '/../partials/esign_fields.php'; ?>
      <button class="btn btn-sm btn-success w-100">→ Completed</button>
    </form>
    <?php else: ?>
    <form method="POST" class="mb-2">
      <?php csrfField(); ?>
      <input type="hidden" name="advance_status" value="<?= e($to) ?>">
      <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(Training::MATRIX_STATUSES[$to] ?? $to) ?></button>
    </form>
    <?php endif; ?>
  <?php endforeach; ?>
</div>
<?php endif; ?>
