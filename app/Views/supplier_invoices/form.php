<?php use App\Models\SupplierInvoice; ?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<?php if ($errors): ?><div class="alert alert-danger">Please correct the invoice.</div><?php endif; ?>
<form method="POST" enctype="multipart/form-data"><?php csrfField(); ?>
  <input type="hidden" name="sales_order_id" value="<?= (int)($d['sales_order_id'] ?? 0) ?>">
  <div class="form-card mb-3">
    <div class="section-heading">Invoice Header</div>
    <div class="row g-3">
      <div class="col-md-3"><label>Supplier</label>
        <?php
          $lookupName='supplier_id'; $lookupType='supplier'; $lookupId='supplierInvoiceSupplier';
          $lookupValue=(string)(int)($d['supplier_id']??0) ?: '';
          $lookupLabel=lookupLabelFromList($suppliers??[], $d['supplier_id']??0, 'company_name');
          $lookupRequired=false; $lookupPlaceholder='Type to search supplier…';
          $lookupErrors=''; $lookupValueMode='id'; $lookupFilterSelector=''; $lookupExtraClass='';
          require __DIR__.'/../partials/lookup_picker.php';
        ?>
      </div>
      <div class="col-md-3"><label>Purchase Request</label><select name="purchase_request_id" id="supplierInvoicePr" class="form-select"><option value="">—</option><?php foreach($purchaseRequests as $pr): ?><option value="<?= $pr['id'] ?>" data-supplier-id="<?= (int)$pr['supplier_id'] ?>" <?= (int)($d['purchase_request_id']??0)===(int)$pr['id']?'selected':'' ?>><?= e($pr['request_number'].' / £'.number_format((float)$pr['total_amount'],2)) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-3"><label>Goods Receiving</label><select name="goods_receiving_id" id="supplierInvoiceGrn" class="form-select"><option value="">—</option><?php foreach($goodsReceivings as $gr): ?><option value="<?= $gr['id'] ?>" <?= (int)($d['goods_receiving_id']??0)===(int)$gr['id']?'selected':'' ?>><?= e($gr['receiving_number'].' · '.$gr['received_date']) ?></option><?php endforeach; ?></select><div class="form-text">GRN loads received batches and expiry dates.</div></div>
      <div class="col-md-3"><label>Supplier Invoice #</label><input name="supplier_invoice_number" class="form-control" value="<?= e($d['supplier_invoice_number']??'') ?>"></div>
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
      <div class="col-md-3"><label>Delivery Date</label><input type="date" name="delivery_date" class="form-control" value="<?= e(substr($d['delivery_date']??'',0,10)) ?>"></div>
      <div class="col-md-3"><label>Payment Terms</label><select name="payment_terms_code" class="form-select payment-terms-select"><?php foreach(\App\Helpers\PaymentTermHelper::OPTIONS as $code=>$term): ?><option value="<?= e($code) ?>" data-days="<?= (int)$term['days'] ?>" <?= ($d['payment_terms_code']??'net_30')===$code?'selected':'' ?>><?= e($term['label']) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-3"><label>Due Date</label><input type="date" name="due_date" class="form-control" value="<?= e(substr($d['due_date']??'',0,10)) ?>"></div>
      <div class="col-md-3"><label>Status</label><select name="payment_status" class="form-select"><?php foreach(SupplierInvoice::STATUS as $k=>$v): ?><option value="<?= e($k) ?>" <?= ($d['payment_status']??'')===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-3"><label>Paid Date</label><input type="date" name="paid_date" class="form-control" value="<?= e(substr($d['paid_date']??'',0,10)) ?>"></div>
      <div class="col-md-3"><label>Net</label><input type="number" name="net_amount" class="form-control field-locked" value="<?= e($d['net_amount']??0) ?>" readonly tabindex="-1"></div>
      <div class="col-md-3"><label>VAT</label><input type="number" name="vat_amount" class="form-control field-locked" value="<?= e($d['vat_amount']??0) ?>" readonly tabindex="-1"></div>
      <div class="col-md-3"><label>Gross</label><input type="number" name="gross_amount" class="form-control field-locked" value="<?= e($d['gross_amount']??0) ?>" readonly tabindex="-1"></div>
      <div class="col-md-3"><label>Tax Category</label><select name="tax_category_id" class="form-select"><option value="">—</option><?php foreach($taxCategories as $t): ?><option value="<?= $t['id'] ?>" <?= (int)($d['tax_category_id']??0)===(int)$t['id']?'selected':'' ?>><?= e($t['name']) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-3"><label>PO/Invoice Match</label><input class="form-control field-locked" value="<?= e(ucwords(str_replace('_',' ',$d['match_status']??'unmatched'))) ?>" readonly><div class="form-text">Expected £<?= number_format((float)($d['expected_net_amount']??0),2) ?> · Variance £<?= number_format((float)($d['variance_amount']??0),2) ?></div></div>
      <div class="col-md-6"><label>Bank Reference</label><input name="bank_reference" class="form-control" value="<?= e($d['bank_reference']??'') ?>"></div>
      <div class="col-md-6"><label>Supplier Invoice Document</label><?php
        $saName = 'invoice_document';
        $saId = 'supplier_invoice_document';
        $saAccept = '.pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png';
        $saRequired = false;
        $saAriaLabel = 'Supplier invoice document';
        require __DIR__ . '/../partials/smart_attachment.php';
      ?><?php if(!empty($d['attachment_file'])): ?><div class="form-text">Current: <a href="<?= \App\Core\Url::base().'/'.e($d['attachment_file']) ?>" target="_blank">view document</a></div><?php endif; ?><?php if(isset($errors['invoice_document'])): ?><div class="text-danger small"><?= e($errors['invoice_document']) ?></div><?php endif; ?></div>
      <div class="col-12"><label>Notes</label><textarea name="notes" class="form-control"><?= e($d['notes']??'') ?></textarea></div>
    </div>
  </div>
  <?php $tradeRateSource = 'cost'; include __DIR__ . '/../partials/trade_invoice_lines.php'; ?>
  <div class="form-card mb-3">
    <div class="form-check">
      <input class="form-check-input" type="checkbox" name="post_to_grn" value="1" id="siPostToGrn" checked>
      <label class="form-check-label" for="siPostToGrn">
        <strong>Also post Received qty to Goods Receiving</strong>
        <span class="text-muted d-block small">Creates/updates GRN from received lines (auto PR if needed). Shortfall reasons go on the GRN. Batch pending → draft GRN; batch complete → Inspected + stock.</span>
      </label>
    </div>
  </div>
  <div class="text-end"><button class="btn btn-primary">Save supplier invoice</button></div>
</form>
<?php if (!$id): ?><script>
document.getElementById('supplierInvoicePr')?.addEventListener('change', function () {
  var opt=this.options[this.selectedIndex];
  var root=document.getElementById('supplierInvoiceSupplier');
  if(opt?.dataset.supplierId && root){
    var h=root.querySelector('input.lookup-value-input[type="hidden"]');
    var q=root.querySelector('.lookup-search-input');
    if(h) h.value=opt.dataset.supplierId;
    if(q) q.value=(opt.textContent||'').split('/')[0].trim();
    if(!h && root.tagName==='SELECT') root.value=opt.dataset.supplierId;
  }
  if(this.value) window.location.href='<?= \App\Core\Url::base() ?>/supplier-invoice/create?purchase_request_id='+encodeURIComponent(this.value);
});
document.getElementById('supplierInvoiceGrn')?.addEventListener('change', function () {
  if(this.value) window.location.href='<?= \App\Core\Url::base() ?>/supplier-invoice/create?goods_receiving_id='+encodeURIComponent(this.value);
});
</script><?php endif; ?>
