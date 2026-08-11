<?php use App\Models\TechnicalAgreement; ?>
<?php $allowedStatuses = $allowedStatuses ?? array_keys(TechnicalAgreement::CREATE_STATUSES); ?>
<?php $selectedSiteIds = $selectedSiteIds ?? []; ?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<?php if ($errors): ?><div class="alert alert-danger">Please complete required fields.<?php if (!empty($errors['status'])): ?> <?= e($errors['status']) ?><?php endif; ?><?php if (!empty($errors['site_ids'])): ?> <?= e($errors['site_ids']) ?><?php endif; ?></div><?php endif; ?>
<div class="form-card">
<form method="POST" enctype="multipart/form-data">
<?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-3"><label>Type</label><select name="agreement_type" class="form-select"><?php foreach (TechnicalAgreement::TYPES as $k => $v): ?><option value="<?= e($k) ?>" <?= ($d['agreement_type'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-4">
    <label>Direction</label>
    <select name="direction" id="taDirection" class="form-select">
      <?php foreach (TechnicalAgreement::DIRECTIONS as $k => $v): ?>
      <option value="<?= e($k) ?>" <?= ($d['direction'] ?? 'outbound_aarjay_template') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
      <?php endforeach; ?>
    </select>
    <div class="form-text">Outbound = AARJAY template + matrix. Inbound = their TA for RP review / countersign.</div>
  </div>
  <div class="col-md-3"><label>Party Name</label><input name="party_name" class="form-control" value="<?= e($d['party_name'] ?? '') ?>"></div>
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
      <button type="button" class="btn btn-sm btn-outline-secondary" data-site-helper="one">One (first)</button>
      <button type="button" class="btn btn-sm btn-outline-secondary" data-site-helper="two">Two (first two)</button>
      <button type="button" class="btn btn-sm btn-outline-secondary" data-site-helper="both">Both (first two)</button>
      <button type="button" class="btn btn-sm btn-outline-secondary" data-site-helper="all">All</button>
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

  <div class="col-md-4"><label>Supplier</label><select name="supplier_id" class="form-select"><option value="">—</option><?php foreach ($suppliers as $s): ?><option value="<?= $s['id'] ?>" <?= (int)($d['supplier_id'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['company_name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-4"><label>Customer</label><select name="customer_id" class="form-select"><option value="">—</option><?php foreach ($customers as $c): ?><option value="<?= $c['id'] ?>" <?= (int)($d['customer_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['customer_name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-4"><label>Contractor</label><select name="contractor_id" class="form-select"><option value="">—</option><?php foreach ($contractors as $c): ?><option value="<?= $c['id'] ?>" <?= (int)($d['contractor_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['contractor_name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><label>Start</label><input type="date" name="start_date" class="form-control" value="<?= e(substr($d['start_date'] ?? '', 0, 10)) ?>"></div>
  <div class="col-md-3"><label>Review</label><input type="date" name="review_date" class="form-control" value="<?= e(substr($d['review_date'] ?? '', 0, 10)) ?>"></div>
  <div class="col-md-3"><label>Expiry</label><input type="date" name="expiry_date" class="form-control" value="<?= e(substr($d['expiry_date'] ?? '', 0, 10)) ?>"></div>
  <div class="col-md-3"><label>Approved By</label><select name="approved_by" class="form-select"><option value="">—</option><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= (int)($d['approved_by'] ?? 0) === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><label>Approval Date</label><input type="date" name="approval_date" class="form-control" value="<?= e(substr($d['approval_date'] ?? '', 0, 10)) ?>"></div>

  <div class="col-md-5 ta-outbound-block">
    <label>Signed copy (upload)</label>
    <input type="file" name="signed_copy_upload" class="form-control" accept=".pdf,.doc,.docx">
    <input type="hidden" name="signed_copy_file" value="<?= e($d['signed_copy_file'] ?? '') ?>">
    <?php if (!empty($d['signed_copy_file'])): ?>
    <div class="form-text">Current: <a href="<?= \App\Core\Url::base() ?>/<?= e(ltrim($d['signed_copy_file'], '/')) ?>" target="_blank"><?= e($d['signed_copy_file']) ?></a></div>
    <?php else: ?>
    <div class="form-text">Stored under uploads/technical_agreements/. SoftLifecycle — void attachments, never hard-delete.</div>
    <?php endif; ?>
  </div>

  <div class="col-md-5 ta-inbound-block">
    <label>Inbound TA PDF (their agreement)</label>
    <input type="file" name="inbound_ta_upload" class="form-control" accept=".pdf,.doc,.docx">
    <input type="hidden" name="inbound_source_file" value="<?= e($d['inbound_source_file'] ?? '') ?>">
    <?php if (!empty($d['inbound_source_file'])): ?>
    <div class="form-text">Current: <a href="<?= \App\Core\Url::base() ?>/<?= e(ltrim($d['inbound_source_file'], '/')) ?>" target="_blank"><?= e($d['inbound_source_file']) ?></a></div>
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
    var n = mode === 'all' ? checks.length : (mode === 'one' ? 1 : 2);
    checks.slice(0, n).forEach(function (cb) { cb.checked = true; });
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
  var dirEl = document.getElementById('taDirection');
  if (dirEl) { dirEl.addEventListener('change', toggleDirection); toggleDirection(); }
})();
</script>
