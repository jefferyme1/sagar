<?php flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-plus-circle me-2"></i>New Purchase Order</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/purchase-order">Purchase Orders</a></li>
        <li class="breadcrumb-item active">New PO</li>
    </ol></nav></div>
    <a href="<?= \App\Core\Url::base() ?>/purchase-order" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<?php if (!empty($errors['db'])): ?><div class="alert alert-danger"><?= e($errors['db']) ?></div><?php endif; ?>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Please correct the errors below.</div><?php endif; ?>

<form method="POST" action="<?= \App\Core\Url::base() ?>/purchase-order/create" id="poForm" novalidate>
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
        <div class="col-md-2">
            <label class="form-label">PO Date <span class="text-danger">*</span></label>
            <input type="date" class="form-control <?= isset($errors['po_date'])?'is-invalid':'' ?>" name="po_date" value="<?= e($d['po_date']) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">Expected Delivery</label>
            <input type="date" class="form-control" name="expected_delivery_date" value="<?= e($d['expected_delivery_date']) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">Status</label>
            <select class="form-select" name="status">
                <?php foreach (['draft','submitted','acknowledged','partially_received','received','cancelled'] as $st): ?>
                <option value="<?= $st ?>" <?= $d['status']===$st?'selected':'' ?>><?= ucwords(str_replace('_',' ',$st)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Ordered By</label>
            <select class="form-select" name="ordered_by">
                <option value="">— Select User —</option>
                <?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= $d['ordered_by']==$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Approved By</label>
            <select class="form-select" name="approved_by">
                <option value="">— Select User —</option>
                <?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= $d['approved_by']==$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Approved Date</label>
            <input type="date" class="form-control" name="approved_date" value="<?= e($d['approved_date']) ?>">
        </div>
        <div class="col-md-9">
            <label class="form-label">Notes</label>
            <input type="text" class="form-control" name="notes" value="<?= e($d['notes']) ?>" placeholder="Optional notes" maxlength="500">
        </div>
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
            <thead><tr>
                <th style="width:30%;">Product</th>
                <th style="width:20%;">Description</th>
                <th style="width:10%;">Qty Ordered</th>
                <th style="width:13%;">Unit Price (£)</th>
                <th style="width:10%;">VAT</th>
                <th style="width:13%;">Line Total (£)</th>
                <th style="width:4%;"></th>
            </tr></thead>
            <tbody id="lineItemsBody">
            <?php foreach ($initItems as $item): ?>
            <tr class="line-item-row">
                <td>
                    <select class="form-select form-select-sm product-select" name="product_id[]">
                        <option value="">— Select Product —</option>
                        <?php foreach ($products as $pr): ?>
                        <option value="<?= $pr['id'] ?>" data-price="<?= $pr['cost_price'] ?>" data-vat="<?= $pr['vat_rate'] ?>" <?= ($item['product_id']??0)==$pr['id']?'selected':'' ?>><?= e($pr['name']) ?><?= $pr['sku']?' ['.e($pr['sku']).']':'' ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
                <td><input type="text" class="form-control form-control-sm" name="product_name[]" value="<?= e($item['pn']??'') ?>" placeholder="Description" required></td>
                <td><input type="number" class="form-control form-control-sm qty-input" name="quantity_ordered[]" value="<?= e($item['qty']??1) ?>" min="0.01" step="0.01"></td>
                <td><input type="number" class="form-control form-control-sm price-input" name="unit_price[]" value="<?= e($item['up']??0) ?>" min="0" step="0.01"></td>
                <td><select class="form-select form-select-sm vat-input" name="vat_rate[]">
                    <option value="0" <?= (float)($item['vr']??20)==0?'selected':'' ?>>0%</option>
                    <option value="5" <?= (float)($item['vr']??20)==5?'selected':'' ?>>5%</option>
                    <option value="20" <?= (float)($item['vr']??20)==20?'selected':'' ?>>20%</option>
                </select></td>
                <td><input type="number" class="form-control form-control-sm line-total" name="line_total_display[]" value="<?= e(number_format((float)($item['lt']??0),2,'.','')) ?>" readonly style="background:#f8fafc;"></td>
                <td><button aria-label="Remove" type="button" class="btn btn-sm btn-outline-danger remove-row-btn" title="Remove"><i class="bi bi-trash"></i></button></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr><td colspan="5" class="text-end fw-semibold" style="font-size:0.85rem;">Subtotal:</td><td><input type="text" class="form-control form-control-sm" id="subtotalDisplay" readonly style="background:#f8fafc;font-weight:600;"></td><td></td></tr>
                <tr><td colspan="5" class="text-end fw-semibold" style="font-size:0.85rem;">VAT Total:</td><td><input type="text" class="form-control form-control-sm" id="vatTotalDisplay" readonly style="background:#f8fafc;font-weight:600;"></td><td></td></tr>
                <tr><td colspan="5" class="text-end fw-bold" style="font-size:1rem;color:#1a3c5e;">Grand Total (£):</td><td><input type="text" class="form-control form-control-sm" id="grandTotalDisplay" readonly style="background:#f0f4f8;font-weight:700;font-size:1rem;color:#1a3c5e;border-color:#1a3c5e;"></td><td></td></tr>
            </tfoot>
        </table>
    </div>
</div>

<div class="d-flex justify-content-end gap-2">
    <a href="<?= \App\Core\Url::base() ?>/purchase-order" class="btn btn-outline-secondary">Cancel</a>
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Save Purchase Order</button>
</div>
</form>

<script>
(function(){
    var tbody = document.getElementById('lineItemsBody');
    function rowHTML(){
        var opts = '<?php echo addslashes(implode('', array_map(function($pr){return '<option value="'.$pr['id'].'" data-price="'.$pr['cost_price'].'" data-vat="'.$pr['vat_rate'].'">'.htmlspecialchars($pr['name'],ENT_QUOTES).($pr['sku']?' ['.$pr['sku'].']':'').'</option>';}, $products))) ?>';
        return '<tr class="line-item-row"><td><select class="form-select form-select-sm product-select" name="product_id[]"><option value="">— Select Product —</option>'+opts+'</select></td>'
            +'<td><input type="text" class="form-control form-control-sm" name="product_name[]" placeholder="Description"></td>'
            +'<td><input type="number" class="form-control form-control-sm qty-input" name="quantity_ordered[]" value="1" min="0.01" step="0.01"></td>'
            +'<td><input type="number" class="form-control form-control-sm price-input" name="unit_price[]" value="0.00" min="0" step="0.01"></td>'
            +'<td><select class="form-select form-select-sm vat-input" name="vat_rate[]"><option value="0">0%</option><option value="5">5%</option><option value="20" selected>20%</option></select></td>'
            +'<td><input type="number" class="form-control form-control-sm line-total" name="line_total_display[]" value="0.00" readonly style="background:#f8fafc;"></td>'
            +'<td><button type="button" class="btn btn-sm btn-outline-danger remove-row-btn"><i class="bi bi-trash"></i></button></td></tr>';
    }
    document.getElementById('addRowBtn').addEventListener('click',function(){tbody.insertAdjacentHTML('beforeend',rowHTML());bindRow(tbody.lastElementChild);recalcAll();});
    function calcRow(row){var qty=parseFloat(row.querySelector('.qty-input').value)||0,price=parseFloat(row.querySelector('.price-input').value)||0;row.querySelector('.line-total').value=(Math.round(qty*price*100)/100).toFixed(2);}
    function recalcAll(){var rows=tbody.querySelectorAll('.line-item-row'),subtotal=0,vatTotal=0;rows.forEach(function(row){calcRow(row);var lt=parseFloat(row.querySelector('.line-total').value)||0,vr=parseFloat(row.querySelector('.vat-input').value)||0;subtotal+=lt;vatTotal+=Math.round(lt*(vr/100)*100)/100;});var grand=Math.round((subtotal+vatTotal)*100)/100;document.getElementById('subtotalDisplay').value=subtotal.toFixed(2);document.getElementById('vatTotalDisplay').value=vatTotal.toFixed(2);document.getElementById('grandTotalDisplay').value=grand.toFixed(2);}
    function bindRow(row){
        row.querySelector('.qty-input').addEventListener('input',recalcAll);
        row.querySelector('.price-input').addEventListener('input',recalcAll);
        row.querySelector('.vat-input').addEventListener('change',recalcAll);
        row.querySelector('.remove-row-btn').addEventListener('click',function(){if(tbody.querySelectorAll('.line-item-row').length<=1){alert('At least one line item required.');return;}row.remove();recalcAll();});
        var sel=row.querySelector('.product-select');
        if(sel) sel.addEventListener('change',function(){var opt=this.options[this.selectedIndex];row.querySelector('[name="product_name[]"]').value=opt.text.replace(/\s*\[.*\]$/,'');row.querySelector('.price-input').value=opt.dataset.price||0;var vr=opt.dataset.vat||20;row.querySelector('.vat-input').value=vr>10?20:(vr>0?5:0);recalcAll();});
    }
    tbody.querySelectorAll('.line-item-row').forEach(bindRow);
    recalcAll();
})();
</script>
