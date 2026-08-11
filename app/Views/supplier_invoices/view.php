<?php $base=\App\Core\Url::base(); ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div><h1 class="page-title mb-0"><?= e($row['invoice_number']) ?></h1><div class="text-muted"><?= e($row['company_name']) ?> · Supplier ref <?= e($row['supplier_invoice_number']?:'—') ?></div></div>
  <div class="d-flex gap-2"><?php if(!empty($row['attachment_file'])): ?><a class="btn btn-outline-primary" target="_blank" href="<?= $base ?>/<?= e($row['attachment_file']) ?>">Original Invoice Proof</a><?php endif; ?><?php if(!empty($row['portal_url'])): ?><a class="btn btn-outline-primary" target="_blank" rel="noopener" href="<?= e($row['portal_url']) ?>">Supplier Portal</a><?php endif; ?><?php if(!empty($row['portal_credential_id'])&&hasAccess('secure_credentials','view')): ?><a class="btn btn-outline-danger" href="<?= $base ?>/secure-credential/<?= (int)$row['portal_credential_id'] ?>">Portal Credential</a><?php endif; ?><?php if(($row['payment_status']??'draft')==='draft'): ?><a class="btn btn-primary" href="<?= $base ?>/supplier-invoice/<?= (int)$id ?>/edit">Edit draft</a><?php endif; ?></div>
</div>
<div class="form-card mb-3"><div class="row g-3">
  <div class="col-md-2"><span class="text-muted">Purchase request</span><div><?= e($row['request_number']?:'—') ?></div></div>
  <div class="col-md-2"><span class="text-muted">Goods receiving</span><div><?= e($row['receiving_number']?:'—') ?></div></div>
  <div class="col-md-2"><span class="text-muted">Invoice date</span><div><?= e($row['invoice_date']) ?></div></div>
  <div class="col-md-2"><span class="text-muted">Delivery date</span><div><?= e($row['delivery_date']?:'—') ?></div></div>
  <div class="col-md-2"><span class="text-muted">Payment</span><div><?= e(ucwords(str_replace('_',' ',$row['payment_status']))) ?></div></div>
  <div class="col-md-2"><span class="text-muted">Terms / due</span><div><?= e($row['payment_terms_label']??'—') ?> · <?= e($row['due_date']?:'—') ?></div></div>
  <div class="col-md-3"><span class="text-muted">PO/GRN/Invoice match</span><div><?= e(ucwords(str_replace('_',' ',$row['match_status']??'unmatched'))) ?> · Variance £<?= number_format((float)($row['variance_amount']??0),2) ?></div></div>
</div></div>
<div class="form-card">
  <div class="section-heading">Supplier invoice products</div>
  <div class="table-responsive"><table class="table" style="min-width:1250px">
    <thead><tr><th>Product description</th><th>Qty</th><th>Batch no.</th><th>Expiry</th><th>Rate £</th><th>Disc %</th><th>Disc/Rebate £</th><th>VAT</th><th>VAT £</th><th>Notes</th><th>Value ex VAT £</th></tr></thead>
    <tbody><?php foreach($items as $it): ?><tr>
      <td><?= e($it['product_name']) ?></td><td><?= number_format((float)$it['quantity'],2) ?></td>
      <td><?= e(($it['batch_mode']??'pending')==='pending'?'Pending':($it['batch_number']?:'—')) ?></td><td><?= e($it['expiry_date']?:'—') ?></td>
      <td><?= number_format((float)$it['unit_price'],4) ?></td><td><?= number_format((float)$it['discount_percent'],2) ?>%</td>
      <td><?= number_format((float)($it['discount_rebate_per_unit']??$it['rebate_per_unit']??0),4) ?></td><td><?= number_format((float)$it['vat_rate'],2) ?>%</td>
      <td><?= number_format((float)($it['vat_amount']??0),2) ?></td><td><?= e($it['notes']??'') ?></td><td><?= number_format((float)$it['line_total'],2) ?></td>
    </tr><?php endforeach; ?></tbody>
    <tfoot><tr><td colspan="10" class="text-end">Total without VAT</td><td>£<?= number_format((float)$row['net_amount'],2) ?></td></tr><tr><td colspan="10" class="text-end">Total VAT</td><td>£<?= number_format((float)$row['vat_amount'],2) ?></td></tr><tr><td colspan="10" class="text-end fw-bold">Final total</td><td class="fw-bold">£<?= number_format((float)$row['gross_amount'],2) ?></td></tr></tfoot>
  </table></div>
</div>

<?php
use App\Models\SupplierInvoice;
$nextStatuses = $nextStatuses ?? [];
$canEdit = hasAccess('supplier_invoices', 'edit');
$canVoid = hasAccess('supplier_invoices', 'void');
$status = (string)($row['payment_status'] ?? '');
flash('flash_success'); flash('flash_error');
?>
<?php if ($status === 'void'): ?>
<div class="alert alert-secondary mt-3">Void<?= !empty($row['void_reason']) ? ': ' . e($row['void_reason']) : '' ?></div>
<?php endif; ?>
<?php if ($canEdit && !empty($nextStatuses) && $status !== 'void'): ?>
<div class="form-card mt-3">
  <div class="section-heading">Advance status</div>
  <p class="small text-muted mb-2">Commercial path only (draft→received/pending→sent_to_accountant). Payment posting (part paid / paid / overdue) stays in Accounts &amp; Tax. Void uses SoftLifecycle. No e-sign. GDP evidence fields are not altered here.</p>
  <?php foreach ($nextStatuses as $to): ?>
    <form method="POST" class="mb-2">
      <?php csrfField(); ?>
      <input type="hidden" name="advance_status" value="<?= e($to) ?>">
      <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(SupplierInvoice::STATUS[$to] ?? $to) ?></button>
    </form>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php if ($canVoid && !in_array($status, ['void','cancelled','paid','part_paid'], true)): ?>
<div class="form-card mt-3">
  <div class="section-heading">Void</div>
  <p class="small text-muted mb-2">SoftLifecycle void with mandatory reason. Line items soft-voided; no hard delete.</p>
  <form method="POST" onsubmit="var r=prompt('Void invoice?\nMandatory reason:'); if(!r||!r.trim()){alert('Reason required');return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;">
    <?php csrfField(); ?>
    <input type="hidden" name="void_id" value="<?= (int)$id ?>">
    <input type="hidden" name="void_reason" value="">
    <button type="submit" class="btn btn-sm btn-outline-warning w-100">Void invoice</button>
  </form>
</div>
<?php endif; ?>
