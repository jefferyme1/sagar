<?php
/** @var array $row */
/** @var list<array> $supplierDocs */
/** @var list<array> $lines */
/** @var array $paymentStatuses */
/** @var array $supplierDocTypes */
$ciUrl = !empty($row['customer_invoice_file']) ? fileUrl($row['customer_invoice_file']) : '';
$podUrl = !empty($row['pod_file']) ? fileUrl($row['pod_file']) : '';
?>
<?php flash('flash_success'); flash('flash_error'); ?>

<div class="page-header">
  <div>
    <h1><i class="bi bi-boxes me-2"></i><?= e($row['pack_number']) ?></h1>
    <p class="text-muted small mb-0"><?= e($row['title']) ?></p>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <?php if ($ciUrl): ?><a class="btn btn-primary btn-sm" href="<?= e($ciUrl) ?>" target="_blank"><i class="bi bi-file-earmark-pdf me-1"></i>Customer invoice</a><?php endif; ?>
    <?php if ($podUrl): ?><a class="btn btn-outline-primary btn-sm" href="<?= e($podUrl) ?>" target="_blank"><i class="bi bi-truck me-1"></i>POD / consignment</a><?php endif; ?>
    <a class="btn btn-outline-secondary btn-sm" href="<?= \App\Core\Url::to('trade_packs') ?>">Back</a>
  </div>
</div>

<div class="alert alert-success py-2 small">
  <strong>This is one full trade cycle.</strong>
  Customer invoice below, then every supplier invoice / credit note / consignment linked to it,
  then batch lines (including pharmacy vs wholesale qty). Open any PDF from the tables.
</div>

<?php if (($row['status'] ?? '') === 'void'): ?>
<div class="alert alert-secondary">This trade pack is voided. Reason: <?= e($row['void_reason'] ?? '—') ?></div>
<?php endif; ?>

<div class="row g-3 mb-3">
  <div class="col-md-3"><div class="stat-card"><div class="stat-label">Customer</div><div class="stat-value" style="font-size:1.1rem;"><?= e($row['customer_name'] ?: ($row['linked_customer_name'] ?? '—')) ?></div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-label">Customer invoice</div><div class="stat-value" style="font-size:1.1rem;"><?= e($row['customer_invoice_number'] ?: '—') ?></div><div class="small text-muted"><?= e($row['customer_invoice_date'] ?? '') ?></div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-label">Amount</div><div class="stat-value" style="font-size:1.1rem;"><?= $row['customer_invoice_amount'] !== null ? '£' . number_format((float)$row['customer_invoice_amount'], 2) : '—' ?></div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-label">Payment</div><div class="stat-value" style="font-size:1.1rem;"><?= e($paymentStatuses[$row['payment_status'] ?? ''] ?? ($row['payment_status'] ?? '—')) ?></div><div class="small text-muted"><?= e($row['payment_date'] ?? '') ?></div></div></div>
</div>

<div class="form-card mb-3">
  <div class="section-heading">Collection</div>
  <div class="row g-2" style="font-size:0.9rem;">
    <div class="col-md-3"><strong>Date:</strong> <?= e($row['collection_date'] ?: '—') ?></div>
    <div class="col-md-3"><strong>Collected by:</strong> <?= e($row['collected_by'] ?: '—') ?></div>
    <div class="col-md-3"><strong>Ref:</strong> <?= e($row['collection_ref'] ?: '—') ?></div>
    <div class="col-md-3"><strong>Site:</strong> <?= e($row['site_name'] ?? '—') ?></div>
    <div class="col-12"><strong>Note:</strong> <?= e($row['collection_note'] ?: '—') ?></div>
    <?php if (!empty($row['payment_note'])): ?><div class="col-12"><strong>Payment note:</strong> <?= e($row['payment_note']) ?></div><?php endif; ?>
    <?php if (!empty($row['summary'])): ?><div class="col-12"><strong>Summary:</strong> <?= nl2br(e($row['summary'])) ?></div><?php endif; ?>
    <div class="col-12 small text-muted"><?= e($row['source_note'] ?: '') ?></div>
  </div>
</div>

<div class="table-card mb-3">
  <div class="card-header"><span><i class="bi bi-building me-2"></i>Supplier documents + product lines</span></div>
  <?php if (empty($supplierDocs)): ?>
    <div class="p-3 text-muted">No supplier documents attached.</div>
  <?php else:
    $linesBySup = [];
    foreach ($lines as $ln) {
      $k = (int)($ln['supplier_sort_order'] ?? 0);
      $linesBySup[$k][] = $ln;
    }
    foreach ($supplierDocs as $sd):
      $fUrl = !empty($sd['file_path']) ? fileUrl($sd['file_path']) : '';
      $sort = (int)($sd['sort_order'] ?? 0);
      $sdLines = $linesBySup[$sort] ?? [];
      // Fallback: if no link column yet, show all lines once under first supplier
      if ($sdLines === [] && !isset($linesBySup[$sort]) && $sort === 1 && empty(array_filter(array_keys($linesBySup)))) {
        $sdLines = $lines;
      }
  ?>
  <div class="border-bottom p-3">
    <div class="d-flex flex-wrap gap-3 justify-content-between mb-2">
      <div>
        <strong><?= e($sd['supplier_name'] ?: 'Supplier') ?></strong>
        <span class="text-muted small"> · <?= e($supplierDocTypes[$sd['doc_type']] ?? $sd['doc_type']) ?></span>
        <div class="small text-muted">
          Doc # <?= e($sd['invoice_number'] ?: '—') ?>
          · <?= e($sd['invoice_date'] ?: '—') ?>
          · <?= $sd['amount'] !== null ? '£' . number_format((float)$sd['amount'], 2) : '—' ?>
          · <?= e($paymentStatuses[$sd['payment_status']] ?? $sd['payment_status']) ?>
        </div>
      </div>
      <div>
        <?php if ($fUrl && $fUrl !== '#'): ?>
        <a class="btn btn-sm btn-outline-primary" href="<?= e($fUrl) ?>" target="_blank"><?= e($sd['original_filename'] ?: 'Open PDF') ?></a>
        <?php endif; ?>
      </div>
    </div>
    <div class="table-responsive">
      <table class="table table-sm mb-0" style="font-size:0.85rem;">
        <thead><tr><th>Product</th><th>Batch</th><th>Expiry</th><th>Total</th><th>Pharmacy</th><th>Wholesale</th><th>Unit</th><th>Notes</th></tr></thead>
        <tbody>
        <?php if ($sdLines === []): ?>
          <tr><td colspan="8" class="text-muted">No product lines for this supplier.</td></tr>
        <?php else: foreach ($sdLines as $ln): ?>
          <tr>
            <td><?= e($ln['product_name'] ?: ('#' . ($ln['product_id'] ?? ''))) ?></td>
            <td><?= e($ln['batch_number'] ?: '—') ?></td>
            <td><?= e(function_exists('formatExpiryInput') ? formatExpiryInput($ln['expiry_date'] ?? '') : ($ln['expiry_date'] ?: '—')) ?></td>
            <td><?= $ln['quantity'] !== null ? e(formatQty($ln['quantity'])) : '—' ?></td>
            <td><?= e(formatQty($ln['pharmacy_use_qty'] ?? 0)) ?></td>
            <td><?= e(formatQty($ln['wholesale_qty'] ?? 0)) ?></td>
            <td><?= e($ln['unit'] ?: '—') ?></td>
            <td><?= e($ln['notes'] ?: '—') ?></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endforeach; endif; ?>
</div>

<?php if (($row['status'] ?? '') === 'active' && (hasAccess('trade_packs', 'void') || hasAccess('historic_documents', 'void'))): ?>
<div class="form-card mb-3">
  <div class="section-heading text-danger">Void pack</div>
  <form method="post" class="row g-2 align-items-end" onsubmit="return confirm('Void this trade pack? The record is retained.');">
    <?php csrfField(); ?>
    <input type="hidden" name="void_id" value="<?= (int)$row['id'] ?>">
    <div class="col-md-8">
      <label class="form-label">Reason <span class="text-danger">*</span></label>
      <input type="text" name="void_reason" class="form-control" required>
    </div>
    <div class="col-md-4">
      <button class="btn btn-outline-danger">Void (soft)</button>
    </div>
  </form>
</div>
<?php endif; ?>
