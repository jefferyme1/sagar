<?php
use App\Models\Delivery;
$statusColors = ['pending'=>'secondary','in_transit'=>'info','arrived'=>'primary','checked'=>'warning','accepted'=>'success','rejected'=>'danger','partial'=>'warning','void'=>'secondary'];
function ukDateDV(?string $d): string { if(!$d||$d==='0000-00-00') return '—'; try{return (new DateTime($d))->format('d/m/Y');}catch(Exception $e){return htmlspecialchars($d);} }
$nextStatuses = $nextStatuses ?? [];
$canAdvance = hasAccess('deliveries','edit') && !in_array($del['status'], ['accepted','rejected','partial','void'], true);
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-truck me-2"></i><?= e($del['delivery_reference']) ?></h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/delivery">Deliveries</a></li>
        <li class="breadcrumb-item active"><?= e($del['delivery_reference']) ?></li>
    </ol></nav></div>
    <div class="d-flex gap-2">
        <button class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print</button>
        <a href="<?= \App\Core\Url::base() ?>/delivery" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

<?php if ($del['status'] === 'rejected'): ?>
<div class="alert alert-danger"><i class="bi bi-x-octagon-fill me-2"></i><strong>DELIVERY REJECTED</strong> — This delivery was rejected. Check rejection reasons below.</div>
<?php elseif ($del['was_cold_chain_maintained'] === '0' || $del['was_cold_chain_maintained'] === 0): ?>
<div class="alert alert-warning"><i class="bi bi-thermometer-snow me-2"></i><strong>COLD CHAIN BREACH</strong> — Cold chain was not maintained on this delivery. UK GDP compliance action required.</div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="form-card mb-3">
            <div class="d-flex justify-content-between align-items-start mb-4">
                <div><h4 class="mb-0">Delivery Note</h4><div class="text-muted" style="font-size:0.88rem;"><?= e($del['delivery_reference']) ?></div></div>
                <span class="badge bg-<?= $statusColors[$del['status']]??'secondary' ?>" style="font-size:0.9rem;padding:0.5em 1em;"><?= ucfirst(e($del['status'])) ?></span>
            </div>
            <div class="row mb-3">
                <div class="col-sm-6">
                    <strong>Supplier:</strong><div><a href="<?= \App\Core\Url::base() ?>/supplier/<?= $del['supplier_id'] ?>"><?= e($del['company_name']) ?></a></div>
                    <?php if ($del['po_number']): ?><div class="text-muted" style="font-size:0.85rem;">PO: <a href="<?= \App\Core\Url::base() ?>/purchase-order/<?= $del['purchase_order_id'] ?>"><?= e($del['po_number']) ?></a></div><?php endif; ?>
                </div>
                <div class="col-sm-6 text-sm-end">
                    <div><strong>Delivery Date:</strong> <?= ukDateDV($del['delivery_date']) ?></div>
                    <div><strong>Received By:</strong> <?= e($del['received_by_name'] ?? '—') ?></div>
                    <?php if ($del['carrier']): ?><div><strong>Carrier:</strong> <?= e($del['carrier']) ?></div><?php endif; ?>
                    <?php if ($del['document_reference']): ?><div><strong>Doc Ref:</strong> <?= e($del['document_reference']) ?></div><?php endif; ?>
                </div>
            </div>
            <div class="mb-3">
                <strong>Cold Chain:</strong>
                <?php if ($del['was_cold_chain_maintained'] === null): ?> <span class="text-muted">N/A</span>
                <?php elseif ($del['was_cold_chain_maintained']): ?> <span class="badge bg-success">Maintained</span>
                <?php else: ?> <span class="badge bg-danger">BREACH — Not Maintained</span><?php endif; ?>
                <?php if ($del['cold_chain_notes']): ?><div class="text-muted mt-1" style="font-size:0.85rem;"><?= e($del['cold_chain_notes']) ?></div><?php endif; ?>
            </div>
            <?php if ($del['notes']): ?><div class="mb-3 p-2 bg-light rounded"><strong>Notes:</strong> <?= e($del['notes']) ?></div><?php endif; ?>

            <div class="table-responsive">
                <table class="table" style="font-size:0.84rem;">
                    <thead class="table-light"><tr><th>#</th><th>Product</th><th>Batch</th><th>Expiry</th><th class="text-end">Expected</th><th class="text-end">Received</th><th class="text-end">Rejected</th><th>Reason</th><th class="text-end">Temp °C</th></tr></thead>
                    <tbody>
                    <?php foreach ($lineItems as $i => $item): ?>
                    <tr class="<?= $item['quantity_rejected']>0?'table-warning':'' ?>">
                        <td><?= $i+1 ?></td>
                        <td><?php if ($item['product_id']): ?><a href="<?= \App\Core\Url::base() ?>/product/<?= $item['product_id'] ?>"><?= e($item['product_name']) ?></a><?php else: ?><?= e($item['product_name']) ?><?php endif; ?></td>
                        <td><?= e($item['batch_number']??'—') ?></td>
                        <td style="font-size:0.78rem;"><?= ukDateDV($item['expiry_date']) ?></td>
                        <td class="text-end"><?= number_format((float)$item['quantity_expected'],2) ?></td>
                        <td class="text-end text-success fw-semibold"><?= number_format((float)$item['quantity_received'],2) ?></td>
                        <td class="text-end <?= $item['quantity_rejected']>0?'text-danger fw-semibold':'' ?>"><?= number_format((float)$item['quantity_rejected'],2) ?></td>
                        <td style="font-size:0.78rem;"><?= e($item['rejection_reason']??'—') ?></td>
                        <td class="text-end"><?= $item['temperature_on_arrival']!==null?number_format((float)$item['temperature_on_arrival'],1).'°C':'—' ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header"><span><i class="bi bi-info-circle me-2"></i>Delivery Summary</span></div>
            <div class="card-body" style="font-size:0.86rem;">
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Reference:</span><strong><?= e($del['delivery_reference']) ?></strong></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Line Items:</span><strong><?= count($lineItems) ?></strong></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Total Received:</span><strong class="text-success"><?= number_format(array_sum(array_column($lineItems,'quantity_received')),2) ?></strong></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Total Rejected:</span><strong class="<?= array_sum(array_column($lineItems,'quantity_rejected'))>0?'text-danger':'' ?>"><?= number_format(array_sum(array_column($lineItems,'quantity_rejected')),2) ?></strong></div>
                <hr>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Created:</span><span><?= ukDateDV($del['created_at']) ?></span></div>
            </div>
        </div>
        <?php if ($canAdvance && !empty($nextStatuses)): ?>
        <div class="form-card mb-3">
            <div class="section-heading">Advance status</div>
            <p class="small text-muted mb-2">Forward path pending→in_transit→arrived→checked→accepted|rejected|partial. Accept/partial syncs linked PO. Void uses SoftLifecycle.</p>
            <?php foreach ($nextStatuses as $to): ?>
              <form method="POST" class="mb-2">
                <?php csrfField(); ?>
                <input type="hidden" name="advance_status" value="<?= e($to) ?>">
                <button class="btn btn-sm <?= in_array($to,['rejected'],true) ? 'btn-outline-danger' : (in_array($to,['accepted'],true) ? 'btn-success' : 'btn-outline-primary') ?> w-100">→ <?= e(Delivery::STATUSES[$to] ?? $to) ?></button>
              </form>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php if (hasAccess('deliveries','delete') && ($del['status'] ?? '') !== 'void'): ?>
        <div class="form-card">
            <div class="section-heading">Void</div>
            <form method="POST" onsubmit="var r=prompt('Void this delivery?\nMandatory reason:'); if(!r||!r.trim()){alert('Reason required');return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;">
                <?php csrfField(); ?>
                <input type="hidden" name="void_id" value="<?= (int)$id ?>">
                <input type="hidden" name="void_reason" value="">
                <button type="submit" class="btn btn-sm btn-outline-danger w-100">Void delivery</button>
            </form>
        </div>
        <?php endif; ?>
    </div>
</div>
