<?php
use App\Models\SecureCredential;
$allowedStatuses = $allowedStatuses ?? array_keys(SecureCredential::STATUS);
flash('flash_error');
?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<div class="alert alert-info">Secrets are encrypted with the portal's protected local vault key. Reveals are restricted and audit logged. Secret values are never written to access logs or audit trails.</div>
<?php if (!empty($errors['status'])): ?><div class="alert alert-danger"><?= e($errors['status']) ?></div><?php endif; ?>
<?php if (!empty($errors['secret_placeholder'])): ?><div class="alert alert-danger"><?= e($errors['secret_placeholder']) ?></div><?php endif; ?>
<div class="form-card">
<form method="POST"><?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-4"><label>Name</label><input name="credential_name" class="form-control" value="<?= e($d['credential_name'] ?? '') ?>"><?php if (!empty($errors['credential_name'])): ?><div class="text-danger small"><?= e($errors['credential_name']) ?></div><?php endif; ?></div>
  <div class="col-md-3"><label>Service</label><select name="service_type" class="form-select"><?php foreach (SecureCredential::SERVICES as $k => $v): ?><option value="<?= e($k) ?>" <?= ($d['service_type'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><label>Environment</label><select name="environment" class="form-select"><?php foreach (SecureCredential::ENVS as $k => $v): ?><option value="<?= e($k) ?>" <?= ($d['environment'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><label>Status</label><select name="status" class="form-select"><?php foreach ($allowedStatuses as $k): ?><option value="<?= e($k) ?>" <?= ($d['status'] ?? '') === $k ? 'selected' : '' ?>><?= e(SecureCredential::STATUS[$k] ?? $k) ?></option><?php endforeach; ?></select><div class="form-text">Illegal jumps blocked — use Advance on the view.</div></div>
  <div class="col-md-6"><label>Username / Public Identifier</label><input name="public_identifier" class="form-control" value="<?= e($d['public_identifier'] ?? '') ?>"></div>
  <div class="col-md-6"><label><?= $id ? 'Replace Password / Secret' : 'Password / Secret' ?></label><input type="password" name="secret_placeholder" class="form-control" value="" autocomplete="new-password"><div class="form-text"><?= $id ? 'Leave blank to retain the current encrypted secret.' : 'Stored encrypted; never shown in lists or exports.' ?></div></div>
  <div class="col-md-4"><label>Encryption Hint</label><input name="encryption_hint" class="form-control" value="<?= e($d['encryption_hint'] ?? '') ?>"></div>
  <div class="col-md-4"><label>Last Rotated</label><input type="date" name="last_rotated_at" class="form-control" value="<?= e(substr($d['last_rotated_at'] ?? '', 0, 10)) ?>"></div>
  <div class="col-md-4"><label>Rotation Due</label><input type="date" name="rotation_due_date" class="form-control" value="<?= e(substr($d['rotation_due_date'] ?? '', 0, 10)) ?>"></div>
  <div class="col-12"><label>Access Notes</label><textarea name="access_notes" class="form-control"><?= e($d['access_notes'] ?? '') ?></textarea></div>
</div>
<div class="mt-4 text-end"><button class="btn btn-primary">Save</button></div>
</form>
</div>
