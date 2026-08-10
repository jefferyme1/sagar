<?php use App\Models\ReturnRecord; ?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><?= e($pageTitle) ?></h1>
    <p class="text-muted mb-0">Customer / supplier returns with quarantine decision and batch linkage.</p>
    <div class="alert alert-info mt-2 mb-0 py-2" style="font-size:0.85rem;">
      <strong>Updated:</strong> Choose <em>Type</em> first — shows only Customer, Supplier, or Contractor (FK to Contractor Master). No duplicate party questions.
    </div>
  </div>
  <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/return">Back</a>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="form-card">
<form method="POST">
<?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-3">
    <label class="form-label">Type *</label>
    <select name="return_type" id="returnType" class="form-select">
      <?php foreach (ReturnRecord::TYPES as $k => $v): ?>
      <option value="<?= e($k) ?>" <?= ($d['return_type'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-3" id="returnCustomerWrap">
    <label class="form-label">Customer *</label>
    <?php
      $lookupName='customer_id'; $lookupType='customer';
      $lookupValue=(string)(int)($d['customer_id']??0) ?: '';
      $lookupLabel=lookupLabelFromList($customers??[], $d['customer_id']??0, 'customer_name');
      $lookupRequired=false; $lookupPlaceholder='Type to search customer…';
      $lookupErrors=$errors['customer_id']??''; $lookupValueMode='id'; $lookupFilterSelector=''; $lookupExtraClass='';
      require __DIR__.'/../partials/lookup_picker.php';
    ?>
  </div>
  <div class="col-md-3" id="returnSupplierWrap">
    <label class="form-label">Supplier *</label>
    <?php
      $lookupName='supplier_id'; $lookupType='supplier';
      $lookupValue=(string)(int)($d['supplier_id']??0) ?: '';
      $lookupLabel=lookupLabelFromList($suppliers??[], $d['supplier_id']??0, 'company_name');
      $lookupRequired=false; $lookupPlaceholder='Type to search supplier…';
      $lookupErrors=$errors['supplier_id']??''; $lookupValueMode='id'; $lookupFilterSelector=''; $lookupExtraClass='';
      require __DIR__.'/../partials/lookup_picker.php';
    ?>
  </div>
  <div class="col-md-3" id="returnContractorWrap">
    <label class="form-label">Contractor *</label>
    <select name="contractor_id" id="returnContractor" class="form-select <?= isset($errors['contractor_id']) ? 'is-invalid' : '' ?>">
      <option value="">— Select contractor —</option>
      <?php foreach (($contractors ?? []) as $co): ?>
      <option value="<?= (int)$co['id'] ?>" <?= (int)($d['contractor_id'] ?? 0) === (int)$co['id'] ? 'selected' : '' ?>><?= e($co['contractor_name']) ?><?= !empty($co['service_type']) ? ' — ' . e($co['service_type']) : '' ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-3">
    <label class="form-label">Date *</label>
    <input type="date" name="return_date" class="form-control" value="<?= e(substr($d['return_date'] ?? '', 0, 10)) ?>" required>
  </div>
  <div class="col-md-3">
    <label class="form-label">Site <span class="text-danger">*</span></label>
    <select class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>" name="site_id" required>
      <option value="">— Select site —</option>
      <?php foreach (($sites ?? []) as $st): ?>
      <option value="<?= (int)$st['id'] ?>" <?= (int)($d['site_id'] ?? 0)===(int)$st['id']?'selected':'' ?>><?= e($st['site_name']) ?><?= !empty($st['site_code']) ? ' ('.e($st['site_code']).')' : '' ?></option>
      <?php endforeach; ?>
    </select>
    <?php if (isset($errors['site_id'])): ?><div class="invalid-feedback"><?= e($errors['site_id']) ?></div><?php endif; ?>
  </div>
  <div class="col-md-4">
    <label class="form-label">Product *</label>
    <?php
      $lookupName='product_id'; $lookupType='product';
      $lookupValue=(string)(int)($d['product_id']??0) ?: '';
      $lookupLabel=lookupLabelFromList($products??[], $d['product_id']??0, 'name', 'sku');
      $lookupRequired=true; $lookupPlaceholder='Type to search product…';
      $lookupErrors=$errors['product_id']??''; $lookupValueMode='id'; $lookupFilterSelector=''; $lookupExtraClass='';
      require __DIR__.'/../partials/lookup_picker.php';
    ?>
  </div>
  <div class="col-md-4">
    <label class="form-label">Batch</label>
    <?php
      $lookupName='batch_id'; $lookupType='batch';
      $lookupValue=(string)(int)($d['batch_id']??0) ?: '';
      $lookupLabel=lookupBatchLabelFromList($batches??[], $d['batch_id']??0);
      $lookupRequired=false; $lookupPlaceholder='Type to search batch…';
      $lookupErrors=$errors['batch_id']??''; $lookupValueMode='id';
      $lookupFilterSelector='input[name="product_id"]'; $lookupExtraClass='';
      require __DIR__.'/../partials/lookup_picker.php';
    ?>
  </div>
  <div class="col-md-2">
    <label class="form-label">Batch # snapshot</label>
    <input name="batch_number" class="form-control" value="<?= e($d['batch_number'] ?? '') ?>">
  </div>
  <div class="col-md-2">
    <label class="form-label">Quantity *</label>
    <input type="number" step="0.01" name="quantity" class="form-control" value="<?= e($d['quantity'] ?? '1') ?>" required>
  </div>
  <div class="col-12">
    <label class="form-label">Return Reason *</label>
    <textarea name="return_reason" class="form-control" rows="2" required><?= e($d['return_reason'] ?? '') ?></textarea>
  </div>
  <div class="col-md-4">
    <label class="form-label">Condition on Return</label>
    <input name="condition_on_return" class="form-control" value="<?= e($d['condition_on_return'] ?? '') ?>">
  </div>
  <div class="col-md-4">
    <label class="form-label">Quarantine Decision</label>
    <select name="quarantine_decision" class="form-select">
      <?php foreach (ReturnRecord::DECISIONS as $k => $v): ?>
      <option value="<?= e($k) ?>" <?= ($d['quarantine_decision'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-4">
    <label class="form-label">Status</label>
    <?php $allowedStatuses = $allowedStatuses ?? array_keys(ReturnRecord::CREATE_STATUSES); ?>
    <select name="status" class="form-select <?= isset($errors['status']) ? 'is-invalid' : '' ?>">
      <?php foreach ($allowedStatuses as $k): ?>
      <option value="<?= e($k) ?>" <?= ($d['status'] ?? '') === $k ? 'selected' : '' ?>><?= e(ReturnRecord::STATUSES[$k] ?? $k) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if (isset($errors['status'])): ?><div class="invalid-feedback d-block"><?= e($errors['status']) ?></div><?php endif; ?>
    <div class="form-text">One step at a time. Prefer Advance on the view to close (e-sign). Void is SoftLifecycle only.</div>
  </div>
  <div class="col-md-4">
    <label class="form-label">Credit Note</label>
    <select name="credit_note_id" class="form-select">
      <option value="">—</option>
      <?php foreach ($creditNotes as $c): ?>
      <option value="<?= (int)$c['id'] ?>" <?= (int)($d['credit_note_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['credit_number'] . ' ' . ($c['party_name'] ?? '')) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-4">
    <label class="form-label">Deviation</label>
    <select name="deviation_id" class="form-select">
      <option value="">—</option>
      <?php foreach ($deviations as $x): ?>
      <option value="<?= (int)$x['id'] ?>" <?= (int)($d['deviation_id'] ?? 0) === (int)$x['id'] ? 'selected' : '' ?>><?= e($x['deviation_number']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-4">
    <label class="form-label">CAPA</label>
    <select name="capa_id" class="form-select">
      <option value="">—</option>
      <?php foreach ($capas as $c): ?>
      <option value="<?= (int)$c['id'] ?>" <?= (int)($d['capa_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['capa_number']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <?php if (!empty($id)): ?>
  <div class="col-12">
    <label class="form-label">Change reason * <span class="text-muted">(required for GDP audit trail)</span></label>
    <input name="change_reason" class="form-control <?= isset($errors['change_reason']) ? 'is-invalid' : '' ?>" value="<?= e($changeReason ?? '') ?>" required placeholder="Why is this return being amended?">
  </div>
  <?php endif; ?>
</div>
<p class="small text-muted mt-3 mb-2">Setting status to <strong>Closed</strong> requires an electronic signature below.</p>
<?php $esignSignatures = $esignSignatures ?? []; $esignRequired = false; require __DIR__ . '/../partials/esign_fields.php'; ?>
<div class="mt-4 text-end">
  <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/return">Cancel</a>
  <button class="btn btn-primary">Save Return</button>
</div>
</form>
</div>
<script>
(function(){
  var typeEl=document.getElementById('returnType');
  var custWrap=document.getElementById('returnCustomerWrap');
  var suppWrap=document.getElementById('returnSupplierWrap');
  var coWrap=document.getElementById('returnContractorWrap');
  var co=document.getElementById('returnContractor');
  function clearLookup(wrap){
    if (!wrap) return;
    var h=wrap.querySelector('input.lookup-value-input[type="hidden"]');
    var q=wrap.querySelector('.lookup-search-input');
    if (h) h.value='';
    if (q) q.value='';
  }
  function sync(){
    var t=typeEl.value;
    custWrap.style.display = (t==='customer') ? '' : 'none';
    suppWrap.style.display = (t==='supplier') ? '' : 'none';
    if (coWrap) coWrap.style.display = (t==='contractor') ? '' : 'none';
    if (t!=='customer') clearLookup(custWrap);
    if (t!=='supplier') clearLookup(suppWrap);
    if (t!=='contractor' && co) co.value='';
  }
  typeEl.addEventListener('change', sync);
  sync();
})();
</script>
