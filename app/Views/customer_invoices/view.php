<?php $base=\App\Core\Url::base(); ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div><h1 class="page-title mb-0"><?= e($row['invoice_number']) ?></h1><div class="text-muted"><?= e(ucfirst($row['invoice_type'])) ?> · <?= e($row['customer_name']) ?></div></div>
  <div class="d-flex gap-2"><?php if($row['invoice_type']==='proforma'): ?><a class="btn btn-success" href="<?= $base ?>/customer-invoice/create?proforma_id=<?= (int)$id ?>&type=final">Create final invoice</a><?php else: ?><a class="btn btn-outline-danger" href="<?= $base ?>/accounts/credit-note/create?customer_invoice_id=<?= (int)$id ?>">Create credit note</a><?php endif; ?><a class="btn btn-outline-primary" href="<?= $base ?>/customer-invoice/<?= (int)$id ?>/document"><i class="bi bi-file-earmark-text me-1"></i>Customer document</a><a class="btn btn-outline-primary" href="<?= $base ?>/communication/customer-invoice/<?= (int)$id ?>"><i class="bi bi-envelope me-1"></i>Email Invoice</a><?php if(($row['payment_status']??'draft')==='draft'): ?><a class="btn btn-primary" href="<?= $base ?>/customer-invoice/<?= (int)$id ?>/edit">Edit draft</a><?php endif; ?></div>
</div>
<?php if(!empty($linkedCreditNotes)): ?><div class="alert alert-warning"><strong>Linked credit notes:</strong> <?php foreach($linkedCreditNotes as $cn): ?><span class="ms-2"><?= e($cn['credit_number']) ?> (£<?= number_format((float)$cn['gross_amount'],2) ?>, <?= e($cn['status']) ?>)</span><?php endforeach; ?></div><?php endif; ?>

<?php if (($row['invoice_type'] ?? '') === 'proforma'): ?>
<div class="alert alert-info">
  <strong>Proforma offer</strong> — batch/expiry can stay Pending until Goods Receiving.
  Next: buy (PR), allocate stock, attach supplier invoice(s), then GRN → dispatch → final tax invoice.
</div>
<?php
  $soId = (int)($row['sales_order_id'] ?? 0);
  if ($soId > 0):
?>
<div class="form-card mb-3">
  <div class="section-heading">Fulfilment next steps</div>
  <div class="d-flex flex-wrap gap-2">
    <a class="btn btn-sm btn-outline-secondary" href="<?= $base ?>/sales-order/<?= $soId ?>">Open Sales Order deal board</a>
    <?php if (hasAccess('purchase_requests', 'create')): ?>
    <a class="btn btn-sm btn-warning" href="<?= $base ?>/purchase-request/create?sales_order_id=<?= $soId ?>">Create Purchase Request</a>
    <?php endif; ?>
    <?php if (hasAccess('supplier_invoices', 'create')): ?>
    <a class="btn btn-sm btn-outline-primary" href="<?= $base ?>/supplier-invoice/create?sales_order_id=<?= $soId ?>">Attach supplier invoice</a>
    <?php endif; ?>
    <?php if (hasAccess('goods_receivings', 'create')): ?>
    <a class="btn btn-sm btn-outline-secondary" href="<?= $base ?>/goods-receiving/create">Goods receiving (batch/expiry)</a>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>
<?php endif; ?>

<div class="form-card mb-3">
  <div class="row g-3">
    <div class="col-md-3"><span class="text-muted">Customer PO</span><div><?= e($row['customer_po_number']?:'—') ?></div></div>
    <div class="col-md-3"><span class="text-muted">Sales order</span><div><?php if(!empty($row['sales_order_id'])): ?><a href="<?= $base ?>/sales-order/<?= (int)$row['sales_order_id'] ?>"><?= e($row['order_number']?:'#'.$row['sales_order_id']) ?></a><?php else: ?><?= e($row['order_number']?:'—') ?><?php endif; ?></div></div>
    <div class="col-md-3"><span class="text-muted">Invoice date</span><div><?= e($row['invoice_date']) ?></div></div>
    <div class="col-md-3"><span class="text-muted">Payment terms / due</span><div><?= e($row['payment_terms_label']??'—') ?> · <?= e($row['due_date']?:'—') ?></div></div>
    <div class="col-md-3"><span class="text-muted">Status</span><div><?= e(ucfirst($row['payment_status'])) ?></div></div>
  </div>
</div>
<div class="form-card">
  <div class="section-heading">Internal product detail</div>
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
use App\Models\CustomerInvoice;
$nextStatuses = $nextStatuses ?? [];
$canEdit = hasAccess('customer_invoices', 'edit');
$canVoid = hasAccess('customer_invoices', 'void');
$status = (string)($row['payment_status'] ?? '');
flash('flash_success'); flash('flash_error');
?>
<?php if ($status === 'void'): ?>
<div class="alert alert-secondary mt-3">Void<?= !empty($row['void_reason']) ? ': ' . e($row['void_reason']) : '' ?></div>
<?php endif; ?>
<?php if ($canEdit && !empty($nextStatuses) && $status !== 'void'): ?>
<div class="form-card mt-3">
  <div class="section-heading">Advance status</div>
  <p class="small text-muted mb-2">Commercial path only (draft→sent/pending→sent_to_accountant). Payment posting (part paid / paid / overdue / credit note) stays in Accounts &amp; Tax. Void uses SoftLifecycle. No e-sign.</p>
  <?php foreach ($nextStatuses as $to): ?>
    <form method="POST" class="mb-2">
      <?php csrfField(); ?>
      <input type="hidden" name="advance_status" value="<?= e($to) ?>">
      <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(CustomerInvoice::STATUS[$to] ?? $to) ?></button>
    </form>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php if ($canVoid && !in_array($status, ['void','cancelled','paid','part_paid','credit_note_issued'], true)): ?>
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
