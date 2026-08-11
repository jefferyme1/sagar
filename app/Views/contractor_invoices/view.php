<?php
use App\Models\ContractorInvoice;
function civdt($d){return (!$d||$d==='0000-00-00')?'—':e(date('d/m/Y',strtotime($d)));}
function civgbp($n){return '£'.number_format((float)$n,2);}
flash('flash_success'); flash('flash_error');
$nextStatuses = $nextStatuses ?? [];
$canEdit = hasAccess('contractor_invoices', 'edit');
$canVoid = hasAccess('contractor_invoices', 'void');
$status = (string)($row['status'] ?? '');
?>
<div class="page-header">
  <div>
    <h1><?= e($row['invoice_number']) ?></h1>
    <p class="text-muted mb-0"><?= e($row['contractor_name']) ?> · <?= e(ContractorInvoice::STATUS[$status] ?? $status) ?></p>
  </div>
  <div class="d-flex gap-2">
    <?php if ($status === 'draft'): ?>
    <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/contractor-invoice/<?= (int)$id ?>/edit">Edit draft</a>
    <?php endif; ?>
  </div>
</div>
<?php if ($status === 'void'): ?>
<div class="alert alert-secondary">Void<?= !empty($row['void_reason']) ? ': ' . e($row['void_reason']) : '' ?></div>
<?php endif; ?>
<div class="form-card"><dl class="row mb-0">
  <dt class="col-sm-3">Contractor / Service</dt><dd class="col-sm-9"><?= e($row['contractor_name']?:'—') ?> / <?= e($row['service_type']?:'—') ?></dd>
  <dt class="col-sm-3">Dates</dt><dd class="col-sm-9">Invoice <?= civdt($row['invoice_date']) ?> · Due <?= civdt($row['due_date']) ?> · Paid <?= civdt($row['paid_date']) ?></dd>
  <dt class="col-sm-3">Amounts</dt><dd class="col-sm-9">Net <?= civgbp($row['net_amount']) ?> · VAT <?= civgbp($row['vat_amount']) ?> · Gross <?= civgbp($row['gross_amount']) ?></dd>
  <dt class="col-sm-3">Payment</dt><dd class="col-sm-9"><?= e(ContractorInvoice::STATUS[$status] ?? $status) ?> · Bank ref <?= e($row['bank_reference']?:'—') ?></dd>
  <dt class="col-sm-3">Tax / Attachment</dt><dd class="col-sm-9"><?= e($row['tax_category_name']?:'—') ?> / <?= e($row['attachment_file']?:'—') ?></dd>
  <dt class="col-sm-3">Notes</dt><dd class="col-sm-9"><?= nl2br(e($row['notes']?:'—')) ?></dd>
</dl></div>

<?php if ($canEdit && !empty($nextStatuses) && $status !== 'void'): ?>
<div class="form-card mt-3">
  <div class="section-heading">Advance status</div>
  <p class="small text-muted mb-2">Commercial path only (draft→sent/pending→sent_to_accountant/exported). Payment posting (part paid / paid / overdue) stays in Accounts &amp; Tax. Void uses SoftLifecycle. No e-sign.</p>
  <?php foreach ($nextStatuses as $to): ?>
  <form method="POST" class="mb-2">
    <?php csrfField(); ?>
    <input type="hidden" name="advance_status" value="<?= e($to) ?>">
    <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(ContractorInvoice::STATUS[$to] ?? $to) ?></button>
  </form>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($canVoid && !in_array($status, ['void','cancelled','paid','part_paid','exported'], true)): ?>
<div class="form-card mt-3">
  <div class="section-heading">Void</div>
  <p class="small text-muted mb-2">SoftLifecycle void with mandatory reason. No hard delete.</p>
  <form method="POST" onsubmit="var r=prompt('Void invoice?\nMandatory reason:'); if(!r||!r.trim()){alert('Reason required');return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;">
    <?php csrfField(); ?>
    <input type="hidden" name="void_id" value="<?= (int)$id ?>">
    <input type="hidden" name="void_reason" value="">
    <button type="submit" class="btn btn-sm btn-outline-warning w-100">Void invoice</button>
  </form>
</div>
<?php endif; ?>
