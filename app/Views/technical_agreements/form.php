<?php use App\Models\TechnicalAgreement; ?>
<?php $allowedStatuses = $allowedStatuses ?? array_keys(TechnicalAgreement::CREATE_STATUSES); ?>
<?php $selectedSiteIds = $selectedSiteIds ?? []; ?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<?php if ($errors): ?><div class="alert alert-danger">Please complete required fields.<?php if (!empty($errors['status'])): ?> <?= e($errors['status']) ?><?php endif; ?><?php if (!empty($errors['site_ids'])): ?> <?= e($errors['site_ids']) ?><?php endif; ?></div><?php endif; ?>
<div class="form-card">
<form method="POST" enctype="multipart/form-data">
<?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-3"><label>Type</label><select name="agreement_type" id="taAgreementType" class="form-select"><?php foreach (TechnicalAgreement::TYPES as $k => $v): ?><option value="<?= e($k) ?>" <?= ($d['agreement_type'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-4">
    <label>Direction</label>
    <select name="direction" id="taDirection" class="form-select">
      <?php foreach (TechnicalAgreement::DIRECTIONS as $k => $v): ?>
      <option value="<?= e($k) ?>" <?= ($d['direction'] ?? 'outbound_aarjay_template') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
      <?php endforeach; ?>
    </select>
    <div class="form-text">Outbound = AARJAY template + matrix. Inbound = their TA for RP review / countersign.</div>
  </div>
  <div class="col-md-3"><label>Party Name <span class="text-danger">*</span></label><input name="party_name" id="taPartyName" class="form-control" value="<?= e($d['party_name'] ?? '') ?>" placeholder="Fills when you select a party"><div class="form-text">Required. Auto-fills from the party picker below.</div></div>
  <div class="col-md-2">
    <label>Status</label>
    <select name="status" class="form-select <?= isset($errors['status']) ? 'is-invalid' : '' ?>">
      <?php foreach ($allowedStatuses as $k): ?>
      <option value="<?= e($k) ?>" <?= ($d['status'] ?? '') === $k ? 'selected' : '' ?>><?= e(TechnicalAgreement::STATUSES[$k] ?? $k) ?></option>
      <?php endforeach; ?>
    </select>
    <div class="form-text">Outbound: Generate → Issue → Signed → Active.</div>
  </div>

  <div class="col-12">
    <label class="form-label">Site coverage <span class="text-danger">*</span></label>
    <div class="d-flex flex-wrap gap-2 mb-2">
      <button type="button" class="btn btn-sm btn-outline-secondary" data-site-helper="all">All my sites</button>
      <button type="button" class="btn btn-sm btn-outline-secondary" data-site-helper="clear">Clear</button>
    </div>
    <div class="row g-2" id="taSiteChecks">
      <?php foreach (($sites ?? []) as $i => $s): $sid = (int)$s['id']; ?>
      <div class="col-md-4">
        <div class="form-check">
          <input class="form-check-input ta-site-cb" type="checkbox" name="site_ids[]" value="<?= $sid ?>" id="site_<?= $sid ?>" data-site-index="<?= (int)$i ?>" <?= in_array($sid, $selectedSiteIds, true) ? 'checked' : '' ?>>
          <label class="form-check-label" for="site_<?= $sid ?>"><?= e($s['site_name']) ?></label>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php if (!empty($errors['site_ids'])): ?><div class="text-danger small mt-1"><?= e($errors['site_ids']) ?></div><?php endif; ?>
  </div>

  <div class="col-md-4 ta-party-wrap" data-types="supplier,other,transport" id="taWrapSupplier"><label>Supplier</label>
  <?php
    $lookupName='supplier_id'; $lookupType='supplier'; $lookupId='ta_supplier_lookup';
    $lookupValue=(string)(int)($d['supplier_id']??0) ?: '';
    $lookupLabel=lookupLabelFromList($suppliers??[], $d['supplier_id']??0, 'company_name');
    $lookupRequired=false; $lookupPlaceholder='Type to search supplier…';
    $lookupErrors=''; $lookupValueMode='id'; $lookupFilterSelector=''; $lookupExtraClass='';
    require __DIR__.'/../partials/lookup_picker.php';
  ?>
  </div>
  <div class="col-md-4 ta-party-wrap" data-types="customer,other" id="taWrapCustomer"><label>Customer</label>
  <?php
    $lookupName='customer_id'; $lookupType='customer'; $lookupId='ta_customer_lookup';
    $lookupValue=(string)(int)($d['customer_id']??0) ?: '';
    $lookupLabel=lookupLabelFromList($customers??[], $d['customer_id']??0, 'customer_name');
    $lookupRequired=false; $lookupPlaceholder='Type to search customer…';
    $lookupErrors=''; $lookupValueMode='id'; $lookupFilterSelector=''; $lookupExtraClass='';
    require __DIR__.'/../partials/lookup_picker.php';
  ?>
  </div>
  <div class="col-md-4 ta-party-wrap" data-types="contractor,other" id="taWrapContractor"><label>Contractor</label><select name="contractor_id" id="taContractor" class="form-select"><option value="">—</option><?php foreach ($contractors as $c): ?><option value="<?= $c['id'] ?>" <?= (int)($d['contractor_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['contractor_name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><label>Start</label><input type="date" name="start_date" class="form-control" value="<?= e(substr($d['start_date'] ?? '', 0, 10)) ?>"></div>
  <div class="col-md-3"><label>Review</label><input type="date" name="review_date" class="form-control" value="<?= e(substr($d['review_date'] ?? '', 0, 10)) ?>"></div>
  <div class="col-md-3"><label>Expiry</label><input type="date" name="expiry_date" class="form-control" value="<?= e(substr($d['expiry_date'] ?? '', 0, 10)) ?>"></div>
  <div class="col-md-3"><label>Approved By</label><select name="approved_by" class="form-select"><option value="">—</option><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= (int)($d['approved_by'] ?? 0) === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><label>Approval Date</label><input type="date" name="approval_date" class="form-control" value="<?= e(substr($d['approval_date'] ?? '', 0, 10)) ?>"></div>

  <div class="col-md-5 ta-outbound-block">
    <label>Signed copy (upload)</label>
    <?php
      $saName = 'signed_copy_upload';
      $saId = 'ta_signed_copy_upload';
      $saAccept = '.pdf,.doc,.docx';
      $saRequired = false;
      $saAriaLabel = 'Technical agreement signed copy';
      require __DIR__ . '/../partials/smart_attachment.php';
    ?>
    <input type="hidden" name="signed_copy_file" value="<?= e($d['signed_copy_file'] ?? '') ?>">
    <?php if (!empty($d['signed_copy_file'])): ?>
    <div class="form-text">Current: <a href="<?= e(fileUrl($d['signed_copy_file'])) ?>" target="_blank">Open signed copy</a></div>
    <?php else: ?>
    <div class="form-text">Upload the signed PDF. Soft void only — never hard-delete evidence.</div>
    <?php endif; ?>
  </div>

  <div class="col-md-5 ta-inbound-block">
    <label>Inbound TA PDF (their agreement)</label>
    <?php
      $saName = 'inbound_ta_upload';
      $saId = 'ta_inbound_ta_upload';
      $saAccept = '.pdf,.doc,.docx';
      $saRequired = false;
      $saAriaLabel = 'Inbound technical agreement PDF';
      require __DIR__ . '/../partials/smart_attachment.php';
    ?>
    <input type="hidden" name="inbound_source_file" value="<?= e($d['inbound_source_file'] ?? '') ?>">
    <?php if (!empty($d['inbound_source_file'])): ?>
    <div class="form-text">Current: <a href="<?= e(fileUrl($d['inbound_source_file'])) ?>" target="_blank">Open inbound TA</a></div>
    <?php endif; ?>
  </div>
  <div class="col-md-2 ta-inbound-block">
    <label>Countersign optional</label>
    <select name="countersign_optional" class="form-select">
      <option value="1" <?= !empty($d['countersign_optional']) ? 'selected' : '' ?>>Yes</option>
      <option value="0" <?= empty($d['countersign_optional']) ? 'selected' : '' ?>>No (required)</option>
    </select>
  </div>
  <div class="col-12 ta-inbound-block">
    <label>RP review notes</label>
    <textarea name="rp_review_notes" class="form-control" rows="3"><?= e($d['rp_review_notes'] ?? '') ?></textarea>
  </div>

  <div class="col-12 ta-outbound-block"><label>Key GDP Responsibility Summary</label><textarea name="gdp_responsibility_summary" class="form-control" rows="4"><?= e($d['gdp_responsibility_summary'] ?? '') ?></textarea></div>
  <?php foreach (['cold_chain_responsibility', 'third_party_collection_responsibility', 'recall_responsibility', 'returns_responsibility', 'complaint_responsibility'] as $f): ?>
  <div class="col-md-6 ta-outbound-block"><label><?= e(ucwords(str_replace('_', ' ', $f))) ?></label><textarea name="<?= $f ?>" class="form-control" rows="3"><?= e($d[$f] ?? '') ?></textarea></div>
  <?php endforeach; ?>
</div>
<p class="small text-muted mt-3 mb-2">Moving status to <strong>Active</strong> / <strong>Signed</strong> requires an electronic signature below.</p>
<?php $esignSignatures = $esignSignatures ?? []; $esignRequired = false; require __DIR__ . '/../partials/esign_fields.php'; ?>
<div class="mt-4 text-end"><a href="<?= \App\Core\Url::base() ?>/technical-agreement<?= $id ? '/' . (int)$id : '' ?>" class="btn btn-outline-secondary">Cancel</a><button class="btn btn-primary">Save</button></div>
</form>
</div>
<script>
(function () {
  var checks = Array.prototype.slice.call(document.querySelectorAll('.ta-site-cb'));
  function applyHelper(mode) {
    checks.forEach(function (cb) { cb.checked = false; });
    if (mode === 'clear') return;
    if (mode === 'all') {
      checks.forEach(function (cb) { cb.checked = true; });
    }
  }
  document.querySelectorAll('[data-site-helper]').forEach(function (btn) {
    btn.addEventListener('click', function () { applyHelper(btn.getAttribute('data-site-helper')); });
  });
  function toggleDirection() {
    var dir = document.getElementById('taDirection');
    var inbound = dir && dir.value === 'inbound_counterparty';
    document.querySelectorAll('.ta-inbound-block').forEach(function (el) { el.style.display = inbound ? '' : 'none'; });
    document.querySelectorAll('.ta-outbound-block').forEach(function (el) { el.style.display = inbound ? 'none' : ''; });
  }
  function syncPartyType() {
    var typeEl = document.getElementById('taAgreementType');
    var t = (typeEl && typeEl.value) || 'supplier';
    document.querySelectorAll('.ta-party-wrap').forEach(function (wrap) {
      var types = (wrap.getAttribute('data-types') || '').split(',');
      wrap.style.display = types.indexOf(t) >= 0 || t === 'other' ? '' : 'none';
    });
  }
  function fillPartyNameFromLabel(label) {
    var name = document.getElementById('taPartyName');
    if (!name || !label) return;
    if (name.value.trim() === '') name.value = label;
  }
  var dirEl = document.getElementById('taDirection');
  if (dirEl) { dirEl.addEventListener('change', toggleDirection); toggleDirection(); }
  var typeEl = document.getElementById('taAgreementType');
  if (typeEl) { typeEl.addEventListener('change', syncPartyType); syncPartyType(); }
  var contractor = document.getElementById('taContractor');
  if (contractor) {
    contractor.addEventListener('change', function () {
      var opt = contractor.options[contractor.selectedIndex];
      if (opt && opt.value) fillPartyNameFromLabel(opt.textContent.trim());
    });
  }
  document.addEventListener('change', function (e) {
    var input = e.target;
    if (!input || !input.name) return;
    if (input.name === 'supplier_id' || input.name === 'customer_id') {
      // lookup_picker often keeps a visible label nearby
      var wrap = input.closest('.ta-party-wrap') || input.closest('.col-md-4');
      var labelInput = wrap && wrap.querySelector('input[type="text"], input[data-lookup-label]');
      if (labelInput && labelInput.value) fillPartyNameFromLabel(labelInput.value.trim());
    }
  });
})();
</script>
