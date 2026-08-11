<?php
use App\Models\AccountStatement;
$allowedStatuses = $allowedStatuses ?? array_keys(AccountStatement::CREATE_STATUSES);
$partyType = ($d['party_type'] ?? '') === 'supplier' ? 'supplier' : 'customer';
$partyId = (int)($d['party_id'] ?? 0);
?>
<div class="page-header">
  <h1><?= e($pageTitle) ?></h1>
  <p class="text-muted mb-0">Pick customer or supplier, set the period, then generate the statement.</p>
</div>
<?php if (!empty($errors['db'])): ?><div class="alert alert-danger"><?= e($errors['db']) ?></div><?php endif; ?>
<?php if (!empty($errors) && empty($errors['db'])): ?><div class="alert alert-danger"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div><?php endif; ?>
<div class="form-card">
<form method="POST" id="accountStatementForm"><?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-3">
    <label for="partyType">Party type</label>
    <select name="party_type" id="partyType" class="form-select">
      <option value="customer" <?= $partyType === 'customer' ? 'selected' : '' ?>>Customer</option>
      <option value="supplier" <?= $partyType === 'supplier' ? 'selected' : '' ?>>Supplier</option>
    </select>
  </div>
  <div class="col-md-5">
    <label for="partyId" id="partyLabel"><?= $partyType === 'supplier' ? 'Supplier' : 'Customer' ?></label>
    <select name="party_id" id="partyId" class="form-select <?= !empty($errors['party_id']) ? 'is-invalid' : '' ?>" required>
      <option value="" data-party="any"><?= $partyType === 'supplier' ? '— choose supplier —' : '— choose customer —' ?></option>
      <?php foreach ($customers as $c): ?>
        <option value="<?= (int)$c['id'] ?>" data-party="customer" <?= $partyType === 'customer' && $partyId === (int)$c['id'] ? 'selected' : '' ?>>
          <?= e($c['customer_name']) ?>
        </option>
      <?php endforeach; ?>
      <?php foreach ($suppliers as $s): ?>
        <option value="<?= (int)$s['id'] ?>" data-party="supplier" <?= $partyType === 'supplier' && $partyId === (int)$s['id'] ? 'selected' : '' ?>>
          <?= e($s['company_name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <div class="form-text" id="partyHelp">Only <?= $partyType === 'supplier' ? 'suppliers' : 'customers' ?> are listed for the type selected above.</div>
  </div>
  <div class="col-md-4">
    <label for="openingBalance">Opening balance</label>
    <input type="number" step="0.01" name="opening_balance" id="openingBalance" class="form-control" value="<?= e($d['opening_balance']) ?>">
  </div>

  <div class="col-md-4">
    <label for="periodStart">Period start</label>
    <input type="date" name="period_start" id="periodStart" class="form-control" value="<?= e($d['period_start']) ?>" required>
  </div>
  <div class="col-md-4">
    <label for="periodEnd">Period end</label>
    <input type="date" name="period_end" id="periodEnd" class="form-control" value="<?= e($d['period_end']) ?>" required>
  </div>
  <div class="col-md-4">
    <label for="statementDate">Statement date</label>
    <input type="date" name="statement_date" id="statementDate" class="form-control" value="<?= e($d['statement_date']) ?>" required>
  </div>

  <div class="col-md-4">
    <label for="statementStatus">Save as</label>
    <select name="status" id="statementStatus" class="form-select">
      <?php foreach ($allowedStatuses as $k): ?>
        <option value="<?= e($k) ?>" <?= ($d['status'] ?? '') === $k ? 'selected' : '' ?>>
          <?= $k === 'draft' ? 'Draft (not final)' : ($k === 'generated' ? 'Generated (ready to send)' : e(AccountStatement::STATUS[$k] ?? $k)) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <div class="form-text">Usually leave as Generated. Use Draft only if you are not ready to send yet.</div>
  </div>
  <div class="col-md-8">
    <label for="statementNotes">Notes (optional)</label>
    <textarea name="notes" id="statementNotes" class="form-control" rows="2"><?= e($d['notes']) ?></textarea>
  </div>
</div>
<div class="mt-4 text-end">
  <a class="btn btn-outline-secondary me-2" href="<?= \App\Core\Url::base() ?>/account-statement">Cancel</a>
  <button type="submit" class="btn btn-primary" id="submitStatementBtn">Generate Statement</button>
</div>
</form>
</div>
<script>
(function () {
  var typeEl = document.getElementById('partyType');
  var partyEl = document.getElementById('partyId');
  var labelEl = document.getElementById('partyLabel');
  var helpEl = document.getElementById('partyHelp');
  var statusEl = document.getElementById('statementStatus');
  var btnEl = document.getElementById('submitStatementBtn');
  if (!typeEl || !partyEl) return;

  function syncPartyOptions() {
    var type = typeEl.value === 'supplier' ? 'supplier' : 'customer';
    var noun = type === 'supplier' ? 'supplier' : 'customer';
    var keep = partyEl.value;
    var stillValid = false;

    labelEl.textContent = type === 'supplier' ? 'Supplier' : 'Customer';
    helpEl.textContent = 'Only ' + (type === 'supplier' ? 'suppliers' : 'customers') + ' are listed for the type selected above.';

    Array.prototype.forEach.call(partyEl.options, function (opt) {
      var party = opt.getAttribute('data-party');
      if (party === 'any') {
        opt.textContent = '— choose ' + noun + ' —';
        opt.hidden = false;
        opt.disabled = false;
        return;
      }
      var show = party === type;
      opt.hidden = !show;
      opt.disabled = !show;
      if (show && opt.value === keep && keep !== '') {
        stillValid = true;
      }
    });

    if (!stillValid) {
      partyEl.value = '';
    }
  }

  function syncButton() {
    if (!statusEl || !btnEl) return;
    btnEl.textContent = statusEl.value === 'draft' ? 'Save Draft' : 'Generate Statement';
  }

  typeEl.addEventListener('change', syncPartyOptions);
  if (statusEl) statusEl.addEventListener('change', syncButton);
  syncPartyOptions();
  syncButton();
})();
</script>
