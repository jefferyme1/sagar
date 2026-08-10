<?php
use App\Models\SecureCredential;
flash('flash_success'); flash('flash_error');
$st = (string)($row['status'] ?? 'placeholder');
$canEdit = hasAccess('secure_credentials', 'edit');
$canVoid = hasAccess('secure_credentials', 'delete');
$nextStatuses = $nextStatuses ?? [];
?>
<div class="page-header">
  <div>
    <h1><?= e($row['credential_name']) ?></h1>
    <p class="text-muted mb-0"><?= e($row['service_type']) ?> · <?= e($row['environment']) ?> · <?= e(SecureCredential::STATUS[$st] ?? $st) ?><?php if (!empty($row['status_changed_at'])): ?> <span class="small">(changed <?= e($row['status_changed_at']) ?>)</span><?php endif; ?></p>
  </div>
  <div class="d-flex gap-2">
    <?php if (!empty($row['encrypted_secret']) && $canEdit && !in_array($st, ['disabled', 'revoked'], true)): ?>
    <form method="POST" action="<?= \App\Core\Url::base() ?>/secure-credential/<?= (int)$id ?>/reveal"><?php csrfField(); ?><button class="btn btn-danger">Reveal Secret</button></form>
    <?php endif; ?>
    <?php if ($canEdit && $st !== 'revoked'): ?>
    <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/secure-credential/<?= (int)$id ?>/edit">Edit</a>
    <?php endif; ?>
  </div>
</div>
<?php if ($st === 'revoked'): ?>
<div class="alert alert-secondary">Revoked<?= !empty($row['void_reason']) ? ': ' . e($row['void_reason']) : '' ?>. Encrypted secret retained; never logged in plaintext.</div>
<?php endif; ?>
<div class="row g-3">
  <div class="col-lg-8">
    <div class="form-card">
      <dl class="row mb-0">
        <dt class="col-sm-3">Public ID</dt><dd class="col-sm-9"><code><?= e($row['public_identifier'] ?: '—') ?></code></dd>
        <dt class="col-sm-3">Secret Fingerprint</dt><dd class="col-sm-9"><code><?= e($row['secret_fingerprint'] ?: '—') ?></code></dd>
        <dt class="col-sm-3">Encrypted Secret</dt><dd class="col-sm-9"><?= !empty($row['encrypted_secret']) ? 'Stored in protected vault' : 'Not stored' ?></dd>
        <dt class="col-sm-3">Status</dt><dd class="col-sm-9"><?= e(SecureCredential::STATUS[$st] ?? $st) ?></dd>
        <dt class="col-sm-3">Rotation</dt><dd class="col-sm-9">Last <?= e($row['last_rotated_at'] ?: '—') ?> · Due <?= e($row['rotation_due_date'] ?: '—') ?></dd>
        <dt class="col-sm-3">Notes</dt><dd class="col-sm-9"><?= nl2br(e($row['access_notes'] ?: '—')) ?></dd>
      </dl>
    </div>
    <div class="table-card mt-3">
      <div class="card-header">Access Log</div>
      <table class="table" style="font-size:.82rem">
        <thead><tr><th>Date</th><th>User</th><th>Action</th><th>Notes</th></tr></thead>
        <tbody>
        <?php foreach ($logs as $l): ?>
          <tr>
            <td><?= e($l['created_at']) ?></td>
            <td><?= e($l['user_name'] ?: '—') ?></td>
            <td><?= e($l['action']) ?></td>
            <td><?= e($l['notes'] ?: '—') ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <div class="col-lg-4">
    <?php if ($canEdit && !empty($nextStatuses)): ?>
    <div class="form-card">
      <div class="section-heading">Advance status</div>
      <p class="small text-muted mb-2">placeholder→configured↔rotation_due; →disabled|revoked. Soft void/revoke. Secrets never logged.</p>
      <?php foreach ($nextStatuses as $to): ?>
      <form method="POST" class="mb-2 border rounded p-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="<?= e($to) ?>">
        <p class="small mb-1">→ <?= e(SecureCredential::STATUS[$to] ?? $to) ?></p>
        <button class="btn btn-sm btn-outline-primary w-100">Advance</button>
      </form>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if ($canVoid && $st !== 'revoked'): ?>
    <div class="form-card mt-2">
      <form method="POST" onsubmit="var r=prompt('Revoke credential (soft void)?\nMandatory reason:'); if(!r||!r.trim()){alert('Reason required');return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;">
        <?php csrfField(); ?>
        <input type="hidden" name="void_id" value="<?= (int)$id ?>">
        <input type="hidden" name="void_reason" value="">
        <button type="submit" class="btn btn-sm btn-outline-warning w-100">Revoke / Soft Void</button>
      </form>
    </div>
    <?php endif; ?>
  </div>
</div>
