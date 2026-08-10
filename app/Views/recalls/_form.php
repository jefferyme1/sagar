<?php
use App\Models\Recall;
$classOptions = Recall::CLASSES;
$allowedStatuses = $allowedStatuses ?? null;
$statusOptions = $allowedStatuses
    ? array_intersect_key(Recall::STATUSES, array_flip($allowedStatuses))
    : array_diff_key(Recall::STATUSES, ['void' => true]);
function ukDateRecForm(?string $d): string { return (!$d || $d==='0000-00-00') ? '' : htmlspecialchars(substr($d,0,10)); }
?>
<?php if (!empty($errors['db'])): ?><div class="alert alert-danger"><?= e($errors['db']) ?></div><?php endif; ?>
<?php if (!empty($finderRun)): ?><div class="alert alert-info py-2" style="font-size:0.86rem;"><i class="bi bi-link-45deg me-2"></i>Linked from finder run <strong><?= e($finderRun['run_number']) ?></strong>. Customer contacts will seed from the same dispatch set used in the finder.</div><?php endif; ?>
<?php if (!empty($openForBatch) && ($d['recall_class'] ?? '') !== 'mock'): ?><div class="alert alert-danger py-2" style="font-size:0.86rem;"><i class="bi bi-exclamation-octagon me-2"></i>Batch already has recall <a href="<?= \App\Core\Url::base() ?>/recall/<?= (int)$openForBatch['id'] ?>"><?= e($openForBatch['recall_number']) ?></a> (<?= e($openForBatch['status']) ?>). Create is blocked unless class is Mock, or void the existing case first.</div><?php endif; ?>
<input type="hidden" name="finder_run_id" value="<?= (int)($d['finder_run_id'] ?? 0) ?>">
<div class="alert alert-warning py-2" style="font-size:0.86rem;"><i class="bi bi-exclamation-triangle me-2"></i>Creating a recall marks the selected Batch/Stock record as <strong>Recalled</strong> and auto-populates customer contact lines from Dispatch history.</div>
<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label">Product filter</label>
        <?php
        $lookupName = 'product_id';
        $lookupType = 'product';
        $lookupValue = !empty($d['product_id']) ? (string)$d['product_id'] : '';
        $lookupLabel = $productLabel ?? '';
        if ($lookupLabel === '' && !empty($d['product_id'])) {
            foreach (($products ?? []) as $p) {
                if ((int)$p['id'] === (int)$d['product_id']) {
                    $lookupLabel = $p['name'] . (!empty($p['sku']) ? ' [' . $p['sku'] . ']' : '');
                    break;
                }
            }
        }
        $lookupRequired = false;
        $lookupPlaceholder = 'Start typing product name or SKU…';
        $lookupValueMode = 'id';
        $lookupFilterSelector = '';
        $lookupErrors = $errors['product_id'] ?? '';
        require __DIR__ . '/../partials/lookup_picker.php';
        ?>
        <div class="form-text">Optional filter. The selected batch controls the product stored on the recall.</div>
    </div>
    <div class="col-md-5">
        <label class="form-label">Batch <span class="text-danger">*</span></label>
        <?php
        $lookupName = 'batch_id';
        $lookupType = 'batch';
        $lookupValue = !empty($d['batch_id']) ? (string)$d['batch_id'] : '';
        $lookupLabel = $batchLabel ?? '';
        if ($lookupLabel === '' && !empty($d['batch_id'])) {
            foreach (($batches ?? []) as $b) {
                if ((int)$b['id'] === (int)$d['batch_id']) {
                    $lookupLabel = ($b['batch_number'] ?? '') . (!empty($b['product_name']) ? ' — ' . $b['product_name'] : '');
                    break;
                }
            }
        }
        $lookupRequired = true;
        $lookupPlaceholder = 'Start typing batch number…';
        $lookupValueMode = 'id';
        $lookupFilterSelector = 'input[name="product_id"]';
        $lookupErrors = $errors['batch_id'] ?? '';
        require __DIR__ . '/../partials/lookup_picker.php';
        ?>
    </div>
    <div class="col-md-3">
        <label class="form-label">Recall Reference</label>
        <input type="text" name="recall_reference" class="form-control" value="<?= e($d['recall_reference'] ?? '') ?>" placeholder="MHRA / supplier ref">
    </div>
    <div class="col-md-3">
        <label class="form-label">Recall Class *</label>
        <select name="recall_class" class="form-select <?= isset($errors['recall_class'])?'is-invalid':'' ?>" required>
            <?php foreach($classOptions as $key=>$label): ?><option value="<?= e($key) ?>" <?= ($d['recall_class']??'')===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select>
        <?php if(isset($errors['recall_class'])): ?><div class="invalid-feedback"><?= e($errors['recall_class']) ?></div><?php endif; ?>
    </div>
    <div class="col-md-3">
        <label class="form-label">Date Received *</label>
        <input type="date" name="date_received" class="form-control <?= isset($errors['date_received'])?'is-invalid':'' ?>" value="<?= ukDateRecForm($d['date_received'] ?? date('Y-m-d')) ?>" required>
        <?php if(isset($errors['date_received'])): ?><div class="invalid-feedback"><?= e($errors['date_received']) ?></div><?php endif; ?>
    </div>
    <div class="col-md-3">
        <label class="form-label">Status *</label>
        <select name="status" class="form-select <?= isset($errors['status'])?'is-invalid':'' ?>" required>
            <?php foreach($statusOptions as $key=>$label): ?><option value="<?= e($key) ?>" <?= ($d['status']??'')===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select>
        <?php if(isset($errors['status'])): ?><div class="invalid-feedback"><?= e($errors['status']) ?></div><?php endif; ?>
        <?php if (!empty($allowedStatuses)): ?><div class="form-text">One step only. Prefer <strong>Advance status</strong> on the view to close (e-sign).</div><?php endif; ?>
    </div>
    <div class="col-md-3">
        <label class="form-label">Assigned To</label>
        <select name="assigned_to" class="form-select"><option value="">— unassigned —</option><?php foreach($users as $u): ?><option value="<?= (int)$u['id'] ?>" <?= (int)($d['assigned_to']??0)===(int)$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select>
    </div>
    <div class="col-md-3">
        <label class="form-label">Site</label>
        <select name="site_id" class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>">
            <option value="">— Unassigned —</option>
            <?php foreach(($sites??[]) as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)($d['site_id']??0)===(int)$s['id']?'selected':'' ?>><?= e($s['site_name']) ?></option><?php endforeach; ?>
        </select>
        <?php if(isset($errors['site_id'])): ?><div class="invalid-feedback"><?= e($errors['site_id']) ?></div><?php endif; ?>
    </div>
    <div class="col-md-6">
        <label class="form-label">Source of Recall / Reason *</label>
        <textarea name="source_of_recall" rows="3" class="form-control <?= isset($errors['source_of_recall'])?'is-invalid':'' ?>" required><?= e($d['source_of_recall'] ?? '') ?></textarea>
        <?php if(isset($errors['source_of_recall'])): ?><div class="invalid-feedback"><?= e($errors['source_of_recall']) ?></div><?php endif; ?>
    </div>
    <div class="col-md-3">
        <label class="form-label">Linked CAPA</label>
        <select name="capa_id" class="form-select"><option value="">— none —</option><?php foreach($capas as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)($d['capa_id']??0)===(int)$c['id']?'selected':'' ?>><?= e($c['capa_number'].' — '.$c['title']) ?></option><?php endforeach; ?></select>
    </div>
    <div class="col-md-3">
        <label class="form-label">Returned Qty</label>
        <input type="number" step="0.01" min="0" name="returned_quantity" class="form-control" value="<?= e($d['returned_quantity'] ?? '0') ?>">
    </div>
    <?php if (!empty($d['id'])): ?>
    <div class="col-md-3">
        <label class="form-label">Qty In Stock</label>
        <input type="number" step="0.01" min="0" name="quantity_in_stock" class="form-control" value="<?= e($d['quantity_in_stock'] ?? '0') ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label">Qty Purchased</label>
        <input type="number" step="0.01" min="0" name="quantity_purchased" class="form-control" value="<?= e($d['quantity_purchased'] ?? '0') ?>">
    </div>
    <?php endif; ?>
    <div class="col-md-3">
        <label class="form-label">Remaining Qty</label>
        <input type="number" step="0.01" min="0" name="remaining_quantity" class="form-control" value="<?= e($d['remaining_quantity'] ?? '') ?>" placeholder="auto from contacts">
    </div>
    <div class="col-12">
        <label class="form-label">Final Closure</label>
        <textarea name="final_closure" rows="4" class="form-control <?= isset($errors['final_closure'])?'is-invalid':'' ?>" placeholder="Required when status is Closed."><?= e($d['final_closure'] ?? '') ?></textarea>
        <?php if(isset($errors['final_closure'])): ?><div class="invalid-feedback"><?= e($errors['final_closure']) ?></div><?php endif; ?>
    </div>
</div>
<?php if (!empty($trace)): ?>
<hr><div class="section-heading">Selected Batch Trace Preview</div>
<div class="row g-2" style="font-size:0.86rem;"><div class="col-md-3"><strong>Product</strong><div class="text-muted"><?= e($trace['product_name'] ?? '') ?></div></div><div class="col-md-2"><strong>Batch</strong><div class="text-muted"><?= e($trace['batch_number'] ?? '') ?></div></div><div class="col-md-2"><strong>Qty Received</strong><div class="text-muted"><?= number_format((float)($trace['quantity_received'] ?? 0),2) ?></div></div><div class="col-md-2"><strong>Qty Available</strong><div class="fw-bold"><?= number_format((float)($trace['quantity_available'] ?? 0),2) ?></div></div><div class="col-md-3"><strong>Supplier</strong><div class="text-muted"><?= e($trace['supplier_name'] ?? '—') ?></div></div></div>
<?php endif; ?>
