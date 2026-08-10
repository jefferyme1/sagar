<?php
use App\Models\ExternalCertificate;
$allowedStatuses = $allowedStatuses ?? array_keys(ExternalCertificate::CREATE_STATUSES);
?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="form-card">
<form method="POST"><?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-4"><label>Staff</label><select name="user_id" class="form-select"><option value="">—</option><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= (int)($d['user_id'] ?? 0) === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-4"><label>Type</label><select name="certificate_type" class="form-select"><?php foreach (ExternalCertificate::TYPES as $k => $v): ?><option value="<?= e($k) ?>" <?= ($d['certificate_type'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-4"><label>Issuing Body</label><input name="issuing_body" class="form-control" value="<?= e($d['issuing_body'] ?? '') ?>"></div>
  <div class="col-md-3"><label>Issue Date</label><input type="date" name="issue_date" class="form-control" value="<?= e(substr($d['issue_date'] ?? '', 0, 10)) ?>"></div>
  <div class="col-md-3"><label>Expiry Date</label><input type="date" name="expiry_date" class="form-control" value="<?= e(substr($d['expiry_date'] ?? '', 0, 10)) ?>"></div>
  <div class="col-md-3"><label>Reminder Days</label><input type="number" name="reminder_days" class="form-control" value="<?= e($d['reminder_days'] ?? '60') ?>"></div>
  <div class="col-md-3"><label>Status</label>
    <select name="status" class="form-select <?= isset($errors['status']) ? 'is-invalid' : '' ?>">
      <?php foreach ($allowedStatuses as $k): ?>
      <option value="<?= e($k) ?>" <?= ($d['status'] ?? '') === $k ? 'selected' : '' ?>><?= e(ExternalCertificate::STATUS[$k] ?? $k) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if (!empty($errors['status'])): ?><div class="invalid-feedback d-block"><?= e($errors['status']) ?></div><?php endif; ?>
    <div class="form-text">Illegal jumps blocked — use Advance on the view.</div>
  </div>
  <div class="col-md-4"><label>Certificate File Path</label><input name="certificate_file" class="form-control" value="<?= e($d['certificate_file'] ?? '') ?>"></div>
  <div class="col-md-4"><label>Training Matrix Link</label><select name="training_matrix_id" class="form-select"><option value="">—</option><?php foreach ($matrix as $m): ?><option value="<?= $m['id'] ?>" <?= (int)($d['training_matrix_id'] ?? 0) === (int)$m['id'] ? 'selected' : '' ?>><?= e($m['training_title']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-4"><label>Training Record Link</label><select name="training_record_id" class="form-select"><option value="">—</option><?php foreach ($records as $r): ?><option value="<?= $r['id'] ?>" <?= (int)($d['training_record_id'] ?? 0) === (int)$r['id'] ? 'selected' : '' ?>><?= e($r['training_title']) ?></option><?php endforeach; ?></select></div>
  <div class="col-12"><label>Notes</label><textarea name="notes" class="form-control"><?= e($d['notes'] ?? '') ?></textarea></div>
</div>
<div class="mt-4 text-end"><button class="btn btn-primary">Save</button></div>
</form>
</div>
