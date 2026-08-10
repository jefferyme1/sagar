<?php flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-pencil me-2"></i>Edit <?= e($del['delivery_reference']) ?></h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/delivery">Deliveries</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/delivery/<?= $id ?>"><?= e($del['delivery_reference']) ?></a></li>
        <li class="breadcrumb-item active">Edit</li>
    </ol></nav></div>
    <a href="<?= \App\Core\Url::base() ?>/delivery/<?= $id ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Please correct the errors below.<?php if(isset($errors['db'])): ?> <?= e($errors['db']) ?><?php endif; ?></div><?php endif; ?>

<form method="POST" action="<?= \App\Core\Url::base() ?>/delivery/<?= $id ?>/edit" novalidate>
<?php csrfField(); ?>
<div class="form-card mb-3">
    <div class="section-heading">Delivery Details</div>
    <div class="row g-3">
        <div class="col-md-4"><label class="form-label">Supplier <span class="text-danger">*</span></label>
            <?php
              $lookupName='supplier_id'; $lookupType='supplier';
              $lookupValue=(string)(int)($d['supplier_id']??0) ?: '';
              $lookupLabel=lookupLabelFromList($suppliers??[], $d['supplier_id']??0, 'company_name');
              $lookupRequired=true; $lookupPlaceholder='Type to search supplier…';
              $lookupErrors=$errors['supplier_id']??''; $lookupValueMode='id'; $lookupFilterSelector=''; $lookupExtraClass='';
              require __DIR__.'/../partials/lookup_picker.php';
            ?>
        </div>
        <div class="col-md-3"><label class="form-label">Linked PO</label><select class="form-select" name="purchase_order_id"><option value="">— None —</option><?php foreach ($poList as $po): ?><option value="<?= $po['id'] ?>" <?= $d['purchase_order_id']==(int)$po['id']?'selected':'' ?>><?= e($po['po_number']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label">Delivery Date <span class="text-danger">*</span></label><input type="date" class="form-control" name="delivery_date" value="<?= e($d['delivery_date']) ?>"></div>
        <div class="col-md-3"><label class="form-label">Received By</label><select class="form-select" name="received_by"><option value="">—</option><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= $d['received_by']==$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-3"><label class="form-label">Carrier</label><input type="text" class="form-control" name="carrier" value="<?= e($d['carrier']??'') ?>"></div>
        <div class="col-md-2"><label class="form-label">Status</label><select class="form-select" name="status"><?php foreach (['pending','in_transit','arrived','checked','accepted','rejected','partial'] as $st): ?><option value="<?= $st ?>" <?= $d['status']===$st?'selected':'' ?>><?= ucfirst($st) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label">Cold Chain?</label><select class="form-select" name="was_cold_chain_maintained"><option value="">N/A</option><option value="1" <?= $d['was_cold_chain_maintained']==='1'||$d['was_cold_chain_maintained']===1?'selected':'' ?>>Yes</option><option value="0" <?= $d['was_cold_chain_maintained']==='0'||$d['was_cold_chain_maintained']===0?'selected':'' ?>>No</option></select></div>
        <div class="col-md-3"><label class="form-label">Cold Chain Notes</label><input type="text" class="form-control" name="cold_chain_notes" value="<?= e($d['cold_chain_notes']??'') ?>"></div>
        <div class="col-md-4"><label class="form-label">Document Reference</label><input type="text" class="form-control" name="document_reference" value="<?= e($d['document_reference']??'') ?>"></div>
        <div class="col-md-8"><label class="form-label">Notes</label><input type="text" class="form-control" name="notes" value="<?= e($d['notes']??'') ?>" maxlength="500"></div>
    </div>
</div>
<div class="form-card mb-3">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div class="section-heading mb-0">Delivery Items</div>
        <button type="button" class="btn btn-success btn-sm" id="addRowBtn"><i class="bi bi-plus-circle me-1"></i>Add Item</button>
    </div>
    <?php if (isset($errors['items'])): ?><div class="alert alert-danger py-2 mb-3"><?= e($errors['items']) ?></div><?php endif; ?>
    <div class="table-responsive">
        <table class="table" id="delItemsTable" style="min-width:1000px;">
            <thead><tr><th>Product</th><th>Description</th><th>Batch #</th><th>Expiry</th><th>Qty Exp.</th><th>Qty Rec.</th><th>Qty Rej.</th><th>Rejection Reason</th><th>Temp °C</th><th></th></tr></thead>
            <tbody id="delItemsBody">
            <?php foreach ($displayItems as $item): ?>
            <tr class="del-item-row">
                <td><select class="form-select form-select-sm product-sel" name="product_id[]"><option value="">— Select —</option><?php foreach ($products as $pr): ?><option value="<?= $pr['id'] ?>" <?= ($item['product_id']??0)==$pr['id']?'selected':'' ?>><?= e($pr['name']) ?></option><?php endforeach; ?></select></td>
                <td><input type="text" class="form-control form-control-sm" name="product_name[]" value="<?= e($item['pn']??'') ?>" required></td>
                <td><input type="text" class="form-control form-control-sm" name="batch_number[]" value="<?= e($item['batch']??'') ?>"></td>
                <td><input type="date" class="form-control form-control-sm" name="expiry_date[]" value="<?= e($item['expiry']??'') ?>"></td>
                <td><input type="number" class="form-control form-control-sm" name="quantity_expected[]" value="<?= e($item['qty_exp']??0) ?>" min="0" step="0.01"></td>
                <td><input type="number" class="form-control form-control-sm" name="quantity_received[]" value="<?= e($item['qty_rec']??0) ?>" min="0" step="0.01"></td>
                <td><input type="number" class="form-control form-control-sm" name="quantity_rejected[]" value="<?= e($item['qty_rej']??0) ?>" min="0" step="0.01"></td>
                <td><input type="text" class="form-control form-control-sm" name="rejection_reason[]" value="<?= e($item['rej_reason']??'') ?>"></td>
                <td><input type="number" class="form-control form-control-sm" name="temperature_on_arrival[]" value="<?= e($item['temp']??'') ?>" step="0.1" placeholder="°C"></td>
                <td><button type="button" class="btn btn-sm btn-outline-danger remove-row"><i class="bi bi-trash"></i></button></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="d-flex justify-content-end gap-2">
    <a href="<?= \App\Core\Url::base() ?>/delivery/<?= $id ?>" class="btn btn-outline-secondary">Cancel</a>
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Save Changes</button>
</div>
</form>
<script>
(function(){
    var tbody=document.getElementById('delItemsBody');
    document.getElementById('addRowBtn').addEventListener('click',function(){
        var tpl=tbody.querySelector('.del-item-row').cloneNode(true);
        tpl.querySelectorAll('input').forEach(function(i){i.value='';});
        tpl.querySelector('[name="quantity_expected[]"]').value='0';
        tpl.querySelector('[name="quantity_received[]"]').value='0';
        tpl.querySelector('[name="quantity_rejected[]"]').value='0';
        tpl.querySelector('select').value='';
        tbody.appendChild(tpl);
        tpl.querySelector('.remove-row').addEventListener('click',function(){if(tbody.querySelectorAll('.del-item-row').length<=1){alert('At least one item required.');return;}tpl.remove();});
    });
    tbody.querySelectorAll('.del-item-row').forEach(function(row){
        row.querySelector('.remove-row').addEventListener('click',function(){if(tbody.querySelectorAll('.del-item-row').length<=1){alert('At least one item required.');return;}row.remove();});
    });
})();
</script>
