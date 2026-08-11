<div class="page-header">
    <div><h1><i class="bi bi-plus-circle me-2"></i>New Batch</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/batch">Batch / Stock</a></li>
        <li class="breadcrumb-item active">New Batch</li>
    </ol></nav></div>
    <a href="<?= \App\Core\Url::base() ?>/batch" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Please correct the errors.</div><?php endif; ?>

<form method="POST" action="<?= \App\Core\Url::base() ?>/batch/create" novalidate id="batchCreateForm">
<?php csrfField(); ?>
<div class="form-card mb-3">
    <div class="section-heading">Pack scan (optional)</div>
    <p class="text-muted small mb-2">Scan a medicine pack <strong>2D Data Matrix</strong> with a USB scanner (or paste the code). Batch + expiry come from the code; name / manufacturer / strength / pack come from Product Master when the GTIN matches barcode. Not FMD verification.</p>
    <div class="row g-2 align-items-end">
        <div class="col-md-8">
            <label class="form-label" for="packScanInput">Scan / paste pack code</label>
            <input type="text" class="form-control" id="packScanInput" data-pack-scan autocomplete="off" placeholder="Focus here and scan…" inputmode="text">
        </div>
        <div class="col-md-4">
            <div id="packScanStatus" class="small text-muted" role="status" aria-live="polite"></div>
        </div>
    </div>
    <div id="packScanResultCard" class="border rounded p-3 mt-3 bg-light" hidden>
        <div class="fw-semibold mb-2" style="font-size:0.9rem;">Scan match</div>
        <div class="row g-2" style="font-size:0.82rem;">
            <div class="col-md-6"><span class="text-muted">Product</span><div data-scan-field="name">—</div></div>
            <div class="col-md-6"><span class="text-muted">Manufacturer</span><div data-scan-field="manufacturer">—</div></div>
            <div class="col-md-3"><span class="text-muted">Strength</span><div data-scan-field="strength">—</div></div>
            <div class="col-md-3"><span class="text-muted">Form / pack</span><div data-scan-field="form_pack">—</div></div>
            <div class="col-md-3"><span class="text-muted">Batch</span><div data-scan-field="batch_number">—</div></div>
            <div class="col-md-3"><span class="text-muted">Expiry</span><div data-scan-field="expiry_date">—</div></div>
            <div class="col-md-6"><span class="text-muted">GTIN</span><div data-scan-field="gtin">—</div></div>
            <div class="col-md-6"><span class="text-muted">SKU</span><div data-scan-field="sku">—</div></div>
        </div>
        <div id="packScanResultHint" class="small mt-2 mb-0"></div>
    </div>
</div>
<div class="form-card mb-3">
    <div class="section-heading">Batch Identification</div>
    <div class="row g-3">
        <div class="col-md-5"><label class="form-label">Product <span class="text-danger">*</span></label>
            <?php
              $lookupName='product_id'; $lookupType='product';
              $lookupValue=(string)(int)($d['product_id']??0) ?: '';
              $lookupLabel=lookupLabelFromList($products??[], $d['product_id']??0, 'name', 'sku');
              $lookupRequired=true; $lookupPlaceholder='Type to search product…';
              $lookupErrors=$errors['product_id']??''; $lookupValueMode='id'; $lookupFilterSelector=''; $lookupExtraClass='';
              require __DIR__.'/../partials/lookup_picker.php';
            ?>
        </div>
        <div class="col-md-4"><label class="form-label">Batch Number <span class="text-danger">*</span></label>
            <input type="text" class="form-control <?= isset($errors['batch_number'])?'is-invalid':'' ?>" name="batch_number" value="<?= e($d['batch_number']) ?>">
            <div class="invalid-feedback"><?= e($errors['batch_number']??'') ?></div>
        </div>
        <div class="col-md-3"><label class="form-label">Expiry Date <span class="text-danger">*</span></label>
            <input type="date" class="form-control <?= isset($errors['expiry_date'])?'is-invalid':'' ?>" name="expiry_date" value="<?= e($d['expiry_date']) ?>">
            <div class="invalid-feedback"><?= e($errors['expiry_date']??'') ?></div>
        </div>
    </div>
</div>
<div class="form-card mb-3">
    <div class="section-heading">Provenance (Where It Came From)</div>
    <div class="row g-3">
        <div class="col-md-4"><label class="form-label">Supplier</label>
            <?php
              $lookupName='supplier_id'; $lookupType='supplier';
              $lookupValue=(string)(int)($d['supplier_id']??0) ?: '';
              $lookupLabel=lookupLabelFromList($suppliers??[], $d['supplier_id']??0, 'company_name');
              $lookupRequired=false; $lookupPlaceholder='Type to search supplier…';
              $lookupErrors=''; $lookupValueMode='id'; $lookupFilterSelector=''; $lookupExtraClass='';
              require __DIR__.'/../partials/lookup_picker.php';
            ?>
        </div>
        <div class="col-md-2"><label class="form-label">Purchase Date</label><input type="date" class="form-control" name="purchase_date" value="<?= e($d['purchase_date']) ?>"></div>
        <div class="col-md-3"><label class="form-label">Linked Purchase Invoice</label><input type="text" class="form-control" name="linked_purchase_invoice" value="<?= e($d['linked_purchase_invoice']) ?>" placeholder="e.g. INV-0001"></div>
        <div class="col-md-3"><label class="form-label">Purchase Order ID</label><input type="number" class="form-control" name="purchase_order_id" value="<?= e($d['purchase_order_id']) ?>" placeholder="optional"></div>
    </div>
</div>
<div class="form-card mb-3">
    <div class="section-heading">Storage &amp; Quantity</div>
    <div class="row g-3">
        <div class="col-md-3"><label class="form-label">Site <span class="text-danger">*</span></label>
            <select class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>" name="site_id">
                <option value="">— Select site —</option>
                <?php foreach ($sites as $st): ?>
                <option value="<?= (int)$st['id'] ?>" <?= (int)($d['site_id'] ?? 0) === (int)$st['id'] ? 'selected' : '' ?>><?= e($st['site_name']) ?><?= !empty($st['site_code']) ? ' ('.e($st['site_code']).')' : '' ?></option>
                <?php endforeach; ?>
            </select>
            <div class="invalid-feedback"><?= e($errors['site_id']??'') ?></div>
        </div>
        <div class="col-md-3"><label class="form-label">Storage Location</label><input type="text" class="form-control" name="storage_location" value="<?= e($d['storage_location']) ?>" placeholder="e.g. Fridge 1 / Shelf A1"></div>
        <div class="col-md-3"><label class="form-label">Quantity Received <span class="text-danger">*</span></label>
            <input type="number" step="0.01" min="0.01" class="form-control <?= isset($errors['quantity_received'])?'is-invalid':'' ?>" name="quantity_received" value="<?= e($d['quantity_received']) ?>">
            <div class="invalid-feedback"><?= e($errors['quantity_received']??'') ?></div>
        </div>
        <div class="col-md-3"><label class="form-label">Status</label>
            <select class="form-select" name="status">
                <?php foreach ($statuses as $val=>$label): ?><option value="<?= $val ?>" <?= $d['status']===$val?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-12"><label class="form-label">Status Reason (if quarantined/damaged/etc.)</label><input type="text" class="form-control" name="status_reason" value="<?= e($d['status_reason']) ?>"></div>
        <div class="col-12"><label class="form-label">Notes</label><textarea class="form-control" name="notes" rows="3"><?= e($d['notes']) ?></textarea></div>
    </div>
</div>
<div class="d-flex justify-content-end gap-2">
    <a href="<?= \App\Core\Url::base() ?>/batch" class="btn btn-outline-secondary">Cancel</a>
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Save Batch</button>
</div>
</form>
