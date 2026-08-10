<?php use App\Models\Qualification; ?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<div class="form-card">
  <form method="POST">
    <?php csrfField(); ?>
    <div class="row g-3">
      <div class="col-md-3">
        <label class="form-label">Dossier party <span class="text-danger">*</span></label>
        <select name="party_type" id="qualificationPartyType" class="form-select <?= isset($errors['party_type']) ? 'is-invalid' : '' ?>" required>
          <option value="customer" <?= ($d['party_type'] ?? '') === 'customer' ? 'selected' : '' ?>>Customer</option>
          <option value="supplier" <?= ($d['party_type'] ?? '') === 'supplier' ? 'selected' : '' ?>>Supplier</option>
        </select>
        <div class="form-text">One dossier covers one role only. Dual-role partners need separate customer and supplier dossiers.</div>
        <?php if (!empty($errors['party_type'])): ?><div class="invalid-feedback"><?= e($errors['party_type']) ?></div><?php endif; ?>
      </div>
      <div class="col-md-4" id="qualificationCustomerWrap">
        <label class="form-label">Customer <span class="text-danger">*</span></label>
        <?php
          $lookupName='customer_id'; $lookupType='customer'; $lookupId='qualificationCustomer';
          $lookupValue=(string)(int)($d['customer_id']??0) ?: '';
          $lookupLabel=lookupLabelFromList($customers??[], $d['customer_id']??0, 'customer_name');
          $lookupRequired=false; $lookupPlaceholder='Type to search customer…';
          $lookupErrors=$errors['customer_id']??''; $lookupValueMode='id'; $lookupFilterSelector=''; $lookupExtraClass='';
          require __DIR__.'/../partials/lookup_picker.php';
        ?>
      </div>
      <div class="col-md-4" id="qualificationSupplierWrap">
        <label class="form-label">Supplier <span class="text-danger">*</span></label>
        <?php
          $lookupName='supplier_id'; $lookupType='supplier'; $lookupId='qualificationSupplier';
          $lookupValue=(string)(int)($d['supplier_id']??0) ?: '';
          $lookupLabel=lookupLabelFromList($suppliers??[], $d['supplier_id']??0, 'company_name');
          $lookupRequired=false; $lookupPlaceholder='Type to search supplier…';
          $lookupErrors=$errors['supplier_id']??''; $lookupValueMode='id'; $lookupFilterSelector=''; $lookupExtraClass='';
          require __DIR__.'/../partials/lookup_picker.php';
        ?>
      </div>
      <div class="col-md-3">
        <label class="form-label">Site <span class="text-danger">*</span></label>
        <select name="site_id" class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>" required>
          <option value="">— Select site —</option>
          <?php foreach (($sites ?? []) as $s): ?>
          <option value="<?= (int)$s['id'] ?>" <?= (int)($d['site_id'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['site_name']) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if (!empty($errors['site_id'])): ?><div class="invalid-feedback d-block"><?= e($errors['site_id']) ?></div><?php endif; ?>
      </div>
      <div class="col-md-3">
        <label class="form-label">Risk</label>
        <select name="risk_rating" class="form-select">
          <?php foreach (Qualification::RISK as $k => $v): ?>
          <option value="<?= e($k) ?>" <?= ($d['risk_rating'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">Review cycle (months)</label>
        <input type="number" name="review_cycle_months" class="form-control" value="<?= e($d['review_cycle_months'] ?? '12') ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">Review due</label>
        <input type="date" name="review_due_date" class="form-control" value="<?= e(substr($d['review_due_date'] ?? '', 0, 10)) ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">Next licence review</label>
        <input type="date" name="next_licence_review_date" class="form-control" value="<?= e(substr($d['next_licence_review_date'] ?? '', 0, 10)) ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Technical agreement (optional)</label>
        <select name="technical_agreement_id" class="form-select">
          <option value="">—</option>
          <?php foreach (($agreements ?? []) as $ta): ?>
          <option value="<?= (int)$ta['id'] ?>" <?= (int)($d['technical_agreement_id'] ?? 0) === (int)$ta['id'] ? 'selected' : '' ?>>
            <?= e(($ta['agreement_number'] ?? '') . ' — ' . ($ta['party_name'] ?? '')) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-12">
        <label class="form-label">Account opening notes</label>
        <textarea name="account_opening_form" class="form-control" rows="2"><?= e($d['account_opening_form'] ?? '') ?></textarea>
      </div>
      <div class="col-12">
        <label class="form-label">Licence / GDP check *</label>
        <textarea name="licence_check" class="form-control" rows="2" required><?= e($d['licence_check'] ?? '') ?></textarea>
        <?php if (!empty($errors['licence_check'])): ?><div class="text-danger small"><?= e($errors['licence_check']) ?></div><?php endif; ?>
      </div>
      <div class="col-12">
        <label class="form-label">Questionnaire summary</label>
        <textarea name="questionnaire" class="form-control" rows="2"><?= e($d['questionnaire'] ?? '') ?></textarea>
      </div>
      <div class="col-12">
        <label class="form-label">Risk assessment</label>
        <textarea name="risk_assessment" class="form-control" rows="2"><?= e($d['risk_assessment'] ?? '') ?></textarea>
      </div>
      <div class="col-12">
        <label class="form-label">Notes</label>
        <textarea name="notes" class="form-control" rows="2"><?= e($d['notes'] ?? '') ?></textarea>
      </div>
      <input type="hidden" name="approval_decision" value="<?= e($d['approval_decision'] ?? 'pending') ?>">
      <input type="hidden" name="rp_approved_by" value="<?= e($d['rp_approved_by'] ?? '') ?>">
      <input type="hidden" name="rp_approval_date" value="<?= e($d['rp_approval_date'] ?? '') ?>">
      <input type="hidden" name="evidence_file" value="<?= e($d['evidence_file'] ?? '') ?>">
    </div>
    <div class="mt-4 d-flex justify-content-between">
      <p class="text-muted small mb-0">After save, open the dossier to complete checklist, uploads and RP e-sign. Decision is set by RP only.</p>
      <button class="btn btn-primary">Save &amp; open dossier</button>
    </div>
  </form>
</div>
<script>
(function () {
  var type = document.getElementById('qualificationPartyType');
  var customerWrap = document.getElementById('qualificationCustomerWrap');
  var supplierWrap = document.getElementById('qualificationSupplierWrap');
  function setWrap(wrap, enabled, required) {
    if (!wrap) return;
    wrap.hidden = !enabled;
    wrap.querySelectorAll('input').forEach(function (inp) {
      inp.disabled = !enabled;
      if (!enabled) inp.value = '';
      if (inp.classList.contains('lookup-search-input') || inp.classList.contains('lookup-value-input')) {
        if (required) inp.setAttribute('required', 'required');
        else inp.removeAttribute('required');
      }
    });
  }
  function syncParty() {
    var isCustomer = type && type.value === 'customer';
    setWrap(customerWrap, isCustomer, isCustomer);
    setWrap(supplierWrap, !isCustomer, !isCustomer);
  }
  if (type && customerWrap && supplierWrap) {
    type.addEventListener('change', syncParty);
    syncParty();
  }
})();
</script>
