<?php
use App\Models\Dispatch;
function ukDateD(?string $d): string { if (!$d || $d==='0000-00-00') return '—'; try { return (new DateTime($d))->format('d/m/Y'); } catch(Exception $e){ return htmlspecialchars($d);} }
function ukDateTimeD(?string $d): string { if (!$d || $d==='0000-00-00 00:00:00') return '—'; try { return (new DateTime($d))->format('d/m/Y H:i'); } catch(Exception $e){ try { return (new DateTime($d))->format('d/m/Y'); } catch(Exception $e2){ return htmlspecialchars($d);} } }
$statusBadge = [
    'draft' => '<span class="badge bg-secondary">Draft</span>',
    'ready' => '<span class="badge bg-info">Ready</span>',
    'dispatched' => '<span class="badge bg-primary">Dispatched</span>',
    'collected' => '<span class="badge bg-success">Collected</span>',
    'delivered' => '<span class="badge bg-success">Delivered</span>',
    'cancelled' => '<span class="badge bg-danger">Cancelled</span>',
];
?>
<?php flash('flash_success'); flash('flash_error'); ?>

<div class="page-header">
    <div>
        <h1><i class="bi bi-truck me-2"></i><?= e($disp['dispatch_number']) ?> <?= $statusBadge[$disp['status']] ?? '' ?></h1>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/dispatch">Dispatch</a></li>
            <li class="breadcrumb-item active"><?= e($disp['dispatch_number']) ?></li>
        </ol></nav>
    </div>
    <div class="d-flex gap-2">
        <?php if(hasAccess('dispatches','edit')&&!in_array($disp['status'],['draft','cancelled'],true)): ?><form method="POST" action="<?= \App\Core\Url::base() ?>/dispatch/<?= (int)$id ?>/consignment/issue"><?php csrfField(); ?><button class="btn btn-success"><i class="bi bi-file-earmark-pdf me-1"></i>Issue Consignment Note</button></form><?php endif; ?>
        <?php if(!empty($consignmentDocuments)): ?><a class="btn btn-outline-primary" href="<?= \App\Core\Url::base() ?>/communication/dispatch/<?= (int)$id ?>"><i class="bi bi-envelope me-1"></i>Email Consignment</a><?php endif; ?>
        <?php if (hasAccess('dispatches','edit') && !in_array($disp['status'],['delivered','cancelled','void','dispatched','collected'], true)): ?>
        <a href="<?= \App\Core\Url::base() ?>/dispatch/<?= $id ?>/edit" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <?php endif; ?>
        <a href="<?= \App\Core\Url::base() ?>/dispatch" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

<?php if ($disp['status']==='draft'): ?>
<div class="alert alert-warning" style="font-size:0.85rem;"><i class="bi bi-exclamation-triangle me-2"></i><strong>Draft dispatch</strong> — no stock movement yet. Change status to <strong>Dispatched</strong> to record sale movement and reduce stock, and to wire batch traceability for recall-ready evidence.</div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-md-8">
        <div class="form-card">
            <div class="section-heading">Dispatch & Customer Details</div>
            <div class="row g-3" style="font-size:0.85rem;">
                <div class="col-md-6">
                    <div class="mb-2"><strong>Customer:</strong> <a href="<?= \App\Core\Url::base() ?>/customer/<?= $disp['customer_id'] ?>" class="text-decoration-none fw-semibold" style="color:#1a3c5e;"><?= e($disp['customer_name']) ?></a>
                        <?php if (!empty($disp['city'])): ?><div class="text-muted" style="font-size:0.78rem;"><?= e($disp['address'] ?? '') ?><?= $disp['city'] ? ', '.e($disp['city']) : '' ?> <?= e($disp['postcode'] ?? '') ?></div><?php endif; ?>
                        <?php if (!empty($disp['main_contact_name'])): ?><div><i class="bi bi-person me-1"></i><?= e($disp['main_contact_name']) ?> <?php if (!empty($disp['main_contact_phone'])): ?>· <?= e($disp['main_contact_phone']) ?><?php endif; ?></div><?php endif; ?>
                        <?php if (!empty($disp['order_email'])): ?><div><i class="bi bi-envelope me-1"></i><?= e($disp['order_email']) ?></div><?php endif; ?>
                        <?php if (!empty($disp['licence_number'])): ?><div class="mt-1"><code style="font-size:0.75rem;"><?= e($disp['licence_number']) ?></code> <?php if ($disp['approval_status']!=='approved'): ?><span class="badge bg-danger"><?= e($disp['approval_status']) ?></span><?php endif; ?></div><?php endif; ?>
                    </div>
                    <div class="mb-2"><strong>Sales Order:</strong> <?php if (!empty($disp['sales_order_id'])): ?><a href="<?= \App\Core\Url::base() ?>/sales-order/<?= $disp['sales_order_id'] ?>" class="text-decoration-none fw-semibold"><?= e($disp['sales_order_number']) ?></a> <?php if (!empty($disp['customer_po_number'])): ?>(PO: <?= e($disp['customer_po_number']) ?>)<?php endif; ?><?php else: ?>— No SO linked (manual dispatch)<?php endif; ?></div>
                    <div class="mb-2"><strong>Dispatch Date:</strong> <?= ukDateD($disp['dispatch_date']) ?> <?php if (!empty($disp['dispatch_time'])): ?><?= e($disp['dispatch_time']) ?><?php endif; ?></div>
                    <div class="mb-2"><strong>Site:</strong> <?= e($disp['site_name'] ?? '—') ?><?php if (!empty($disp['site_code'])): ?> <span class="text-muted">(<?= e($disp['site_code']) ?>)</span><?php endif; ?></div>
                    <div class="mb-2"><strong>Picked By:</strong> <?= e($disp['picked_by_name'] ?? '—') ?> | <strong>Checked By:</strong> <?= e($disp['checked_by_name'] ?? '—') ?></div>
                    <div class="mb-2"><strong>Consignment Note / AWB:</strong> <?= e($disp['consignment_note'] ?: '—') ?></div>
                    <div class="mb-2"><strong>Fulfilment:</strong> <span class="badge bg-<?= ($fulfillment['type']??'manual')==='final'?'success':'warning' ?>"><?= e(strtoupper($fulfillment['type']??'manual')) ?> CONSIGNMENT</span></div>
                    <div class="mb-2"><strong>Packages:</strong> <?= (int)($disp['number_of_boxes']??0) ?> box(es) · <?= (int)($disp['number_of_pallets']??0) ?> pallet(s)</div>
                    <div class="mb-2"><strong>Logger Details:</strong> <?= e($disp['logger_details'] ?: '—') ?></div>
                    <div class="mb-2"><strong>Created By:</strong> <?= e($disp['created_by_name'] ?? 'System') ?> on <?= ukDateD($disp['created_at']) ?></div>
                </div>
                <div class="col-md-6">
                    <div class="mb-2"><strong>Transport Company:</strong> <?= e($disp['transport_company'] ?: '—') ?></div>
                    <div class="mb-2"><strong>Driver Name:</strong> <?= e($disp['driver_name'] ?: '—') ?></div>
                    <div class="mb-2"><strong>Driver Company / 3PL:</strong> <?= e($disp['driver_company'] ?: '—') ?></div>
                    <div class="mb-2"><strong>Vehicle Registration:</strong> <?= e($disp['vehicle_registration'] ?: '—') ?></div>
                    <div class="mb-2"><strong>Collection Date/Time:</strong> <?= ukDateTimeD($disp['collection_date']) ?></div>
                    <div class="mb-2"><strong>Collection Reference:</strong> <?= e($disp['collection_reference'] ?: '—') ?></div>
                    <div class="mb-2"><strong>Collection Evidence:</strong>
                        <?php if (!empty($disp['collection_evidence_file'])): ?><div class="mt-1"><a href="<?= \App\Core\Url::base() ?>/<?= e($disp['collection_evidence_file']) ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-paperclip me-1"></i>View Evidence File</a></div><?php else: ?>— No file<?php endif; ?>
                    </div>
                    <div class="mb-2"><strong>Handover Temperature:</strong> <?= ($disp['handover_temperature']??'')!==''?e($disp['handover_temperature']).' °'.e($disp['temperature_unit']??'C'):'—' ?></div>
                    <div class="mb-2"><strong>Seal / Package:</strong> <?= e($disp['seal_condition']?:'—') ?></div>
                    <div class="mb-2"><strong>Signed By:</strong> <?= e($disp['signed_by_name']?:'—') ?> · <?= ukDateTimeD($disp['signed_at']??null) ?></div>
                    <div class="mb-2"><strong>Signed Proof:</strong> <?php if(!empty($disp['signed_consignment_file'])): ?><a target="_blank" href="<?= \App\Core\Url::base() ?>/<?= e($disp['signed_consignment_file']) ?>">View signed consignment</a><?php else: ?>—<?php endif; ?></div>
                    <div class="mb-2"><strong>Temperature Proof:</strong> <?php if(!empty($disp['temperature_evidence_file'])): ?><a target="_blank" href="<?= \App\Core\Url::base() ?>/<?= e($disp['temperature_evidence_file']) ?>">View logger evidence</a><?php else: ?>—<?php endif; ?></div>
                </div>
                <?php if (!empty($disp['notes'])): ?>
                <div class="col-12"><div class="mt-2"><strong>Notes:</strong><div class="p-2 bg-light rounded mt-1" style="font-size:0.82rem;white-space:pre-wrap;"><?= e($disp['notes']) ?></div></div></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-card">
            <div class="section-heading">Status & Next Steps</div>
            <div style="font-size:0.84rem;">
                <div class="mb-2 d-flex justify-content-between"><span>Status:</span><?= $statusBadge[$disp['status']] ?? e($disp['status']) ?></div>
                <div class="mb-2 d-flex justify-content-between"><span>Lines:</span><strong><?= count($items) ?></strong></div>
                <div class="mb-2 d-flex justify-content-between"><span>Total Qty Dispatched:</span><strong><?= number_format(array_sum(array_column($items,'quantity_dispatched')),2) ?></strong></div>
                <?php if (!empty($salesOrder)): ?>
                <hr>
                <div class="mb-2"><strong>Linked Sales Order:</strong> <a href="<?= \App\Core\Url::base() ?>/sales-order/<?= $salesOrder['id'] ?>" class="text-decoration-none"><?= e($salesOrder['order_number']) ?></a></div>
                <div class="mb-2"><strong>SO Status:</strong> <span class="badge bg-info"><?= e($salesOrder['status']) ?></span></div>
                <div class="mb-2"><strong>SO Payment:</strong> <span class="badge bg-secondary"><?= e($salesOrder['payment_status']) ?></span></div>
                <?php endif; ?>
            </div>
            <?php if (in_array($disp['status'], ['dispatched','collected','delivered'], true)): ?>
            <div class="alert alert-success mt-3 mb-0" style="font-size:0.78rem;"><i class="bi bi-check-circle me-1"></i>Dispatched — stock movements recorded, batches wired with dispatch_id, sales order status auto-updated. Recall-ready evidence complete.</div>
            <?php elseif ($disp['status']==='ready'): ?>
            <div class="alert alert-info mt-3 mb-0" style="font-size:0.78rem;"><i class="bi bi-info-circle me-1"></i>Ready — batches wired with dispatch_id for traceability, but stock not yet reduced. Change to Dispatched to record sale movement.</div>
            <?php endif; ?>
        </div>

        <div class="form-card mt-3">
            <div class="section-heading">GDP Handover Requirements</div>
            <div style="font-size:0.80rem;">
                <ul class="mb-0 ps-3">
                    <li>Picked by / Checked by captured</li>
                    <li>Consignment note / AWB</li>
                    <li>Transport company + driver name/company</li>
                    <li>Collection date/time + reference</li>
                    <li>Logger details if cold-chain</li>
                    <li>Collection evidence file (POD/signature) — mandatory for buyer-arranged</li>
                    <li>Every batch linked via dispatch_id for recall trace</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="section-heading">Dispatch Lines — <?= count($items) ?> item(s) leaving site</div>
    <div class="table-responsive">
        <table class="table" style="font-size:0.83rem;">
            <thead><tr><th>Product</th><th>Batch</th><th>Expiry</th><th>Qty Dispatched</th><th>SO Item Link</th><th>Notes</th></tr></thead>
            <tbody>
            <?php foreach ($items as $it): ?>
            <tr>
                <td><strong><?= e($it['product_name']) ?></strong><?php if (!empty($it['sku'])): ?><div class="text-muted" style="font-size:0.72rem;"><?= e($it['sku']) ?></div><?php endif; ?></td>
                <td>
                    <?php if (!empty($it['batch_id'])): ?>
                    <a href="<?= \App\Core\Url::base() ?>/batch/<?= $it['batch_id'] ?>" class="fw-semibold text-decoration-none" style="color:#1a3c5e;"><?= e($it['batch_number'] ?? $it['current_batch_number'] ?? 'Batch #'.$it['batch_id']) ?></a>
                    <?php else: ?><?= e($it['batch_number'] ?? '—') ?><?php endif; ?>
                    <?php if (!empty($it['current_batch_number']) && $it['current_batch_number'] !== $it['batch_number']): ?><div class="text-muted" style="font-size:0.70rem;">Current: <?= e($it['current_batch_number']) ?></div><?php endif; ?>
                </td>
                <td><?= $it['expiry_date'] ? date('d/m/Y', strtotime($it['expiry_date'])) : '—' ?></td>
                <td><span class="badge bg-primary"><?= number_format((float)$it['quantity_dispatched'],2) ?></span></td>
                <td><?php if (!empty($it['sales_order_item_id'])): ?><span class="badge bg-light text-dark border">SO Item #<?= $it['sales_order_item_id'] ?></span><?php else: ?>—<?php endif; ?></td>
                <td><?= e($it['notes'] ?? '') ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if(($fulfillment['type']??'manual')!=='manual'): ?>
<div class="form-card mb-3">
  <div class="section-heading">Customer Order Fulfilment — <?= e(strtoupper($fulfillment['type'])) ?> consignment</div>
  <div class="mb-2">Ordered <strong><?= number_format((float)$fulfillment['ordered'],2) ?></strong> · Planned/dispatched <strong><?= number_format((float)$fulfillment['dispatched'],2) ?></strong> · Remaining <strong><?= number_format((float)$fulfillment['remaining'],2) ?></strong></div>
  <div class="table-responsive"><table class="table table-sm"><thead><tr><th>Product</th><th>Ordered</th><th>This Consignment</th><th>Cumulative</th><th>Remaining</th></tr></thead><tbody><?php foreach($fulfillment['lines'] as $line): ?><tr><td><?= e($line['product_name']) ?></td><td><?= number_format($line['ordered_qty'],2) ?></td><td><?= number_format($line['this_dispatch_qty'],2) ?></td><td><?= number_format($line['dispatched_qty'],2) ?></td><td><?= number_format($line['remaining_qty'],2) ?></td></tr><?php endforeach; ?></tbody></table></div>
</div>
<?php endif; ?>

<?php if(!empty($consignmentDocuments)): ?>
<div class="form-card mb-3"><div class="section-heading">Issued Consignment Documents</div><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Document</th><th>Type</th><th>Version</th><th>Issued</th><th>Status</th><th></th></tr></thead><tbody><?php foreach($consignmentDocuments as $doc): ?><tr><td><?= e($doc['document_number']) ?></td><td><?= e(strtoupper($doc['fulfillment_type'])) ?></td><td><?= (int)$doc['version'] ?></td><td><?= e($doc['issued_at']) ?> by <?= e($doc['issued_by_name']?:'System') ?></td><td><?= e(\App\Models\Dispatch::CONSIGNMENT_STATUSES[$doc['status']] ?? $doc['status']) ?></td><td><a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::base() ?>/consignment-document/<?= (int)$doc['id'] ?>">View / PDF</a></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php endif; ?>

<?php if(!empty($communications)): ?><div class="form-card mb-3"><div class="section-heading">Email Communication History</div><p class="small text-muted mb-2">SoftLifecycle void only — no hard delete. Voided rows are excluded from this list and retained for audit.</p><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Date</th><th>To</th><th>Subject</th><th>Attachment</th><th>Status</th><?php if(hasAccess('dispatches','delete')): ?><th></th><?php endif; ?></tr></thead><tbody><?php foreach($communications as $communication): ?><tr><td><?= e($communication['created_at']) ?></td><td><?= e($communication['recipient_email']) ?></td><td><?= e($communication['subject']) ?></td><td><?= e($communication['attachment_path']?basename($communication['attachment_path']):'—') ?></td><td><span class="badge bg-<?= $communication['status']==='sent'?'success':($communication['status']==='failed'?'danger':'secondary') ?>"><?= e(\App\Models\OutboundCommunication::STATUS[$communication['status']] ?? $communication['status']) ?></span><?php if(!empty($communication['failure_message'])): ?><div class="small text-danger"><?= e($communication['failure_message']) ?></div><?php endif; ?></td><?php if(hasAccess('dispatches','delete')): ?><td class="text-nowrap"><?php if(($communication['status']??'')!=='void'): $moduleSlug='dispatches'; $recordId=(int)$communication['id']; $recordLabel=$communication['communication_number']??('COM#'.$communication['id']); require __DIR__.'/../partials/void_button.php'; endif; ?></td><?php endif; ?></tr><?php endforeach; ?></tbody></table></div></div><?php endif; ?>

<?php if (!empty($batchTrace)): ?>
<div class="form-card mb-3">
    <div class="section-heading">Batch Traceability Wiring — <?= count($batchTrace) ?> batch(es) linked to this dispatch</div>
    <div class="table-responsive">
        <table class="table table-sm" style="font-size:0.80rem;">
            <thead><tr><th>Batch #</th><th>Product</th><th>Expiry</th><th>Qty Available Now</th><th>Status</th><th>Site</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($batchTrace as $b): ?>
            <tr>
                <td><a href="<?= \App\Core\Url::base() ?>/batch/<?= $b['id'] ?>" class="fw-semibold text-decoration-none"><?= e($b['batch_number']) ?></a></td>
                <td><?= e($b['product_name'] ?? '—') ?></td>
                <td><?= $b['expiry_date'] ? date('d/m/Y', strtotime($b['expiry_date'])) : '—' ?></td>
                <td><?= number_format((float)$b['quantity_available'],2) ?></td>
                <td><span class="badge bg-<?= $b['status']==='available'?'success':'secondary' ?>"><?= e($b['status']) ?></span></td>
                <td><?= e($b['site'] ?? '—') ?></td>
                <td><a href="<?= \App\Core\Url::base() ?>/batch/<?= $b['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="alert alert-info mb-0 mt-3" style="font-size:0.78rem;"><i class="bi bi-info-circle me-1"></i>These batches have <code>dispatch_id=<?= $id ?></code> set. They appear on Recall Trace as "Sold to <?= e($disp['customer_name']) ?> via <?= e($disp['dispatch_number']) ?>" with full movement history.</div>
</div>
<?php endif; ?>

<?php $nextStatuses = $nextStatuses ?? []; ?>
<?php if (hasAccess('dispatches', 'edit') && !empty($nextStatuses)): ?>
<div class="form-card mt-3">
    <div class="section-heading">Advance status</div>
    <p class="small text-muted mb-2">Forward path only. Dispatch release requires e-sign and deducts stock. Void soft-retains the record and restores stock for released dispatches (compensating adjustment; original sale kept for audit).</p>
    <?php foreach ($nextStatuses as $to): ?>
      <?php if ($to === 'dispatched'): ?>
      <form method="POST" class="mb-2 border rounded p-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="<?= e($to) ?>">
        <p class="small mb-2">→ <strong><?= e(Dispatch::STATUSES[$to] ?? $to) ?></strong> — electronic signature required (stock deduction).</p>
        <?php $esignSignatures = $esignSignatures ?? []; require __DIR__ . '/../partials/esign_fields.php'; ?>
        <button class="btn btn-sm btn-success w-100">→ <?= e(Dispatch::STATUSES[$to] ?? $to) ?></button>
      </form>
      <?php elseif (in_array($to, ['collected', 'delivered'], true)): ?>
      <form method="POST" class="mb-2 border rounded p-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="<?= e($to) ?>">
        <p class="small mb-2">→ <strong><?= e(Dispatch::STATUSES[$to] ?? $to) ?></strong> — handover evidence required.</p>
        <label class="form-label small mb-0">Handover temperature</label>
        <input type="text" name="handover_temperature" class="form-control form-control-sm mb-2" value="<?= e($disp['handover_temperature'] ?? '') ?>" required>
        <label class="form-label small mb-0">Signed by</label>
        <input type="text" name="signed_by_name" class="form-control form-control-sm mb-2" value="<?= e($disp['signed_by_name'] ?? '') ?>" required>
        <label class="form-label small mb-0">Signed at</label>
        <input type="datetime-local" name="signed_at" class="form-control form-control-sm mb-2" value="<?= e(str_replace(' ', 'T', substr((string)($disp['signed_at'] ?? date('Y-m-d H:i')), 0, 16))) ?>" required>
        <label class="form-label small mb-0">Seal / package condition</label>
        <input type="text" name="seal_condition" class="form-control form-control-sm mb-2" value="<?= e($disp['seal_condition'] ?? '') ?>">
        <button class="btn btn-sm btn-outline-success w-100">→ <?= e(Dispatch::STATUSES[$to] ?? $to) ?></button>
      </form>
      <?php else: ?>
      <form method="POST" class="mb-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="<?= e($to) ?>">
        <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(Dispatch::STATUSES[$to] ?? $to) ?></button>
      </form>
      <?php endif; ?>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="d-flex justify-content-end gap-2 mt-3">
    <a href="<?= \App\Core\Url::base() ?>/dispatch" class="btn btn-outline-secondary">Back to List</a>
    <?php if (hasAccess('dispatches','edit') && !in_array($disp['status'],['delivered','cancelled','void','dispatched','collected'], true)): ?>
    <a href="<?= \App\Core\Url::base() ?>/dispatch/<?= $id ?>/edit" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit Dispatch</a>
    <?php endif; ?>
</div>
