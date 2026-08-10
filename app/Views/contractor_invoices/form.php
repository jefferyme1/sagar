<?php use App\Models\ContractorInvoice;
$allowedStatuses = $allowedStatuses ?? array_keys(ContractorInvoice::CREATE_STATUSES);
flash('flash_error');
?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="form-card"><form method="POST"><?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-4"><label>Contractor</label><select name="contractor_id" class="form-select <?= isset($errors['contractor_id'])?'is-invalid':'' ?>"><option value="">—</option><?php foreach($contractors as $c): ?><option value="<?= $c['id'] ?>" <?= (int)($d['contractor_id']??0)===(int)$c['id']?'selected':'' ?>><?= e($c['contractor_name'].' / '.$c['service_type']) ?></option><?php endforeach; ?></select><?php if(isset($errors['contractor_id'])): ?><div class="invalid-feedback d-block"><?= e($errors['contractor_id']) ?></div><?php endif; ?></div>
  <div class="col-md-4"><label>Invoice Number</label><input name="invoice_number" class="form-control <?= isset($errors['invoice_number'])?'is-invalid':'' ?>" value="<?= e($d['invoice_number']??'') ?>"><?php if(isset($errors['invoice_number'])): ?><div class="invalid-feedback d-block"><?= e($errors['invoice_number']) ?></div><?php endif; ?></div>
  <div class="col-md-2"><label>Invoice Date</label><input type="date" name="invoice_date" class="form-control" value="<?= e(substr($d['invoice_date']??'',0,10)) ?>"></div>
  <div class="col-md-2"><label>Due Date</label><input type="date" name="due_date" class="form-control" value="<?= e(substr($d['due_date']??'',0,10)) ?>"></div>
  <div class="col-md-3"><label>Net</label><input type="number" step="0.01" name="net_amount" class="form-control" value="<?= e($d['net_amount']??'0') ?>"></div>
  <div class="col-md-2"><label>VAT Rate</label><input type="number" step="0.01" name="vat_rate" class="form-control" value="<?= e($d['vat_rate']??'20') ?>"></div>
  <div class="col-md-3"><label>VAT</label><input type="number" step="0.01" name="vat_amount" class="form-control" value="<?= e($d['vat_amount']??'0') ?>"></div>
  <div class="col-md-4"><label>Gross</label><input type="number" step="0.01" name="gross_amount" class="form-control" value="<?= e($d['gross_amount']??'0') ?>"></div>
  <div class="col-md-4"><label>Tax Category</label><select name="tax_category_id" class="form-select"><option value="">—</option><?php foreach($taxCategories as $t): ?><option value="<?= $t['id'] ?>" <?= (int)($d['tax_category_id']??0)===(int)$t['id']?'selected':'' ?>><?= e($t['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-4"><label>Status</label>
    <select name="status" class="form-select <?= isset($errors['status'])?'is-invalid':'' ?>">
      <?php foreach ($allowedStatuses as $k): ?>
      <option value="<?= e($k) ?>" <?= ($d['status']??'')===$k?'selected':'' ?>><?= e(ContractorInvoice::STATUS[$k] ?? $k) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if(isset($errors['status'])): ?><div class="invalid-feedback d-block"><?= e($errors['status']) ?></div><?php endif; ?>
    <div class="form-text">Payment statuses (part paid / paid / overdue) are set via Accounts &amp; Tax.</div>
  </div>
  <div class="col-md-4"><label>Paid Date</label><input type="date" name="paid_date" class="form-control" value="<?= e(substr($d['paid_date']??'',0,10)) ?>"></div>
  <div class="col-md-6"><label>Bank Reference</label><input name="bank_reference" class="form-control" value="<?= e($d['bank_reference']??'') ?>"></div>
  <div class="col-md-6"><label>Attachment File Path</label><input name="attachment_file" class="form-control" value="<?= e($d['attachment_file']??'') ?>"></div>
  <div class="col-12"><label>Notes</label><textarea name="notes" class="form-control"><?= e($d['notes']??'') ?></textarea></div>
</div>
<div class="mt-4 text-end"><button class="btn btn-primary">Save</button></div>
</form></div>
