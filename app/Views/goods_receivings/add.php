<?php flash('flash_error'); use App\Models\GoodsReceiving; ?>
<div class="page-header">
    <div><h1><i class="bi bi-plus-circle me-2"></i>New Goods Receiving</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/goods-receiving">Goods Receiving</a></li>
        <li class="breadcrumb-item active">New GRN</li>
    </ol></nav>
    <p class="text-muted mt-2 mb-0" style="font-size:0.8rem;">Turns Purchase Request into Batch/Stock — capture actual batch/expiry/qty received, storage location, discrepancy, then auto-creates stock_batches with receipt movement.</p>
    </div>
    <a href="<?= \App\Core\Url::base() ?>/goods-receiving" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<?php if (!empty($errors['db'])): ?><div class="alert alert-danger"><?= e($errors['db']) ?></div><?php endif; ?>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Please correct the errors below.</div><?php endif; ?>

<form method="POST" action="<?= \App\Core\Url::base() ?>/goods-receiving/create" id="grForm" novalidate>
<?php csrfField(); ?>

<div class="form-card mb-3">
    <div class="section-heading">GRN Header — Purchase Request Linkage</div>
    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label">Purchase Request <span class="text-danger">*</span></label>
            <select class="form-select <?= isset($errors['purchase_request_id'])?'is-invalid':'' ?>" name="purchase_request_id" id="prSelect">
                <option value="">— Select Purchase Request —</option>
                <?php foreach ($eligiblePRs as $pr): ?><option value="<?= $pr['id'] ?>" data-supplier-id="<?= $pr['supplier_id'] ?>" <?= $d['purchase_request_id']==(int)$pr['id']?'selected':'' ?>><?= e($pr['request_number']) ?> — <?= e($pr['supplier_name'] ?? $pr['company_name'] ?? '') ?> (<?= e($pr['status']) ?>) £<?= number_format((float)$pr['total_amount'],2) ?></option><?php endforeach; ?>
            </select>
            <?php if (isset($errors['purchase_request_id'])): ?><div class="invalid-feedback"><?= e($errors['purchase_request_id']) ?></div><?php endif; ?>
            <div class="form-text" style="font-size:0.70rem;">Only draft/ordered/part_received PRs shown. Selecting PR auto-fills supplier + loads its lines.</div>
        </div>
        <div class="col-md-3">
            <label class="form-label">Supplier <span class="text-danger">*</span></label>
            <?php
              $lookupName='supplier_id'; $lookupType='supplier'; $lookupId='supplierSelect';
              $lookupValue=(string)(int)($d['supplier_id']??0) ?: '';
              $lookupLabel=lookupLabelFromList($suppliers??[], $d['supplier_id']??0, 'company_name');
              $lookupRequired=true; $lookupPlaceholder='Type to search supplier…';
              $lookupErrors=$errors['supplier_id']??''; $lookupValueMode='id'; $lookupFilterSelector=''; $lookupExtraClass='';
              require __DIR__.'/../partials/lookup_picker.php';
            ?>
        </div>
        <div class="col-md-2">
            <label class="form-label">Received Date <span class="text-danger">*</span></label>
            <input type="date" class="form-control <?= isset($errors['received_date'])?'is-invalid':'' ?>" name="received_date" value="<?= e($d['received_date']) ?>">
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
        <div class="col-md-2">
            <label class="form-label">Received By</label>
            <select class="form-select" name="received_by">
                <option value="">— Select User —</option>
                <?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= $d['received_by']==$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Status</label>
            <select class="form-select" name="status">
                <?php foreach (($allowedStatuses ?? ['draft','inspected']) as $st): ?><option value="<?= e($st) ?>" <?= ($d['status']??'')===$st?'selected':'' ?>><?= e(GoodsReceiving::STATUSES[$st] ?? ucwords($st)) ?></option><?php endforeach; ?>
            </select>
            <div class="form-text" style="font-size:0.68rem;">Accepted = Advance on view (e-sign) → creates batch/stock</div>
        </div>
    </div>
    <div class="row g-3 mt-1">
        <div class="col-md-3"><label class="form-label">Supplier Invoice Ref</label><input type="text" class="form-control" name="supplier_invoice_reference" value="<?= e($d['supplier_invoice_reference']) ?>" placeholder="e.g. INV-SUPP-0001"></div>
        <div class="col-md-3"><label class="form-label">Discrepancy Notes</label><input type="text" class="form-control" name="discrepancy_notes" value="<?= e($d['discrepancy_notes']) ?>" placeholder="Short/over-delivery, damaged, etc."></div>
        <div class="col-md-6"><label class="form-label">Notes</label><input type="text" class="form-control" name="notes" value="<?= e($d['notes']) ?>" placeholder="Optional GDP notes"></div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div class="section-heading mb-0">Receiving Lines — Actual Batch/Expiry/Qty Received</div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-primary btn-sm" id="loadPRItemsBtn"><i class="bi bi-download me-1"></i>Load from PR</button>
            <button type="button" class="btn btn-success btn-sm" id="addRowBtn"><i class="bi bi-plus-circle me-1"></i>Add Row</button>
        </div>
    </div>
    <?php if (isset($errors['items'])): ?><div class="alert alert-danger py-2 mb-3"><?= e($errors['items']) ?></div><?php endif; ?>
    <p class="line-items-hint mb-2"><i class="bi bi-keyboard me-1"></i>Type product name → pick from list → <kbd>Enter</kbd> moves to batch, expiry, quantities. Press <kbd>Enter</kbd> on last field to add another line.</p>
    <div class="table-responsive">
        <table class="table" id="lineItemsTable" data-pharma-line-items="receiving" style="min-width:1300px;">
            <thead><tr>
                <th style="width:5%;">PR Item ID</th>
                <th style="width:18%;">Product</th>
                <th style="width:12%;">Batch Number <span class="text-danger">*</span></th>
                <th style="width:9%;">Expiry <span class="text-danger">*</span></th>
                <th style="width:8%;">Qty Ordered</th>
                <th style="width:8%;">Qty Received <span class="text-danger">*</span></th>
                <th style="width:8%;">Qty Accepted</th>
                <th style="width:8%;">Qty Rejected</th>
                <th style="width:10%;">Storage Location</th>
                <th style="width:9%;">Notes</th>
                <th style="width:3%;"></th>
            </tr></thead>
            <tbody id="lineItemsBody">
            <?php foreach ($displayItems as $item): ?>
            <tr class="line-item-row">
                <td><input type="number" class="form-control form-control-sm field-locked" name="purchase_request_item_id[]" value="<?= e($item['purchase_request_item_id']??0) ?>" style="font-size:0.75rem;" readonly tabindex="-1"></td>
                <?php $useHiddenProductName = true; include __DIR__ . '/../partials/product_picker_cell.php'; ?>
                <td><input type="text" class="form-control form-control-sm <?= isset($errors['batch_number'])?'is-invalid':'' ?>" name="batch_number[]" value="<?= e($item['batch_number']??'') ?>" placeholder="e.g. BATCH-2026-001" required data-line-focus="1"></td>
                <td><input type="date" class="form-control form-control-sm" name="expiry_date[]" value="<?= e($item['expiry_date']??'') ?>" required data-line-focus="1"></td>
                <td><input type="number" class="form-control form-control-sm field-locked" name="quantity_ordered[]" value="<?= e($item['quantity_ordered']??1) ?>" min="0" step="0.01" readonly tabindex="-1"></td>
                <td><input type="number" class="form-control form-control-sm qty-received" name="quantity_received[]" value="<?= e($item['quantity_received']??1) ?>" min="0.01" step="0.01" data-line-focus="1"></td>
                <td><input type="number" class="form-control form-control-sm qty-accepted" name="quantity_accepted[]" value="<?= e($item['quantity_accepted']??$item['quantity_received']??1) ?>" min="0" step="0.01" data-line-focus="1"></td>
                <td>
                    <input type="number" class="form-control form-control-sm qty-rejected" name="quantity_rejected[]" value="<?= e($item['quantity_rejected']??0) ?>" min="0" step="0.01" data-line-focus="1">
                    <input type="text" class="form-control form-control-sm mt-1" name="rejection_reason[]" value="<?= e($item['rejection_reason']??'') ?>" placeholder="Reason if rejected" style="font-size:0.70rem;" data-line-focus="1">
                </td>
                <td><input type="text" class="form-control form-control-sm" name="storage_location[]" value="<?= e($item['storage_location']??'Ambient Shelf A1') ?>" placeholder="e.g. Fridge 1, Shelf A1" data-line-focus="1"></td>
                <td><input type="text" class="form-control form-control-sm" name="item_notes[]" value="<?= e($item['notes']??'') ?>" placeholder="Optional" data-line-focus="1"></td>
                <td><button type="button" class="btn btn-sm btn-outline-danger remove-row-btn"><i class="bi bi-trash"></i></button></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="alert alert-info mt-3 mb-0" style="font-size:0.78rem;">
        <i class="bi bi-info-circle me-1"></i><strong>GDP:</strong> On <strong>Accepted</strong> status, system will auto-create <code>stock_batches</code> for each line with positive <code>quantity_accepted</code> — batch_number/expiry must be captured for traceability, storage_location determines site (Woodhall/Grovehill/Fridge). Also updates linked Purchase Request status (part_received/fully_received) and its items quantity_received.
    </div>
</div>

<div class="d-flex justify-content-end gap-2 flex-wrap">
    <div class="me-auto" style="min-width:280px;flex:1">
      <?php $partyLabel = 'supplier'; $reasonValue = ''; require __DIR__ . '/../partials/trade_override_fields.php'; ?>
    </div>
    <a href="<?= \App\Core\Url::base() ?>/goods-receiving" class="btn btn-outline-secondary align-self-end">Cancel</a>
    <button type="submit" class="btn btn-primary align-self-end"><i class="bi bi-check-circle me-1"></i>Save GRN</button>
</div>
</form>

<script>
(function(){
    var prSelect=document.getElementById('prSelect');
    function setSupplierLookup(supplierId, supplierName){
        var root=document.querySelector('#grForm [data-lookup-picker][data-lookup-type="supplier"]') || document.getElementById('supplierSelect');
        if(!root) return;
        var h=root.querySelector ? root.querySelector('input.lookup-value-input[type="hidden"]') : null;
        var q=root.querySelector ? root.querySelector('.lookup-search-input') : null;
        if(h){ h.value=supplierId||''; }
        if(q){ q.value=supplierName||(supplierId?('Supplier #'+supplierId):''); }
        if(!h && root.tagName==='SELECT'){ root.value=supplierId||''; }
    }
    if (prSelect) prSelect.addEventListener('change', function(){
        var opt=this.options[this.selectedIndex];
        var supplierId=opt.getAttribute('data-supplier-id');
        var supplierName=(opt.textContent||'').split('—')[1]||'';
        supplierName=supplierName.replace(/\s*\(.*$/,'').trim();
        if(supplierId) setSupplierLookup(supplierId, supplierName);
    });
    var loadBtn=document.getElementById('loadPRItemsBtn');
    if (loadBtn) loadBtn.addEventListener('click', function(){
        var prId=prSelect.value;
        if(!prId){ alert('Select a Purchase Request first.'); return; }
        window.location.href='<?= \App\Core\Url::base() ?>/goods-receiving/create?purchase_request_id='+prId;
    });
})();
</script>
