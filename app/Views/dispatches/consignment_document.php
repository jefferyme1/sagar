<?php
use App\Models\Dispatch;
$d=$payload['dispatch']??[];$items=$payload['items']??[];$f=$payload['fulfillment']??[];
$nextStatuses = $nextStatuses ?? [];
$canEdit = hasAccess('dispatches', 'edit');
$status = (string)($document['status'] ?? 'issued');
flash('flash_success'); flash('flash_error');
?>
<style>
@media print{.app-sidebar,.topbar,.page-header .btn,.breadcrumb,.no-print{display:none!important}.app-main,.content-wrapper{margin:0!important;padding:0!important}.consignment-sheet{box-shadow:none!important;border:0!important}}
.consignment-sheet{max-width:1000px;margin:auto;background:#fff;border:1px solid #ccd5df;padding:28px}.cn-label{font-size:.72rem;text-transform:uppercase;color:#667085;letter-spacing:.04em}.cn-value{font-weight:600}
</style>
<div class="page-header no-print">
  <div>
    <h1><?= e($document['document_number']) ?></h1>
    <p class="text-muted mb-0">Immutable issued snapshot · <?= e(Dispatch::CONSIGNMENT_STATUSES[$status] ?? $status) ?></p>
  </div>
  <div class="d-flex gap-2 flex-wrap align-items-start">
    <?php if(!empty($document['pdf_path'])): ?><a class="btn btn-success" target="_blank" href="<?= \App\Core\Url::base() ?>/<?= e($document['pdf_path']) ?>"><i class="bi bi-download me-1"></i>Download PDF</a><?php endif; ?>
    <button class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print</button>
    <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/dispatch/<?= (int)$document['dispatch_id'] ?>">Back to Dispatch</a>
  </div>
</div>
<?php if ($canEdit && ($status === 'issued' || !empty($nextStatuses))): ?>
<div class="form-card no-print mb-3" style="max-width:1000px;margin:auto;">
  <div class="section-heading">Document status</div>
  <p class="small text-muted mb-2">Path: issued→superseded. Re-issue from Dispatch also supersedes prior issued. Void uses SoftLifecycle.</p>
  <div class="d-flex flex-wrap gap-2">
    <?php foreach ($nextStatuses as $to): ?>
    <form method="POST">
      <?php csrfField(); ?>
      <input type="hidden" name="advance_status" value="<?= e($to) ?>">
      <button class="btn btn-sm btn-outline-primary">→ <?= e(Dispatch::CONSIGNMENT_STATUSES[$to] ?? $to) ?></button>
    </form>
    <?php endforeach; ?>
    <?php if ($status !== 'void'): ?>
    <form method="POST" onsubmit="var r=prompt('Void consignment document?\nMandatory reason:'); if(!r||!r.trim()){alert('Reason required');return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;">
      <?php csrfField(); ?>
      <input type="hidden" name="void_doc" value="1">
      <input type="hidden" name="void_reason" value="">
      <button type="submit" class="btn btn-sm btn-outline-warning">Void</button>
    </form>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>
<article class="consignment-sheet">
  <header class="d-flex justify-content-between border-bottom pb-3 mb-4"><div><h2 class="mb-1">CONSIGNMENT NOTE</h2><div class="text-muted"><?= e(strtoupper($document['fulfillment_type'])) ?> SUPPLY</div></div><div class="text-end"><div class="cn-label">Document Number</div><div class="h5"><?= e($document['document_number']) ?></div><div>Dispatch <?= e($d['dispatch_number']??'—') ?></div></div></header>
  <div class="row g-4 mb-4">
    <div class="col-6"><div class="cn-label">Deliver To</div><div class="cn-value"><?= e($d['customer_name']??'—') ?></div><div><?= nl2br(e(trim(($d['address']??'')."\n".($d['city']??'').' '.($d['postcode']??'')))) ?></div><?php if(!empty($d['licence_number'])): ?><div>Licence: <?= e($d['licence_number']) ?></div><?php endif; ?></div>
    <div class="col-6"><div class="row g-3"><div class="col-6"><div class="cn-label">Customer PO</div><div class="cn-value"><?= e($d['customer_po_number']??'—') ?></div></div><div class="col-6"><div class="cn-label">Sales Order</div><div class="cn-value"><?= e($d['sales_order_number']??'—') ?></div></div><div class="col-6"><div class="cn-label">Dispatch Date / Time</div><div class="cn-value"><?= e(($d['dispatch_date']??'—').' '.($d['dispatch_time']??'')) ?></div></div><div class="col-6"><div class="cn-label">Boxes / Pallets</div><div class="cn-value"><?= (int)($d['number_of_boxes']??0) ?> / <?= (int)($d['number_of_pallets']??0) ?></div></div></div></div>
  </div>
  <table class="table table-bordered"><thead><tr><th>Product Description</th><th>Batch</th><th>Expiry</th><th class="text-end">Quantity</th></tr></thead><tbody><?php foreach($items as $item): ?><tr><td><?= e($item['product_name']) ?></td><td><?= e($item['batch_number']??'—') ?></td><td><?= e($item['expiry_date']??'—') ?></td><td class="text-end"><?= number_format((float)$item['quantity_dispatched'],2) ?></td></tr><?php endforeach; ?></tbody></table>
  <?php if(($f['type']??'manual')!=='manual'): ?><div class="alert alert-light border"><strong><?= e(strtoupper($f['type'])) ?> fulfilment:</strong> ordered <?= number_format((float)$f['ordered'],2) ?>; cumulative supplied/planned <?= number_format((float)$f['dispatched'],2) ?>; remaining <?= number_format((float)$f['remaining'],2) ?>.</div><?php endif; ?>
  <div class="row g-3 my-3"><div class="col-4"><div class="cn-label">Transport / Driver</div><div class="cn-value"><?= e($d['transport_company']??'—') ?></div><div><?= e($d['driver_name']??'—') ?> · <?= e($d['driver_company']??'') ?></div><div>Vehicle: <?= e($d['vehicle_registration']??'—') ?></div></div><div class="col-4"><div class="cn-label">Temperature Control</div><div>Logger: <?= e($d['logger_details']??'—') ?></div><div>Handover: <?= ($d['handover_temperature']??'')!==''?e($d['handover_temperature']).' °'.e($d['temperature_unit']??'C'):'—' ?></div><div>Seal/package: <?= e($d['seal_condition']??'—') ?></div></div><div class="col-4"><div class="cn-label">Collection</div><div><?= e($d['collection_date']??'—') ?></div><div>Reference: <?= e($d['collection_reference']??'—') ?></div><div>AWB: <?= e($d['consignment_note']??'—') ?></div></div></div>
  <div class="row g-4 mt-4 pt-3 border-top"><div class="col-6"><div class="cn-label">Released By</div><div class="mt-4 border-bottom"></div><div class="small">Picked: <?= e($d['picked_by_name']??'—') ?> · Checked: <?= e($d['checked_by_name']??'—') ?></div></div><div class="col-6"><div class="cn-label">Collected / Received By</div><div class="mt-4 border-bottom"></div><div class="small"><?= e($d['signed_by_name']??'Name / signature') ?> · <?= e($d['signed_at']??'Date / time') ?></div></div></div>
  <footer class="mt-4 pt-3 border-top small text-muted">Issued <?= e($document['issued_at']) ?> by <?= e($document['issued_by_name']?:'System') ?> · Version <?= (int)$document['version'] ?> · Integrity hash <?= e(substr($document['payload_hash'],0,16)) ?>…</footer>
</article>
