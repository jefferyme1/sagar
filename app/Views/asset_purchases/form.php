<?php
use App\Models\AssetPurchase;
$allowedStatuses = $allowedStatuses ?? array_keys(AssetPurchase::CREATE_STATUSES);
?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<?php if (!empty($errors)): ?>
<div class="alert alert-danger">
  <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
</div>
<?php endif; ?>
<div class="form-card">
  <form method="POST">
    <?php csrfField(); ?>
    <div class="row g-3">
      <div class="col-md-5">
        <label>Asset</label>
        <select name="asset_id" class="form-select">
          <option value="">—</option>
          <?php foreach ($assets as $a): ?>
          <option value="<?= $a['id'] ?>" <?= (int)($d['asset_id'] ?? 0) === (int)$a['id'] ? 'selected' : '' ?>><?= e($a['asset_tag'].' — '.$a['asset_name'].' / '.$a['site']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label>Purchase Date</label>
        <input type="date" name="purchase_date" class="form-control" value="<?= e(substr($d['purchase_date'] ?? '', 0, 10)) ?>">
      </div>
      <div class="col-md-4">
        <label>Supplier / Vendor</label>
        <input name="supplier_name" class="form-control" value="<?= e($d['supplier_name'] ?? '') ?>">
      </div>
      <div class="col-md-4">
        <label>Invoice Reference</label>
        <input name="invoice_reference" class="form-control" value="<?= e($d['invoice_reference'] ?? '') ?>">
      </div>
      <div class="col-md-2">
        <label>Net</label>
        <input type="number" step="0.01" name="net_amount" class="form-control" value="<?= e($d['net_amount'] ?? '0') ?>">
      </div>
      <div class="col-md-2">
        <label>VAT</label>
        <input type="number" step="0.01" name="vat_amount" class="form-control" value="<?= e($d['vat_amount'] ?? '0') ?>">
      </div>
      <div class="col-md-2">
        <label>Gross</label>
        <input type="number" step="0.01" name="gross_amount" class="form-control" value="<?= e($d['gross_amount'] ?? '0') ?>">
      </div>
      <div class="col-md-2">
        <label>Status</label>
        <select name="status" class="form-select">
          <?php foreach ($allowedStatuses as $k): ?>
          <option value="<?= e($k) ?>" <?= ($d['status'] ?? '') === $k ? 'selected' : '' ?>><?= e(AssetPurchase::STATUS[$k] ?? $k) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="form-text">Illegal jumps blocked — use Advance on the view.</div>
      </div>
      <div class="col-md-4">
        <label>Tax Category</label>
        <select name="tax_category_id" class="form-select">
          <option value="">—</option>
          <?php foreach ($taxCategories as $t): ?>
          <option value="<?= $t['id'] ?>" <?= (int)($d['tax_category_id'] ?? 0) === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label>Depreciation Category</label>
        <input name="depreciation_category" class="form-control" value="<?= e($d['depreciation_category'] ?? '') ?>">
      </div>
      <div class="col-md-4">
        <label>Warranty Expiry</label>
        <input type="date" name="warranty_expiry" class="form-control" value="<?= e(substr($d['warranty_expiry'] ?? '', 0, 10)) ?>">
      </div>
      <div class="col-12">
        <label>Accountant Notes</label>
        <textarea name="accountant_notes" class="form-control"><?= e($d['accountant_notes'] ?? '') ?></textarea>
      </div>
    </div>
    <div class="mt-4 text-end"><button class="btn btn-primary">Save</button></div>
  </form>
</div>
