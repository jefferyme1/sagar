<?php
use App\Models\AssetPurchase;
function apvd($d){return (!$d||$d==='0000-00-00')?'—':e(date('d/m/Y',strtotime($d)));}
function apvg($n){return '£'.number_format((float)$n,2);}
flash('flash_success'); flash('flash_error');
$st = (string)($row['status'] ?? 'draft');
$canEdit = hasAccess('asset_purchases', 'edit');
$canVoid = hasAccess('asset_purchases', 'delete');
$nextStatuses = $nextStatuses ?? [];
?>
<div class="page-header">
  <div>
    <h1><?= e($row['purchase_number']) ?></h1>
    <p class="text-muted mb-0"><?= e($row['asset_tag'].' — '.$row['asset_name']) ?> · <?= e(AssetPurchase::STATUS[$st] ?? $st) ?></p>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/asset-purchase">Back</a>
    <?php if ($canEdit && $st !== 'void'): ?>
    <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/asset-purchase/<?= (int)$id ?>/edit">Edit</a>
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
        <dt class="col-sm-3">Purchase</dt><dd class="col-sm-9"><?= apvd($row['purchase_date']) ?> · <?= e($row['supplier_name']?:'—') ?> · <?= e($row['invoice_reference']?:'—') ?></dd>
        <dt class="col-sm-3">Amounts</dt><dd class="col-sm-9">Net <?= apvg($row['net_amount']) ?> · VAT <?= apvg($row['vat_amount']) ?> · Gross <?= apvg($row['gross_amount']) ?></dd>
        <dt class="col-sm-3">Tax / Depreciation</dt><dd class="col-sm-9"><?= e($row['tax_category_name']?:'—') ?> / <?= e($row['depreciation_category']?:'—') ?></dd>
        <dt class="col-sm-3">Warranty</dt><dd class="col-sm-9"><?= apvd($row['warranty_expiry']) ?></dd>
        <dt class="col-sm-3">Status</dt><dd class="col-sm-9"><?= e(AssetPurchase::STATUS[$st] ?? $st) ?><?php if (!empty($row['status_changed_at'])): ?> <span class="text-muted small">(changed <?= e($row['status_changed_at']) ?>)</span><?php endif; ?></dd>
        <dt class="col-sm-3">Notes</dt><dd class="col-sm-9"><?= nl2br(e($row['accountant_notes']?:'—')) ?></dd>
      </dl>
    </div>
  </div>
  <div class="col-lg-4">
    <?php if ($canEdit && !empty($nextStatuses)): ?>
    <div class="form-card">
      <div class="section-heading">Advance status</div>
      <p class="small text-muted mb-2">draft→capitalised|expensed|sent_to_accountant→disposed. Dispose e-sign optional. Void uses SoftLifecycle.</p>
      <?php foreach ($nextStatuses as $to): ?>
      <form method="POST" class="mb-2 border rounded p-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="<?= e($to) ?>">
        <p class="small mb-1">→ <?= e(AssetPurchase::STATUS[$to] ?? $to) ?><?= $to === 'disposed' ? ' (e-sign optional)' : '' ?></p>
        <?php if ($to === 'disposed'): ?>
          <?php $esignSignatures = $esignSignatures ?? []; require __DIR__ . '/../partials/esign_fields.php'; ?>
        <?php endif; ?>
        <button class="btn btn-sm btn-outline-primary w-100">Advance</button>
      </form>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if ($canVoid && $st !== 'void'): ?>
    <div class="form-card mt-2">
      <form method="POST" onsubmit="var r=prompt('Void asset purchase?\nMandatory reason:'); if(!r||!r.trim()){alert('Reason required');return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;">
        <?php csrfField(); ?>
        <input type="hidden" name="void_id" value="<?= (int)$id ?>">
        <input type="hidden" name="void_reason" value="">
        <button type="submit" class="btn btn-sm btn-outline-warning w-100">Void</button>
      </form>
    </div>
    <?php endif; ?>
  </div>
</div>
