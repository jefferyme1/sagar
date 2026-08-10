<?php use App\Models\CustomerInvoice; use App\Models\SalesOrder; ?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<?php if (!empty($errors)): ?><div class="alert alert-danger">Please correct the highlighted fields.</div><?php endif; ?>
<?php if (!empty($errors['customer_po'])): ?>
<div class="alert alert-danger"><strong>Customer PO:</strong> <?= e($errors['customer_po']) ?></div>
<?php endif; ?>
<?php
  $invType = (string)($tradeInvoiceType ?? $d['invoice_type'] ?? 'proforma');
  $poAge = $linkedSoPoAgeDays ?? null;
  $poDate = $linkedSoPoDate ?? null;
?>
<?php if ($invType === 'proforma'): ?>
<div class="alert alert-info">
  <strong>Proforma offer</strong> — qty/products may differ from the full customer PO.
  Batch and expiry stay <strong>Pending</strong> until Goods Receiving or stock allocation.
</div>
<?php elseif ($invType === 'final'): ?>
  <?php if ($poDate && $poAge !== null && $poAge > SalesOrder::CUSTOMER_PO_MAX_AGE_DAYS): ?>
  <div class="alert alert-danger">
    Customer PO date <?= e(substr((string)$poDate, 0, 10)) ?> is <?= (int)$poAge ?> days old
    (limit <?= (int)SalesOrder::CUSTOMER_PO_MAX_AGE_DAYS ?>). Final tax invoice cannot be saved.
  </div>
  <?php elseif ($poDate && $poAge !== null): ?>
  <div class="alert alert-secondary py-2 small">
    Customer PO date <?= e(substr((string)$poDate, 0, 10)) ?> · <?= (int)$poAge ?> day(s) old
    (must be ≤ <?= (int)SalesOrder::CUSTOMER_PO_MAX_AGE_DAYS ?> for final invoice).
  </div>
  <?php elseif ((int)($d['sales_order_id'] ?? 0) > 0 && !$poDate): ?>
  <div class="alert alert-warning">
    Linked Sales Order has no customer PO date. Capture PO date on the SO before issuing a final tax invoice.
  </div>
  <?php endif; ?>
<?php endif; ?>
<form method="POST"><?php csrfField(); ?>
  <input type="hidden" name="source_proforma_id" value="<?= (int)($d['source_proforma_id']??0) ?>">
  <div class="form-card mb-3">
    <div class="section-heading">Invoice Header</div>
    <div class="row g-3">
      <div class="col-md-3"><label>Type</label><?php if($id || !empty($d['source_proforma_id'])): ?><input type="hidden" name="invoice_type" value="<?= e($d['invoice_type']) ?>"><input class="form-control field-locked" value="<?= e(CustomerInvoice::TYPES[$d['invoice_type']]??$d['invoice_type']) ?>" readonly><?php else: ?><select name="invoice_type" class="form-select"><?php foreach(CustomerInvoice::TYPES as $k=>$v): ?><option value="<?= e($k) ?>" <?= ($d['invoice_type']??'')===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select><?php endif; ?></div>
      <div class="col-md-4"><label>Customer</label>
        <?php
          $lookupName='customer_id'; $lookupType='customer'; $lookupId='customerInvoiceCustomer';
          $lookupValue=(string)(int)($d['customer_id']??0) ?: '';
          $lookupLabel=lookupLabelFromList($customers??[], $d['customer_id']??0, 'customer_name');
          $lookupRequired=false; $lookupPlaceholder='Type to search customer…';
          $lookupErrors=''; $lookupValueMode='id'; $lookupFilterSelector=''; $lookupExtraClass='';
          require __DIR__.'/../partials/lookup_picker.php';
        ?>
      </div>
      <div class="col-md-5"><label>Customer PO / Sales Order</label><select name="sales_order_id" id="customerInvoiceOrder" class="form-select"><option value="">—</option><?php foreach($orders as $o): ?><option value="<?= $o['id'] ?>" data-customer-id="<?= (int)$o['customer_id'] ?>" <?= (int)($d['sales_order_id']??0)===(int)$o['id']?'selected':'' ?>><?= e($o['order_number'].' / £'.number_format((float)$o['total_amount'],2)) ?></option><?php endforeach; ?></select><div class="form-text">Selecting the order loads customer, PO and product lines.</div></div>
      <div class="col-md-3"><label>Customer PO</label><input name="customer_po_number" class="form-control" value="<?= e($d['customer_po_number']??'') ?>"></div>
      <div class="col-md-3"><label>Invoice Date</label><input type="date" name="invoice_date" class="form-control" value="<?= e(substr($d['invoice_date']??'',0,10)) ?>"></div>
      <div class="col-md-3"><label>Site <span class="text-danger">*</span></label>
        <select name="site_id" class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>" required>
          <option value="">— Select site —</option>
          <?php foreach (($sites ?? []) as $st): ?>
            <option value="<?= (int)$st['id'] ?>" <?= (int)($d['site_id'] ?? 0)===(int)$st['id']?'selected':'' ?>><?= e($st['site_name']) ?><?= !empty($st['site_code']) ? ' ('.e($st['site_code']).')' : '' ?></option>
          <?php endforeach; ?>
        </select>
        <?php if (isset($errors['site_id'])): ?><div class="invalid-feedback"><?= e($errors['site_id']) ?></div><?php endif; ?>
      </div>
      <div class="col-md-3"><label>Payment Terms</label><select name="payment_terms_code" class="form-select payment-terms-select"><?php foreach(\App\Helpers\PaymentTermHelper::OPTIONS as $code=>$term): ?><option value="<?= e($code) ?>" data-days="<?= (int)$term['days'] ?>" <?= ($d['payment_terms_code']??'upfront')===$code?'selected':'' ?>><?= e($term['label']) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-3"><label>Due Date</label><input type="date" name="due_date" class="form-control" value="<?= e(substr($d['due_date']??'',0,10)) ?>"></div>
      <div class="col-md-3"><label>Status</label><select name="payment_status" class="form-select"><?php foreach(CustomerInvoice::STATUS as $k=>$v): ?><option value="<?= e($k) ?>" <?= ($d['payment_status']??'')===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-3"><label>Net</label><input type="number" step=".01" name="net_amount" class="form-control field-locked" value="<?= e($d['net_amount']??'0') ?>" readonly tabindex="-1"></div>
      <div class="col-md-3"><label>VAT</label><input type="number" step=".01" name="vat_amount" class="form-control field-locked" value="<?= e($d['vat_amount']??'0') ?>" readonly tabindex="-1"></div>
      <div class="col-md-3"><label>Gross</label><input type="number" step=".01" name="gross_amount" class="form-control field-locked" value="<?= e($d['gross_amount']??'0') ?>" readonly tabindex="-1"></div>
      <div class="col-md-3"><label>Paid Date</label><input type="date" name="paid_date" class="form-control" value="<?= e(substr($d['paid_date']??'',0,10)) ?>"></div>
      <div class="col-md-4"><label>Bank Reference</label><input name="bank_reference" class="form-control" value="<?= e($d['bank_reference']??'') ?>"></div>
      <div class="col-12"><label>Notes</label><textarea name="notes" class="form-control"><?= e($d['notes']??'') ?></textarea></div>
    </div>
  </div>
  <?php
    $tradeRateSource = 'selling';
    $tradeInvoiceType = $invType;
    include __DIR__ . '/../partials/trade_invoice_lines.php';
  ?>
  <div class="text-end"><button class="btn btn-primary">Save invoice</button></div>
</form>
<?php if (!$id): ?><script>
document.getElementById('customerInvoiceOrder')?.addEventListener('change', function () {
  if(this.value) window.location.href='<?= \App\Core\Url::base() ?>/customer-invoice/create?sales_order_id='+encodeURIComponent(this.value)+'&type=<?= e($d['invoice_type']??'proforma') ?>';
});
</script><?php endif; ?>
