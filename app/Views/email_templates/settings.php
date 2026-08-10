<?php
use App\Models\EmailTemplate;
flash('flash_success');
flash('flash_error');
$st = (string)($d['status'] ?? 'not_configured');
$allowedSmtpStatuses = $allowedSmtpStatuses ?? array_keys(EmailTemplate::SMTP_CREATE_STATUSES);
$nextSmtpStatuses = $nextSmtpStatuses ?? [];
$errors = $errors ?? [];
?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<div class="alert alert-info">The SMTP password is encrypted in <a href="<?= \App\Core\Url::base() ?>/secure-credential">Secure Credentials</a>. Create an <strong>SMTP Email</strong> credential whose Username / Public Identifier exactly matches the SMTP Username below; the mailer retrieves it securely and logs each delivery result. <strong>Never enter or log a password on this form.</strong></div>
<?php if (!empty($errors['status'])): ?><div class="alert alert-danger"><?= e($errors['status']) ?></div><?php endif; ?>
<div class="form-card">
  <form method="POST">
    <?php csrfField(); ?>
    <div class="row g-3">
      <div class="col-md-4"><label>SMTP Host</label><input name="smtp_host" class="form-control" value="<?= e($d['smtp_host'] ?? '') ?>"></div>
      <div class="col-md-2"><label>Port</label><input name="smtp_port" class="form-control" value="<?= e($d['smtp_port'] ?? '587') ?>"></div>
      <div class="col-md-3"><label>Username</label><input name="smtp_username" class="form-control" value="<?= e($d['smtp_username'] ?? '') ?>"></div>
      <div class="col-md-3"><label>Encryption</label><input name="encryption" class="form-control" value="<?= e($d['encryption'] ?? 'tls') ?>"></div>
      <div class="col-md-4"><label>From Email</label><input name="from_email" class="form-control" value="<?= e($d['from_email'] ?? '') ?>"></div>
      <div class="col-md-4"><label>From Name</label><input name="from_name" class="form-control" value="<?= e($d['from_name'] ?? 'AARJAY GDP Portal') ?>"></div>
      <div class="col-md-4">
        <label>Status</label>
        <select name="status" class="form-select">
          <?php foreach ($allowedSmtpStatuses as $k): ?>
          <option value="<?= e($k) ?>" <?= $st === $k ? 'selected' : '' ?>><?= e(EmailTemplate::SMTP_STATUS[$k] ?? $k) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if (!empty($d['status_changed_at'])): ?>
        <div class="form-text">Changed <?= e($d['status_changed_at']) ?></div>
        <?php endif; ?>
      </div>
      <div class="col-12"><label>Notes</label><textarea name="notes" class="form-control"><?= e($d['notes'] ?? '') ?></textarea></div>
    </div>
    <div class="mt-4 text-end"><a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/email-template">Cancel</a> <button class="btn btn-primary">Save</button></div>
  </form>
</div>
<?php if (!empty($d['id']) && !empty($nextSmtpStatuses)): ?>
<div class="form-card mt-3">
  <div class="section-heading">Advance SMTP status</div>
  <p class="small text-muted mb-2">not_configured→configured↔disabled. Password never logged.</p>
  <div class="d-flex flex-wrap gap-2">
    <?php foreach ($nextSmtpStatuses as $to): ?>
    <form method="POST" class="d-inline">
      <?php csrfField(); ?>
      <input type="hidden" name="advance_smtp_status" value="<?= e($to) ?>">
      <button class="btn btn-sm btn-outline-primary">→ <?= e(EmailTemplate::SMTP_STATUS[$to] ?? $to) ?></button>
    </form>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>
