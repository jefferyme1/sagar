<?php
use App\Models\SalesOrder;
function ukDateSO(?string $d): string { if (!$d || $d==='0000-00-00' || $d==='0000-00-00 00:00:00') return '—'; try { return (new DateTime($d))->format('d/m/Y H:i'); } catch(Exception $e){ try { return (new DateTime($d))->format('d/m/Y'); } catch(Exception $e2){ return htmlspecialchars($d);} } }
function ukDateSOShort(?string $d): string { if (!$d || $d==='0000-00-00') return '—'; try { return (new DateTime($d))->format('d/m/Y'); } catch(Exception $e){ return htmlspecialchars($d);} }

$statusBadge = [
    'draft' => '<span class="badge bg-secondary">Draft</span>',
    'confirmed' => '<span class="badge bg-primary">Confirmed</span>',
    'reserved' => '<span class="badge bg-info">Reserved</span>',
    'partially_dispatched' => '<span class="badge bg-warning text-dark">Partially Dispatched</span>',
    'dispatched' => '<span class="badge bg-success">Dispatched</span>',
    'invoiced' => '<span class="badge bg-dark">Invoiced</span>',
    'completed' => '<span class="badge bg-success">Completed</span>',
    'cancelled' => '<span class="badge bg-danger">Cancelled</span>',
];
$payBadge = [
    'pending' => '<span class="badge bg-warning text-dark">Pending</span>',
    'part_paid' => '<span class="badge bg-info">Part Paid</span>',
    'paid' => '<span class="badge bg-success">Paid</span>',
    'overdue' => '<span class="badge bg-danger">Overdue</span>',
];
$path = $so['deal_path'] ?? 'unset';
$arrKey = $so['transport_arrangement'] ?? ($so['customer_transport_arrangement'] ?? 'per_order');
$canEdit = hasAccess('sales_orders', 'edit') && !in_array($so['status'], ['completed', 'cancelled', 'invoiced', 'void', 'dispatched', 'partially_dispatched'], true);
?>
<?php flash('flash_success'); flash('flash_error'); ?>

<div class="page-header">
  <div>
    <h1><i class="bi bi-diagram-3 me-2"></i>Deal <?= e($so['order_number']) ?> <?= $statusBadge[$so['status']] ?? '' ?> <?= $payBadge[$so['payment_status']] ?? '' ?></h1>
    <p class="text-muted mb-0">One sales order = one customer demand. Follow the steps below (Scenario 1 buy-first or Scenario 2 stock-on-hand).</p>
    <?php if (!empty($tradeCase['case_number'])): ?>
    <p class="mb-0 mt-1"><span class="badge bg-dark">Trade Case <?= e($tradeCase['case_number']) ?></span>
      <span class="small text-muted ms-1"><?= e(\App\Models\TradeCase::STATUSES[$tradeCase['status'] ?? ''] ?? ($tradeCase['status'] ?? '')) ?></span>
    </p>
    <?php endif; ?>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <?php if ($canEdit): ?>
    <a href="<?= \App\Core\Url::base() ?>/sales-order/<?= (int)$id ?>/edit" class="btn btn-outline-secondary"><i class="bi bi-pencil me-1"></i>Edit header</a>
    <?php endif; ?>
    <a href="<?= \App\Core\Url::base() ?>/sales-order" class="btn btn-outline-secondary">List</a>
  </div>
</div>

<?php if (!empty($so['customer_id']) && ($so['approval_status'] ?? '') !== 'approved'): ?>
<div class="alert alert-danger"><strong>TradeGate / GDP:</strong> customer is <?= e($so['approval_status'] ?? '') ?> — complete Qualification Dossier before dispatch.</div>
<?php endif; ?>

<?php
  $poAgeDays = $customerPoAgeDays ?? SalesOrder::customerPoAgeDays($so['customer_po_date'] ?? null);
  $poExpired = $customerPoExpired ?? SalesOrder::customerPoIsExpired($so['customer_po_date'] ?? null);
  $hasProformaInv = !empty($so['proforma_invoice_number']);
  foreach (($links['invoices'] ?? []) as $_inv) {
      if (($_inv['invoice_type'] ?? '') === 'proforma') { $hasProformaInv = true; break; }
  }
  $hasFinalInv = false;
  foreach (($links['invoices'] ?? []) as $_inv) {
      if (($_inv['invoice_type'] ?? '') === 'final') { $hasFinalInv = true; break; }
  }
?>
<?php if ($poExpired): ?>
<div class="alert alert-warning">
  <strong>Customer PO age:</strong> PO date <?= e(ukDateSOShort($so['customer_po_date'] ?? null)) ?>
  is <?= (int)$poAgeDays ?> days old (limit <?= (int)SalesOrder::CUSTOMER_PO_MAX_AGE_DAYS ?>).
  Proforma is still allowed. <strong>Final tax invoice is blocked</strong> until a current PO date is captured on this deal.
</div>
<?php elseif ($poAgeDays === null && (empty($so['customer_po_date']) || str_starts_with((string)$so['customer_po_date'], '0000-00-00'))): ?>
<div class="alert alert-secondary py-2 small">
  No customer PO date on this Sales Order. Capture it before issuing a final tax invoice (legal validity window).
</div>
<?php elseif ($poAgeDays !== null): ?>
<div class="alert alert-secondary py-2 small">
  Customer PO date <?= e(ukDateSOShort($so['customer_po_date'] ?? null)) ?> · <?= (int)$poAgeDays ?> day(s) old
  (≤ <?= (int)SalesOrder::CUSTOMER_PO_MAX_AGE_DAYS ?> required for final tax invoice).
</div>
<?php endif; ?>

<?php if ($hasProformaInv && !$hasFinalInv): ?>
<div class="form-card mb-3 border-primary">
  <div class="section-heading">After proforma — fulfil the deal</div>
  <p class="small text-muted mb-2">
    Batch and expiry are <strong>not</strong> required on the proforma. They appear at Goods Receiving (or when you allocate stock on hand).
    Qty/products on proforma may differ from the full customer PO.
  </p>
  <div class="d-flex flex-wrap gap-2">
    <?php if (hasAccess('purchase_requests', 'create')): ?>
    <a class="btn btn-sm btn-warning" href="<?= \App\Core\Url::base() ?>/purchase-request/create?sales_order_id=<?= (int)$id ?>">1. Buy — create Purchase Request</a>
    <?php endif; ?>
    <?php if ($canEdit): ?>
    <a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::base() ?>/sales-order/<?= (int)$id ?>/edit">2. Use stock on hand — allocate batches</a>
    <?php endif; ?>
    <?php if (hasAccess('supplier_invoices', 'create')): ?>
    <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/supplier-invoice/create?sales_order_id=<?= (int)$id ?>">3. Attach supplier invoice(s)</a>
    <?php endif; ?>
    <?php if (hasAccess('goods_receivings', 'create')): ?>
    <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/goods-receiving/create">4. Receive goods (GRN → batch/expiry)</a>
    <?php endif; ?>
    <?php if (hasAccess('customer_invoices', 'create')): ?>
    <a class="btn btn-sm btn-success" href="<?= \App\Core\Url::base() ?>/customer-invoice/create?sales_order_id=<?= (int)$id ?>&type=final">5. Final tax invoice (after stock / dispatch)</a>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<!-- Deal journey strip -->
<div class="form-card mb-3">
  <div class="section-heading">Deal journey (staff checklist)</div>
  <div class="d-flex flex-wrap gap-2 mb-3">
    <?php foreach ($journey as $st): ?>
      <div class="border rounded px-2 py-2 flex-grow-1" style="min-width:140px;<?= $st['done'] ? 'background:#e8f5e9;' : ($st['active'] ? 'background:#fff8e1;border-color:#f0ad4e!important;' : 'background:#f8f9fa;') ?>">
        <div class="small fw-semibold"><?= $st['done'] ? '✓ ' : ($st['active'] ? '→ ' : '') ?><?= e($st['label']) ?></div>
        <div class="text-muted" style="font-size:.72rem;"><?= e($st['hint']) ?></div>
      </div>
    <?php endforeach; ?>
  </div>

  <?php if ($canEdit): ?>
  <div class="row g-3">
    <div class="col-lg-4">
      <div class="border rounded p-3 h-100">
        <h6 class="mb-2">A. Confirm demand</h6>
        <?php if ($so['status'] === 'draft'): ?>
        <form method="POST" class="mb-2"><?php csrfField(); ?><input type="hidden" name="deal_action" value="confirm_order">
          <button class="btn btn-sm btn-primary">Confirm order</button>
        </form>
        <?php else: ?><div class="small text-success mb-2">Order confirmed (<?= e($so['status']) ?>)</div><?php endif; ?>
        <form method="POST" class="row g-2 align-items-end"><?php csrfField(); ?>
          <input type="hidden" name="deal_action" value="set_proforma">
          <div class="col-8"><label class="form-label small mb-0">Proforma #</label>
            <input name="proforma_invoice_number" class="form-control form-control-sm" value="<?= e($so['proforma_invoice_number'] ?? '') ?>" placeholder="PI-…">
          </div>
          <div class="col-4"><button class="btn btn-sm btn-outline-primary w-100">Save</button></div>
        </form>
        <div class="mt-2">
          <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/customer-invoice/create?sales_order_id=<?= (int)$id ?>&type=proforma">Create proforma invoice</a>
        </div>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="border rounded p-3 h-100">
        <h6 class="mb-2">B. Payment / terms</h6>
        <div class="small mb-2"><strong><?= e($so['payment_terms_label']??'Upfront / Immediate') ?></strong> · due <?= e($so['payment_due_date']??'—') ?></div>
        <form method="POST" class="mb-2"><?php csrfField(); ?><input type="hidden" name="deal_action" value="terms_ok">
          <button class="btn btn-sm btn-warning" <?= !empty($so['terms_ok']) ? 'disabled' : '' ?>><?= !empty($so['terms_ok']) ? 'Terms marked OK' : 'Mark payment terms OK (pay later)' ?></button>
        </form>
        <form method="POST" class="row g-2 align-items-end"><?php csrfField(); ?>
          <input type="hidden" name="deal_action" value="set_payment">
          <div class="col-8">
            <select name="payment_status" class="form-select form-select-sm">
              <?php foreach (SalesOrder::PAYMENT_STATUSES as $k => $v): ?>
              <option value="<?= e($k) ?>" <?= ($so['payment_status'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-4"><button class="btn btn-sm btn-outline-primary w-100">Update</button></div>
        </form>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="border rounded p-3 h-100">
        <h6 class="mb-2">C. Choose stock path</h6>
        <form method="POST"><?php csrfField(); ?><input type="hidden" name="deal_action" value="set_path">
          <?php foreach ($dealPaths as $k => $v): if ($k === 'unset') continue; ?>
          <div class="form-check mb-1">
            <input class="form-check-input" type="radio" name="deal_path" id="path_<?= e($k) ?>" value="<?= e($k) ?>" <?= $path === $k ? 'checked' : '' ?>>
            <label class="form-check-label small" for="path_<?= e($k) ?>"><?= e($v) ?></label>
          </div>
          <?php endforeach; ?>
          <button class="btn btn-sm btn-primary mt-2">Save path</button>
        </form>
      </div>
    </div>
  </div>

  <div class="row g-3 mt-1">
    <div class="col-lg-6">
      <div class="border rounded p-3">
        <h6 class="mb-2">D. Next actions (path)</h6>
        <?php if ($path === 'buy_to_order' || $path === 'mixed'): ?>
          <p class="small text-muted mb-2">Scenario 1: order from supplier → goods receipt (batch/expiry/VAT) → then dispatch.</p>
          <?php if (hasAccess('purchase_requests', 'create')): ?>
          <a class="btn btn-sm btn-warning" href="<?= \App\Core\Url::base() ?>/purchase-request/create?sales_order_id=<?= (int)$id ?>">Create Purchase Request for this deal</a>
          <?php endif; ?>
          <?php if (hasAccess('goods_receivings', 'create')): ?>
          <a class="btn btn-sm btn-outline-secondary ms-1" href="<?= \App\Core\Url::base() ?>/goods-receiving/create">Receive goods (GRN)</a>
          <?php endif; ?>
        <?php elseif ($path === 'stock_on_hand'): ?>
          <p class="small text-muted mb-2">Scenario 2: allocate existing batches on Edit, then dispatch.</p>
          <a class="btn btn-sm btn-primary" href="<?= \App\Core\Url::base() ?>/sales-order/<?= (int)$id ?>/edit">Allocate batches on order lines</a>
        <?php else: ?>
          <p class="small text-muted mb-0">Choose a stock path in box C first.</p>
        <?php endif; ?>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="border rounded p-3">
        <h6 class="mb-2">E. Transport &amp; dispatch</h6>
        <p class="small mb-2">Arrangement: <strong><?= e($transportArrangements[$arrKey] ?? $arrKey) ?></strong>
          <?php if (!empty($so['customer_transport_notes'])): ?><br><span class="text-muted"><?= e($so['customer_transport_notes']) ?></span><?php endif; ?>
        </p>
        <form method="POST" class="row g-2 mb-2"><?php csrfField(); ?>
          <input type="hidden" name="deal_action" value="set_transport">
          <div class="col-md-6">
            <select name="transport_arrangement" class="form-select form-select-sm">
              <?php foreach ($transportArrangements as $k => $v): ?>
              <option value="<?= e($k) ?>" <?= $arrKey === $k ? 'selected' : '' ?>><?= e($v) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <input name="transport_company" class="form-control form-control-sm" placeholder="Transport company name" value="<?= e($so['transport_company'] ?? '') ?>">
          </div>
          <div class="col-md-8">
            <select name="preferred_transport_provider_id" class="form-select form-select-sm">
              <option value="">— Approved Transport / 3PL —</option>
              <?php foreach ($transportProviders as $tp): ?>
              <option value="<?= (int)$tp['id'] ?>" <?= (int)($so['preferred_transport_provider_id'] ?? 0) === (int)$tp['id'] ? 'selected' : '' ?>><?= e($tp['company_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4"><button class="btn btn-sm btn-outline-primary w-100">Save transport</button></div>
        </form>
        <?php if (hasAccess('dispatches', 'create')): ?>
        <a class="btn btn-sm btn-success" href="<?= \App\Core\Url::base() ?>/dispatch/create?sales_order_id=<?= (int)$id ?>">Prepare dispatch / collection</a>
        <?php endif; ?>
        <?php if (hasAccess('credit_notes', 'create') || hasAccess('accounts_finance', 'create')): ?>
        <a class="btn btn-sm btn-outline-danger ms-1" href="<?= \App\Core\Url::base() ?>/accounts/credit-note/create">Credit note (shortage)</a>
        <?php endif; ?>
        <a class="btn btn-sm btn-outline-secondary ms-1" href="<?= \App\Core\Url::base() ?>/customer-invoice/create?sales_order_id=<?= (int)$id ?>&type=final">Final invoice</a>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>

<!-- Linked records — full deal at a glance (SI / GRN / batches) -->
<?php $hasSupplierInv = !empty($links['supplier_invoices']); ?>
<div class="row g-3 mb-3">
  <div class="col-md-6 col-xl-3">
    <div class="form-card h-100">
      <div class="section-heading">Customer invoices</div>
      <?php if (empty($links['invoices'])): ?>
        <p class="small text-muted mb-2">None linked yet.<?= !empty($so['proforma_invoice_number']) ? ' Proforma ref on deal: '.e($so['proforma_invoice_number']) : '' ?></p>
        <?php if (hasAccess('customer_invoices','create')): ?>
        <a class="btn btn-sm btn-primary" href="<?= \App\Core\Url::base() ?>/customer-invoice/create?sales_order_id=<?= (int)$id ?>&type=final">Create payment invoice</a>
        <?php endif; ?>
      <?php else: foreach ($links['invoices'] as $inv): ?>
        <div class="small mb-1"><a href="<?= \App\Core\Url::base() ?>/customer-invoice/<?= (int)$inv['id'] ?>"><?= e($inv['invoice_number']) ?></a> · <?= e($inv['invoice_type']) ?> · <?= e($inv['payment_status']) ?></div>
      <?php endforeach; endif; ?>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="form-card h-100">
      <div class="section-heading">Supplier buy (PR / SI)</div>
      <?php if (empty($links['purchase_requests']) && empty($links['supplier_invoices'])): ?>
        <p class="small text-muted mb-2">None linked yet. Prefer PR first so lines copy through.</p>
        <div class="d-flex flex-wrap gap-2">
        <?php if (hasAccess('purchase_requests','create')): ?>
        <a class="btn btn-sm btn-primary" href="<?= \App\Core\Url::base() ?>/purchase-request/create?sales_order_id=<?= (int)$id ?>">Create purchase request</a>
        <?php endif; ?>
        <?php if (hasAccess('supplier_invoices','create')): ?>
        <a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::base() ?>/supplier-invoice/create?sales_order_id=<?= (int)$id ?>">Add supplier invoice</a>
        <?php endif; ?>
        </div>
      <?php else: ?>
        <?php foreach ($links['purchase_requests'] as $pr): ?>
        <div class="small mb-1"><a href="<?= \App\Core\Url::base() ?>/purchase-request/<?= (int)$pr['id'] ?>"><?= e($pr['request_number']) ?></a> · <?= e($pr['status']) ?></div>
        <?php endforeach; ?>
        <?php foreach ($links['supplier_invoices'] as $siRow): ?>
        <div class="small mb-1"><a href="<?= \App\Core\Url::base() ?>/supplier-invoice/<?= (int)$siRow['id'] ?>"><?= e($siRow['invoice_number']) ?></a> · <?= e($siRow['supplier_name'] ?? '') ?> · #<?= e($siRow['supplier_invoice_number'] ?? '') ?></div>
        <?php endforeach; ?>
        <?php if (!empty($links['purchase_requests']) && empty($links['supplier_invoices']) && hasAccess('supplier_invoices','create')): ?>
        <a class="btn btn-sm btn-outline-primary mt-2" href="<?= \App\Core\Url::base() ?>/supplier-invoice/create?purchase_request_id=<?= (int)$links['purchase_requests'][0]['id'] ?>&sales_order_id=<?= (int)$id ?>">Add supplier invoice from PR</a>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="form-card h-100">
      <div class="section-heading">Goods receiving (GRN)</div>
      <?php if (empty($links['goods_receivings'])): ?>
        <p class="small text-muted mb-2">No GRN yet. Invoice ≠ stock — receive via GRN Accept.</p>
        <?php if ($hasSupplierInv && hasAccess('goods_receivings','create')): ?>
        <a class="btn btn-sm btn-success" href="<?= \App\Core\Url::base() ?>/goods-receiving/create?supplier_invoice_id=<?= (int)($links['supplier_invoices'][0]['id'] ?? 0) ?>">Create GRN from invoice</a>
        <?php endif; ?>
      <?php else: foreach ($links['goods_receivings'] as $gr): ?>
        <div class="small mb-1"><a href="<?= \App\Core\Url::base() ?>/goods-receiving/<?= (int)$gr['id'] ?>"><?= e($gr['receiving_number']) ?></a> · <?= e($gr['status']) ?> · <?= e($gr['received_date'] ?? '') ?></div>
      <?php endforeach; endif; ?>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="form-card h-100">
      <div class="section-heading">Stock for this deal</div>
      <?php $stockRows = $links['stock_batches'] ?: ($batchTrace ?? []); ?>
      <?php if (empty($stockRows)): ?><p class="small text-muted mb-0">No saleable batches yet — Accept/release a GRN first.</p>
      <?php else: foreach ($stockRows as $b): ?>
        <div class="small mb-1"><a href="<?= \App\Core\Url::base() ?>/batch/<?= (int)$b['id'] ?>"><?= e($b['batch_number']) ?></a> · <?= e($b['product_name'] ?? '') ?> · exp <?= ukDateSOShort($b['expiry_date'] ?? '') ?> · qty <?= e($b['quantity_available'] ?? $b['quantity_received'] ?? '') ?></div>
      <?php endforeach; endif; ?>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="form-card h-100">
      <div class="section-heading">Dispatch / courier</div>
      <?php if (empty($links['dispatches'])): ?>
        <p class="small text-muted mb-2">Not dispatched yet.<?= !empty($so['transport_company']) ? ' Courier on deal: '.e($so['transport_company']) : '' ?></p>
        <?php if (hasAccess('dispatches','create')): ?>
        <a class="btn btn-sm btn-success" href="<?= \App\Core\Url::base() ?>/dispatch/create?sales_order_id=<?= (int)$id ?>">Prepare dispatch</a>
        <?php endif; ?>
      <?php else: foreach ($links['dispatches'] as $dp): ?>
        <div class="small mb-1"><a href="<?= \App\Core\Url::base() ?>/dispatch/<?= (int)$dp['id'] ?>"><?= e($dp['dispatch_number']) ?></a> · <?= e($dp['status']) ?> · <?= e($dp['transport_company'] ?: ($dp['driver_company'] ?? '—')) ?></div>
      <?php endforeach; endif; ?>
    </div>
  </div>
</div>

<!-- Trade case — chronological linked timeline -->
<div class="form-card mb-3">
  <div class="section-heading">Trade case — linked timeline</div>
  <p class="small text-muted mb-2">Chronological documents for this Sales Order (enter once, open from here).</p>
  <ul class="list-unstyled small mb-0">
    <?php
      $timeline = [];
      if (!empty($so['customer_po_number']) || !empty($so['customer_po_file'])) {
        $timeline[] = ['t' => $so['order_date'] ?? $so['created_at'] ?? '', 'label' => 'Customer PO', 'ref' => $so['customer_po_number'] ?: 'on file', 'href' => null];
      }
      foreach (($links['invoices'] ?? []) as $inv) {
        $timeline[] = ['t' => $inv['invoice_date'] ?? '', 'label' => 'Customer invoice', 'ref' => $inv['invoice_number'], 'href' => \App\Core\Url::base().'/customer-invoice/'.(int)$inv['id']];
      }
      foreach (($links['purchase_requests'] ?? []) as $pr) {
        $timeline[] = ['t' => $pr['order_date'] ?? '', 'label' => 'Purchase request', 'ref' => $pr['request_number'], 'href' => \App\Core\Url::base().'/purchase-request/'.(int)$pr['id']];
      }
      foreach (($links['supplier_invoices'] ?? []) as $si) {
        $timeline[] = ['t' => $si['invoice_date'] ?? '', 'label' => 'Supplier invoice', 'ref' => $si['invoice_number'], 'href' => \App\Core\Url::base().'/supplier-invoice/'.(int)$si['id']];
      }
      foreach (($links['goods_receivings'] ?? []) as $gr) {
        $timeline[] = ['t' => $gr['received_date'] ?? '', 'label' => 'GRN', 'ref' => $gr['receiving_number'].' · '.$gr['status'], 'href' => \App\Core\Url::base().'/goods-receiving/'.(int)$gr['id']];
      }
      foreach (($links['stock_batches'] ?? []) as $b) {
        $timeline[] = ['t' => $b['expiry_date'] ?? '', 'label' => 'Stock batch', 'ref' => ($b['batch_number'] ?? '').' · '.($b['product_name'] ?? ''), 'href' => \App\Core\Url::base().'/batch/'.(int)$b['id']];
      }
      foreach (($links['dispatches'] ?? []) as $di) {
        $timeline[] = ['t' => $di['dispatch_date'] ?? '', 'label' => 'Dispatch', 'ref' => $di['dispatch_number'].' · '.$di['status'], 'href' => \App\Core\Url::base().'/dispatch/'.(int)$di['id']];
      }
      usort($timeline, function ($a, $b) { return strcmp((string)$a['t'], (string)$b['t']); });
    ?>
    <?php if (empty($timeline)): ?>
      <li class="text-muted">No linked documents yet — use the deal journey above.</li>
    <?php else: foreach ($timeline as $row): ?>
      <li class="d-flex gap-2 py-1 border-bottom border-light">
        <span class="text-muted" style="min-width:6.5rem;"><?= e($row['t'] ? ukDateSOShort($row['t']) : '—') ?></span>
        <span class="fw-semibold" style="min-width:8rem;"><?= e($row['label']) ?></span>
        <?php if (!empty($row['href'])): ?>
          <a href="<?= e($row['href']) ?>"><?= e($row['ref']) ?></a>
        <?php else: ?>
          <span><?= e($row['ref']) ?></span>
        <?php endif; ?>
      </li>
    <?php endforeach; endif; ?>
  </ul>
</div>
<?php if(!empty($links['communications'])): ?><div class="form-card mb-3"><div class="section-heading">Transaction Email Trail</div><?php foreach($links['communications'] as $communication): ?><div class="small border-bottom py-2"><span class="badge bg-<?= $communication['status']==='sent'?'success':'danger' ?>"><?= e($communication['status']) ?></span> <?= e($communication['created_at']) ?> · <?= e($communication['recipient_email']) ?> · <?= e($communication['subject']) ?></div><?php endforeach; ?></div><?php endif; ?>

<div class="row g-3 mb-4">
  <div class="col-md-8">
    <div class="form-card">
      <div class="section-heading">Customer &amp; order</div>
      <div class="row g-3" style="font-size:0.85rem;">
        <div class="col-md-6">
          <div class="mb-2"><strong>Customer:</strong> <a href="<?= \App\Core\Url::base() ?>/customer/<?= (int)$so['customer_id'] ?>"><?= e($so['customer_name']) ?></a></div>
          <div class="mb-2"><strong>Site:</strong> <?= e($so['site_name'] ?? '—') ?><?php if (!empty($so['site_code'])): ?> <span class="text-muted">(<?= e($so['site_code']) ?>)</span><?php endif; ?></div>
          <div class="mb-2"><strong>Order date:</strong> <?= ukDateSOShort($so['order_date']) ?></div>
          <div class="mb-2"><strong>Required delivery:</strong> <?= ukDateSOShort($so['required_delivery_date']) ?></div>
          <div class="mb-2"><strong>Deal path:</strong> <?= e($dealPaths[$path] ?? $path) ?></div>
        </div>
        <div class="col-md-6">
          <div class="mb-2"><strong>Customer PO:</strong> <?= e($so['customer_po_number'] ?: '—') ?>
            <?php if (!empty($so['customer_po_date'])): ?> · date <?= e(ukDateSOShort($so['customer_po_date'])) ?><?php if ($poAgeDays !== null): ?> (<?= (int)$poAgeDays ?>d)<?php endif; ?><?php endif; ?>
            <?php if (!empty($so['customer_po_file'])): ?> · <a href="<?= e(fileUrl($so['customer_po_file'])) ?>" target="_blank">File</a><?php endif; ?>
          </div>
          <div class="mb-2"><strong>Stock reserved:</strong> <?= !empty($so['stock_reserved']) ? 'Yes' : 'No' ?></div>
          <div class="mb-2"><strong>Transport:</strong> <?= e($so['transport_company'] ?: '—') ?></div>
          <div class="mb-2"><strong>Created:</strong> <?= e($so['created_by_name'] ?? '') ?> · <?= ukDateSOShort($so['created_at']) ?></div>
        </div>
        <?php if (!empty($so['notes'])): ?><div class="col-12"><strong>Notes:</strong><div class="bg-light rounded p-2 mt-1"><?= nl2br(e($so['notes'])) ?></div></div><?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="form-card">
      <div class="section-heading">Totals</div>
      <div class="d-flex justify-content-between mb-2" style="font-size:0.85rem;"><span>Subtotal</span><strong>£<?= number_format((float)$so['subtotal'], 2) ?></strong></div>
      <div class="d-flex justify-content-between mb-2" style="font-size:0.85rem;"><span>VAT</span><strong>£<?= number_format((float)$so['vat_amount'], 2) ?></strong></div>
      <div class="d-flex justify-content-between" style="font-size:1.05rem;border-top:1px solid #eee;padding-top:8px;"><span>Grand total</span><strong>£<?= number_format((float)$so['total_amount'], 2) ?></strong></div>
      <hr>
      <div class="small">Qty requested <?= number_format(array_sum(array_column($items, 'quantity_requested')), 2) ?> · reserved <?= number_format(array_sum(array_column($items, 'quantity_reserved')), 2) ?> · dispatched <?= number_format(array_sum(array_column($items, 'quantity_dispatched')), 2) ?></div>
    </div>
  </div>
</div>

<div class="form-card mb-3">
  <div class="section-heading">Order lines</div>
  <div class="table-responsive">
    <table class="table" style="font-size:.83rem">
      <thead><tr><th>Product</th><th>Batch</th><th>Req</th><th>Res</th><th>Disp</th><th>Price</th><th>Disc %</th><th>VAT</th><th>Total</th></tr></thead>
      <tbody>
      <?php foreach ($items as $it): ?>
        <tr>
          <td><?= e($it['product_name']) ?></td>
          <td><?php if (!empty($it['batch_id'])): ?><a href="<?= \App\Core\Url::base() ?>/batch/<?= (int)$it['batch_id'] ?>"><?= e($it['batch_number'] ?? '') ?></a><?php else: ?>—<?php endif; ?></td>
          <td><?= number_format((float)$it['quantity_requested'], 2) ?></td>
          <td><?= number_format((float)$it['quantity_reserved'], 2) ?></td>
          <td><?= number_format((float)$it['quantity_dispatched'], 2) ?></td>
          <td>£<?= number_format((float)$it['unit_price'], 2) ?></td>
          <td><?= number_format((float)($it['discount_percent'] ?? 0), 2) ?>%</td>
          <td><?= (float)$it['vat_rate'] ?>%</td>
          <td>£<?= number_format((float)$it['line_total'], 2) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if (!empty($batchTrace)): ?>
<div class="form-card mb-3">
  <div class="section-heading">Batch trace (recall-ready)</div>
  <table class="table table-sm" style="font-size:.8rem">
    <thead><tr><th>Batch</th><th>Product</th><th>Expiry</th><th>Available</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($batchTrace as $b): ?>
      <tr>
        <td><a href="<?= \App\Core\Url::base() ?>/batch/<?= (int)$b['id'] ?>"><?= e($b['batch_number']) ?></a></td>
        <td><?= e($b['product_name'] ?? '') ?></td>
        <td><?= ukDateSOShort($b['expiry_date']) ?></td>
        <td><?= number_format((float)$b['quantity_available'], 2) ?></td>
        <td><?= e($b['status']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <p class="small text-muted mb-0">These batches have <code>sales_order_id</code> + <code>customer_id</code> set for recall / traceability.</p>
</div>
<?php endif; ?>

<?php $nextStatuses = $nextStatuses ?? []; ?>
<?php if (hasAccess('sales_orders', 'edit') && !empty($nextStatuses)): ?>
<div class="form-card mt-3">
  <div class="section-heading">Advance status</div>
  <p class="small text-muted mb-2">Safe steps only. Partial/full dispatch comes from the Dispatch module; invoicing needs a linked customer invoice. Void uses SoftLifecycle. No e-sign (deal journey / invoice modules own approvals).</p>
  <?php foreach ($nextStatuses as $to): ?>
    <form method="POST" class="mb-2">
      <?php csrfField(); ?>
      <input type="hidden" name="advance_status" value="<?= e($to) ?>">
      <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(SalesOrder::STATUSES[$to] ?? $to) ?></button>
    </form>
  <?php endforeach; ?>
</div>
<?php endif; ?>
