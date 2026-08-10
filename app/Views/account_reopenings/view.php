<?php
use App\Models\AccountReopening;
function arv($d){return (!$d||$d==='0000-00-00')?'—':e(date('d/m/Y',strtotime($d)));}
flash('flash_success'); flash('flash_error');
$st = (string)($row['status'] ?? 'open');
$canEdit = hasAccess('account_reopenings', 'edit');
$canVoid = hasAccess('account_reopenings', 'delete');
$nextStatuses = $nextStatuses ?? [];
?>
<div class="page-header">
  <div>
    <h1><?= e($row['reopening_number']) ?></h1>
    <p class="text-muted mb-0"><?= e($row['customer_name']) ?> · <?= e(AccountReopening::STATUS[$st] ?? $st) ?></p>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/account-reopening">Back</a>
    <?php if ($canEdit && $st !== 'void'): ?>
    <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/account-reopening/<?= (int)$id ?>/edit">Edit</a>
    <?php endif; ?>
  </div>
</div>
<?php if ($st === 'void'): ?>
<div class="alert alert-secondary">Voided<?= !empty($row['void_reason']) ? ': ' . e($row['void_reason']) : '' ?>. Retained for audit.</div>
<?php endif; ?>
<div class="row g-3">
  <div class="col-lg-8">
    <div class="form-card">
      <dl class="row mb-0">
        <dt class="col-sm-3">Request / Decision</dt><dd class="col-sm-9"><?= arv($row['request_date']) ?> / <?= e(AccountReopening::DECISIONS[$row['decision']] ?? $row['decision']) ?></dd>
        <dt class="col-sm-3">Risk / Status</dt><dd class="col-sm-9"><?= e($row['risk_rating_update']) ?> / <?= e(AccountReopening::STATUS[$st] ?? $st) ?><?php if (!empty($row['status_changed_at'])): ?> <span class="text-muted small">(changed <?= e($row['status_changed_at']) ?>)</span><?php endif; ?></dd>
        <dt class="col-sm-3">Inactive Reason</dt><dd class="col-sm-9"><?= nl2br(e($row['inactive_reason'])) ?></dd>
        <dt class="col-sm-3">Licence Check</dt><dd class="col-sm-9"><?= nl2br(e($row['new_licence_check'])) ?></dd>
        <dt class="col-sm-3">Issue Review</dt><dd class="col-sm-9"><?= nl2br(e($row['complaint_issue_review']?:'—')) ?></dd>
        <dt class="col-sm-3">RP Approval</dt><dd class="col-sm-9"><?= e($row['rp_approved_by_name']?:'—') ?> / <?= arv($row['rp_approval_date']) ?></dd>
        <dt class="col-sm-3">Conditions</dt><dd class="col-sm-9"><?= nl2br(e($row['conditions']?:'—')) ?></dd>
      </dl>
    </div>
  </div>
  <div class="col-lg-4">
    <?php if ($canEdit && !empty($nextStatuses)): ?>
    <div class="form-card">
      <div class="section-heading">Advance status</div>
      <p class="small text-muted mb-2">open→under_review→rp_review→approved|rejected→closed. E-sign on approve/close. Void uses SoftLifecycle.</p>
      <?php foreach ($nextStatuses as $to): ?>
      <form method="POST" class="mb-2 border rounded p-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="<?= e($to) ?>">
        <p class="small mb-1">→ <?= e(AccountReopening::STATUS[$to] ?? $to) ?><?= in_array($to, ['approved','closed'], true) ? ' (e-sign required)' : '' ?></p>
        <?php if (in_array($to, ['approved', 'closed'], true)): ?>
          <?php $esignSignatures = $esignSignatures ?? []; require __DIR__ . '/../partials/esign_fields.php'; ?>
        <?php endif; ?>
        <button class="btn btn-sm btn-outline-primary w-100">Advance</button>
      </form>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if ($canVoid && $st !== 'void'): ?>
    <div class="form-card mt-2">
      <form method="POST" onsubmit="var r=prompt('Void reopening?\nMandatory reason:'); if(!r||!r.trim()){alert('Reason required');return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;">
        <?php csrfField(); ?>
        <input type="hidden" name="void_id" value="<?= (int)$id ?>">
        <input type="hidden" name="void_reason" value="">
        <button type="submit" class="btn btn-sm btn-outline-warning w-100">Void</button>
      </form>
    </div>
    <?php endif; ?>
  </div>
</div>
