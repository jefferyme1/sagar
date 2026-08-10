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
/** @var bool $isEdit */
/** @var int|null $editId */
/** @var string $existingFileUrl */
/** @var string $existingFilename */
$isEdit = !empty($isEdit);
$batchTypesJson = json_encode(array_values($batchTypes ?? []));
?>
<?php flash('flash_error'); ?>

<div class="page-header">
  <div>
    <h1><i class="bi bi-archive me-2"></i><?= $isEdit ? 'Edit historic document' : 'Add historic document' ?></h1>
    <p class="text-muted small mb-0"><?= $isEdit
      ? 'Correct mistakes (party, amount, lines, site). Leave PDF blank to keep the current file.'
      : 'One PDF at a time. For a full customer deal (customer invoice + several supplier invoices), use <a href="' . e(\App\Core\Url::to('trade_pack_add')) . '">Trade Packs</a> instead.' ?></p>
  </div>
</div>

<?php if (!$isEdit): ?>
<div class="alert alert-info py-2 small">
  <strong>Full trade cycle?</strong> Go to <a href="<?= \App\Core\Url::to('trade_packs') ?>">GDP Compliance → Trade Packs</a> —
  one pack holds the customer invoice, payment/collection, and all related supplier invoices together.
</div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="form-card">
  <?php csrfField(); ?>
  <div class="row g-3">
    <div class="col-md-4">
      <label class="form-label">Document type <span class="text-danger">*</span></label>
      <select name="document_type" id="document_type" class="form-select <?= isset($errors['document_type']) ? 'is-invalid' : '' ?>" required>
        <option value="">— Choose document type —</option>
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
    <div class="col-md-4">
      <label class="form-label">Original reference #</label>
      <input type="text" name="reference_number" class="form-control" value="<?= e($d['reference_number'] ?? '') ?>" placeholder="Invoice / PO / SOP number">
    </div>
    <div class="col-md-4">
      <label class="form-label">Invoice / document amount (£)</label>
      <input type="number" step="0.01" min="0" name="gross_amount" class="form-control" value="<?= e($d['gross_amount'] ?? '') ?>" placeholder="Final total on the PDF">
      <div class="form-text">Optional on single docs. For customer + many suppliers with amounts, use Trade Packs.</div>
    </div>
    <div class="col-md-4">
      <label class="form-label">Title <span class="text-muted fw-normal">(optional)</span></label>
      <input type="text" name="title" class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>" value="<?= e($d['title'] ?? '') ?>" maxlength="255" placeholder="Leave blank to auto-fill">
      <div class="form-text">Auto: <em>Type — Supplier/Customer — Invoice #</em></div>
      <?php if (!empty($errors['title'])): ?><div class="invalid-feedback"><?= e($errors['title']) ?></div><?php endif; ?>
    </div>
    <div class="col-md-3">
      <label class="form-label">Party type</label>
      <select name="party_type" id="party_type" class="form-select <?= isset($errors['party_type'])?'is-invalid':'' ?>">
        <?php foreach ($partyTypes as $k => $lab): ?>
        <option value="<?= e($k) ?>" <?= ($d['party_type'] ?? '') === $k ? 'selected' : '' ?>><?= e($lab) ?></option>
        <?php endforeach; ?>
      </select>
      <?php if (!empty($errors['party_type'])): ?><div class="invalid-feedback d-block"><?= e($errors['party_type']) ?></div><?php endif; ?>
      <div class="form-text">For invoices: choose Supplier or Customer.</div>
    </div>
    <div class="col-md-3" id="wrap_supplier">
      <label class="form-label">Supplier name</label>
      <select name="party_id_supplier" id="party_id_supplier" class="form-select" data-searchable="1">
        <option value="">— Select supplier —</option>
        <?php foreach ($suppliers as $s): ?>
        <option value="<?= (int)$s['id'] ?>" <?= (string)($d['party_id'] ?? '') === (string)$s['id'] && ($d['party_type'] ?? '') === 'supplier' ? 'selected' : '' ?>><?= e($s['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3" id="wrap_customer" style="display:none;">
      <label class="form-label">Customer name</label>
      <select name="party_id_customer" id="party_id_customer" class="form-select" data-searchable="1">
        <option value="">— Select customer —</option>
        <?php foreach ($customers as $c): ?>
        <option value="<?= (int)$c['id'] ?>" <?= (string)($d['party_id'] ?? '') === (string)$c['id'] && ($d['party_type'] ?? '') === 'customer' ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label">Or type name</label>
      <input type="text" name="party_name" class="form-control" value="<?= e($d['party_name'] ?? '') ?>" placeholder="Only if not in the list">
    </div>
    <div class="col-md-3">
      <label class="form-label">Site / branch</label>
      <select name="site_id" class="form-select">
        <option value="">— Use sidebar default —</option>
        <?php foreach ($sites as $s): ?>
        <option value="<?= (int)$s['id'] ?>" <?= (string)($d['site_id'] ?? '') === (string)$s['id'] ? 'selected' : '' ?>><?= e($s['site_name']) ?></option>
        <?php endforeach; ?>
      </select>
      <div class="form-text">Defaults to your sidebar site (e.g. Grovehill). Change only if this PDF belongs to another site.</div>
    </div>
    <div class="col-md-6">
      <label class="form-label">PDF / scan <?= $isEdit ? '' : '<span class="text-danger">*</span>' ?></label>
      <?php if ($isEdit && !empty($existingFileUrl) && $existingFileUrl !== '#'): ?>
      <div class="small mb-1">
        Current file:
        <a href="<?= e($existingFileUrl) ?>" target="_blank"><?= e($existingFilename ?: 'Open PDF/scan') ?></a>
        — upload below only to replace it.
      </div>
      <?php endif; ?>
      <?php
        $saName = 'document_file';
        $saId = 'historic_document_file';
        $saAccept = '.pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx';
        $saRequired = !$isEdit;
        $saInvalidClass = isset($errors['document_file']) ? 'is-invalid' : '';
        $saAriaLabel = 'Historic document PDF or scan';
        require __DIR__ . '/../partials/smart_attachment.php';
      ?>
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
    <p class="small text-muted">One product field per line — type to search and select. Tick “Not in catalogue” only if the product is missing from the list.</p>
    <div class="table-responsive">
      <table class="table table-sm align-middle" id="lines_table">
        <thead>
          <tr>
            <th style="min-width:260px">Product</th>
            <th>Batch</th>
            <th>Expiry</th>
            <th>Qty</th>
            <th>Unit</th>
            <th>Notes</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($lines as $ln):
          $freeText = empty($ln['product_id']) && trim((string)($ln['product_name'] ?? '')) !== '';
        ?>
          <tr class="hd-line-row">
            <td>
              <div class="hd-product-catalog" <?= $freeText ? 'hidden' : '' ?>>
                <select name="line_product_id[]" class="form-select form-select-sm hd-product-select" data-searchable="1" <?= $freeText ? 'disabled' : '' ?>>
                  <option value="">— Type to search product —</option>
                  <?php foreach ($products as $p): ?>
                  <option value="<?= (int)$p['id'] ?>" <?= (int)($ln['product_id'] ?? 0) === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?><?= !empty($p['sku']) ? ' ['.e($p['sku']).']' : '' ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <input type="text" name="line_product_name[]" class="form-control form-control-sm hd-product-name <?= $freeText ? '' : 'd-none' ?>" value="<?= e($ln['product_name'] ?? '') ?>" placeholder="Type product name" <?= $freeText ? '' : '' ?>>
              <label class="form-check form-check-inline small mt-1 mb-0">
                <input type="checkbox" class="form-check-input hd-product-free" <?= $freeText ? 'checked' : '' ?>> Not in catalogue
              </label>
            </td>
            <td><input name="line_batch_number[]" class="form-control form-control-sm" value="<?= e($ln['batch_number'] ?? '') ?>"></td>
            <td><input type="date" name="line_expiry_date[]" class="form-control form-control-sm" value="<?= e($ln['expiry_date'] ?? '') ?>"></td>
            <td><input name="line_quantity[]" class="form-control form-control-sm" value="<?= e($ln['quantity'] ?? '') ?>"></td>
            <td><input name="line_unit[]" class="form-control form-control-sm" value="<?= e($ln['unit'] ?? 'pack') ?>" placeholder="pack"></td>
            <td><input name="line_notes[]" class="form-control form-control-sm" value="<?= e($ln['notes'] ?? '') ?>"></td>
            <td><button aria-label="Remove" type="button" class="btn btn-sm btn-outline-danger hd-remove-line" title="Remove">&times;</button></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <button type="button" class="btn btn-sm btn-outline-secondary" id="add_line"><i class="bi bi-plus"></i> Add line</button>
  </div>

  <div class="mt-4 d-flex gap-2">
    <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save corrections' : 'Save historic document' ?></button>
    <?php if ($isEdit && $editId): ?>
    <a href="<?= \App\Core\Url::to('historic_document_view', ['id' => $editId]) ?>" class="btn btn-outline-secondary">Cancel</a>
    <?php else: ?>
    <a href="<?= \App\Core\Url::to('historic_documents') ?>" class="btn btn-outline-secondary">Cancel</a>
    <?php endif; ?>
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
  partyType.addEventListener('change', syncParty);
  selS.addEventListener('change', syncParty);
  selC.addEventListener('change', syncParty);
  syncLines(); syncParty();

  document.getElementById('add_line').addEventListener('click', function () {
    const tb = document.querySelector('#lines_table tbody');
    const tr = tb.querySelector('tr').cloneNode(true);
    tr.querySelectorAll('input').forEach(function (i) {
      if (i.type === 'checkbox') { i.checked = false; return; }
      i.value = i.name && i.name.indexOf('unit') >= 0 ? 'pack' : '';
    });
    tr.querySelectorAll('select').forEach(function (s) { s.selectedIndex = 0; s.disabled = false; });
    var cat = tr.querySelector('.hd-product-catalog');
    var name = tr.querySelector('.hd-product-name');
    if (cat) cat.hidden = false;
    if (name) { name.classList.add('d-none'); name.value = ''; }
    tb.appendChild(tr);
    document.dispatchEvent(new CustomEvent('pharma:line-items-changed'));
  });

  function syncProductMode(row) {
    var free = row.querySelector('.hd-product-free');
    var cat = row.querySelector('.hd-product-catalog');
    var sel = row.querySelector('.hd-product-select');
    var name = row.querySelector('.hd-product-name');
    if (!free || !cat || !sel || !name) return;
    if (free.checked) {
      cat.hidden = true;
      sel.disabled = true;
      sel.value = '';
      name.classList.remove('d-none');
      name.focus();
    } else {
      cat.hidden = false;
      sel.disabled = false;
      name.classList.add('d-none');
    }
  }

  document.addEventListener('change', function (e) {
    if (e.target.classList.contains('hd-product-free')) {
      syncProductMode(e.target.closest('tr'));
      return;
    }
    var sel = e.target.closest('.hd-product-select');
    if (!sel) return;
    var row = sel.closest('tr');
    var name = row && row.querySelector('.hd-product-name');
    if (!name) return;
    if (sel.value) {
      var opt = sel.options[sel.selectedIndex];
      name.value = (opt.textContent || '').replace(/\s*\[[^\]]*\]\s*$/, '').trim();
    }
  });
  document.addEventListener('click', function (e) {
    if (!e.target.closest('.hd-remove-line')) return;
    var rows = document.querySelectorAll('#lines_table tbody tr');
    if (rows.length <= 1) return;
    e.target.closest('tr').remove();
  });

  // Invoice types nudge party to supplier/customer
  typeEl.addEventListener('change', function () {
    syncLines();
    if (typeEl.value === 'supplier_invoice' && partyType.value === 'none') {
      partyType.value = 'supplier';
      syncParty();
    } else if (typeEl.value === 'customer_invoice' && partyType.value === 'none') {
      partyType.value = 'customer';
      syncParty();
    }
  });
})();
</script>
