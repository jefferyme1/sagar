<?php
use App\Models\ReturnRecord;
function rvd($d){return (!$d||$d==='0000-00-00')?'—':e(date('d/m/Y',strtotime($d)));}
flash('flash_success'); flash('flash_error');
$nextStatuses = $nextStatuses ?? [];
$canEdit = hasAccess('returns','edit') && !in_array($row['status'],['closed','void'],true);
?>
<div class="page-header">
  <div>
    <h1><?= e($row['return_number']) ?></h1>
    <p class="text-muted mb-0"><?= e(ReturnRecord::STATUSES[$row['status']] ?? $row['status']) ?> · <?= e(ReturnRecord::DECISIONS[$row['quarantine_decision']] ?? $row['quarantine_decision']) ?></p>
  </div>
  <div class="d-flex gap-2">
    <?php if ($canEdit): ?>
    <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/return/<?= (int)$id ?>/edit">Edit</a>
    <?php endif; ?>
    <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/return">Back</a>
  </div>
</div>

<div class="row g-3">
  <div class="col-md-8">
    <div class="form-card">
      <dl class="row mb-0">
        <dt class="col-sm-3">Party</dt><dd class="col-sm-9"><?= e($row['customer_name']?:($row['company_name']?:($row['contractor_name']?:'—'))) ?></dd>
        <dt class="col-sm-3">Site</dt><dd class="col-sm-9"><?= e($row['site_name'] ?? '—') ?><?php if (!empty($row['site_code'])): ?> <span class="text-muted">(<?= e($row['site_code']) ?>)</span><?php endif; ?></dd>
        <dt class="col-sm-3">Product / Batch</dt><dd class="col-sm-9"><?= e($row['product_name']?:'—') ?> / <?= e($row['batch_number']?:'—') ?></dd>
        <dt class="col-sm-3">Date / Qty</dt><dd class="col-sm-9"><?= rvd($row['return_date']) ?> / <?= number_format((float)$row['quantity'],2) ?></dd>
        <dt class="col-sm-3">Reason</dt><dd class="col-sm-9"><?= nl2br(e($row['return_reason'])) ?></dd>
        <dt class="col-sm-3">Condition</dt><dd class="col-sm-9"><?= e($row['condition_on_return']?:'—') ?></dd>
        <dt class="col-sm-3">Decision / Status</dt><dd class="col-sm-9"><?= e(ReturnRecord::DECISIONS[$row['quarantine_decision']] ?? $row['quarantine_decision']) ?> / <?= e(ReturnRecord::STATUSES[$row['status']] ?? $row['status']) ?></dd>
        <dt class="col-sm-3">Links</dt><dd class="col-sm-9">Credit: <?= e($row['credit_number']?:'—') ?> · Deviation: <?= e($row['deviation_number']?:'—') ?> · CAPA: <?= e($row['capa_number']?:'—') ?></dd>
      </dl>
    </div>
  </div>
  <div class="col-md-4">
    <?php if ($canEdit && !empty($nextStatuses)): ?>
    <div class="form-card mb-3">
      <div class="section-heading">Advance status</div>
      <p class="small text-muted mb-2">Forward path only. Closing requires e-sign.</p>
      <?php foreach ($nextStatuses as $to): ?>
        <?php if ($to === 'closed'): ?>
        <form method="POST" class="mb-2 border rounded p-2">
          <?php csrfField(); ?>
          <input type="hidden" name="advance_status" value="closed">
          <p class="small mb-2">→ <strong>Closed</strong> — electronic signature required.</p>
          <?php $esignSignatures = $esignSignatures ?? []; require __DIR__ . '/../partials/esign_fields.php'; ?>
          <button class="btn btn-sm btn-success w-100">→ Closed</button>
        </form>
        <?php else: ?>
        <form method="POST" class="mb-2">
          <?php csrfField(); ?>
          <input type="hidden" name="advance_status" value="<?= e($to) ?>">
          <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(ReturnRecord::STATUSES[$to] ?? $to) ?></button>
        </form>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (hasAccess('returns','delete') && ($row['status'] ?? '') !== 'void'): ?>
    <div class="form-card">
      <div class="section-heading">Void</div>
      <form method="POST" onsubmit="var r=prompt('Void this return?\nMandatory reason:'); if(!r||!r.trim()){alert('Reason required');return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;">
        <?php csrfField(); ?>
        <input type="hidden" name="void_id" value="<?= (int)$id ?>">
        <input type="hidden" name="void_reason" value="">
        <button type="submit" class="btn btn-sm btn-outline-danger w-100">Void return</button>
      </form>
    </div>
    <?php endif; ?>
  </div>
</div>
