<?php
$statusBadge = ['available'=>'success','quarantined'=>'warning','sold'=>'secondary','transferred'=>'info','expired'=>'danger','damaged'=>'dark','dead_stock'=>'dark','recalled'=>'danger','void'=>'secondary'];
$moveBadge   = ['receipt'=>'success','sale'=>'primary','transfer'=>'info','adjustment'=>'secondary','quarantine'=>'warning','release'=>'success','write_off'=>'dark','recall'=>'danger'];
function ukDateRC(?string $d): string { if(!$d||$d==='0000-00-00') return '—'; try{return (new DateTime($d))->format('d/m/Y');}catch(Exception $e){return htmlspecialchars($d);} }
function ukDateTimeRC(?string $d): string { if(!$d) return '—'; try{return (new DateTime($d))->format('d/m/Y H:i');}catch(Exception $e){return htmlspecialchars($d);} }
$productLabel = $productLabel ?? '';
$formError = $formError ?? '';
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-arrow-counterclockwise me-2"></i>Recall Trace</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/batch">Batch / Stock</a></li>
        <li class="breadcrumb-item active">Recall Trace</li>
    </ol></nav></div>
</div>

<div class="alert alert-info py-2" style="font-size:0.85rem;"><i class="bi bi-info-circle me-2"></i>Type a <strong>product</strong> and a <strong>batch number</strong> — pick from the live suggestions as you type. Batch number is mandatory (that is how the trace is identified).</div>

<?php if ($formError !== ''): ?><div class="alert alert-danger"><?= e($formError) ?></div><?php endif; ?>

<div class="filter-bar">
    <form method="GET" action="<?= \App\Core\Url::base() ?>/batch/recall" class="row g-2 align-items-end" id="recallTraceForm">
        <div class="col-md-5">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Product <span class="text-danger">*</span></label>
            <?php
            $lookupName = 'product_id';
            $lookupType = 'product';
            $lookupValue = $productId ? (string)$productId : '';
            $lookupLabel = $productLabel;
            $lookupRequired = true;
            $lookupPlaceholder = 'Start typing product name or SKU…';
            $lookupValueMode = 'id';
            $lookupErrors = '';
            require __DIR__ . '/../partials/lookup_picker.php';
            ?>
        </div>
        <div class="col-md-4">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Batch Number <span class="text-danger">*</span></label>
            <?php
            $lookupName = 'batch_number';
            $lookupType = 'batch';
            $lookupValue = $batchNumber;
            $lookupLabel = $batchNumber;
            $lookupRequired = true;
            $lookupPlaceholder = 'Start typing batch number…';
            $lookupValueMode = 'label';
            $lookupFilterSelector = '#recallTraceForm input[name="product_id"]';
            $lookupErrors = '';
            require __DIR__ . '/../partials/lookup_picker.php';
            ?>
        </div>
        <div class="col-auto"><button type="submit" class="btn btn-danger"><i class="bi bi-search me-1"></i>Trace</button></div>
    </form>
</div>

<?php if ($productId && $batchNumber !== '' && empty($trace)): ?>
<div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-2"></i>No batches found for this product / batch number.</div>
<?php endif; ?>

<?php foreach ($trace as $batch): ?>
<div class="table-card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-box-seam me-2"></i><a href="<?= \App\Core\Url::base() ?>/batch/<?= $batch['id'] ?>"><?= e($batch['batch_number']) ?></a> — <?= e($batch['product_name']) ?></span>
        <span class="badge bg-<?= $statusBadge[$batch['status']]??'secondary' ?>"><?= e($statuses[$batch['status']] ?? ucfirst($batch['status'])) ?></span>
    </div>
    <div class="card-body" style="font-size:0.85rem;">
        <div class="row mb-3">
            <div class="col-sm-3"><strong>Supplier:</strong><div class="text-muted"><?= e($batch['supplier_name'] ?? '—') ?></div></div>
            <div class="col-sm-3"><strong>Expiry Date:</strong><div class="text-muted"><?= ukDateRC($batch['expiry_date']) ?></div></div>
            <div class="col-sm-3"><strong>Qty Received:</strong><div class="text-muted"><?= number_format((float)$batch['quantity_received'],2) ?></div></div>
            <div class="col-sm-3"><strong>Qty Available:</strong><div class="fw-bold"><?= number_format((float)$batch['quantity_available'],2) ?></div></div>
        </div>
        <table class="table table-sm" style="font-size:0.8rem;">
            <thead><tr><th>Date/Time</th><th>Type</th><th>Qty</th><th>Reference</th><th>Notes</th></tr></thead>
            <tbody>
            <?php if (empty($batch['movements'])): ?>
            <tr><td colspan="5" class="text-center text-muted py-2">No movements.</td></tr>
            <?php else: foreach ($batch['movements'] as $m): ?>
            <tr>
                <td><?= ukDateTimeRC($m['created_at']) ?></td>
                <td><span class="badge bg-<?= $moveBadge[$m['movement_type']]??'secondary' ?>"><?= ucwords(str_replace('_',' ',$m['movement_type'])) ?></span></td>
                <td class="<?= $m['quantity_change']<0?'text-danger':'text-success' ?>"><?= $m['quantity_change']>0?'+':'' ?><?= number_format((float)$m['quantity_change'],2) ?></td>
                <td><?= e($m['reference'] ?: '—') ?></td>
                <td><?= e($m['notes'] ?: '—') ?></td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endforeach; ?>
