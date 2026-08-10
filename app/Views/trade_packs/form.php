<?php
/** @var array $d */
/** @var list<array> $supplierDocs */
/** @var list<array> $lines */
/** @var array $errors */
/** @var array $paymentStatuses */
/** @var array $supplierDocTypes */
flash('flash_error');
?>
<div class="page-header">
  <div>
    <h1><i class="bi bi-boxes me-2"></i>Add trade pack</h1>
    <p class="text-muted small mb-0">One customer deal. Under <strong>each supplier</strong>, add that supplier’s product/batch lines. Archive only — no live stock.</p>
  </div>
  <a href="<?= \App\Core\Url::to('trade_packs') ?>" class="btn btn-outline-secondary btn-sm">Back</a>
</div>

<?php if (!empty($errors['db'])): ?><div class="alert alert-danger"><?= e($errors['db']) ?></div><?php endif; ?>
<?php if (!empty($errors) && empty($errors['db'])): ?>
<div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-1"></i>Please correct the highlighted fields.</div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="trade-pack-form">
  <?php csrfField(); ?>

  <div class="form-card mb-3">
    <div class="section-heading">1. Customer invoice</div>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Customer <span class="text-danger">*</span></label>
        <?php
          $lookupName='customer_id'; $lookupType='customer'; $lookupId='';
          $lookupValue=(string)(int)($d['customer_id']??0) ?: '';
          $lookupLabel=lookupLabelFromList($customers??[], $d['customer_id']??0, 'name') ?: ($d['customer_name'] ?? '');
          $lookupRequired=false; $lookupPlaceholder='Type to search customer…';
          $lookupErrors=$errors['customer_id']??''; $lookupValueMode='id'; $lookupFilterSelector=''; $lookupExtraClass='';
          require __DIR__.'/../partials/lookup_picker.php';
        ?>
      </div>
      <div class="col-md-6">
        <label class="form-label">Customer name (if not in list)</label>
        <input type="text" name="customer_name" class="form-control" value="<?= e($d['customer_name'] ?? '') ?>" placeholder="Free-text fallback">
      </div>
      <div class="col-md-4">
        <label class="form-label">Customer invoice #</label>
        <input type="text" name="customer_invoice_number" class="form-control <?= isset($errors['customer_invoice_number'])?'is-invalid':'' ?>" value="<?= e($d['customer_invoice_number'] ?? '') ?>">
        <?php if (!empty($errors['customer_invoice_number'])): ?><div class="invalid-feedback"><?= e($errors['customer_invoice_number']) ?></div><?php endif; ?>
      </div>
      <div class="col-md-4">
        <label class="form-label">Invoice date</label>
        <input type="date" name="customer_invoice_date" class="form-control" value="<?= e($d['customer_invoice_date'] ?? '') ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">Invoice amount (£)</label>
        <input type="number" step="0.01" min="0" name="customer_invoice_amount" class="form-control" value="<?= e($d['customer_invoice_amount'] ?? '') ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Customer invoice PDF / scan</label>
        <input type="file" name="customer_invoice_file" class="form-control <?= isset($errors['customer_invoice_file'])?'is-invalid':'' ?>" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
        <?php if (!empty($errors['customer_invoice_file'])): ?><div class="invalid-feedback d-block"><?= e($errors['customer_invoice_file']) ?></div><?php endif; ?>
      </div>
      <div class="col-md-6">
        <label class="form-label">Site / branch</label>
        <select name="site_id" class="form-select">
          <option value="">— Use sidebar default —</option>
          <?php foreach (($sites ?? []) as $s): ?>
          <option value="<?= (int)$s['id'] ?>" <?= (string)($d['site_id'] ?? '') === (string)$s['id'] ? 'selected' : '' ?>><?= e($s['site_name']) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="form-text">Defaults to your sidebar site. Change only if this pack belongs elsewhere.</div>
      </div>
      <div class="col-12">
        <label class="form-label">Pack title</label>
        <input type="text" name="title" class="form-control" value="<?= e($d['title'] ?? '') ?>" placeholder="Auto-filled if blank">
      </div>
    </div>
  </div>

  <div class="form-card mb-3">
    <div class="section-heading">2. Payment &amp; collection</div>
    <div class="row g-3">
      <div class="col-md-3">
        <label class="form-label">Payment status</label>
        <select name="payment_status" class="form-select">
          <?php foreach ($paymentStatuses as $k => $lab): ?>
          <option value="<?= e($k) ?>" <?= ($d['payment_status'] ?? '') === $k ? 'selected' : '' ?>><?= e($lab) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">Payment date</label>
        <input type="date" name="payment_date" class="form-control" value="<?= e($d['payment_date'] ?? '') ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Payment note</label>
        <input type="text" name="payment_note" class="form-control" value="<?= e($d['payment_note'] ?? '') ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">Collection date</label>
        <input type="date" name="collection_date" class="form-control" value="<?= e($d['collection_date'] ?? '') ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">Collected by</label>
        <input type="text" name="collected_by" class="form-control" value="<?= e($d['collected_by'] ?? '') ?>" placeholder="Carrier / driver">
      </div>
      <div class="col-md-3">
        <label class="form-label">Collection ref</label>
        <input type="text" name="collection_ref" class="form-control" value="<?= e($d['collection_ref'] ?? '') ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">POD / consignment file</label>
        <input type="file" name="pod_file" class="form-control <?= isset($errors['pod_file'])?'is-invalid':'' ?>" accept=".pdf,.jpg,.jpeg,.png">
        <?php if (!empty($errors['pod_file'])): ?><div class="invalid-feedback d-block"><?= e($errors['pod_file']) ?></div><?php endif; ?>
      </div>
      <div class="col-12">
        <label class="form-label">Collection note</label>
        <input type="text" name="collection_note" class="form-control" value="<?= e($d['collection_note'] ?? '') ?>">
      </div>
    </div>
  </div>

  <div class="form-card mb-3">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <div class="section-heading mb-0">3. Suppliers + their products</div>
      <button type="button" class="btn btn-sm btn-outline-primary" id="tpAddSupplierDoc"><i class="bi bi-plus me-1"></i>Add another supplier</button>
    </div>
    <div class="form-text mb-3">
      <strong>Logic:</strong> each supplier invoice is its own block. Add that supplier’s items (product / batch / expiry / qty) <em>inside</em> that block.
      Pharmacy qty default <strong>0</strong> = all wholesale. Expiry: type <strong>MM/YYYY</strong> (or DD/MM/YYYY). Press <strong>Enter</strong> to move to the next field (does not save).
    </div>
    <div id="tpSupplierDocs">
<?php foreach ($supplierDocs as $i => $sd):
  $sdLines = $sd['lines'] ?? [['product_id'=>'','product_name'=>'','batch_number'=>'','expiry_date'=>'','quantity'=>'','pharmacy_use_qty'=>'0','unit'=>'pack','notes'=>'']];
?>
      <div class="border rounded p-3 mb-3 tp-supplier-row bg-light bg-opacity-50" data-sup-index="<?= (int)$i ?>">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <strong class="small text-uppercase text-muted">Supplier <?= (int)$i + 1 ?></strong>
          <button type="button" class="btn btn-outline-danger btn-sm tp-remove-supplier" title="Remove supplier">&times; Remove</button>
        </div>
        <div class="row g-3">
          <div class="col-md-3">
            <label class="form-label">Doc type</label>
            <select name="sup_doc_type[]" class="form-select">
              <?php foreach ($supplierDocTypes as $k => $lab): ?>
              <option value="<?= e($k) ?>" <?= ($sd['doc_type'] ?? '') === $k ? 'selected' : '' ?>><?= e($lab) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Supplier</label>
            <select name="sup_supplier_id[]" class="form-select" data-searchable="1">
              <option value="">—</option>
              <?php foreach (($suppliers ?? []) as $s): ?>
              <option value="<?= (int)$s['id'] ?>" <?= (int)($sd['supplier_id'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Supplier name (free text)</label>
            <input type="text" name="sup_supplier_name[]" class="form-control" value="<?= e($sd['supplier_name'] ?? '') ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label">Invoice / doc #</label>
            <input type="text" name="sup_invoice_number[]" class="form-control" value="<?= e($sd['invoice_number'] ?? '') ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label">Date</label>
            <input type="date" name="sup_invoice_date[]" class="form-control" value="<?= e($sd['invoice_date'] ?? '') ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label">Amount (£)</label>
            <input type="number" step="0.01" min="0" name="sup_amount[]" class="form-control" value="<?= e($sd['amount'] ?? '') ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label">Payment status</label>
            <select name="sup_payment_status[]" class="form-select">
              <?php foreach ($paymentStatuses as $k => $lab): ?>
              <option value="<?= e($k) ?>" <?= ($sd['payment_status'] ?? '') === $k ? 'selected' : '' ?>><?= e($lab) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Payment date</label>
            <input type="date" name="sup_payment_date[]" class="form-control" value="<?= e($sd['payment_date'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">PDF / scan</label>
            <input type="file" name="supplier_file[]" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
            <?php if (!empty($errors['supplier_file_' . $i])): ?><div class="text-danger small"><?= e($errors['supplier_file_' . $i]) ?></div><?php endif; ?>
          </div>
          <div class="col-md-6">
            <label class="form-label">Notes</label>
            <input type="text" name="sup_notes[]" class="form-control" value="<?= e($sd['notes'] ?? '') ?>">
          </div>
        </div>

        <div class="mt-3 pt-2 border-top">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="small fw-semibold">Products on this supplier invoice</div>
            <button type="button" class="btn btn-sm btn-outline-secondary tp-add-sup-line"><i class="bi bi-plus"></i> Add product line</button>
          </div>
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
              <thead>
                <tr class="small text-muted">
                  <th style="min-width:220px">Product</th>
                  <th style="min-width:90px">Batch</th>
                  <th style="min-width:100px">Expiry</th>
                  <th style="min-width:70px">Total</th>
                  <th style="min-width:80px">Pharmacy</th>
                  <th style="min-width:80px">Wholesale</th>
                  <th style="min-width:60px">Unit</th>
                  <th style="min-width:90px">Notes</th>
                  <th></th>
                </tr>
              </thead>
              <tbody class="tp-sup-lines">
              <?php foreach ($sdLines as $ln):
                $freeText = empty($ln['product_id']) && trim((string)($ln['product_name'] ?? '')) !== '';
                $expDisp = function_exists('formatExpiryInput') ? formatExpiryInput($ln['expiry_date'] ?? '') : ($ln['expiry_date'] ?? '');
              ?>
                <tr class="tp-line-row">
                  <td>
                    <div class="tp-product-catalog" <?= $freeText ? 'hidden' : '' ?>>
                      <select name="sup_line_product_id[<?= (int)$i ?>][]" class="form-select form-select-sm tp-product-select" data-searchable="1" <?= $freeText ? 'disabled' : '' ?>>
                        <option value="">— Search product —</option>
                        <?php foreach (($products ?? []) as $p): ?>
                        <option value="<?= (int)$p['id'] ?>" <?= (int)($ln['product_id'] ?? 0) === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?><?= !empty($p['sku']) ? ' ['.e($p['sku']).']' : '' ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <input type="text" name="sup_line_product_name[<?= (int)$i ?>][]" class="form-control form-control-sm tp-product-name <?= $freeText ? '' : 'd-none' ?>" value="<?= e($ln['product_name'] ?? '') ?>" placeholder="Product name">
                    <label class="form-check form-check-inline small mt-1 mb-0"><input type="checkbox" class="form-check-input tp-product-free" <?= $freeText ? 'checked' : '' ?>> Not in catalogue</label>
                  </td>
                  <td><input type="text" name="sup_line_batch_number[<?= (int)$i ?>][]" class="form-control form-control-sm" value="<?= e($ln['batch_number'] ?? '') ?>"></td>
                  <td><input type="text" name="sup_line_expiry_date[<?= (int)$i ?>][]" class="form-control form-control-sm" value="<?= e($expDisp) ?>" placeholder="MM/YYYY" inputmode="numeric" autocomplete="off"></td>
                  <td><input type="number" step="any" min="0" name="sup_line_quantity[<?= (int)$i ?>][]" class="form-control form-control-sm tp-qty" value="<?= e($ln['quantity'] ?? '') ?>"></td>
                  <td><input type="number" step="any" min="0" name="sup_line_pharmacy_use_qty[<?= (int)$i ?>][]" class="form-control form-control-sm tp-pharm" value="<?= e($ln['pharmacy_use_qty'] ?? '0') ?>"></td>
                  <td><input type="text" class="form-control form-control-sm tp-wholesale" readonly value="" tabindex="-1"></td>
                  <td><input type="text" name="sup_line_unit[<?= (int)$i ?>][]" class="form-control form-control-sm" value="<?= e($ln['unit'] ?? 'pack') ?>"></td>
                  <td><input type="text" name="sup_line_notes[<?= (int)$i ?>][]" class="form-control form-control-sm" value="<?= e($ln['notes'] ?? '') ?>"></td>
                  <td><button type="button" class="btn btn-sm btn-outline-danger tp-remove-line">&times;</button></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
<?php endforeach; ?>
    </div>
  </div>

  <div class="form-card mb-3">
    <div class="section-heading">4. Notes</div>
    <div class="row g-3">
      <div class="col-md-8">
        <label class="form-label">Summary</label>
        <textarea name="summary" class="form-control" rows="3"><?= e($d['summary'] ?? '') ?></textarea>
      </div>
      <div class="col-md-4">
        <label class="form-label">Source note</label>
        <textarea name="source_note" class="form-control" rows="3"><?= e($d['source_note'] ?? '') ?></textarea>
      </div>
    </div>
  </div>

  <div class="d-flex justify-content-end gap-2 mb-4">
    <a href="<?= \App\Core\Url::to('trade_packs') ?>" class="btn btn-outline-secondary">Cancel</a>
    <button type="submit" class="btn btn-primary">Save trade pack</button>
  </div>
</form>

<template id="tpSupplierTpl">
  <div class="border rounded p-3 mb-3 tp-supplier-row bg-light bg-opacity-50" data-sup-index="__IDX__">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <strong class="small text-uppercase text-muted">Supplier</strong>
      <button type="button" class="btn btn-outline-danger btn-sm tp-remove-supplier">&times; Remove</button>
    </div>
    <div class="row g-3">
      <div class="col-md-3"><label class="form-label">Doc type</label><select name="sup_doc_type[]" class="form-select"><?php foreach ($supplierDocTypes as $k => $lab): ?><option value="<?= e($k) ?>"><?= e($lab) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-3"><label class="form-label">Supplier</label><select name="sup_supplier_id[]" class="form-select" data-searchable="1"><option value="">—</option><?php foreach (($suppliers ?? []) as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-3"><label class="form-label">Supplier name (free text)</label><input type="text" name="sup_supplier_name[]" class="form-control"></div>
      <div class="col-md-3"><label class="form-label">Invoice / doc #</label><input type="text" name="sup_invoice_number[]" class="form-control"></div>
      <div class="col-md-3"><label class="form-label">Date</label><input type="date" name="sup_invoice_date[]" class="form-control"></div>
      <div class="col-md-3"><label class="form-label">Amount (£)</label><input type="number" step="0.01" min="0" name="sup_amount[]" class="form-control"></div>
      <div class="col-md-3"><label class="form-label">Payment status</label><select name="sup_payment_status[]" class="form-select"><?php foreach ($paymentStatuses as $k => $lab): ?><option value="<?= e($k) ?>"><?= e($lab) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-3"><label class="form-label">Payment date</label><input type="date" name="sup_payment_date[]" class="form-control"></div>
      <div class="col-md-6"><label class="form-label">PDF / scan</label><input type="file" name="supplier_file[]" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"></div>
      <div class="col-md-6"><label class="form-label">Notes</label><input type="text" name="sup_notes[]" class="form-control"></div>
    </div>
    <div class="mt-3 pt-2 border-top">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <div class="small fw-semibold">Products on this supplier invoice</div>
        <button type="button" class="btn btn-sm btn-outline-secondary tp-add-sup-line"><i class="bi bi-plus"></i> Add product line</button>
      </div>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead><tr class="small text-muted"><th>Product</th><th>Batch</th><th>Expiry</th><th>Total</th><th>Pharmacy</th><th>Wholesale</th><th>Unit</th><th>Notes</th><th></th></tr></thead>
          <tbody class="tp-sup-lines"></tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<template id="tpLineTpl">
  <tr class="tp-line-row">
    <td>
      <div class="tp-product-catalog">
        <select name="sup_line_product_id[__IDX__][]" class="form-select form-select-sm tp-product-select" data-searchable="1"><option value="">— Search product —</option><?php foreach (($products ?? []) as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['name']) ?><?= !empty($p['sku']) ? ' ['.e($p['sku']).']' : '' ?></option><?php endforeach; ?></select>
      </div>
      <input type="text" name="sup_line_product_name[__IDX__][]" class="form-control form-control-sm tp-product-name d-none" placeholder="Product name">
      <label class="form-check form-check-inline small mt-1 mb-0"><input type="checkbox" class="form-check-input tp-product-free"> Not in catalogue</label>
    </td>
    <td><input type="text" name="sup_line_batch_number[__IDX__][]" class="form-control form-control-sm"></td>
    <td><input type="text" name="sup_line_expiry_date[__IDX__][]" class="form-control form-control-sm" placeholder="MM/YYYY" inputmode="numeric" autocomplete="off"></td>
    <td><input type="number" step="any" min="0" name="sup_line_quantity[__IDX__][]" class="form-control form-control-sm tp-qty"></td>
    <td><input type="number" step="any" min="0" name="sup_line_pharmacy_use_qty[__IDX__][]" class="form-control form-control-sm tp-pharm" value="0"></td>
    <td><input type="text" class="form-control form-control-sm tp-wholesale" readonly tabindex="-1"></td>
    <td><input type="text" name="sup_line_unit[__IDX__][]" class="form-control form-control-sm" value="pack"></td>
    <td><input type="text" name="sup_line_notes[__IDX__][]" class="form-control form-control-sm"></td>
    <td><button type="button" class="btn btn-sm btn-outline-danger tp-remove-line">&times;</button></td>
  </tr>
</template>

<script>
(function () {
  var form = document.querySelector('.trade-pack-form');
  var supWrap = document.getElementById('tpSupplierDocs');
  var supTpl = document.getElementById('tpSupplierTpl');
  var lineTpl = document.getElementById('tpLineTpl');

  function focusables(root) {
    return Array.prototype.slice.call(root.querySelectorAll('input, select, textarea, button')).filter(function (el) {
      if (el.disabled || el.type === 'hidden' || el.tabIndex < 0) return false;
      if (el.classList.contains('d-none') || el.offsetParent === null && el.type !== 'file') return false;
      return true;
    });
  }

  if (form) {
    form.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter') return;
      var t = e.target;
      if (!t || t.tagName === 'TEXTAREA') return;
      if (t.tagName === 'BUTTON' || t.type === 'submit' || t.type === 'file') return;
      e.preventDefault();
      var list = focusables(form);
      var i = list.indexOf(t);
      if (i >= 0 && i < list.length - 1) {
        list[i + 1].focus();
        if (typeof list[i + 1].select === 'function' && list[i + 1].type !== 'file') {
          try { list[i + 1].select(); } catch (err) {}
        }
      }
    });
  }

  function syncWholesale(row) {
    var qty = parseFloat((row.querySelector('.tp-qty') || {}).value || '0') || 0;
    var ph = parseFloat((row.querySelector('.tp-pharm') || {}).value || '0') || 0;
    if (ph < 0) ph = 0;
    if (ph > qty && qty > 0) ph = qty;
    var w = row.querySelector('.tp-wholesale');
    if (w) w.value = (Math.max(0, qty - ph)).toFixed(qty % 1 ? 2 : 0);
  }
  function syncProductMode(row) {
    var free = row.querySelector('.tp-product-free');
    var cat = row.querySelector('.tp-product-catalog');
    var sel = row.querySelector('.tp-product-select');
    var name = row.querySelector('.tp-product-name');
    if (!free || !cat || !sel || !name) return;
    if (free.checked) {
      cat.hidden = true;
      sel.disabled = true;
      sel.value = '';
      name.classList.remove('d-none');
    } else {
      cat.hidden = false;
      sel.disabled = false;
      name.classList.add('d-none');
    }
  }
  function setLineNames(row, idx) {
    row.querySelectorAll('[name]').forEach(function (el) {
      el.name = el.name.replace(/sup_line_(\w+)\[\d+\]/, 'sup_line_$1[' + idx + ']');
      el.name = el.name.replace(/__IDX__/g, String(idx));
    });
  }
  function bindLine(row) {
    row.querySelectorAll('.tp-qty, .tp-pharm').forEach(function (el) {
      el.addEventListener('input', function () { syncWholesale(row); });
    });
    var free = row.querySelector('.tp-product-free');
    if (free && !free.dataset.bound) {
      free.dataset.bound = '1';
      free.addEventListener('change', function () { syncProductMode(row); });
    }
    var sel = row.querySelector('.tp-product-select');
    if (sel && !sel.dataset.boundProduct) {
      sel.dataset.boundProduct = '1';
      sel.addEventListener('change', function () {
        var name = row.querySelector('.tp-product-name');
        if (!name || !sel.value) return;
        var opt = sel.options[sel.selectedIndex];
        name.value = (opt.textContent || '').replace(/\s*\[[^\]]*\]\s*$/, '').trim();
      });
    }
    syncWholesale(row);
  }
  function reindexSuppliers() {
    Array.prototype.forEach.call(supWrap.querySelectorAll('.tp-supplier-row'), function (row, idx) {
      row.dataset.supIndex = String(idx);
      var label = row.querySelector('.text-uppercase');
      if (label) label.textContent = 'Supplier ' + (idx + 1);
      row.querySelectorAll('.tp-line-row').forEach(function (ln) { setLineNames(ln, idx); });
    });
  }
  function addLineToSupplier(supRow) {
    if (!lineTpl) return;
    var idx = parseInt(supRow.dataset.supIndex || '0', 10) || 0;
    var body = supRow.querySelector('.tp-sup-lines');
    var html = lineTpl.innerHTML.replace(/__IDX__/g, String(idx));
    var tmp = document.createElement('tbody');
    tmp.innerHTML = html.trim();
    var row = tmp.firstElementChild;
    body.appendChild(row);
    bindLine(row);
    document.dispatchEvent(new CustomEvent('pharma:line-items-changed'));
  }

  document.querySelectorAll('.tp-line-row').forEach(bindLine);

  var addSup = document.getElementById('tpAddSupplierDoc');
  if (addSup && supWrap && supTpl) {
    addSup.addEventListener('click', function () {
      var idx = supWrap.querySelectorAll('.tp-supplier-row').length;
      var html = supTpl.innerHTML.replace(/__IDX__/g, String(idx));
      var wrap = document.createElement('div');
      wrap.innerHTML = html.trim();
      var node = wrap.firstElementChild;
      node.dataset.supIndex = String(idx);
      var lab = node.querySelector('.text-uppercase');
      if (lab) lab.textContent = 'Supplier ' + (idx + 1);
      supWrap.appendChild(node);
      addLineToSupplier(node);
      document.dispatchEvent(new CustomEvent('pharma:line-items-changed'));
    });
  }

  document.addEventListener('click', function (e) {
    if (e.target.closest('.tp-remove-supplier')) {
      var rows = document.querySelectorAll('.tp-supplier-row');
      if (rows.length <= 1) return;
      e.target.closest('.tp-supplier-row').remove();
      reindexSuppliers();
      return;
    }
    if (e.target.closest('.tp-add-sup-line')) {
      addLineToSupplier(e.target.closest('.tp-supplier-row'));
      return;
    }
    if (e.target.closest('.tp-remove-line')) {
      var row = e.target.closest('.tp-line-row');
      var body = row && row.parentElement;
      if (!body || body.querySelectorAll('.tp-line-row').length <= 1) return;
      row.remove();
    }
  });
})();
</script>
