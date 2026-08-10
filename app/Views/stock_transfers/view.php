<?php
use App\Models\StockTransfer;
function svdt($d){ return (!$d)?'—':e(date('d/m/Y H:i',strtotime($d))); }
$canEdit = hasAccess('stock_transfers','edit');
$status = $row['status'] ?? '';
$closed = in_array($status, ['completed','void','cancelled'], true);
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><?= e($row['transfer_number']) ?></h1>
    <p class="text-muted mb-0">
      <?= e(($row['from_site_code']?$row['from_site_code'].' · ':'').($row['from_site_name'] ?? $row['from_site'] ?? '—')) ?>
      →
      <?= e(($row['to_site_code']?$row['to_site_code'].' · ':'').($row['to_site_name'] ?? $row['to_site'] ?? '—')) ?>
      · <span class="badge bg-secondary"><?= e(StockTransfer::STATUSES[$status] ?? $status) ?></span>
    </p>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <?php if ($canEdit && !$closed && empty($row['processed_at'])): ?>
    <a class="btn btn-outline-primary" href="<?= \App\Core\Url::base() ?>/stock-transfer/<?= (int)$id ?>/edit">Edit</a>
    <?php endif; ?>
    <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/stock-transfer">Back</a>
  </div>
</div>

<?php if ($canEdit && !empty($transitions)): ?>
<div class="form-card mb-3">
  <div class="section-heading">Workflow actions</div>
  <div class="d-flex gap-2 flex-wrap">
    <?php foreach ($transitions as $to): if ($to === 'completed') continue; ?>
    <form method="POST" class="d-inline"><?php csrfField(); ?>
      <input type="hidden" name="transition_to" value="<?= e($to) ?>">
      <button type="submit" class="btn btn-<?= $to==='received'?'success':($to==='sent'?'warning':'primary') ?>"
        <?= $to==='received' ? 'onclick="return confirm(\'Receive this transfer? Source batch qty will be reduced and a destination batch created.\');"' : '' ?>>
        <?= e(StockTransfer::STATUSES[$to] ?? $to) ?>
      </button>
    </form>
    <?php endforeach; ?>
  </div>
  <p class="small text-muted mb-0 mt-2">Sequence: Draft → Pending/Approved → Sent → Received (creates destination stock). Over-quantity is blocked.</p>
</div>
<?php endif; ?>

<div class="form-card">
  <dl class="row mb-0">
    <dt class="col-sm-3">Product / Batch</dt>
    <dd class="col-sm-9"><?= e($row['product_name']?:'—') ?> / <?= e($row['batch_number']) ?> exp <?= e($row['expiry_date']?:'—') ?>
      <?php if (isset($row['source_qty_available'])): ?><br><small class="text-muted">Source available now: <?= number_format((float)$row['source_qty_available'],2) ?></small><?php endif; ?>
    </dd>
    <dt class="col-sm-3">Quantity</dt><dd class="col-sm-9"><?= number_format((float)$row['quantity'],2) ?></dd>
    <dt class="col-sm-3">Purpose</dt>
    <dd class="col-sm-9">
      <?= e(StockTransfer::PURPOSES[$row['purpose'] ?? 'wholesale_site_transfer'] ?? ($row['purpose'] ?? 'Wholesale site transfer')) ?>
      <?php if (!empty($row['requires_rp_approval'])): ?>
        <span class="badge bg-warning text-dark ms-1">RP recommended</span>
      <?php else: ?>
        <span class="badge bg-secondary ms-1">Warehouse / QA OK for routine ambient</span>
      <?php endif; ?>
    </dd>
    <?php if (!empty($row['supplier_invoice_id'])): ?>
    <dt class="col-sm-3">Supplier invoice</dt>
    <dd class="col-sm-9"><a href="<?= \App\Core\Url::base() ?>/supplier-invoice/<?= (int)$row['supplier_invoice_id'] ?>">#<?= (int)$row['supplier_invoice_id'] ?></a></dd>
    <?php endif; ?>
    <dt class="col-sm-3">Reason</dt><dd class="col-sm-9"><?= nl2br(e($row['reason'])) ?></dd>
    <dt class="col-sm-3">Transport / Temp</dt><dd class="col-sm-9"><?= e($row['transport_method']?:'—') ?> / <?= e(StockTransfer::TEMP_REQ[$row['temperature_requirement']] ?? $row['temperature_requirement']) ?></dd>
    <dt class="col-sm-3">Requested / Approved</dt><dd class="col-sm-9"><?= e($row['requested_by_name']?:'—') ?> / <?= e($row['approved_by_name']?:'—') ?> on <?= e($row['approval_date']?:'—') ?></dd>
    <dt class="col-sm-3">Sent / Received</dt><dd class="col-sm-9"><?= svdt($row['sent_at']) ?> by <?= e($row['dispatched_by_name']?:'—') ?> / <?= svdt($row['received_at']) ?> by <?= e($row['received_by_name']?:'—') ?></dd>
    <dt class="col-sm-3">Destination batch</dt><dd class="col-sm-9"><?php if (!empty($row['destination_batch_id'])): ?><a href="<?= \App\Core\Url::base() ?>/stock-batch/<?= (int)$row['destination_batch_id'] ?>">#<?= (int)$row['destination_batch_id'] ?></a><?php else: ?>—<?php endif; ?></dd>
  </dl>
</div>

<?php if ($canEdit && !$closed && empty($row['processed_at'])): ?>
<div class="form-card mt-3">
  <div class="section-heading">Void transfer</div>
  <form method="POST" onsubmit="return confirm('Void this transfer?');"><?php csrfField(); ?>
    <input type="hidden" name="void_id" value="<?= (int)$id ?>">
    <div class="row g-2 align-items-end">
      <div class="col-md-8"><label class="form-label">Reason *</label><input name="void_reason" class="form-control" required placeholder="Mandatory void reason"></div>
      <div class="col-md-4"><button type="submit" class="btn btn-outline-danger">Void</button></div>
    </div>
  </form>
</div>
<?php endif; ?>
