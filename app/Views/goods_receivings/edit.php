<?php flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-pencil me-2"></i>Edit <?= e($gr['receiving_number']) ?></h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/goods-receiving">Goods Receiving</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/goods-receiving/<?= $id ?>"><?= e($gr['receiving_number']) ?></a></li>
        <li class="breadcrumb-item active">Edit</li>
    </ol></nav>
    </div>
    <a href="<?= \App\Core\Url::base() ?>/goods-receiving/<?= $id ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back to View</a>
</div>

<?php if (!empty($errors['db'])): ?><div class="alert alert-danger"><?= e($errors['db']) ?></div><?php endif; ?>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Please correct the errors below.</div><?php endif; ?>

<form method="POST" action="<?= \App\Core\Url::base() ?>/goods-receiving/<?= $id ?>/edit" id="grForm" novalidate>
<?php csrfField(); ?>

<div class="form-card mb-3">
    <div class="section-heading">GRN Header — <?= e($gr['receiving_number']) ?></div>
    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label">Purchase Request <span class="text-danger">*</span></label>
            <select class="form-select" name="purchase_request_id">
                <option value="">— Select PR —</option>
                <?php foreach ($eligiblePRs as $pr): ?><option value="<?= $pr['id'] ?>" <?= $d['purchase_request_id']==(int)$pr['id']?'selected':'' ?>><?= e($pr['request_number']) ?> — <?= e($pr['supplier_name'] ?? '') ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Supplier <span class="text-danger">*</span></label>
            <?php
              $lookupName='supplier_id'; $lookupType='supplier'; $lookupId='supplierSelect';
              $lookupValue=(string)(int)($d['supplier_id']??0) ?: '';
              $lookupLabel=lookupLabelFromList($suppliers??[], $d['supplier_id']??0, 'company_name');
              $lookupRequired=true; $lookupPlaceholder='Type to search supplier…';
              $lookupErrors=''; $lookupValueMode='id'; $lookupFilterSelector=''; $lookupExtraClass='';
              require __DIR__.'/../partials/lookup_picker.php';
            ?>
        </div>
        <div class="col-md-2"><label class="form-label">Received Date</label><input type="date" class="form-control" name="received_date" value="<?= e($d['received_date']) ?>"></div>
        <div class="col-md-2">
            <label class="form-label">Site <span class="text-danger">*</span></label>
            <select class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>" name="site_id" required>
                <option value="">— Select site —</option>
                <?php foreach (($sites ?? []) as $st): ?>
                <option value="<?= (int)$st['id'] ?>" <?= (int)($d['site_id'] ?? 0)===(int)$st['id']?'selected':'' ?>><?= e($st['site_name']) ?><?= !empty($st['site_code']) ? ' ('.e($st['site_code']).')' : '' ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['site_id'])): ?><div class="invalid-feedback"><?= e($errors['site_id']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-2"><label class="form-label">Received By</label><select class="form-select" name="received_by"><option value="">— Select —</option><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= $d['received_by']==$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-1">
            <label class="form-label">Status</label>
            <select class="form-select" name="status">
                <?php foreach (($allowedStatuses ?? ['draft']) as $st): ?><option value="<?= e($st) ?>" <?= ($d['status']??'')===$st?'selected':'' ?>><?= e(\App\Models\GoodsReceiving::STATUSES[$st] ?? ucwords($st)) ?></option><?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="row g-3 mt-1">
        <div class="col-md-3"><label class="form-label">Invoice Ref</label><input type="text" class="form-control" name="supplier_invoice_reference" value="<?= e($d['supplier_invoice_reference']) ?>"></div>
        <div class="col-md-3"><label class="form-label">Discrepancy Notes</label><input type="text" class="form-control" name="discrepancy_notes" value="<?= e($d['discrepancy_notes']) ?>"></div>
        <div class="col-md-6"><label class="form-label">Notes</label><input type="text" class="form-control" name="notes" value="<?= e($d['notes']) ?>"></div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div class="section-heading mb-0">Receiving Lines</div>
        <button type="button" class="btn btn-success btn-sm" id="addRowBtn"><i class="bi bi-plus-circle me-1"></i>Add product line</button>
    </div>
    <p class="line-items-hint mb-2"><i class="bi bi-keyboard me-1"></i>Type product → select → <kbd>Enter</kbd> moves through batch, expiry and quantities; Enter on Notes adds another line.</p>
    <div class="table-responsive">
        <table class="table" id="lineItemsTable" data-pharma-line-items="receiving" style="min-width:1200px;">
            <thead><tr><th>PR Item ID</th><th>Product</th><th>Batch # *</th><th>Expiry *</th><th>Qty Ord</th><th>Qty Rec *</th><th>Qty Acc</th><th>Qty Rej</th><th>Storage</th><th>Notes</th><th></th></tr></thead>
            <tbody id="lineItemsBody">
            <?php foreach ($displayItems as $item): ?>
            <tr class="line-item-row">
                <td><input type="number" class="form-control form-control-sm field-locked" name="purchase_request_item_id[]" value="<?= e($item['purchase_request_item_id']??0) ?>" readonly tabindex="-1"></td>
                <?php $useHiddenProductName = true; include __DIR__ . '/../partials/product_picker_cell.php'; ?>
                <td><input type="text" class="form-control form-control-sm" name="batch_number[]" value="<?= e($item['batch_number']??'') ?>" required data-line-focus="1"></td>
                <td><input type="date" class="form-control form-control-sm" name="expiry_date[]" value="<?= e($item['expiry_date']??'') ?>" required data-line-focus="1"></td>
                <td><input type="number" class="form-control form-control-sm field-locked" name="quantity_ordered[]" value="<?= e($item['quantity_ordered']??1) ?>" min="0" step="0.01" readonly tabindex="-1"></td>
                <td><input type="number" class="form-control form-control-sm qty-received" name="quantity_received[]" value="<?= e($item['quantity_received']??1) ?>" min="0.01" step="0.01" data-line-focus="1"></td>
                <td><input type="number" class="form-control form-control-sm qty-accepted" name="quantity_accepted[]" value="<?= e($item['quantity_accepted']??1) ?>" min="0" step="0.01" data-line-focus="1"></td>
                <td><input type="number" class="form-control form-control-sm qty-rejected" name="quantity_rejected[]" value="<?= e($item['quantity_rejected']??0) ?>" min="0" step="0.01" data-line-focus="1"><input type="text" class="form-control form-control-sm mt-1" name="rejection_reason[]" value="<?= e($item['rejection_reason']??'') ?>" placeholder="Reason" style="font-size:0.70rem;" data-line-focus="1"></td>
                <td><input type="text" class="form-control form-control-sm" name="storage_location[]" value="<?= e($item['storage_location']??'') ?>" data-line-focus="1"></td>
                <td><input type="text" class="form-control form-control-sm" name="item_notes[]" value="<?= e($item['notes']??'') ?>" data-line-focus="1"></td>
                <td><button type="button" class="btn btn-sm btn-outline-danger remove-row-btn" tabindex="-1"><i class="bi bi-trash"></i></button></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="d-flex justify-content-end gap-2 flex-wrap">
    <div class="me-auto" style="min-width:280px;flex:1">
      <?php $partyLabel = 'supplier'; $reasonValue = ($_POST['trade_override_reason'] ?? ''); require __DIR__ . '/../partials/trade_override_fields.php'; ?>
    </div>
    <a href="<?= \App\Core\Url::base() ?>/goods-receiving/<?= $id ?>" class="btn btn-outline-secondary align-self-end">Cancel</a>
    <button type="submit" class="btn btn-primary align-self-end"><i class="bi bi-check-circle me-1"></i>Update GRN</button>
</div>
</form>

<?php if (false): // Replaced by PharmaUI.lineItems. ?>
<script>
(function(){
    var tbody=document.getElementById('lineItemsBody');
    function rowHTML(){
        return '<tr class="line-item-row"><td><input type="number" class="form-control form-control-sm" name="purchase_request_item_id[]" value="0"></td>'
            +'<td><input type="hidden" name="product_id[]" value="0"><input type="text" class="form-control form-control-sm" name="product_name[]" required></td>'
            +'<td><input type="text" class="form-control form-control-sm" name="batch_number[]" required></td>'
            +'<td><input type="date" class="form-control form-control-sm" name="expiry_date[]" required></td>'
            +'<td><input type="number" class="form-control form-control-sm" name="quantity_ordered[]" value="1" min="0" step="0.01" style="background:#f8fafc;" readonly></td>'
            +'<td><input type="number" class="form-control form-control-sm" name="quantity_received[]" value="1" min="0.01" step="0.01"></td>'
            +'<td><input type="number" class="form-control form-control-sm" name="quantity_accepted[]" value="1" min="0" step="0.01" style="background:#f0fff4;"></td>'
            +'<td><input type="number" class="form-control form-control-sm" name="quantity_rejected[]" value="0" min="0" step="0.01" style="background:#fff5f5;"><input type="text" class="form-control form-control-sm mt-1" name="rejection_reason[]" placeholder="Reason" style="font-size:0.70rem;"></td>'
            +'<td><input type="text" class="form-control form-control-sm" name="storage_location[]" value="Ambient Shelf A1"></td>'
            +'<td><input type="text" class="form-control form-control-sm" name="item_notes[]"></td>'
            +'<td><button type="button" class="btn btn-sm btn-outline-danger remove-row-btn"><i class="bi bi-trash"></i></button></td></tr>';
    }
    document.getElementById('addRowBtn')?.addEventListener('click', function(){tbody.insertAdjacentHTML('beforeend', rowHTML());bindRow(tbody.lastElementChild);});
    function bindRow(row){row.querySelector('.remove-row-btn').addEventListener('click', function(){if(tbody.querySelectorAll('.line-item-row').length<=1){alert('At least one line required.');return;}row.remove();});}
    tbody.querySelectorAll('.line-item-row').forEach(bindRow);
})();
</script>
<?php endif; ?>
