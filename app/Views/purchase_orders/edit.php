<?php flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-pencil me-2"></i>Edit <?= e($po['po_number']) ?></h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/purchase-order">Purchase Orders</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/purchase-order/<?= $id ?>"><?= e($po['po_number']) ?></a></li>
        <li class="breadcrumb-item active">Edit</li>
    </ol></nav></div>
    <a href="<?= \App\Core\Url::base() ?>/purchase-order/<?= $id ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>
<?php if (!empty($errors['db'])): ?><div class="alert alert-danger"><?= e($errors['db']) ?></div><?php endif; ?>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Please correct the errors below.</div><?php endif; ?>

<form method="POST" action="<?= \App\Core\Url::base() ?>/purchase-order/<?= $id ?>/edit" id="poForm" novalidate>
<?php csrfField(); ?>
<div class="form-card mb-3">
    <div class="section-heading">Purchase Order Details</div>
    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label">Supplier <span class="text-danger">*</span></label>
            <?php
              $lookupName='supplier_id'; $lookupType='supplier';
              $lookupValue=(string)(int)($d['supplier_id']??0) ?: '';
              $lookupLabel=lookupLabelFromList($suppliers??[], $d['supplier_id']??0, 'company_name');
              $lookupRequired=true; $lookupPlaceholder='Type to search supplier…';
              $lookupErrors=$errors['supplier_id']??''; $lookupValueMode='id'; $lookupFilterSelector=''; $lookupExtraClass='';
              require __DIR__.'/../partials/lookup_picker.php';
            ?>
        </div>
        <div class="col-md-2"><label class="form-label">PO Date <span class="text-danger">*</span></label><input type="date" class="form-control" name="po_date" value="<?= e($d['po_date']) ?>"></div>
        <div class="col-md-2"><label class="form-label">Expected Delivery</label><input type="date" class="form-control" name="expected_delivery_date" value="<?= e($d['expected_delivery_date']??'') ?>"></div>
        <div class="col-md-2"><label class="form-label">Actual Delivery</label><input type="date" class="form-control" name="actual_delivery_date" value="<?= e($d['actual_delivery_date']??'') ?>"></div>
        <div class="col-md-2"><label class="form-label">Status</label>
            <select class="form-select" name="status">
                <?php foreach (['draft','submitted','acknowledged','partially_received','received','cancelled'] as $st): ?><option value="<?= $st ?>" <?= $d['status']===$st?'selected':'' ?>><?= ucwords(str_replace('_',' ',$st)) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3"><label class="form-label">Ordered By</label><select class="form-select" name="ordered_by"><option value="">—</option><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= $d['ordered_by']==$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-3"><label class="form-label">Approved By</label><select class="form-select" name="approved_by"><option value="">—</option><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= $d['approved_by']==$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label">Approved Date</label><input type="date" class="form-control" name="approved_date" value="<?= e($d['approved_date']??'') ?>"></div>
        <div class="col-md-9"><label class="form-label">Notes</label><input type="text" class="form-control" name="notes" value="<?= e($d['notes']??'') ?>" maxlength="500"></div>
    </div>
</div>
<div class="form-card mb-3">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div class="section-heading mb-0">Line Items</div>
        <button type="button" class="btn btn-success btn-sm" id="addRowBtn"><i class="bi bi-plus-circle me-1"></i>Add Row</button>
    </div>
    <?php if (isset($errors['items'])): ?><div class="alert alert-danger py-2 mb-3"><?= e($errors['items']) ?></div><?php endif; ?>
    <div class="table-responsive">
        <table class="table" id="lineItemsTable" style="min-width:800px;">
            <thead><tr><th>Product</th><th>Description</th><th>Qty Ordered</th><th>Qty Received</th><th>Unit Price (£)</th><th>VAT</th><th>Line Total (£)</th><th></th></tr></thead>
            <tbody id="lineItemsBody">
            <?php foreach ($displayItems as $item): ?>
            <tr class="line-item-row">
                <td><select class="form-select form-select-sm product-select" name="product_id[]"><option value="">— Select —</option><?php foreach ($products as $pr): ?><option value="<?= $pr['id'] ?>" <?= ($item['product_id']??0)==$pr['id']?'selected':'' ?>><?= e($pr['name']) ?></option><?php endforeach; ?></select></td>
                <td><input type="text" class="form-control form-control-sm" name="product_name[]" value="<?= e($item['pn']??'') ?>" required></td>
                <td><input type="number" class="form-control form-control-sm qty-input" name="quantity_ordered[]" value="<?= e($item['qty']??1) ?>" min="0.01" step="0.01"></td>
                <td><input type="number" class="form-control form-control-sm" name="quantity_received[]" value="<?= e($item['qr']??0) ?>" min="0" step="0.01"></td>
                <td><input type="number" class="form-control form-control-sm price-input" name="unit_price[]" value="<?= e($item['up']??0) ?>" min="0" step="0.01"></td>
                <td><select class="form-select form-select-sm vat-input" name="vat_rate[]"><option value="0" <?= (float)($item['vr']??20)==0?'selected':'' ?>>0%</option><option value="5" <?= (float)($item['vr']??20)==5?'selected':'' ?>>5%</option><option value="20" <?= (float)($item['vr']??20)==20?'selected':'' ?>>20%</option></select></td>
                <td><input type="number" class="form-control form-control-sm line-total" name="line_total_display[]" value="<?= e(number_format((float)($item['lt']??0),2,'.','')) ?>" readonly style="background:#f8fafc;"></td>
                <td><button type="button" class="btn btn-sm btn-outline-danger remove-row-btn"><i class="bi bi-trash"></i></button></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr><td colspan="6" class="text-end fw-semibold">Subtotal:</td><td><input type="text" class="form-control form-control-sm" id="subtotalDisplay" readonly style="background:#f8fafc;font-weight:600;"></td><td></td></tr>
                <tr><td colspan="6" class="text-end fw-semibold">VAT Total:</td><td><input type="text" class="form-control form-control-sm" id="vatTotalDisplay" readonly style="background:#f8fafc;font-weight:600;"></td><td></td></tr>
                <tr><td colspan="6" class="text-end fw-bold" style="font-size:1rem;color:#1a3c5e;">Grand Total (£):</td><td><input type="text" class="form-control form-control-sm" id="grandTotalDisplay" readonly style="background:#f0f4f8;font-weight:700;font-size:1rem;color:#1a3c5e;border-color:#1a3c5e;"></td><td></td></tr>
            </tfoot>
        </table>
    </div>
</div>
<div class="d-flex justify-content-end gap-2">
    <a href="<?= \App\Core\Url::base() ?>/purchase-order/<?= $id ?>" class="btn btn-outline-secondary">Cancel</a>
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Save Changes</button>
</div>
</form>
<script>
(function(){
    var tbody=document.getElementById('lineItemsBody');
    function rowHTML(){return '<tr class="line-item-row"><td><select class="form-select form-select-sm product-select" name="product_id[]"><option value="">— Select —</option></select></td><td><input type="text" class="form-control form-control-sm" name="product_name[]" required></td><td><input type="number" class="form-control form-control-sm qty-input" name="quantity_ordered[]" value="1" min="0.01" step="0.01"></td><td><input type="number" class="form-control form-control-sm" name="quantity_received[]" value="0" min="0" step="0.01"></td><td><input type="number" class="form-control form-control-sm price-input" name="unit_price[]" value="0.00" min="0" step="0.01"></td><td><select class="form-select form-select-sm vat-input" name="vat_rate[]"><option value="0">0%</option><option value="5">5%</option><option value="20" selected>20%</option></select></td><td><input type="number" class="form-control form-control-sm line-total" name="line_total_display[]" value="0.00" readonly style="background:#f8fafc;"></td><td><button type="button" class="btn btn-sm btn-outline-danger remove-row-btn"><i class="bi bi-trash"></i></button></td></tr>';}
    document.getElementById('addRowBtn').addEventListener('click',function(){tbody.insertAdjacentHTML('beforeend',rowHTML());bindRow(tbody.lastElementChild);recalcAll();});
    function calcRow(r){var q=parseFloat(r.querySelector('.qty-input').value)||0,p=parseFloat(r.querySelector('.price-input').value)||0;r.querySelector('.line-total').value=(Math.round(q*p*100)/100).toFixed(2);}
    function recalcAll(){var rows=tbody.querySelectorAll('.line-item-row'),s=0,v=0;rows.forEach(function(r){calcRow(r);var lt=parseFloat(r.querySelector('.line-total').value)||0,vr=parseFloat(r.querySelector('.vat-input').value)||0;s+=lt;v+=Math.round(lt*(vr/100)*100)/100;});var g=Math.round((s+v)*100)/100;document.getElementById('subtotalDisplay').value=s.toFixed(2);document.getElementById('vatTotalDisplay').value=v.toFixed(2);document.getElementById('grandTotalDisplay').value=g.toFixed(2);}
    function bindRow(r){r.querySelector('.qty-input').addEventListener('input',recalcAll);r.querySelector('.price-input').addEventListener('input',recalcAll);r.querySelector('.vat-input').addEventListener('change',recalcAll);r.querySelector('.remove-row-btn').addEventListener('click',function(){if(tbody.querySelectorAll('.line-item-row').length<=1){alert('At least one item required.');return;}r.remove();recalcAll();});}
    tbody.querySelectorAll('.line-item-row').forEach(bindRow);recalcAll();
})();
</script>
