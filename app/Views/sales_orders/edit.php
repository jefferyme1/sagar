<?php flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-pencil me-2"></i>Edit <?= e($so['order_number']) ?></h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/sales-order">Sales Orders</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/sales-order/<?= $id ?>"><?= e($so['order_number']) ?></a></li>
        <li class="breadcrumb-item active">Edit</li>
    </ol></nav>
    </div>
    <a href="<?= \App\Core\Url::base() ?>/sales-order/<?= $id ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back to View</a>
</div>

<?php if (!empty($errors['db'])): ?><div class="alert alert-danger"><?= e($errors['db']) ?></div><?php endif; ?>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Please correct the errors below.</div><?php endif; ?>

<form method="POST" action="<?= \App\Core\Url::base() ?>/sales-order/<?= $id ?>/edit" id="soForm" enctype="multipart/form-data" novalidate>
<?php csrfField(); ?>

<div class="form-card mb-3">
    <div class="section-heading">Customer & Order Details — <?= e($so['order_number']) ?></div>
    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label">Customer <span class="text-danger">*</span></label>
            <?php
              $lookupName='customer_id'; $lookupType='customer'; $lookupId='customerSelect';
              $lookupValue=(string)(int)($d['customer_id']??0) ?: '';
              $lookupLabel=lookupLabelFromList($customers??[], $d['customer_id']??0, 'customer_name');
              $lookupRequired=true; $lookupPlaceholder='Type to search customer…';
              $lookupErrors=$errors['customer_id']??''; $lookupValueMode='id'; $lookupFilterSelector=''; $lookupExtraClass='';
              require __DIR__.'/../partials/lookup_picker.php';
            ?>
        </div>
        <div class="col-md-3">
            <label class="form-label">Site <span class="text-danger">*</span></label>
            <select class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>" name="site_id" required>
                <option value="">— Select site —</option>
                <?php foreach (($sites ?? []) as $st): ?>
                <option value="<?= (int)$st['id'] ?>" <?= (int)($d['site_id'] ?? 0)===(int)$st['id']?'selected':'' ?>><?= e($st['site_name']) ?><?= !empty($st['site_code']) ? ' ('.e($st['site_code']).')' : '' ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['site_id'])): ?><div class="invalid-feedback"><?= e($errors['site_id']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-2">
            <label class="form-label">Order Date <span class="text-danger">*</span></label>
            <input type="date" class="form-control" name="order_date" value="<?= e($d['order_date']) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">Required Delivery</label>
            <input type="date" class="form-control" name="required_delivery_date" value="<?= e($d['required_delivery_date']) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">Status</label>
            <select class="form-select" name="status">
                <?php foreach (($allowedStatuses ?? ['draft']) as $st): ?>
                <option value="<?= e($st) ?>" <?= ($d['status']??'')===$st?'selected':'' ?>><?= e(\App\Models\SalesOrder::STATUSES[$st] ?? ucwords(str_replace('_',' ',$st))) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Payment Status</label>
            <select class="form-select" name="payment_status">
                <?php foreach (['pending','part_paid','paid','overdue'] as $ps): ?>
                <option value="<?= $ps ?>" <?= $d['payment_status']===$ps?'selected':'' ?>><?= ucwords(str_replace('_',' ',$ps)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2"><label class="form-label">Payment Terms</label><select class="form-select payment-terms-select" name="payment_terms_code"><?php foreach(\App\Helpers\PaymentTermHelper::OPTIONS as $code=>$term): ?><option value="<?= e($code) ?>" data-days="<?= (int)$term['days'] ?>" <?= ($d['payment_terms_code']??'upfront')===$code?'selected':'' ?>><?= e($term['label']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label">Payment Due</label><input type="date" class="form-control" name="payment_due_date" value="<?= e($d['payment_due_date']??'') ?>"></div>
    </div>
    <div class="row g-3 mt-2">
        <div class="col-md-3">
            <label class="form-label">Customer PO Number</label>
            <input type="text" class="form-control" name="customer_po_number" value="<?= e($d['customer_po_number']) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">Customer PO Date</label>
            <input type="date" class="form-control" name="customer_po_date" value="<?= e($d['customer_po_date']) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label">Customer PO File</label>
            <?php if (!empty($so['customer_po_file'])): ?>
            <div class="mb-1"><a href="<?= \App\Core\Url::base() ?>/<?= e($so['customer_po_file']) ?>" target="_blank" class="text-decoration-none"><i class="bi bi-paperclip me-1"></i>Current file — View</a></div>
            <?php endif; ?>
            <?php
              $saName = 'customer_po_file';
              $saId = 'so_edit_customer_po_file';
              $saAccept = '.pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx';
              $saRequired = false;
              $saAriaLabel = 'Customer purchase order file';
              require __DIR__ . '/../partials/smart_attachment.php';
            ?>
            <div class="form-text" style="font-size:0.70rem;">Leave empty to keep existing file</div>
        </div>
        <div class="col-md-2">
            <label class="form-label">Proforma Invoice #</label>
            <input type="text" class="form-control" name="proforma_invoice_number" value="<?= e($d['proforma_invoice_number']) ?>">
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" role="switch" id="stockReservedCheck" name="stock_reserved" value="1" <?= !empty($d['stock_reserved'])?'checked':'' ?>>
                <label class="form-check-label fw-semibold" for="stockReservedCheck">Stock Reserved</label>
            </div>
        </div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="section-heading">Transport & Collection</div>
    <div class="row g-3">
        <div class="col-md-3"><label class="form-label">Transport Company</label><input type="text" class="form-control" name="transport_company" value="<?= e($d['transport_company']) ?>"></div>
        <div class="col-md-2"><label class="form-label">Collection Ref</label><input type="text" class="form-control" name="collection_reference" value="<?= e($d['collection_reference']) ?>"></div>
        <div class="col-md-3"><label class="form-label">Driver / Collection Person</label><input type="text" class="form-control" name="driver_name" value="<?= e($d['driver_name']) ?>"></div>
        <div class="col-md-2"><label class="form-label">Collection Date/Time</label><input type="datetime-local" class="form-control" name="collection_date" value="<?= e($d['collection_date'] ? date('Y-m-d\TH:i', strtotime($d['collection_date'])) : '') ?>"></div>
        <div class="col-md-2"><label class="form-label">Notes</label><input type="text" class="form-control" name="notes" value="<?= e($d['notes']) ?>"></div>
    </div>
</div>

<?php include __DIR__ . '/../partials/sales_order_lines.php'; ?>
<?php if (false): // Legacy dropdown line editor retained temporarily for rollback. ?>
<div class="form-card mb-3">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div class="section-heading mb-0">Order Lines</div>
        <button type="button" class="btn btn-success btn-sm" id="addRowBtn"><i class="bi bi-plus-circle me-1"></i>Add Row</button>
    </div>
    <?php if (isset($errors['items'])): ?><div class="alert alert-danger py-2 mb-3"><?= e($errors['items']) ?></div><?php endif; ?>
    <div class="table-responsive">
        <table class="table" id="lineItemsTable" style="min-width:1200px;">
            <thead><tr>
                <th style="width:20%;">Product</th>
                <th style="width:12%;">Batch</th>
                <th style="width:14%;">Description</th>
                <th style="width:7%;">Qty Req</th>
                <th style="width:7%;">Qty Res</th>
                <th style="width:7%;">Qty Disp</th>
                <th style="width:8%;">Unit £</th>
                <th style="width:5%;">VAT</th>
                <th style="width:9%;">Line Total</th>
                <th style="width:8%;">Notes</th>
                <th style="width:3%;"></th>
            </tr></thead>
            <tbody id="lineItemsBody">
            <?php foreach ($displayItems as $idx => $item): ?>
            <tr class="line-item-row">
                <td><select class="form-select form-select-sm product-select" name="product_id[]"><option value="">— Select —</option><?php foreach ($products as $pr): ?><option value="<?= $pr['id'] ?>" data-price="<?= $pr['selling_price'] ?>" data-vat="<?= $pr['vat_rate'] ?>" <?= ($item['product_id']??0)==$pr['id']?'selected':'' ?>><?= e($pr['name']) ?> [<?= e($pr['sku']) ?>]</option><?php endforeach; ?></select></td>
                <td><select class="form-select form-select-sm batch-select" name="batch_id[]"><option value="">— No batch —</option></select><div class="form-text batch-info" style="font-size:0.68rem;"></div></td>
                <td><input type="text" class="form-control form-control-sm" name="product_name[]" value="<?= e($item['pn']??'') ?>" required></td>
                <td><input type="number" class="form-control form-control-sm qty-input" name="quantity_requested[]" value="<?= e($item['qty']??1) ?>" min="0.01" step="0.01"></td>
                <td><input type="number" class="form-control form-control-sm" name="quantity_reserved[]" value="<?= e($item['qty_reserved']??0) ?>" min="0" step="0.01" style="background:#f0fff4;"></td>
                <td><input type="number" class="form-control form-control-sm" name="quantity_dispatched[]" value="<?= e($item['qty_dispatched']??0) ?>" min="0" step="0.01" style="background:#f8fafc;"></td>
                <td><input type="number" class="form-control form-control-sm price-input" name="unit_price[]" value="<?= e($item['up']??0) ?>" min="0" step="0.01"></td>
                <td><select class="form-select form-select-sm vat-input" name="vat_rate[]"><option value="0" <?= (float)($item['vr']??20)==0?'selected':'' ?>>0%</option><option value="5" <?= (float)($item['vr']??20)==5?'selected':'' ?>>5%</option><option value="20" <?= (float)($item['vr']??20)==20?'selected':'' ?>>20%</option></select></td>
                <td><input type="number" class="form-control form-control-sm line-total" value="<?= e(number_format((float)($item['lt']??0),2,'.','')) ?>" readonly style="background:#f8fafc;"></td>
                <td><input type="text" class="form-control form-control-sm" name="item_notes[]" value="<?= e($item['notes']??'') ?>"></td>
                <td><button type="button" class="btn btn-sm btn-outline-danger remove-row-btn"><i class="bi bi-trash"></i></button></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr><td colspan="8" class="text-end fw-semibold">Subtotal:</td><td><input type="text" class="form-control form-control-sm" id="subtotalDisplay" readonly style="background:#f8fafc;font-weight:600;"></td><td colspan="2"></td></tr>
                <tr><td colspan="8" class="text-end fw-semibold">VAT Total:</td><td><input type="text" class="form-control form-control-sm" id="vatTotalDisplay" readonly style="background:#f8fafc;font-weight:600;"></td><td colspan="2"></td></tr>
                <tr><td colspan="8" class="text-end fw-bold" style="color:#1a3c5e;">Grand Total:</td><td><input type="text" class="form-control form-control-sm" id="grandTotalDisplay" readonly style="background:#f0f4f8;font-weight:700;color:#1a3c5e;"></td><td colspan="2"></td></tr>
            </tfoot>
        </table>
    </div>
</div>
<?php endif; ?>

<div class="d-flex justify-content-end gap-2 flex-wrap">
    <div class="me-auto" style="min-width:280px;flex:1">
      <?php $partyLabel = 'customer'; $reasonValue = ($_POST['trade_override_reason'] ?? ''); require __DIR__ . '/../partials/trade_override_fields.php'; ?>
    </div>
    <a href="<?= \App\Core\Url::base() ?>/sales-order/<?= $id ?>" class="btn btn-outline-secondary align-self-end">Cancel</a>
    <button type="submit" class="btn btn-primary align-self-end"><i class="bi bi-check-circle me-1"></i>Update Sales Order</button>
</div>
</form>

<?php if (false): ?>
<script>
(function(){
    var tbody=document.getElementById('lineItemsBody');
    var allBatchesByProduct={};
    <?php
        try {
            $db = \App\Core\Database::connection();
            $batches = $db->query("SELECT id, product_id, batch_number, expiry_date, quantity_available, site FROM stock_batches WHERE status='available' AND quantity_available>0 ORDER BY expiry_date ASC LIMIT 200")->fetchAll();
            foreach ($batches as $b) {
                $pid = (int)$b['product_id'];
                echo "if(!allBatchesByProduct[{$pid}]) allBatchesByProduct[{$pid}] = [];\n";
                echo "allBatchesByProduct[{$pid}].push({id:{$b['id']}, batch_number:'".addslashes($b['batch_number'])."', expiry:'".addslashes($b['expiry_date'])."', qty:".(float)$b['quantity_available'].", site:'".addslashes($b['site']??'')."'});\n";
            }
        } catch(Exception $e) {}
    ?>
    function populateBatchSelect(batchSelect, productId, selectedBatchId){
        batchSelect.innerHTML='<option value="">— No batch —</option>';
        var batches=allBatchesByProduct[productId]||[];
        batches.forEach(function(b){
            var opt=document.createElement('option');
            opt.value=b.id;
            opt.textContent=b.batch_number+' | Exp:'+b.expiry+' | Avail:'+b.qty+(b.site?' | '+b.site:'');
            if(selectedBatchId && parseInt(selectedBatchId)===b.id) opt.selected=true;
            batchSelect.appendChild(opt);
        });
        var info=batchSelect.parentElement.querySelector('.batch-info');
        if(info) info.textContent = batches.length ? batches.length+' batch(es) FEFO' : (productId?'No batches':'');
    }
    function rowHTML(){
        var opts='<?php echo addslashes(implode('', array_map(function($pr){return '<option value=\"'.$pr['id'].'\" data-price=\"'.$pr['selling_price'].'\" data-vat=\"'.$pr['vat_rate'].'\">'.htmlspecialchars($pr['name'],ENT_QUOTES).' ['.$pr['sku'].']</option>';}, $products))) ?>';
        return '<tr class=\"line-item-row\"><td><select class=\"form-select form-select-sm product-select\" name=\"product_id[]\"><option value=\"\">— Select —</option>'+opts+'</select></td>'
            +'<td><select class=\"form-select form-select-sm batch-select\" name=\"batch_id[]\"><option value=\"\">— No batch —</option></select><div class=\"form-text batch-info\" style=\"font-size:0.68rem;\"></div></td>'
            +'<td><input type=\"text\" class=\"form-control form-control-sm\" name=\"product_name[]\" required></td>'
            +'<td><input type=\"number\" class=\"form-control form-control-sm qty-input\" name=\"quantity_requested[]\" value=\"1\" min=\"0.01\" step=\"0.01\"></td>'
            +'<td><input type=\"number\" class=\"form-control form-control-sm\" name=\"quantity_reserved[]\" value=\"0\" min=\"0\" step=\"0.01\" style=\"background:#f0fff4;\"></td>'
            +'<td><input type=\"number\" class=\"form-control form-control-sm\" name=\"quantity_dispatched[]\" value=\"0\" min=\"0\" step=\"0.01\" style=\"background:#f8fafc;\"></td>'
            +'<td><input type=\"number\" class=\"form-control form-control-sm price-input\" name=\"unit_price[]\" value=\"0.00\" min=\"0\" step=\"0.01\"></td>'
            +'<td><select class=\"form-select form-select-sm vat-input\" name=\"vat_rate[]\"><option value=\"0\">0%</option><option value=\"5\">5%</option><option value=\"20\" selected>20%</option></select></td>'
            +'<td><input type=\"number\" class=\"form-control form-control-sm line-total\" value=\"0.00\" readonly style=\"background:#f8fafc;\"></td>'
            +'<td><input type=\"text\" class=\"form-control form-control-sm\" name=\"item_notes[]\"></td>'
            +'<td><button type=\"button\" class=\"btn btn-sm btn-outline-danger remove-row-btn\"><i class=\"bi bi-trash\"></i></button></td></tr>';
    }
    document.getElementById('addRowBtn').addEventListener('click',function(){tbody.insertAdjacentHTML('beforeend',rowHTML());bindRow(tbody.lastElementChild);recalcAll();});
    function calcRow(row){var qty=parseFloat(row.querySelector('.qty-input').value)||0,price=parseFloat(row.querySelector('.price-input').value)||0;row.querySelector('.line-total').value=(Math.round(qty*price*100)/100).toFixed(2);}
    function recalcAll(){var rows=tbody.querySelectorAll('.line-item-row'),subtotal=0,vatTotal=0;rows.forEach(function(r){calcRow(r);var lt=parseFloat(r.querySelector('.line-total').value)||0,vr=parseFloat(r.querySelector('.vat-input').value)||0;subtotal+=lt;vatTotal+=Math.round(lt*(vr/100)*100)/100;});var grand=Math.round((subtotal+vatTotal)*100)/100;document.getElementById('subtotalDisplay').value=subtotal.toFixed(2);document.getElementById('vatTotalDisplay').value=vatTotal.toFixed(2);document.getElementById('grandTotalDisplay').value=grand.toFixed(2);}
    function bindRow(row){
        row.querySelector('.qty-input').addEventListener('input',recalcAll);
        row.querySelector('.price-input').addEventListener('input',recalcAll);
        row.querySelector('.vat-input').addEventListener('change',recalcAll);
        row.querySelector('.remove-row-btn').addEventListener('click',function(){if(tbody.querySelectorAll('.line-item-row').length<=1){alert('At least one line required.');return;}row.remove();recalcAll();});
        var ps=row.querySelector('.product-select');
        var bs=row.querySelector('.batch-select');
        ps.addEventListener('change',function(){
            var opt=this.options[this.selectedIndex];
            row.querySelector('[name=\"product_name[]\"]').value=opt.text.replace(/\s*\[.*$/,'').trim();
            row.querySelector('.price-input').value=opt.dataset.price||0;
            var vr=opt.dataset.vat||20; row.querySelector('.vat-input').value=vr>10?20:(vr>0?5:0);
            populateBatchSelect(bs, parseInt(this.value)||0, null);
            recalcAll();
        });
    }
    tbody.querySelectorAll('.line-item-row').forEach(function(r){
        bindRow(r);
        var ps=r.querySelector('.product-select');
        if(ps && ps.value){
            var bs=r.querySelector('.batch-select');
            // batch id from displayItems JS injected below
        }
    });
    recalcAll();
    <?php if (!empty($displayItems)): ?>
    (function(){
        var rows=tbody.querySelectorAll('.line-item-row');
        var batchIds=[<?php echo implode(',', array_map(function($it){ return (int)($it['batch_id']??0); }, $displayItems)); ?>];
        rows.forEach(function(row,i){
            var ps=row.querySelector('.product-select');
            var bs=row.querySelector('.batch-select');
            if(ps && ps.value){
                populateBatchSelect(bs, parseInt(ps.value)||0, batchIds[i]||null);
            }
        });
    })();
    <?php endif; ?>
})();
</script>
<?php endif; ?>
