<?php
use App\Models\SupplierInvoice;
$base=\App\Core\Url::base();
$nextStatuses = $nextStatuses ?? [];
$canEdit = hasAccess('supplier_invoices', 'edit');
$canVoid = hasAccess('supplier_invoices', 'void');
$canCreateTransfer = hasAccess('stock_transfers', 'create');
$status = (string)($row['payment_status'] ?? '');
$pharmacyLines = array_values(array_filter($items, static function ($it) {
    $split = SupplierInvoice::linePurposeQtys($it);
    return $split['pharmacy_use_qty'] > 0;
}));
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div><h1 class="page-title mb-0"><?= e($row['invoice_number']) ?></h1><div class="text-muted"><?= e($row['company_name']) ?> · Supplier ref <?= e($row['supplier_invoice_number']?:'—') ?></div></div>
  <div class="d-flex gap-2"><?php if(!empty($row['attachment_file'])): ?><a class="btn btn-outline-primary" target="_blank" href="<?= $base ?>/<?= e($row['attachment_file']) ?>">Original Invoice Proof</a><?php endif; ?><?php if(!empty($row['portal_url'])): ?><a class="btn btn-outline-primary" target="_blank" rel="noopener" href="<?= e($row['portal_url']) ?>">Supplier Portal</a><?php endif; ?><?php if(!empty($row['portal_credential_id'])&&hasAccess('secure_credentials','view')): ?><a class="btn btn-outline-danger" href="<?= $base ?>/secure-credential/<?= (int)$row['portal_credential_id'] ?>">Portal Credential</a><?php endif; ?><?php if(($row['payment_status']??'draft')==='draft'): ?><a class="btn btn-primary" href="<?= $base ?>/supplier-invoice/<?= (int)$id ?>/edit">Edit draft</a><?php endif; ?></div>
</div>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="form-card mb-3"><div class="row g-3">
  <div class="col-md-2"><span class="text-muted">Purchase request</span><div><?= e($row['request_number']?:'—') ?></div></div>
  <div class="col-md-2"><span class="text-muted">Goods receiving</span><div><?= e($row['receiving_number']?:'—') ?></div></div>
  <div class="col-md-2"><span class="text-muted">Invoice date</span><div><?= e($row['invoice_date']) ?></div></div>
  <div class="col-md-2"><span class="text-muted">Delivery date</span><div><?= e($row['delivery_date']?:'—') ?></div></div>
  <div class="col-md-2"><span class="text-muted">Payment</span><div><?= e(ucwords(str_replace('_',' ',$row['payment_status']))) ?></div></div>
  <div class="col-md-2"><span class="text-muted">Terms / due</span><div><?= e($row['payment_terms_label']??'—') ?> · <?= e($row['due_date']?:'—') ?></div></div>
  <div class="col-md-3"><span class="text-muted">PO/GRN/Invoice match</span><div><?= e(ucwords(str_replace('_',' ',$row['match_status']??'unmatched'))) ?> · Variance £<?= number_format((float)($row['variance_amount']??0),2) ?></div></div>
</div></div>

<?php if ($canEdit && $status !== 'void'): ?>
<form method="POST" class="form-card mb-3" id="siPurposeSplitForm">
  <?php csrfField(); ?>
  <div class="section-heading">Invoice / received / pharmacy</div>
  <p class="small text-muted mb-2">
    <strong>Invoice qty</strong> = billed.
    <strong>Received qty</strong> = what arrived (posts to Goods Receiving).
    Short → enter reason (later delivery / dispute / short).
    <strong>Pharmacy qty</strong> default 0 = all wholesale.
  </p>
  <?php if (!empty($row['goods_receiving_id'])): ?>
  <p class="small mb-2">Linked GRN: <a href="<?= $base ?>/goods-receiving/<?= (int)$row['goods_receiving_id'] ?>"><?= e($row['receiving_number'] ?: ('#'.$row['goods_receiving_id'])) ?></a></p>
  <?php endif; ?>
  <div class="table-responsive"><table class="table" style="min-width:1200px">
    <thead><tr><th>Product</th><th>Invoice</th><th>Received</th><th>Shortfall reason</th><th>Pharmacy</th><th>Wholesale</th><th>Batch</th><th>£</th></tr></thead>
    <tbody><?php foreach($items as $it):
      $split = SupplierInvoice::linePurposeQtys($it);
      $recv = (float)($it['quantity_received'] ?? 0);
    ?>
      <tr>
        <td><?= e($it['product_name']) ?></td>
        <td><?= e(formatQty($split['total'])) ?></td>
        <td style="max-width:100px">
          <input type="number" name="quantity_received[<?= (int)$it['id'] ?>]" class="form-control form-control-sm"
                 value="<?= e(formatQty($recv)) ?>" min="0" step="any">
        </td>
        <td>
          <input name="shortfall_reason[<?= (int)$it['id'] ?>]" class="form-control form-control-sm"
                 value="<?= e($it['shortfall_reason'] ?? '') ?>" placeholder="If short…">
        </td>
        <td style="max-width:100px">
          <input type="number" name="pharmacy_use_qty[<?= (int)$it['id'] ?>]"
                 class="form-control form-control-sm si-pharmacy-qty"
                 value="<?= e(formatQty($split['pharmacy_use_qty'])) ?>"
                 min="0" max="<?= e(formatQty($split['total'])) ?>" step="any"
                 data-total="<?= e(formatQty($split['total'])) ?>">
        </td>
        <td class="si-wholesale-qty"><?= e(formatQty($split['wholesale_qty'])) ?></td>
        <td><?= e(($it['batch_mode']??'pending')==='pending'?'Pending':($it['batch_number']?:'—')) ?></td>
        <td><?= number_format((float)$it['line_total'],2) ?></td>
      </tr>
    <?php endforeach; ?></tbody>
    <tfoot>
      <tr><td colspan="7" class="text-end">Final total</td><td class="fw-bold">£<?= number_format((float)$row['gross_amount'],2) ?></td></tr>
    </tfoot>
  </table></div>
  <div class="d-flex gap-2 justify-content-end mt-2 flex-wrap">
    <button type="submit" name="update_line_purposes" value="1" class="btn btn-outline-primary btn-sm">Save quantities</button>
    <?php if (hasAccess('goods_receivings', 'create') || hasAccess('goods_receivings', 'edit')): ?>
    <button type="submit" name="post_receipt_to_grn" value="1" class="btn btn-primary btn-sm">Save &amp; post to Goods Receiving</button>
    <?php endif; ?>
  </div>
</form>
<script>
(function () {
  document.querySelectorAll('#siPurposeSplitForm .si-pharmacy-qty').forEach(function (input) {
    function sync() {
      var total = parseFloat(input.getAttribute('data-total') || '0') || 0;
      var ph = parseFloat(input.value || '0') || 0;
      if (ph < 0) ph = 0;
      if (ph > total) { ph = total; input.value = String(Math.round(ph)); }
      var cell = input.closest('tr') && input.closest('tr').querySelector('.si-wholesale-qty');
      if (cell) {
        var w = Math.max(0, total - ph);
        cell.textContent = (Math.abs(w - Math.round(w)) < 0.00001) ? String(Math.round(w)) : w.toFixed(2);
      }
    }
    input.addEventListener('input', sync);
    input.addEventListener('change', sync);
  });
})();
</script>
<?php else: ?>
<div class="form-card mb-3">
  <div class="section-heading">Supplier invoice products</div>
  <div class="table-responsive"><table class="table" style="min-width:1250px">
    <thead><tr><th>Product</th><th>Invoice</th><th>Received</th><th>Pharmacy</th><th>Wholesale</th><th>Batch</th><th>Expiry</th><th>Rate £</th><th>Notes</th><th>£</th></tr></thead>
    <tbody><?php foreach($items as $it):
      $split = SupplierInvoice::linePurposeQtys($it);
    ?><tr>
      <td><?= e($it['product_name']) ?></td>
      <td><?= e(formatQty($split['total'])) ?></td>
      <td><?= e(formatQty($it['quantity_received'] ?? 0)) ?></td>
      <td><?= e(formatQty($split['pharmacy_use_qty'])) ?></td>
      <td><?= e(formatQty($split['wholesale_qty'])) ?></td>
      <td><?= e(($it['batch_mode']??'pending')==='pending'?'Pending':($it['batch_number']?:'—')) ?></td>
      <td><?= e($it['expiry_date']?:'—') ?></td>
      <td><?= number_format((float)$it['unit_price'],4) ?></td>
      <td><?= e($it['notes']??'') ?><?= !empty($it['shortfall_reason']) ? ' · Short: '.e($it['shortfall_reason']) : '' ?></td>
      <td><?= number_format((float)$it['line_total'],2) ?></td>
    </tr><?php endforeach; ?></tbody>
    <tfoot><tr><td colspan="9" class="text-end fw-bold">Final total</td><td class="fw-bold">£<?= number_format((float)$row['gross_amount'],2) ?></td></tr></tfoot>
  </table></div>
</div>
<?php endif; ?>

<?php if ($canCreateTransfer && $status !== 'void'): ?>
<div class="form-card mb-3">
  <div class="section-heading">Pharmacy transfer</div>
  <p class="small text-muted mb-2">
    Transfers only the <strong>pharmacy qty</strong> (not the wholesale remainder).
    Stock must already exist (GRN Accepted). Sequence: Pending approval → Approve → Send → Receive.
  </p>
  <?php if (!$pharmacyLines): ?>
  <div class="alert alert-secondary py-2 mb-0">No pharmacy qty set yet. Enter pharmacy qty above (leave 0 for all wholesale), then request a transfer.</div>
  <?php else: ?>
  <form method="POST">
    <?php csrfField(); ?>
    <input type="hidden" name="request_pharmacy_transfer" value="1">
    <div class="row g-3 align-items-end">
      <div class="col-md-5">
        <label class="form-label">Destination site (pharmacy) *</label>
        <select name="to_site_id" class="form-select" required>
          <option value="">— Select site —</option>
          <?php foreach (($transferSites ?? []) as $s): ?>
          <option value="<?= (int)$s['id'] ?>"><?= e(($s['site_code'] ? $s['site_code'].' · ' : '').$s['site_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-5">
        <label class="form-label">Lines to transfer (pharmacy qty only)</label>
        <div class="small">
          <?php foreach ($pharmacyLines as $pl):
            $split = SupplierInvoice::linePurposeQtys($pl);
          ?>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="item_ids[]" value="<?= (int)$pl['id'] ?>" id="phItem<?= (int)$pl['id'] ?>" checked>
            <label class="form-check-label" for="phItem<?= (int)$pl['id'] ?>">
              <?= e($pl['product_name']) ?> · pharmacy <?= number_format($split['pharmacy_use_qty'], 2) ?>
              <span class="text-muted">(of <?= number_format($split['total'], 2) ?>; wholesale <?= number_format($split['wholesale_qty'], 2) ?>)</span>
            </label>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="col-md-2">
        <button type="submit" class="btn btn-primary w-100">Request transfer</button>
      </div>
    </div>
  </form>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php if ($status === 'void'): ?>
<div class="alert alert-secondary mt-3">Void<?= !empty($row['void_reason']) ? ': ' . e($row['void_reason']) : '' ?></div>
<?php endif; ?>
<?php if ($canEdit && !empty($nextStatuses) && $status !== 'void'): ?>
<div class="form-card mt-3">
  <div class="section-heading">Advance status</div>
  <p class="small text-muted mb-2">Commercial path only (draft→received/pending→sent_to_accountant). Payment posting (part paid / paid / overdue) stays in Accounts &amp; Tax. Void uses SoftLifecycle. No e-sign. GDP evidence fields are not altered here.</p>
  <?php foreach ($nextStatuses as $to): ?>
    <form method="POST" class="mb-2">
      <?php csrfField(); ?>
      <input type="hidden" name="advance_status" value="<?= e($to) ?>">
      <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(SupplierInvoice::STATUS[$to] ?? $to) ?></button>
    </form>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php if ($canVoid && !in_array($status, ['void','cancelled','paid','part_paid'], true)): ?>
<div class="form-card mt-3">
  <div class="section-heading">Void</div>
  <p class="small text-muted mb-2">SoftLifecycle void with mandatory reason. Line items soft-voided; no hard delete.</p>
  <form method="POST" onsubmit="var r=prompt('Void invoice?\nMandatory reason:'); if(!r||!r.trim()){alert('Reason required');return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;">
    <?php csrfField(); ?>
    <input type="hidden" name="void_id" value="<?= (int)$id ?>">
    <input type="hidden" name="void_reason" value="">
    <button type="submit" class="btn btn-sm btn-outline-warning w-100">Void invoice</button>
  </form>
</div>
<?php endif; ?>
