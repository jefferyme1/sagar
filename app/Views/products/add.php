<?php flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-plus-circle me-2"></i>Add Product</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/product">Products</a></li>
        <li class="breadcrumb-item active">Add Product</li>
    </ol></nav></div>
    <a href="<?= \App\Core\Url::base() ?>/product" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Please correct the errors below.</div>
<?php endif; ?>

<form method="POST" action="<?= \App\Core\Url::base() ?>/product/create" novalidate>
<?php csrfField(); ?>
<div class="form-card mb-3">
    <div class="section-heading">Basic Information</div>
    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label">Product Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" name="name" value="<?= e($d['name']) ?>">
            <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= e($errors['name']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-4"><label class="form-label">Generic Name</label><input type="text" class="form-control" name="generic_name" value="<?= e($d['generic_name']) ?>"></div>
        <div class="col-md-4"><label class="form-label">Brand</label><input type="text" class="form-control" name="brand" value="<?= e($d['brand']) ?>"></div>
        <div class="col-md-4"><label class="form-label">Manufacturer</label><input type="text" class="form-control" name="manufacturer" value="<?= e($d['manufacturer']) ?>"></div>
        <div class="col-md-2">
            <label class="form-label">Category <span class="text-danger">*</span></label>
            <select class="form-select <?= isset($errors['category']) ? 'is-invalid' : '' ?>" name="category">
                <?php foreach (['tablet', 'capsule', 'liquid', 'injection', 'topical', 'inhaler', 'other'] as $c): ?>
                <option value="<?= $c ?>" <?= $d['category'] === $c ? 'selected' : '' ?>><?= ucfirst($c) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2"><label class="form-label">Form</label><input type="text" class="form-control" name="form" value="<?= e($d['form']) ?>" placeholder="e.g. Film-coated"></div>
        <div class="col-md-2"><label class="form-label">Strength</label><input type="text" class="form-control" name="strength" value="<?= e($d['strength']) ?>" placeholder="e.g. 500mg"></div>
        <div class="col-md-2">
            <label class="form-label">Unit</label>
            <select class="form-select" name="unit">
                <?php foreach (['each', 'box', 'pack', 'bottle'] as $u): ?>
                <option value="<?= $u ?>" <?= $d['unit'] === $u ? 'selected' : '' ?>><?= ucfirst($u) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Pack Size</label>
            <input type="text" class="form-control <?= isset($errors['pack_size']) ? 'is-invalid' : '' ?>" name="pack_size" maxlength="50" value="<?= e($d['pack_size'] ?? '') ?>" placeholder="e.g. 28, 4 pens, 200 doses">
            <div class="form-text">Enter the pack quantity or presentation shown on the manufacturer’s pack.</div>
            <?php if (isset($errors['pack_size'])): ?><div class="invalid-feedback"><?= e($errors['pack_size']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-3">
            <label class="form-label">SKU</label>
            <input type="text" class="form-control <?= isset($errors['sku']) ? 'is-invalid' : '' ?>" name="sku" value="<?= e($d['sku']) ?>" placeholder="Internal / dm+d code">
            <div class="form-text">Product code (not the pack barcode).</div>
            <?php if (isset($errors['sku'])): ?><div class="invalid-feedback"><?= e($errors['sku']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-3">
            <label class="form-label">Barcode (GTIN / EAN)</label>
            <input type="text" class="form-control <?= isset($errors['barcode']) ? 'is-invalid' : '' ?>" name="barcode" value="<?= e($d['barcode']) ?>" placeholder="8–14 digit pack barcode" inputmode="numeric">
            <div class="form-text">Scan/paste pack barcode here for New Batch matching.</div>
            <?php if (isset($errors['barcode'])): ?><div class="invalid-feedback"><?= e($errors['barcode']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-4">
            <label class="form-label">Supplier</label>
            <select class="form-select" name="supplier_id">
                <option value="">— None —</option>
                <?php foreach ($suppliers as $s): ?>
                <option value="<?= $s['id'] ?>" <?= $d['supplier_id'] == $s['id'] ? 'selected' : '' ?>><?= e($s['company_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="section-heading">Stock Management</div>
    <div class="row g-3">
        <div class="col-md-2">
            <label class="form-label">Available (batches)</label>
            <input type="text" class="form-control" value="0.00" disabled title="Stock lives on batches — not editable on Product Master">
            <div class="form-text">Starts at 0 until GRN/batches exist.</div>
        </div>
        <div class="col-md-2"><label class="form-label">Reorder Level</label><input type="number" step="0.01" class="form-control" name="reorder_level" value="<?= e($d['reorder_level']) ?>"></div>
        <div class="col-md-2"><label class="form-label">Reorder Quantity</label><input type="number" step="0.01" class="form-control" name="reorder_quantity" value="<?= e($d['reorder_quantity']) ?>"></div>
        <div class="col-md-2"><label class="form-label">Max Stock</label><input type="number" step="0.01" class="form-control" name="max_stock" value="<?= e($d['max_stock']) ?>"></div>
        <div class="col-md-2"><label class="form-label">Last Batch #</label><input type="text" class="form-control" name="last_batch_number" value="<?= e($d['last_batch_number']) ?>"></div>
        <div class="col-md-2"><label class="form-label">Last Expiry Date</label><input type="date" class="form-control" name="last_expiry_date" value="<?= e($d['last_expiry_date']) ?>"></div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="section-heading">Pricing</div>
    <div class="row g-3">
        <div class="col-md-3"><label class="form-label">Cost Price (£)</label><input type="number" step="0.01" min="0" class="form-control" name="cost_price" value="<?= e($d['cost_price']) ?>"></div>
        <div class="col-md-3"><label class="form-label">Selling Price (£)</label><input type="number" step="0.01" min="0" class="form-control" name="selling_price" value="<?= e($d['selling_price']) ?>"></div>
        <div class="col-md-2">
            <label class="form-label">VAT Rate</label>
            <select class="form-select" name="vat_rate">
                <option value="0" <?= $d['vat_rate'] == 0 ? 'selected' : '' ?>>0%</option>
                <option value="5" <?= $d['vat_rate'] == 5 ? 'selected' : '' ?>>5%</option>
                <option value="20" <?= $d['vat_rate'] == 20 ? 'selected' : '' ?>>20%</option>
            </select>
        </div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="section-heading">UK Regulatory</div>
    <div class="row g-3">
        <div class="col-md-3"><label class="form-label">Licence Number</label><input type="text" class="form-control" name="licence_number" value="<?= e($d['licence_number']) ?>"></div>
        <div class="col-md-3">
            <label class="form-label">Controlled Drug Schedule</label>
            <select class="form-select" name="controlled_drug_schedule">
                <?php foreach (['none', '1', '2', '3', '4', '5'] as $s): ?>
                <option value="<?= $s ?>" <?= $d['controlled_drug_schedule'] === $s ? 'selected' : '' ?>><?= $s === 'none' ? 'None (Not Controlled)' : "Schedule $s" ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Status</label>
            <select class="form-select <?= isset($errors['status']) ? 'is-invalid' : '' ?>" name="status">
                <?php $allowedStatuses = $allowedStatuses ?? array_keys(\App\Models\Product::CREATE_STATUSES); foreach ($allowedStatuses as $k): ?>
                <option value="<?= e($k) ?>" <?= ($d['status'] ?? '') === $k ? 'selected' : '' ?>><?= e(\App\Models\Product::STATUSES[$k] ?? ucfirst($k)) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (!empty($errors['status'])): ?><div class="invalid-feedback d-block"><?= e($errors['status']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <div class="form-check mt-4">
                <input class="form-check-input" type="checkbox" name="refrigeration_required" id="refrig" value="1" <?= $d['refrigeration_required'] ? 'checked' : '' ?>>
                <label class="form-check-label" for="refrig">Refrigeration Required</label>
            </div>
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <div class="form-check mt-4">
                <input class="form-check-input" type="checkbox" name="cold_chain_required" id="coldch" value="1" <?= $d['cold_chain_required'] ? 'checked' : '' ?>>
                <label class="form-check-label" for="coldch">Cold Chain Required</label>
            </div>
        </div>
        <div class="col-md-4">
            <label class="form-label">Storage Profile *</label>
            <select class="form-select <?= isset($errors['storage_profile_id'])?'is-invalid':'' ?>" name="storage_profile_id" id="storageProfile" required>
                <option value="">— Select storage profile —</option>
                <?php $spHelper = new \App\Models\StorageProfile(); foreach (($storageProfiles ?? []) as $sp): ?>
                <option value="<?= (int)$sp['id'] ?>"
                    data-min="<?= e($sp['min_temp_celsius'] ?? '') ?>"
                    data-max="<?= e($sp['max_temp_celsius'] ?? '') ?>"
                    <?= (int)($d['storage_profile_id'] ?? 0) === (int)$sp['id'] ? 'selected' : '' ?>>
                    <?= e($spHelper->optionLabel($sp)) ?>
                </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['storage_profile_id'])): ?><div class="invalid-feedback d-block"><?= e($errors['storage_profile_id']) ?></div><?php endif; ?>
            <div class="form-text"><a href="<?= \App\Core\Url::base() ?>/storage-profile" target="_blank">Manage storage profiles</a></div>
            <div class="form-text">Select a controlled profile. Limits come from the profile (not free-typed). Stock stays in Stock Management.</div>
        </div>
        <div class="col-md-2"><label class="form-label">Min Temp (°C)</label><input type="number" step="0.1" class="form-control" name="min_temp_celsius" id="minTemp" value="<?= e($d['min_temp_celsius']) ?>" readonly></div>
        <div class="col-md-2"><label class="form-label">Max Temp (°C)</label><input type="number" step="0.1" class="form-control" name="max_temp_celsius" id="maxTemp" value="<?= e($d['max_temp_celsius']) ?>" readonly></div>
    </div>
</div>

<div class="d-flex justify-content-end gap-2">
    <a href="<?= \App\Core\Url::base() ?>/product" class="btn btn-outline-secondary">Cancel</a>
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Save Product</button>
</div>
</form>

<script>
(function(){
  var sel=document.getElementById('storageProfile');
  var min=document.getElementById('minTemp');
  var max=document.getElementById('maxTemp');
  if(!sel||!min||!max) return;
  function sync(){
    var o=sel.options[sel.selectedIndex];
    if(!o) return;
    min.value=o.getAttribute('data-min')||'';
    max.value=o.getAttribute('data-max')||'';
  }
  sel.addEventListener('change', sync);
})();
</script>
