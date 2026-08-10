<?php flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-plus-circle me-2"></i>New Dispatch</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/dispatch">Dispatch</a></li>
        <li class="breadcrumb-item active">New Dispatch</li>
    </ol></nav>
    <p class="text-muted mt-2 mb-0" style="font-size:0.8rem;">GDP handover-evidence record: picked/checked by, consignment note, logger, collection date/time, driver/company, signature evidence. Full traceability to Sales Order → Batch → Customer.</p>
    </div>
    <a href="<?= \App\Core\Url::base() ?>/dispatch" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<?php if (!empty($errors['db'])): ?><div class="alert alert-danger"><?= e($errors['db']) ?></div><?php endif; ?>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Please correct the errors below.</div><?php endif; ?>

<form method="POST" action="<?= \App\Core\Url::base() ?>/dispatch/create" id="dispatchForm" enctype="multipart/form-data" novalidate>
<?php csrfField(); ?>

<div class="form-card mb-3">
    <div class="section-heading">Dispatch Header — Sales Order Linkage</div>
    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label">Sales Order (eligible: confirmed/reserved/partial)</label>
            <select class="form-select" name="sales_order_id" id="salesOrderSelect">
                <option value="">— No Sales Order (manual dispatch) —</option>
                <?php foreach ($eligibleSOs as $so): ?>
                <option value="<?= $so['id'] ?>" data-customer-id="<?= $so['customer_id'] ?>" data-customer-name="<?= e($so['customer_name']) ?>" <?= $d['sales_order_id']==(int)$so['id']?'selected':'' ?>><?= e($so['order_number']) ?> — <?= e($so['customer_name']) ?> (<?= e($so['status']) ?>) £<?= number_format((float)$so['total_amount'],2) ?></option>
                <?php endforeach; ?>
            </select>
            <div class="form-text" style="font-size:0.70rem;">Selecting a Sales Order auto-fills customer + loads its lines below. Recommended for GDP traceability.</div>
        </div>
        <div class="col-md-3">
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
        <div class="col-md-2">
            <label class="form-label">Dispatch Date <span class="text-danger">*</span></label>
            <input type="date" class="form-control <?= isset($errors['dispatch_date'])?'is-invalid':'' ?>" name="dispatch_date" value="<?= e($d['dispatch_date']) ?>">
        </div>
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
        <div class="col-md-1">
            <label class="form-label">Time</label>
            <input type="time" class="form-control" name="dispatch_time" value="<?= e($d['dispatch_time']) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">Status</label>
            <select class="form-select" name="status" id="statusSelect">
                <?php foreach (($allowedStatuses ?? ['draft','ready']) as $st): ?>
                <option value="<?= e($st) ?>" <?= ($d['status']??'')===$st?'selected':'' ?>><?= e(\App\Models\Dispatch::STATUSES[$st] ?? ucwords($st)) ?></option>
                <?php endforeach; ?>
            </select>
            <div class="form-text" style="font-size:0.68rem;">Dispatched = Advance on view (e-sign) → stock deduction.</div>
        </div>
    </div>
    <div class="row g-3 mt-1">
        <div class="col-md-2">
            <label class="form-label">Picked By</label>
            <select class="form-select" name="picked_by">
                <option value="">— Select —</option>
                <?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= $d['picked_by']==$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Checked By</label>
            <select class="form-select" name="checked_by">
                <option value="">— Select —</option>
                <?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= $d['checked_by']==$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Consignment Note / AWB</label>
            <input type="text" class="form-control" name="consignment_note" value="<?= e($d['consignment_note']) ?>" placeholder="e.g. APC-123456">
        </div>
        <div class="col-md-2"><label class="form-label">Boxes / Cartons</label><input type="number" min="0" class="form-control <?= isset($errors['number_of_boxes'])?'is-invalid':'' ?>" name="number_of_boxes" value="<?= e($d['number_of_boxes']??0) ?>"><?php if(isset($errors['number_of_boxes'])): ?><div class="invalid-feedback"><?= e($errors['number_of_boxes']) ?></div><?php endif; ?></div>
        <div class="col-md-2"><label class="form-label">Pallets</label><input type="number" min="0" class="form-control" name="number_of_pallets" value="<?= e($d['number_of_pallets']??0) ?>"></div>
        <div class="col-md-3">
            <label class="form-label">Transport Company</label>
            <input type="text" class="form-control" name="transport_company" value="<?= e($d['transport_company']) ?>" placeholder="e.g. APC Overnight, Buyer own collection">
        </div>
        <div class="col-md-2"><label class="form-label">Vehicle Registration</label><input class="form-control" name="vehicle_registration" value="<?= e($d['vehicle_registration']??'') ?>"></div>
        <div class="col-md-3">
            <label class="form-label">Logger Details (if required)</label>
            <input type="text" class="form-control" name="logger_details" value="<?= e($d['logger_details']) ?>" placeholder="e.g. Logger SN123, 2-8C validated">
        </div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="section-heading">Collection & GDP Evidence (mandatory for buyer-arranged)</div>
    <div class="row g-3">
        <div class="col-md-3">
            <label class="form-label">Driver Name <span class="text-muted" style="font-size:0.75rem;">(mandatory if buyer-arranged)</span></label>
            <input type="text" class="form-control <?= isset($errors['driver_name'])?'is-invalid':'' ?>" name="driver_name" value="<?= e($d['driver_name']) ?>" placeholder="Driver / collection person">
            <?php if (isset($errors['driver_name'])): ?><div class="invalid-feedback"><?= e($errors['driver_name']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-3">
            <label class="form-label">Driver Company / 3PL</label>
            <input type="text" class="form-control" name="driver_company" value="<?= e($d['driver_company']) ?>" placeholder="e.g. APC Ltd, Customer own van">
        </div>
        <div class="col-md-2">
            <label class="form-label">Collection Date/Time</label>
            <input type="datetime-local" class="form-control" name="collection_date" value="<?= e($d['collection_date']) ?>">
        </div>
        <div class="col-md-2"><label class="form-label">Handover Temperature</label><div class="input-group"><input type="number" step="0.01" class="form-control <?= isset($errors['handover_temperature'])?'is-invalid':'' ?>" name="handover_temperature" value="<?= e($d['handover_temperature']??'') ?>"><select name="temperature_unit" class="form-select" style="max-width:75px"><option value="C" <?= ($d['temperature_unit']??'C')==='C'?'selected':'' ?>>°C</option><option value="F" <?= ($d['temperature_unit']??'C')==='F'?'selected':'' ?>>°F</option></select></div></div>
        <div class="col-md-2"><label class="form-label">Seal / Package Condition</label><input class="form-control" name="seal_condition" value="<?= e($d['seal_condition']??'') ?>" placeholder="Intact / damaged"></div>
        <div class="col-md-2"><label class="form-label">Signed By</label><input class="form-control <?= isset($errors['signed_by_name'])?'is-invalid':'' ?>" name="signed_by_name" value="<?= e($d['signed_by_name']??'') ?>"></div>
        <div class="col-md-2"><label class="form-label">Signed Date/Time</label><input type="datetime-local" class="form-control" name="signed_at" value="<?= e($d['signed_at']??'') ?>"></div>
        <div class="col-md-2">
            <label class="form-label">Collection Ref</label>
            <input type="text" class="form-control" name="collection_reference" value="<?= e($d['collection_reference']) ?>" placeholder="e.g. COL-REF-001">
        </div>
        <div class="col-md-3"><label class="form-label">Signed Consignment PDF / Photo</label><?php
              $saName = 'signed_consignment_file';
              $saId = 'dispatch_signed_consignment_file';
              $saAccept = '.pdf,.jpg,.jpeg,.png';
              $saRequired = false;
              $saInvalidClass = isset($errors['signed_consignment_file']) ? 'is-invalid' : '';
              $saAriaLabel = 'Signed consignment PDF or photo';
              require __DIR__ . '/../partials/smart_attachment.php';
            ?><?php if(isset($errors['signed_consignment_file'])): ?><div class="invalid-feedback d-block"><?= e($errors['signed_consignment_file']) ?></div><?php endif; ?></div>
        <div class="col-md-3"><label class="form-label">Temperature Logger Proof</label><?php
              $saName = 'temperature_evidence_file';
              $saId = 'dispatch_temperature_evidence_file';
              $saAccept = '.pdf,.jpg,.jpeg,.png,.xls,.xlsx';
              $saRequired = false;
              $saAriaLabel = 'Temperature logger proof';
              require __DIR__ . '/../partials/smart_attachment.php';
            ?></div>
        <div class="col-md-2">
            <label class="form-label">Collection Evidence File</label>
            <?php
              $saName = 'collection_evidence_file';
              $saId = 'dispatch_collection_evidence_file';
              $saAccept = '.pdf,.jpg,.jpeg,.png,.doc,.docx';
              $saRequired = false;
              $saInvalidClass = isset($errors['collection_evidence_file']) ? 'is-invalid' : '';
              $saAriaLabel = 'Collection evidence file';
              require __DIR__ . '/../partials/smart_attachment.php';
            ?>
            <?php if (isset($errors['collection_evidence_file'])): ?><div class="invalid-feedback d-block"><?= e($errors['collection_evidence_file']) ?></div><?php endif; ?>
            <div class="form-text" style="font-size:0.68rem;">Signature / POD, max 10MB</div>
        </div>
    </div>
    <div class="alert alert-info mt-3 mb-0" style="font-size:0.78rem;">
        <i class="bi bi-info-circle me-1"></i><strong>GDP Alert:</strong> When transport is buyer-arranged (e.g. "Buyer own collection", "Customer van"), MHRA inspectors expect <strong>driver name, company, collection date/time, and signature evidence</strong> — this is a frequent GDP audit finding. The system enforces driver name + collection date when transport contains "buyer" or "customer" and status is dispatched.
    </div>
</div>

<div class="form-card mb-3">
    <div class="section-heading">Notes</div>
    <textarea class="form-control" name="notes" rows="2" placeholder="Optional GDP notes, handling instructions, temperature conditions..."><?= e($d['notes']) ?></textarea>
</div>

<div class="form-card mb-3">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div class="section-heading mb-0">Dispatch Lines — What is leaving the site?</div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-primary btn-sm" id="loadSOItemsBtn"><i class="bi bi-download me-1"></i>Load from Sales Order</button>
            <button type="button" class="btn btn-success btn-sm" id="addRowBtn"><i class="bi bi-plus-circle me-1"></i>Add Row</button>
        </div>
    </div>
    <?php if (isset($errors['items'])): ?><div class="alert alert-danger py-2 mb-3"><?= e($errors['items']) ?></div><?php endif; ?>
    <div class="table-responsive">
        <table class="table" id="lineItemsTable" style="min-width:1200px;">
            <thead><tr>
                <th style="width:5%;">SO Item ID</th>
                <th style="width:18%;">Product</th>
                <th style="width:16%;">Batch Allocated (FEFO)</th>
                <th style="width:14%;">Batch # Snapshot</th>
                <th style="width:8%;">Expiry</th>
                <th style="width:8%;">Qty Dispatched</th>
                <th style="width:16%;">Notes</th>
                <th style="width:3%;"></th>
            </tr></thead>
            <tbody id="lineItemsBody">
            <?php foreach ($displayItems as $item): ?>
            <tr class="line-item-row">
                <td><input type="number" class="form-control form-control-sm" name="sales_order_item_id[]" value="<?= e($item['sales_order_item_id']??0) ?>" placeholder="SO Item" style="font-size:0.75rem;"></td>
                <td>
                    <select class="form-select form-select-sm product-select" name="product_id[]">
                        <option value="">— Select Product —</option>
                        <?php foreach ($products as $pr): ?><option value="<?= $pr['id'] ?>" <?= ($item['product_id']??0)==$pr['id']?'selected':'' ?>><?= e($pr['name']) ?> [<?= e($pr['sku']) ?>] Avail:<?= $pr['available_qty'] ?? $pr['current_stock'] ?></option><?php endforeach; ?>
                    </select>
                    <input type="text" class="form-control form-control-sm mt-1" name="product_name[]" value="<?= e($item['product_name']??'') ?>" placeholder="Product name snapshot" required style="font-size:0.78rem;">
                </td>
                <td>
                    <select class="form-select form-select-sm batch-select" name="batch_id[]">
                        <option value="">— Select Batch —</option>
                        <?php foreach ($availableBatches as $b): ?>
                        <?php if (($item['product_id']??0) && $b['product_id'] != ($item['product_id']??0)) continue; ?>
                        <option value="<?= $b['id'] ?>" data-batch-number="<?= e($b['batch_number']) ?>" data-expiry="<?= e($b['expiry_date']) ?>" <?= ($item['batch_id']??0)==$b['id']?'selected':'' ?>><?= e($b['batch_number']) ?> | Exp:<?= e($b['expiry_date']) ?> | Avail:<?= $b['quantity_available'] ?> | <?= e(($b['site_profile_name'] ?? null) ?: ($b['site'] ?? '')) ?> | <?= e($b['product_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text batch-info" style="font-size:0.68rem;"></div>
                </td>
                <td><input type="text" class="form-control form-control-sm" name="batch_number[]" value="<?= e($item['batch_number']??'') ?>" placeholder="Snapshot batch #"></td>
                <td><input type="date" class="form-control form-control-sm" name="expiry_date[]" value="<?= e($item['expiry_date']??'') ?>"></td>
                <td><input type="number" class="form-control form-control-sm qty-input" name="quantity_dispatched[]" value="<?= e($item['quantity_dispatched']??1) ?>" min="0.01" step="0.01"></td>
                <td><input type="text" class="form-control form-control-sm" name="item_notes[]" value="<?= e($item['notes']??'') ?>" placeholder="Optional"></td>
                <td><button type="button" class="btn btn-sm btn-outline-danger remove-row-btn"><i class="bi bi-trash"></i></button></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="alert alert-warning mt-3 mb-0" style="font-size:0.78rem;">
        <i class="bi bi-exclamation-triangle me-1"></i>On <strong>Dispatch</strong> status, the system will: <code>recordMovement('sale', -qty)</code> → reduces <code>stock_batches.quantity_available</code>, sets <code>dispatch_id</code>, <code>customer_id</code>, <code>sales_order_id</code>, <code>sale_date</code>, <code>linked_dispatch_reference</code> for full GDP traceability. Reverting dispatch (draft/ready) will add stock back via adjustment.
    </div>
</div>

<?php $partyLabel = 'customer'; $reasonValue = ''; require __DIR__ . '/../partials/trade_override_fields.php'; ?>
<div class="d-flex justify-content-end gap-2 flex-wrap mt-3">
    <a href="<?= \App\Core\Url::base() ?>/dispatch" class="btn btn-outline-secondary">Cancel</a>
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Save Dispatch</button>
</div>
</form>

<script>
(function(){
    var tbody=document.getElementById('lineItemsBody');
    var allBatches = [
        <?php foreach ($availableBatches as $b): ?>
        {id:<?= $b['id'] ?>, product_id:<?= $b['product_id'] ?>, batch_number:'<?= addslashes($b['batch_number']) ?>', expiry:'<?= addslashes($b['expiry_date']) ?>', qty:<?= (float)$b['quantity_available'] ?>, product_name:'<?= addslashes($b['product_name']) ?>', site:'<?= addslashes(($b['site_profile_name'] ?? null) ?: ($b['site_label'] ?? $b['site'] ?? '')) ?>', reserved_customer:'<?= addslashes($b['reserved_customer'] ?? '') ?>', reserved_so:'<?= addslashes($b['reserved_so'] ?? '') ?>'},
        <?php endforeach; ?>
    ];
    var soSelect=document.getElementById('salesOrderSelect');
    function setCustomerLookup(custId, custName){
        var root=document.querySelector('#dispatchForm [data-lookup-picker][data-lookup-type="customer"]') || document.getElementById('customerSelect');
        if(!root) return;
        var h=root.querySelector ? root.querySelector('input.lookup-value-input[type="hidden"]') : null;
        var q=root.querySelector ? root.querySelector('.lookup-search-input') : null;
        if(h){ h.value=custId||''; }
        if(q){ q.value=custName||(custId?('Customer #'+custId):''); }
        if(!h && root.tagName==='SELECT'){ root.value=custId||''; }
    }
    soSelect.addEventListener('change', function(){
        var opt=this.options[this.selectedIndex];
        var custId=opt.getAttribute('data-customer-id');
        var custName=opt.getAttribute('data-customer-name')||'';
        if(custId){ setCustomerLookup(custId, custName); }
    });
    document.getElementById('loadSOItemsBtn').addEventListener('click', function(){
        var soId=soSelect.value;
        if(!soId){ alert('Select a Sales Order first to load its items.'); return; }
        // Fetch via AJAX to get SO items - for MVP we do a simple fetch to an endpoint? We'll use current page with GET param which already pre-loaded displayItems on server side if SO selected on initial load.
        // For dynamic reload, we call server via fetch to /sales-order/{id} items? Simpler: reload page with sales_order_id param to pre-fill.
        window.location.href='<?= \App\Core\Url::base() ?>/dispatch/create?sales_order_id='+soId;
    });
    function rowHTML(){
        var prodOpts='<?php echo addslashes(implode('', array_map(function($pr){return '<option value=\"'.$pr['id'].'\">'.htmlspecialchars($pr['name'],ENT_QUOTES).' ['.$pr['sku'].'] Avail:'.($pr['available_qty'] ?? $pr['current_stock']).'</option>';}, $products))) ?>';
        return '<tr class=\"line-item-row\"><td><input type=\"number\" class=\"form-control form-control-sm\" name=\"sales_order_item_id[]\" value=\"0\" style=\"font-size:0.75rem;\"></td>'
            +'<td><select class=\"form-select form-select-sm product-select\" name=\"product_id[]\"><option value=\"\">— Select —</option>'+prodOpts+'</select><input type=\"text\" class=\"form-control form-control-sm mt-1\" name=\"product_name[]\" placeholder=\"Product name snapshot\" required style=\"font-size:0.78rem;\"></td>'
            +'<td><select class=\"form-select form-select-sm batch-select\" name=\"batch_id[]\"><option value=\"\">— Select Batch —</option></select><div class=\"form-text batch-info\" style=\"font-size:0.68rem;\"></div></td>'
            +'<td><input type=\"text\" class=\"form-control form-control-sm\" name=\"batch_number[]\" placeholder=\"Snapshot batch #\"></td>'
            +'<td><input type=\"date\" class=\"form-control form-control-sm\" name=\"expiry_date[]\"></td>'
            +'<td><input type=\"number\" class=\"form-control form-control-sm qty-input\" name=\"quantity_dispatched[]\" value=\"1\" min=\"0.01\" step=\"0.01\"></td>'
            +'<td><input type=\"text\" class=\"form-control form-control-sm\" name=\"item_notes[]\"></td>'
            +'<td><button type=\"button\" class=\"btn btn-sm btn-outline-danger remove-row-btn\"><i class=\"bi bi-trash\"></i></button></td></tr>';
    }
    document.getElementById('addRowBtn').addEventListener('click', function(){tbody.insertAdjacentHTML('beforeend', rowHTML());bindRow(tbody.lastElementChild);});
    function populateBatchSelect(batchSel, productId, selectedId){
        batchSel.innerHTML='<option value=\"\">— Select Batch —</option>';
        var filtered=allBatches.filter(function(b){ return !productId || b.product_id==productId; });
        filtered.forEach(function(b){
            var opt=document.createElement('option');
            opt.value=b.id;
            opt.dataset.batchNumber=b.batch_number;
            opt.dataset.expiry=b.expiry;
            opt.textContent=b.batch_number+' | Exp:'+b.expiry+' | Avail:'+b.qty+(b.site?' | '+b.site:'')+' | '+b.product_name+(b.reserved_customer?' | Resvd:'+b.reserved_customer:'');
            if(selectedId && parseInt(selectedId)==b.id) opt.selected=true;
            batchSel.appendChild(opt);
        });
        var info=batchSel.parentElement.querySelector('.batch-info');
        if(info) info.textContent=filtered.length?filtered.length+' batch(es) FEFO':'No batches for product';
    }
    function bindRow(row){
        var prodSel=row.querySelector('.product-select');
        var batchSel=row.querySelector('.batch-select');
        var batchNum=row.querySelector('[name=\"batch_number[]\"]');
        var expiry=row.querySelector('[name=\"expiry_date[]\"]');
        var prodName=row.querySelector('[name=\"product_name[]\"]');
        row.querySelector('.remove-row-btn').addEventListener('click', function(){if(tbody.querySelectorAll('.line-item-row').length<=1){alert('At least one line required.');return;}row.remove();});
        prodSel.addEventListener('change', function(){
            var opt=this.options[this.selectedIndex];
            if(prodName) prodName.value=opt.text.replace(/\s*\[.*$/,'').trim();
            populateBatchSelect(batchSel, parseInt(this.value)||0, null);
        });
        batchSel.addEventListener('change', function(){
            var opt=this.options[this.selectedIndex];
            if(opt && opt.dataset.batchNumber){
                if(batchNum) batchNum.value=opt.dataset.batchNumber;
                if(expiry) expiry.value=opt.dataset.expiry;
            }
        });
        if(prodSel.value){
            populateBatchSelect(batchSel, parseInt(prodSel.value)||0, batchSel.value||null);
        }
    }
    tbody.querySelectorAll('.line-item-row').forEach(bindRow);
})();
</script>
