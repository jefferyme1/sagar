<?php
use App\Models\NonSaleableStock;
function nsv($d) {
    return (!$d || $d === '0000-00-00') ? '—' : e(date('d/m/Y', strtotime($d)));
}
$badge = [
    'open' => 'secondary', 'quarantined' => 'warning', 'disposed' => 'dark',
    'returned' => 'info', 'reviewed' => 'primary', 'closed' => 'success', 'void' => 'secondary',
];
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><?= e($row['record_number']) ?></h1>
    <p class="text-muted mb-0"><?= e(NonSaleableStock::TYPES[$row['record_type']] ?? $row['record_type']) ?> ·
      <span class="badge bg-<?= $badge[$row['status']] ?? 'secondary' ?>"><?= e(NonSaleableStock::STATUS[$row['status']] ?? $row['status']) ?></span>
    </p>
  </div>
  <div class="d-flex gap-2">
    <?php if (hasAccess('non_saleable_stock', 'edit') && !in_array($row['status'], ['closed', 'void'], true)): ?>
    <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/non-saleable-stock/<?= (int)$id ?>/edit">Edit</a>
    <?php endif; ?>
    <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/non-saleable-stock">Back</a>
  </div>
</div>

<div class="form-card">
  <dl class="row mb-0">
    <dt class="col-sm-3">Product / Batch</dt>
    <dd class="col-sm-9"><?= e($row['product_name'] ?: '—') ?> / <a href="<?= \App\Core\Url::base() ?>/stock-batch/<?= (int)$row['batch_id'] ?>"><?= e($row['batch_number']) ?></a></dd>
    <dt class="col-sm-3">Expiry / Site</dt>
    <dd class="col-sm-9"><?= nsv($row['expiry_date']) ?> / <?= e($row['site_name'] ?? $row['site_profile_name'] ?? '—') ?><?php if (!empty($row['site_code'])): ?> <small class="text-muted">(<?= e($row['site_code']) ?>)</small><?php endif; ?></dd>
    <dt class="col-sm-3">Quantity / Days in Stock</dt>
    <dd class="col-sm-9"><?= number_format((float)$row['quantity'], 2) ?> / <?= (int)$row['days_in_stock'] ?></dd>
    <dt class="col-sm-3">Reason</dt>
    <dd class="col-sm-9"><?= nl2br(e($row['reason'])) ?></dd>
    <dt class="col-sm-3">Action</dt>
    <dd class="col-sm-9"><?= e(NonSaleableStock::ACTIONS[$row['suggested_action']] ?? $row['suggested_action']) ?> — <?= nl2br(e($row['action_taken'] ?: '—')) ?></dd>
    <dt class="col-sm-3">Disposal ref</dt>
    <dd class="col-sm-9"><?= e($row['disposal_reference'] ?: '—') ?></dd>
    <dt class="col-sm-3">Links</dt>
    <dd class="col-sm-9">Deviation <?= e($row['deviation_number'] ?: '—') ?> · CAPA <?= e($row['capa_number'] ?: '—') ?></dd>
    <?php if (!empty($row['status_changed_at'])): ?>
    <dt class="col-sm-3">Status changed</dt>
    <dd class="col-sm-9"><?= e(date('d/m/Y H:i', strtotime($row['status_changed_at']))) ?></dd>
    <?php endif; ?>
  </dl>
</div>

<?php $nextStatuses = $nextStatuses ?? []; ?>
<?php if (hasAccess('non_saleable_stock', 'edit') && !empty($nextStatuses)): ?>
<div class="form-card mt-3">
  <div class="section-heading">Advance status</div>
  <p class="small text-muted mb-2">open→quarantined|reviewed→disposed|returned|closed. E-sign on dispose/close. Void uses SoftLifecycle.</p>
  <?php foreach ($nextStatuses as $to): ?>
    <?php if (in_array($to, NonSaleableStock::ESIGN_STATUSES, true)): ?>
    <form method="POST" class="mb-2 border rounded p-2">
      <?php csrfField(); ?>
      <input type="hidden" name="advance_status" value="<?= e($to) ?>">
      <p class="small mb-2">→ <strong><?= e(NonSaleableStock::STATUS[$to] ?? $to) ?></strong> — electronic signature required.</p>
      <?php if ($to === 'disposed'): ?>
      <label class="form-label small mb-0">Disposal reference</label>
      <input type="text" name="disposal_reference" class="form-control form-control-sm mb-2" value="<?= e($row['disposal_reference'] ?? '') ?>" required>
      <?php endif; ?>
      <label class="form-label small mb-0">Action taken</label>
      <textarea name="action_taken" class="form-control form-control-sm mb-2" rows="2"><?= e($row['action_taken'] ?? '') ?></textarea>
      <?php $esignSignatures = $esignSignatures ?? []; require __DIR__ . '/../partials/esign_fields.php'; ?>
      <button class="btn btn-sm btn-success w-100">→ <?= e(NonSaleableStock::STATUS[$to] ?? $to) ?></button>
    </form>
    <?php else: ?>
    <form method="POST" class="mb-2">
      <?php csrfField(); ?>
      <input type="hidden" name="advance_status" value="<?= e($to) ?>">
      <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(NonSaleableStock::STATUS[$to] ?? $to) ?></button>
    </form>
    <?php endif; ?>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (hasAccess('non_saleable_stock', 'delete') && ($row['status'] ?? '') !== 'void'): ?>
<div class="form-card mt-3">
  <div class="section-heading">Void</div>
  <p class="small text-muted mb-2">SoftLifecycle void with mandatory reason. Record retained for audit.</p>
  <form method="POST" onsubmit="var r=prompt('Void this non-saleable stock record?\nMandatory reason:'); if(!r||!r.trim()){alert('Reason required');return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;">
    <?php csrfField(); ?>
    <input type="hidden" name="void_id" value="<?= (int)$id ?>">
    <input type="hidden" name="void_reason" value="">
    <button class="btn btn-sm btn-outline-danger">Void record</button>
  </form>
</div>
<?php endif; ?>
