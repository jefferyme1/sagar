<?php flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-plus-circle me-2"></i>New Sales Order</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/sales-order">Sales Orders</a></li>
        <li class="breadcrumb-item active">New Sales Order</li>
    </ol></nav>
    <p class="text-muted mt-2 mb-0" style="font-size:0.8rem;">Customer PO lives here. Upload the customer PO, allocate stock batches if stock is reserved, and capture transport details for GDP handover evidence.</p>
    </div>
    <a href="<?= \App\Core\Url::base() ?>/sales-order" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<?php if (!empty($errors['db'])): ?><div class="alert alert-danger"><?= e($errors['db']) ?></div><?php endif; ?>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Please correct the errors below.</div><?php endif; ?>

<form method="POST" action="<?= \App\Core\Url::base() ?>/sales-order/create" id="soForm" enctype="multipart/form-data" novalidate>
<?php csrfField(); ?>

<div class="form-card mb-3">
    <div class="section-heading">Customer & Order Details</div>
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
            <div class="form-text" style="font-size:0.72rem;">Only approved/active customers shown. Stock reservation requires approved/active.</div>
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
            <input type="date" class="form-control <?= isset($errors['order_date'])?'is-invalid':'' ?>" name="order_date" value="<?= e($d['order_date']) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">Required Delivery</label>
            <input type="date" class="form-control" name="required_delivery_date" value="<?= e($d['required_delivery_date']) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">Status</label>
            <select class="form-select" name="status">
                <?php foreach (($allowedStatuses ?? ['draft','confirmed']) as $st): ?>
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
    <div class="row g-3 mt-1">
        <div class="col-md-3">
            <label class="form-label">Customer PO Number</label>
            <input type="text" class="form-control" name="customer_po_number" value="<?= e($d['customer_po_number']) ?>" placeholder="e.g. CUST-PO-2026-001" maxlength="100">
        </div>
        <div class="col-md-2">
            <label class="form-label">Customer PO Date</label>
            <input type="date" class="form-control" name="customer_po_date" value="<?= e($d['customer_po_date']) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label">Customer PO File (Upload)</label>
            <?php
              $saName = 'customer_po_file';
              $saId = 'so_customer_po_file';
              $saAccept = '.pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx';
              $saRequired = false;
              $saInvalidClass = isset($errors['customer_po_file']) ? 'is-invalid' : '';
              $saAriaLabel = 'Customer purchase order file';
              require __DIR__ . '/../partials/smart_attachment.php';
            ?>
            <?php if (isset($errors['customer_po_file'])): ?><div class="invalid-feedback"><?= e($errors['customer_po_file']) ?></div><?php endif; ?>
            <div class="form-text" style="font-size:0.70rem;">PDF, JPG, PNG, DOC, XLS — max 10MB</div>
        </div>
        <div class="col-md-2">
            <label class="form-label">Proforma Invoice #</label>
            <input type="text" class="form-control" name="proforma_invoice_number" value="<?= e($d['proforma_invoice_number']) ?>" placeholder="Optional">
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
    <div class="section-heading">Transport & Collection (GDP Handover Evidence)</div>
    <div class="row g-3">
        <div class="col-md-3">
            <label class="form-label">Transport Company</label>
            <input type="text" class="form-control" name="transport_company" value="<?= e($d['transport_company']) ?>" placeholder="e.g. APC, Buyer own collection">
        </div>
        <div class="col-md-2">
            <label class="form-label">Collection Ref</label>
            <input type="text" class="form-control" name="collection_reference" value="<?= e($d['collection_reference']) ?>" placeholder="Consignment note">
        </div>
        <div class="col-md-3">
            <label class="form-label">Driver / Collection Person</label>
            <input type="text" class="form-control" name="driver_name" value="<?= e($d['driver_name']) ?>" placeholder="Name, evidence required for GDP">
        </div>
        <div class="col-md-2">
            <label class="form-label">Collection Date/Time</label>
            <input type="datetime-local" class="form-control" name="collection_date" value="<?= e($d['collection_date']) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">Notes</label>
            <input type="text" class="form-control" name="notes" value="<?= e($d['notes']) ?>" placeholder="Optional GDP notes">
        </div>
    </div>
    <div class="alert alert-info mt-3 mb-0" style="font-size:0.78rem;">
        <i class="bi bi-info-circle me-1"></i><strong>GDP Note:</strong> When transport is buyer-arranged, collection evidence (driver name, company, date/time, signature) is mandatory — this is a frequent MHRA audit finding area. Capture consignment note and driver details here; full signature capture will be in the Dispatch module.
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
        <table class="table" id="lineItemsTable" style="min-width:1100px;">
            <thead><tr>
                <th style="width:22%;">Product</th>
                <th style="width:12%;">Batch (if reserved)</th>
                <th style="width:14%;">Description</th>
                <th style="width:8%;">Qty Req.</th>
                <th style="width:10%;">Unit Price (£)</th>
                <th style="width:6%;">VAT</th>
                <th style="width:11%;">Line Total (£)</th>
                <th style="width:12%;">Notes</th>
                <th style="width:3%;"></th>
            </tr></thead>
            <tbody id="lineItemsBody">
            <?php foreach ($displayItems as $idx => $item): ?>
            <tr class="line-item-row">
                <td>
                    <select class="form-select form-select-sm product-select" name="product_id[]">
                        <option value="">— Select Product —</option>
                        <?php foreach ($products as $pr): ?>
                        <option value="<?= $pr['id'] ?>" data-price="<?= $pr['selling_price'] ?>" data-vat="<?= $pr['vat_rate'] ?>" <?= ($item['product_id']??0)==$pr['id']?'selected':'' ?>><?= e($pr['name']) ?><?= $pr['sku']?' ['.e($pr['sku']).']':'' ?> (Avail: <?= $pr['available_qty'] ?? $pr['current_stock'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </td>
                <td>
                    <select class="form-select form-select-sm batch-select" name="batch_id[]">
                        <option value="">— No batch / Auto —</option>
                    </select>
                    <div class="form-text batch-info" style="font-size:0.68rem;"></div>
                </td>
                <td><input type="text" class="form-control form-control-sm" name="product_name[]" value="<?= e($item['pn']??'') ?>" placeholder="Description" required></td>
                <td><input type="number" class="form-control form-control-sm qty-input" name="quantity_requested[]" value="<?= e($item['qty']??1) ?>" min="0.01" step="0.01"></td>
                <td><input type="number" class="form-control form-control-sm price-input" name="unit_price[]" value="<?= e($item['up']??0) ?>" min="0" step="0.01"></td>
                <td>
                    <select class="form-select form-select-sm vat-input" name="vat_rate[]">
                        <option value="0" <?= (float)($item['vr']??20)==0?'selected':'' ?>>0%</option>
                        <option value="5" <?= (float)($item['vr']??20)==5?'selected':'' ?>>5%</option>
                        <option value="20" <?= (float)($item['vr']??20)==20?'selected':'' ?>>20%</option>
                    </select>
                </td>
                <td><input type="number" class="form-control form-control-sm line-total" name="line_total_display[]" value="<?= e(number_format((float)($item['lt']??0),2,'.','')) ?>" readonly style="background:#f8fafc;"></td>
                <td><input type="text" class="form-control form-control-sm" name="item_notes[]" value="<?= e($item['notes']??'') ?>" placeholder="Optional"></td>
                <td><button aria-label="Remove" type="button" class="btn btn-sm btn-outline-danger remove-row-btn" title="Remove"><i class="bi bi-trash"></i></button></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr><td colspan="6" class="text-end fw-semibold" style="font-size:0.85rem;">Subtotal:</td><td><input type="text" class="form-control form-control-sm" id="subtotalDisplay" readonly style="background:#f8fafc;font-weight:600;"></td><td colspan="2"></td></tr>
                <tr><td colspan="6" class="text-end fw-semibold" style="font-size:0.85rem;">VAT Total:</td><td><input type="text" class="form-control form-control-sm" id="vatTotalDisplay" readonly style="background:#f8fafc;font-weight:600;"></td><td colspan="2"></td></tr>
                <tr><td colspan="6" class="text-end fw-bold" style="font-size:1rem;color:#1a3c5e;">Grand Total (£):</td><td><input type="text" class="form-control form-control-sm" id="grandTotalDisplay" readonly style="background:#f0f4f8;font-weight:700;font-size:1rem;color:#1a3c5e;border-color:#1a3c5e;"></td><td colspan="2"></td></tr>
            </tfoot>
        </table>
    </div>
    <div class="alert alert-warning mt-3 mb-0" style="font-size:0.78rem;">
        <i class="bi bi-exclamation-triangle me-1"></i> When <strong>Stock Reserved</strong> is checked and a batch is selected, the system will wire <code>stock_batches.customer_id</code> + <code>sales_order_id</code> so the batch traceability screen shows "Reserved for customer X via Sales Order Y". Full stock decrement happens in Dispatch, not here — this keeps reservation vs. dispatch distinct per GDP requirements.
    </div>
</div>
<?php endif; ?>

<?php $partyLabel = 'customer'; $reasonValue = ''; require __DIR__ . '/../partials/trade_override_fields.php'; ?>
<div class="d-flex justify-content-end gap-2 flex-wrap mt-3">
    <a href="<?= \App\Core\Url::base() ?>/sales-order" class="btn btn-outline-secondary">Cancel</a>
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Save Sales Order</button>
</div>
</form>

<?php if (false): ?>
<script>
(function(){
    var tbody = document.getElementById('lineItemsBody');
    // Preload batches by product - we fetch via AJAX endpoint? For MVP, we have empty, but we try to load all available batches inline via JSON from server if available
    var allBatchesByProduct = {};
    <?php
        // Provide fallback: query available batches directly for JS preload
        try {
            $db = \App\Core\Database::connection();
            $batches = $db->query("SELECT id, product_id, batch_number, expiry_date, quantity_available, site FROM stock_batches WHERE status='available' AND quantity_available>0 ORDER BY expiry_date ASC LIMIT 200")->fetchAll();
            echo "allBatchesByProduct = {};\n";
            foreach ($batches as $b) {
                $pid = (int)$b['product_id'];
                echo "if(!allBatchesByProduct[{$pid}]) allBatchesByProduct[{$pid}] = [];\n";
                echo "allBatchesByProduct[{$pid}].push({id:{$b['id']}, batch_number:'".addslashes($b['batch_number'])."', expiry:'".addslashes($b['expiry_date'])."', qty:".(float)$b['quantity_available'].", site:'".addslashes($b['site']??'')."'});\n";
            }
        } catch(Exception $e) { echo "/* batch preload failed */\n"; }
    ?>
    function populateBatchSelect(batchSelect, productId, selectedBatchId){
        batchSelect.innerHTML = '<option value="">— No batch / Auto —</option>';
        var batches = allBatchesByProduct[productId] || [];
        batches.forEach(function(b){
            var opt = document.createElement('option');
            opt.value = b.id;
            opt.textContent = b.batch_number + ' | Exp:' + b.expiry + ' | Avail:' + b.qty + (b.site?' | '+b.site:'');
            if (selectedBatchId && parseInt(selectedBatchId)===b.id) opt.selected = true;
            batchSelect.appendChild(opt);
        });
        var info = batchSelect.parentElement.querySelector('.batch-info');
        if (batches.length>0) {
            info.textContent = batches.length + ' available batch(es) for FEFO.';
        } else {
            info.textContent = productId ? 'No available batches for this product.' : '';
        }
    }
    function rowHTML(){
        var opts = '<?php echo addslashes(implode('', array_map(function($pr){return '<option value=\"'.$pr['id'].'\" data-price=\"'.$pr['selling_price'].'\" data-vat=\"'.$pr['vat_rate'].'\">'.htmlspecialchars($pr['name'],ENT_QUOTES).($pr['sku']?' ['.$pr['sku'].']':'').' (Avail:'.($pr['available_qty'] ?? $pr['current_stock']).')</option>';}, $products))) ?>';
        return '<tr class=\"line-item-row\"><td><select class=\"form-select form-select-sm product-select\" name=\"product_id[]\"><option value=\"\">— Select Product —</option>'+opts+'</select></td>'
            +'<td><select class=\"form-select form-select-sm batch-select\" name=\"batch_id[]\"><option value=\"\">— No batch / Auto —</option></select><div class=\"form-text batch-info\" style=\"font-size:0.68rem;\"></div></td>'
            +'<td><input type=\"text\" class=\"form-control form-control-sm\" name=\"product_name[]\" placeholder=\"Description\" required></td>'
            +'<td><input type=\"number\" class=\"form-control form-control-sm qty-input\" name=\"quantity_requested[]\" value=\"1\" min=\"0.01\" step=\"0.01\"></td>'
            +'<td><input type=\"number\" class=\"form-control form-control-sm price-input\" name=\"unit_price[]\" value=\"0.00\" min=\"0\" step=\"0.01\"></td>'
            +'<td><select class=\"form-select form-select-sm vat-input\" name=\"vat_rate[]\"><option value=\"0\">0%</option><option value=\"5\">5%</option><option value=\"20\" selected>20%</option></select></td>'
            +'<td><input type=\"number\" class=\"form-control form-control-sm line-total\" name=\"line_total_display[]\" value=\"0.00\" readonly style=\"background:#f8fafc;\"></td>'
            +'<td><input type=\"text\" class=\"form-control form-control-sm\" name=\"item_notes[]\" placeholder=\"Optional\"></td>'
            +'<td><button type=\"button\" class=\"btn btn-sm btn-outline-danger remove-row-btn\"><i class=\"bi bi-trash\"></i></button></td></tr>';
    }
    document.getElementById('addRowBtn').addEventListener('click', function(){
        tbody.insertAdjacentHTML('beforeend', rowHTML());
        bindRow(tbody.lastElementChild);
        recalcAll();
    });
    function calcRow(row){var qty=parseFloat(row.querySelector('.qty-input').value)||0,price=parseFloat(row.querySelector('.price-input').value)||0;row.querySelector('.line-total').value=(Math.round(qty*price*100)/100).toFixed(2);}
    function recalcAll(){var rows=tbody.querySelectorAll('.line-item-row'),subtotal=0,vatTotal=0;rows.forEach(function(row){calcRow(row);var lt=parseFloat(row.querySelector('.line-total').value)||0,vr=parseFloat(row.querySelector('.vat-input').value)||0;subtotal+=lt;vatTotal+=Math.round(lt*(vr/100)*100)/100;});var grand=Math.round((subtotal+vatTotal)*100)/100;document.getElementById('subtotalDisplay').value=subtotal.toFixed(2);document.getElementById('vatTotalDisplay').value=vatTotal.toFixed(2);document.getElementById('grandTotalDisplay').value=grand.toFixed(2);}
    function bindRow(row){
        var prodSel = row.querySelector('.product-select');
        var batchSel = row.querySelector('.batch-select');
        row.querySelector('.qty-input').addEventListener('input', recalcAll);
        row.querySelector('.price-input').addEventListener('input', recalcAll);
        row.querySelector('.vat-input').addEventListener('change', recalcAll);
        row.querySelector('.remove-row-btn').addEventListener('click', function(){if(tbody.querySelectorAll('.line-item-row').length<=1){alert('At least one line required.');return;}row.remove();recalcAll();});
        prodSel.addEventListener('change', function(){
            var opt=this.options[this.selectedIndex];
            var descInput = row.querySelector('[name=\"product_name[]\"]');
            if(descInput) descInput.value = opt.text.replace(/\\s*\\[.*$|\\s*\\(Avail:.*$|\\s*\\(Stock:.*$/,'').trim();
            var priceInput = row.querySelector('.price-input');
            if(priceInput) priceInput.value = opt.dataset.price||0;
            var vr = opt.dataset.vat||20;
            var vatSel = row.querySelector('.vat-input');
            if(vatSel) vatSel.value = vr>10?20:(vr>0?5:0);
            var pid = parseInt(this.value)||0;
            populateBatchSelect(batchSel, pid, null);
            recalcAll();
        });
        // Initial population if product already selected (edit case)
        if (prodSel.value) {
            populateBatchSelect(batchSel, parseInt(prodSel.value)||0, batchSel.value);
        }
    }
    tbody.querySelectorAll('.line-item-row').forEach(function(r){
        bindRow(r);
        var ps = r.querySelector('.product-select');
        if (ps && ps.value) {
            var bs = r.querySelector('.batch-select');
            // For existing rows, selected batch id is in a data attribute? We'll capture from JS later if we stored original value
            // Simple: try to repopulate using current selected batch id preserved in DOM dataset
            // Since PHP renders batch select empty, we need to remember intended batch id from item data
            var intendedBatch = r.querySelector('.batch-select').getAttribute('data-selected');
            if (!intendedBatch) {
                // try to find from item's original batch_id stored as attribute on row? We'll use a placeholder
            }
        }
    });
    recalcAll();
    // For existing rows on edit page, we have batch_id saved, need to repopulate with selected
    <?php if (!empty($displayItems)): ?>
    (function(){
        var rows = tbody.querySelectorAll('.line-item-row');
        var batchIds = [<?php echo implode(',', array_map(function($it){ return (int)($it['batch_id']??0); }, $displayItems)); ?>];
        rows.forEach(function(row, i){
            var prodSel = row.querySelector('.product-select');
            var batchSel = row.querySelector('.batch-select');
            if (prodSel && prodSel.value) {
                populateBatchSelect(batchSel, parseInt(prodSel.value)||0, batchIds[i]||null);
            }
        });
    })();
    <?php endif; ?>
})();
</script>
<?php endif; ?>
