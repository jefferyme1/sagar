<?php
/** @var array $d */
/** @var list<array> $lines */
/** @var array $errors */
/** @var array $types */
/** @var list<string> $batchTypes */
/** @var array $retention */
/** @var array $partyTypes */
/** @var list<array> $sites */
/** @var list<array> $products */
/** @var list<array> $suppliers */
/** @var list<array> $customers */
$batchTypesJson = json_encode(array_values($batchTypes ?? []));
?>
<?php flash('flash_error'); ?>

<div class="page-header">
  <div>
    <h1><i class="bi bi-archive me-2"></i>Add historic document</h1>
    <p class="text-muted small mb-0">Upload the original PDF/scan and enter business dates + batch lines where relevant.</p>
  </div>
</div>

<form method="post" enctype="multipart/form-data" class="form-card">
  <?php csrfField(); ?>
  <div class="row g-3">
    <div class="col-md-4">
      <label class="form-label">Document type <span class="text-danger">*</span></label>
      <select name="document_type" id="document_type" class="form-select <?= isset($errors['document_type']) ? 'is-invalid' : '' ?>">
        <?php foreach ($types as $k => $lab): ?>
        <option value="<?= e($k) ?>" <?= ($d['document_type'] ?? '') === $k ? 'selected' : '' ?>><?= e($lab) ?></option>
        <?php endforeach; ?>
      </select>
      <?php if (!empty($errors['document_type'])): ?><div class="invalid-feedback"><?= e($errors['document_type']) ?></div><?php endif; ?>
    </div>
    <div class="col-md-4">
      <label class="form-label">Document date (real-world) <span class="text-danger">*</span></label>
      <input type="date" name="document_date" class="form-control <?= isset($errors['document_date']) ? 'is-invalid' : '' ?>" value="<?= e($d['document_date'] ?? '') ?>" required>
      <?php if (!empty($errors['document_date'])): ?><div class="invalid-feedback"><?= e($errors['document_date']) ?></div><?php endif; ?>
    </div>
    <div class="col-md-4">
      <label class="form-label">Retention class</label>
      <select name="retention_class" class="form-select">
        <?php foreach ($retention as $k => $lab): ?>
        <option value="<?= e($k) ?>" <?= ($d['retention_class'] ?? '') === $k ? 'selected' : '' ?>><?= e($lab) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-8">
      <label class="form-label">Title <span class="text-danger">*</span></label>
      <input type="text" name="title" class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>" value="<?= e($d['title'] ?? '') ?>" required maxlength="255">
      <?php if (!empty($errors['title'])): ?><div class="invalid-feedback"><?= e($errors['title']) ?></div><?php endif; ?>
    </div>
    <div class="col-md-4">
      <label class="form-label">Original reference #</label>
      <input type="text" name="reference_number" class="form-control" value="<?= e($d['reference_number'] ?? '') ?>" placeholder="Invoice / PO / SOP number">
    </div>
    <div class="col-md-3">
      <label class="form-label">Party type</label>
      <select name="party_type" id="party_type" class="form-select">
        <?php foreach ($partyTypes as $k => $lab): ?>
        <option value="<?= e($k) ?>" <?= ($d['party_type'] ?? '') === $k ? 'selected' : '' ?>><?= e($lab) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3" id="wrap_supplier">
      <label class="form-label">Supplier</label>
      <select name="party_id_supplier" id="party_id_supplier" class="form-select">
        <option value="">—</option>
        <?php foreach ($suppliers as $s): ?>
        <option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3" id="wrap_customer" style="display:none;">
      <label class="form-label">Customer</label>
      <select name="party_id_customer" id="party_id_customer" class="form-select">
        <option value="">—</option>
        <?php foreach ($customers as $c): ?>
        <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label">Party name (free text)</label>
      <input type="text" name="party_name" class="form-control" value="<?= e($d['party_name'] ?? '') ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label">Site</label>
      <select name="site_id" class="form-select">
        <option value="">—</option>
        <?php foreach ($sites as $s): ?>
        <option value="<?= (int)$s['id'] ?>" <?= (string)($d['site_id'] ?? '') === (string)$s['id'] ? 'selected' : '' ?>><?= e($s['site_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-6">
      <label class="form-label">PDF / scan <span class="text-danger">*</span></label>
      <input type="file" name="document_file" class="form-control <?= isset($errors['document_file']) ? 'is-invalid' : '' ?>" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" required>
      <?php if (!empty($errors['document_file'])): ?><div class="invalid-feedback"><?= e($errors['document_file']) ?></div><?php endif; ?>
    </div>
    <div class="col-md-6">
      <label class="form-label">Source note</label>
      <input type="text" name="source_note" class="form-control" value="<?= e($d['source_note'] ?? '') ?>" placeholder="Where this came from (archive box, email export…)">
    </div>
    <div class="col-12">
      <label class="form-label">Summary / notes</label>
      <textarea name="summary" class="form-control" rows="2"><?= e($d['summary'] ?? '') ?></textarea>
    </div>
  </div>

  <input type="hidden" name="party_id" id="party_id" value="<?= e((string)($d['party_id'] ?? '')) ?>">

  <div id="lines_block" class="mt-4">
    <div class="section-heading">Product / batch / expiry lines</div>
    <?php if (!empty($errors['lines'])): ?><div class="alert alert-danger py-2"><?= e($errors['lines']) ?></div><?php endif; ?>
    <p class="small text-muted">Enter lines so past invoices/GRNs/dispatches can be found by batch later (recall / MHRA questions).</p>
    <div class="table-responsive">
      <table class="table table-sm align-middle" id="lines_table">
        <thead>
          <tr>
            <th>Product (catalog)</th>
            <th>Product name</th>
            <th>Batch</th>
            <th>Expiry</th>
            <th>Qty</th>
            <th>Unit</th>
            <th>Notes</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($lines as $ln): ?>
          <tr>
            <td>
              <select name="line_product_id[]" class="form-select form-select-sm">
                <option value="">—</option>
                <?php foreach ($products as $p): ?>
                <option value="<?= (int)$p['id'] ?>" <?= (int)($ln['product_id'] ?? 0) === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </td>
            <td><input name="line_product_name[]" class="form-control form-control-sm" value="<?= e($ln['product_name'] ?? '') ?>"></td>
            <td><input name="line_batch_number[]" class="form-control form-control-sm" value="<?= e($ln['batch_number'] ?? '') ?>"></td>
            <td><input type="date" name="line_expiry_date[]" class="form-control form-control-sm" value="<?= e($ln['expiry_date'] ?? '') ?>"></td>
            <td><input name="line_quantity[]" class="form-control form-control-sm" value="<?= e($ln['quantity'] ?? '') ?>"></td>
            <td><input name="line_unit[]" class="form-control form-control-sm" value="<?= e($ln['unit'] ?? '') ?>" placeholder="pack"></td>
            <td><input name="line_notes[]" class="form-control form-control-sm" value="<?= e($ln['notes'] ?? '') ?>"></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <button type="button" class="btn btn-sm btn-outline-secondary" id="add_line"><i class="bi bi-plus"></i> Add line</button>
  </div>

  <div class="mt-4 d-flex gap-2">
    <button type="submit" class="btn btn-primary">Save historic document</button>
    <a href="<?= \App\Core\Url::to('historic_documents') ?>" class="btn btn-outline-secondary">Cancel</a>
  </div>
</form>

<script>
(function () {
  const batchTypes = <?= $batchTypesJson ?: '[]' ?>;
  const typeEl = document.getElementById('document_type');
  const linesBlock = document.getElementById('lines_block');
  const partyType = document.getElementById('party_type');
  const partyId = document.getElementById('party_id');
  const wrapS = document.getElementById('wrap_supplier');
  const wrapC = document.getElementById('wrap_customer');
  const selS = document.getElementById('party_id_supplier');
  const selC = document.getElementById('party_id_customer');

  function syncLines() {
    const t = typeEl.value;
    linesBlock.style.display = batchTypes.indexOf(t) >= 0 ? '' : 'none';
  }
  function syncParty() {
    const t = partyType.value;
    wrapS.style.display = t === 'supplier' ? '' : 'none';
    wrapC.style.display = t === 'customer' ? '' : 'none';
    if (t === 'supplier') partyId.value = selS.value;
    else if (t === 'customer') partyId.value = selC.value;
    else partyId.value = '';
  }
  typeEl.addEventListener('change', syncLines);
  partyType.addEventListener('change', syncParty);
  selS.addEventListener('change', syncParty);
  selC.addEventListener('change', syncParty);
  syncLines(); syncParty();

  document.getElementById('add_line').addEventListener('click', function () {
    const tb = document.querySelector('#lines_table tbody');
    const tr = tb.querySelector('tr').cloneNode(true);
    tr.querySelectorAll('input').forEach(function (i) { i.value = ''; });
    tr.querySelectorAll('select').forEach(function (s) { s.selectedIndex = 0; });
    tb.appendChild(tr);
  });
})();
</script>
