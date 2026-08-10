<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<div class="form-card"><form method="POST">
  <?php csrfField(); ?>
  <input type="hidden" name="customer_invoice_id" value="<?= (int)($d['customer_invoice_id']??0) ?>">
  <input type="hidden" name="sales_order_id" value="<?= (int)($d['sales_order_id']??0) ?>">
  <input type="hidden" name="dispatch_id" value="<?= (int)($d['dispatch_id']??0) ?>">
  <div class="row g-3">
    <div class="col-md-3"><label>Linked Invoice Ref</label><input name="linked_invoice_reference" class="form-control" value="<?= e($d['linked_invoice_reference']) ?>"></div>
    <div class="col-md-2"><label>Party Type</label><select name="party_type" class="form-select"><option value="customer" <?= $d['party_type']==='customer'?'selected':'' ?>>Customer</option><option value="supplier" <?= $d['party_type']==='supplier'?'selected':'' ?>>Supplier</option><option value="contractor" <?= $d['party_type']==='contractor'?'selected':'' ?>>Contractor</option></select></div>
    <div class="col-md-3"><label>Party Name</label><input name="party_name" class="form-control" value="<?= e($d['party_name']) ?>"></div>
    <div class="col-md-2"><label>Date</label><input type="date" name="credit_date" class="form-control" value="<?= e($d['credit_date']) ?>"></div>
    <div class="col-md-3"><label>Site <span class="text-danger">*</span></label>
      <select name="site_id" class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>" required>
        <option value="">— Select site —</option>
        <?php foreach (($sites ?? []) as $st): ?>
          <option value="<?= (int)$st['id'] ?>" <?= (int)($d['site_id'] ?? 0)===(int)$st['id']?'selected':'' ?>><?= e($st['site_name']) ?><?= !empty($st['site_code']) ? ' ('.e($st['site_code']).')' : '' ?></option>
        <?php endforeach; ?>
      </select>
      <?php if (isset($errors['site_id'])): ?><div class="invalid-feedback"><?= e($errors['site_id']) ?></div><?php endif; ?>
    </div>
    <div class="col-md-2"><label>Status</label><input class="form-control" value="Draft" disabled><input type="hidden" name="status" value="draft"><div class="form-text">Issue via Advance on the view.</div></div>
    <div class="col-12"><label>Reason / short delivery / missing item</label><textarea name="reason" class="form-control"><?= e($d['reason']) ?></textarea></div>
    <div class="col-md-3"><label>Net</label><input type="number" step="0.01" name="net_amount" class="form-control" value="<?= e($d['net_amount']) ?>"></div>
    <div class="col-md-3"><label>VAT</label><input type="number" step="0.01" name="vat_amount" class="form-control" value="<?= e($d['vat_amount']) ?>"></div>
    <div class="col-md-3"><label>Gross</label><input type="number" step="0.01" name="gross_amount" class="form-control" value="<?= e($d['gross_amount']) ?>"></div>
    <div class="col-md-3"><label>Tax Category</label><select name="tax_category_id" class="form-select"><option value="">—</option><?php foreach($taxCategories as $t): ?><option value="<?= $t['id'] ?>"><?= e($t['name']) ?></option><?php endforeach; ?></select></div>
  </div>
  <div class="mt-4 text-end"><button class="btn btn-primary">Save</button></div>
</form></div>
