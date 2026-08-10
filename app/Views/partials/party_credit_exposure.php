<?php
/** Credit exposure card. Expects $creditExposure array from PartyCreditService. */
$ex = $creditExposure ?? null;
if (!$ex) {
    return;
}
$over = !empty($ex['over_limit']);
?>
<div class="form-card mb-3">
  <div class="section-heading">Credit &amp; payment cycle</div>
  <div class="row g-3">
    <div class="col-md-3">
      <span class="text-muted small d-block">Open balance</span>
      <strong>£<?= number_format((float)$ex['outstanding'], 2) ?></strong>
      <div class="small text-muted"><?= (int)$ex['open_count'] ?> open invoice(s)</div>
    </div>
    <div class="col-md-3">
      <span class="text-muted small d-block">Credit limit</span>
      <strong><?= $ex['credit_limit'] !== null ? '£' . number_format((float)$ex['credit_limit'], 2) : 'Not set' ?></strong>
    </div>
    <div class="col-md-3">
      <span class="text-muted small d-block">Headroom</span>
      <?php if ($ex['available'] !== null): ?>
      <strong class="<?= $over ? 'text-danger' : 'text-success' ?>">£<?= number_format((float)$ex['available'], 2) ?></strong>
      <?php if ($ex['utilisation_pct'] !== null): ?>
      <div class="small text-muted"><?= e((string)$ex['utilisation_pct']) ?>% used</div>
      <?php endif; ?>
      <?php else: ?>
      <span class="text-muted">—</span>
      <?php endif; ?>
    </div>
    <div class="col-md-3">
      <span class="text-muted small d-block">Due date cycle</span>
      <strong><?= e($ex['payment_cycle_label']) ?></strong>
      <?php if (($ex['payment_cycle'] ?? '') === 'statement_day'): ?>
      <div class="small text-muted">Day <?= (int)$ex['statement_day'] ?> each following month</div>
      <?php endif; ?>
    </div>
  </div>
  <?php if ($over): ?>
  <div class="alert alert-warning py-2 mt-3 mb-0">Open balance is over the credit limit.</div>
  <?php endif; ?>
</div>
