<?php flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-pencil me-2"></i>Edit <?= e($disp['dispatch_number']) ?></h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/dispatch">Dispatch</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/dispatch/<?= $id ?>"><?= e($disp['dispatch_number']) ?></a></li>
        <li class="breadcrumb-item active">Edit</li>
    </ol></nav>
    </div>
    <a href="<?= \App\Core\Url::base() ?>/dispatch/<?= $id ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back to View</a>
</div>

<?php if (!empty($errors['db'])): ?><div class="alert alert-danger"><?= e($errors['db']) ?></div><?php endif; ?>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Please correct the errors below.</div><?php endif; ?>

<form method="POST" action="<?= \App\Core\Url::base() ?>/dispatch/<?= $id ?>/edit" id="dispatchForm" enctype="multipart/form-data" novalidate>
<?php csrfField(); ?>

<div class="form-card mb-3">
    <div class="section-heading">Dispatch Header — <?= e($disp['dispatch_number']) ?></div>
    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label">Sales Order</label>
            <select class="form-select" name="sales_order_id">
                <option value="">— No Sales Order —</option>
                <?php foreach ($eligibleSOs as $so): ?><option value="<?= $so['id'] ?>" <?= $d['sales_order_id']==(int)$so['id']?'selected':'' ?>><?= e($so['order_number']) ?> — <?= e($so['customer_name']) ?></option><?php endforeach; ?>
            </select>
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
        <div class="col-md-2"><label class="form-label">Dispatch Date</label><input type="date" class="form-control" name="dispatch_date" value="<?= e($d['dispatch_date']) ?>"></div>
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
        <div class="col-md-1"><label class="form-label">Time</label><input type="time" class="form-control" name="dispatch_time" value="<?= e($d['dispatch_time']) ?>"></div>
        <div class="col-md-2">
            <label class="form-label">Status</label>
            <select class="form-select" name="status">
                <?php foreach (($allowedStatuses ?? ['draft']) as $st): ?><option value="<?= e($st) ?>" <?= ($d['status']??'')===$st?'selected':'' ?>><?= e(\App\Models\Dispatch::STATUSES[$st] ?? ucwords($st)) ?></option><?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="row g-3 mt-1">
        <div class="col-md-2"><label class="form-label">Picked By</label><select class="form-select" name="picked_by"><option value="">— Select —</option><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= $d['picked_by']==$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label">Checked By</label><select class="form-select" name="checked_by"><option value="">— Select —</option><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= $d['checked_by']==$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label">Consignment Note</label><input type="text" class="form-control" name="consignment_note" value="<?= e($d['consignment_note']) ?>"></div>
        <div class="col-md-1"><label class="form-label">Boxes</label><input type="number" min="0" class="form-control" name="number_of_boxes" value="<?= e($d['number_of_boxes']??0) ?>"></div>
        <div class="col-md-1"><label class="form-label">Pallets</label><input type="number" min="0" class="form-control" name="number_of_pallets" value="<?= e($d['number_of_pallets']??0) ?>"></div>
        <div class="col-md-3"><label class="form-label">Transport Company</label><input type="text" class="form-control" name="transport_company" value="<?= e($d['transport_company']) ?>"></div>
        <div class="col-md-3"><label class="form-label">Logger Details</label><input type="text" class="form-control" name="logger_details" value="<?= e($d['logger_details']) ?>"></div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="section-heading">Collection & Evidence</div>
    <div class="row g-3">
        <div class="col-md-3"><label class="form-label">Driver Name</label><input type="text" class="form-control" name="driver_name" value="<?= e($d['driver_name']) ?>"></div>
        <div class="col-md-3"><label class="form-label">Driver Company / 3PL</label><input type="text" class="form-control" name="driver_company" value="<?= e($d['driver_company']) ?>"></div>
        <div class="col-md-2"><label class="form-label">Vehicle Registration</label><input class="form-control" name="vehicle_registration" value="<?= e($d['vehicle_registration']??'') ?>"></div>
        <div class="col-md-2"><label class="form-label">Collection Date/Time</label><input type="datetime-local" class="form-control" name="collection_date" value="<?= e($d['collection_date'] ? date('Y-m-d\TH:i', strtotime($d['collection_date'])) : '') ?>"></div>
        <div class="col-md-2"><label class="form-label">Collection Ref</label><input type="text" class="form-control" name="collection_reference" value="<?= e($d['collection_reference']) ?>"></div>
        <div class="col-md-2">
            <label class="form-label">Evidence File</label>
            <?php if (!empty($disp['collection_evidence_file'])): ?><div class="mb-1"><a href="<?= \App\Core\Url::base() ?>/<?= e($disp['collection_evidence_file']) ?>" target="_blank" class="text-decoration-none"><i class="bi bi-paperclip"></i>Current file</a></div><?php endif; ?>
            <?php
              $saName = 'collection_evidence_file';
              $saId = 'dispatch_edit_collection_evidence_file';
              $saAccept = '.pdf,.jpg,.jpeg,.png,.doc,.docx';
              $saRequired = false;
              $saAriaLabel = 'Collection evidence file';
              require __DIR__ . '/../partials/smart_attachment.php';
            ?>
        </div>
        <div class="col-md-2"><label class="form-label">Handover Temp.</label><div class="input-group"><input type="number" step="0.01" class="form-control" name="handover_temperature" value="<?= e($d['handover_temperature']??'') ?>"><select class="form-select" name="temperature_unit"><option value="C" <?= ($d['temperature_unit']??'C')==='C'?'selected':'' ?>>°C</option><option value="F" <?= ($d['temperature_unit']??'C')==='F'?'selected':'' ?>>°F</option></select></div></div>
        <div class="col-md-2"><label class="form-label">Seal Condition</label><input class="form-control" name="seal_condition" value="<?= e($d['seal_condition']??'') ?>"></div>
        <div class="col-md-2"><label class="form-label">Signed By</label><input class="form-control" name="signed_by_name" value="<?= e($d['signed_by_name']??'') ?>"></div>
        <div class="col-md-2"><label class="form-label">Signed At</label><input type="datetime-local" class="form-control" name="signed_at" value="<?= e(!empty($d['signed_at'])?date('Y-m-d\TH:i',strtotime($d['signed_at'])):'') ?>"></div>
        <div class="col-md-3"><label class="form-label">Signed Consignment</label><?php if(!empty($disp['signed_consignment_file'])): ?><div><a target="_blank" href="<?= \App\Core\Url::base() ?>/<?= e($disp['signed_consignment_file']) ?>">Current signed proof</a></div><?php endif; ?><?php
              $saName = 'signed_consignment_file';
              $saId = 'dispatch_edit_signed_consignment_file';
              $saAccept = '.pdf,.jpg,.jpeg,.png';
              $saRequired = false;
              $saAriaLabel = 'Signed consignment file';
              require __DIR__ . '/../partials/smart_attachment.php';
            ?></div>
        <div class="col-md-3"><label class="form-label">Temperature Evidence</label><?php if(!empty($disp['temperature_evidence_file'])): ?><div><a target="_blank" href="<?= \App\Core\Url::base() ?>/<?= e($disp['temperature_evidence_file']) ?>">Current temperature proof</a></div><?php endif; ?><?php
              $saName = 'temperature_evidence_file';
              $saId = 'dispatch_edit_temperature_evidence_file';
              $saAccept = '.pdf,.jpg,.jpeg,.png,.xls,.xlsx';
              $saRequired = false;
              $saAriaLabel = 'Temperature evidence file';
              require __DIR__ . '/../partials/smart_attachment.php';
            ?></div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="section-heading">Notes</div>
    <textarea class="form-control" name="notes" rows="2"><?= e($d['notes']) ?></textarea>
</div>

<div class="form-card mb-3">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div class="section-heading mb-0">Dispatch Lines</div>
        <button type="button" class="btn btn-success btn-sm" id="addRowBtn"><i class="bi bi-plus-circle me-1"></i>Add Row</button>
    </div>
    <div class="table-responsive">
        <table class="table" id="lineItemsTable" style="min-width:1100px;">
            <thead><tr><th>SO Item ID</th><th>Product</th><th>Batch</th><th>Batch # Snap</th><th>Expiry</th><th>Qty Disp.</th><th>Notes</th><th></th></tr></thead>
            <tbody id="lineItemsBody">
            <?php foreach ($displayItems as $item): ?>
            <tr class="line-item-row">
                <td><input type="number" class="form-control form-control-sm" name="sales_order_item_id[]" value="<?= e($item['sales_order_item_id']??0) ?>"></td>
                <td>
                    <select class="form-select form-select-sm product-select" name="product_id[]"><option value="">— Select —</option><?php foreach ($products as $pr): ?><option value="<?= $pr['id'] ?>" <?= ($item['product_id']??0)==$pr['id']?'selected':'' ?>><?= e($pr['name']) ?> [<?= e($pr['sku']) ?>]</option><?php endforeach; ?></select>
                    <input type="text" class="form-control form-control-sm mt-1" name="product_name[]" value="<?= e($item['product_name']??'') ?>" required>
                </td>
                <td><select class="form-select form-select-sm batch-select" name="batch_id[]"><option value="">— Select Batch —</option><?php foreach ($availableBatches as $b): ?><option value="<?= $b['id'] ?>" data-batch-number="<?= e($b['batch_number']) ?>" data-expiry="<?= e($b['expiry_date']) ?>" <?= ($item['batch_id']??0)==$b['id']?'selected':'' ?>><?= e($b['batch_number']) ?> | <?= e($b['expiry_date']) ?> | <?= $b['quantity_available'] ?> | <?= e(($b['site_profile_name'] ?? null) ?: ($b['site'] ?? '')) ?></option><?php endforeach; ?></select></td>
                <td><input type="text" class="form-control form-control-sm" name="batch_number[]" value="<?= e($item['batch_number']??'') ?>"></td>
                <td><input type="date" class="form-control form-control-sm" name="expiry_date[]" value="<?= e($item['expiry_date']??'') ?>"></td>
                <td><input type="number" class="form-control form-control-sm" name="quantity_dispatched[]" value="<?= e($item['quantity_dispatched']??1) ?>" min="0.01" step="0.01"></td>
                <td><input type="text" class="form-control form-control-sm" name="item_notes[]" value="<?= e($item['notes']??'') ?>"></td>
                <td><button type="button" class="btn btn-sm btn-outline-danger remove-row-btn"><i class="bi bi-trash"></i></button></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="d-flex justify-content-end gap-2 flex-wrap">
    <div class="me-auto" style="min-width:280px;flex:1">
      <?php $partyLabel = 'customer'; $reasonValue = ($_POST['trade_override_reason'] ?? ''); require __DIR__ . '/../partials/trade_override_fields.php'; ?>
    </div>
    <a href="<?= \App\Core\Url::base() ?>/dispatch/<?= $id ?>" class="btn btn-outline-secondary align-self-end">Cancel</a>
    <button type="submit" class="btn btn-primary align-self-end"><i class="bi bi-check-circle me-1"></i>Update Dispatch</button>
</div>
</form>

<script>
(function(){
    var tbody=document.getElementById('lineItemsBody');
    function rowHTML(){
        var prodOpts='<?php echo addslashes(implode('', array_map(function($pr){return '<option value=\"'.$pr['id'].'\">'.htmlspecialchars($pr['name'],ENT_QUOTES).' ['.$pr['sku'].']</option>';}, $products))) ?>';
        return '<tr class=\"line-item-row\"><td><input type=\"number\" class=\"form-control form-control-sm\" name=\"sales_order_item_id[]\" value=\"0\"></td>'
            +'<td><select class=\"form-select form-select-sm product-select\" name=\"product_id[]\"><option value=\"\">— Select —</option>'+prodOpts+'</select><input type=\"text\" class=\"form-control form-control-sm mt-1\" name=\"product_name[]\" required></td>'
            +'<td><select class=\"form-select form-select-sm batch-select\" name=\"batch_id[]\"><option value=\"\">— Select Batch —</option></select></td>'
            +'<td><input type=\"text\" class=\"form-control form-control-sm\" name=\"batch_number[]\"></td>'
            +'<td><input type=\"date\" class=\"form-control form-control-sm\" name=\"expiry_date[]\"></td>'
            +'<td><input type=\"number\" class=\"form-control form-control-sm\" name=\"quantity_dispatched[]\" value=\"1\" min=\"0.01\" step=\"0.01\"></td>'
            +'<td><input type=\"text\" class=\"form-control form-control-sm\" name=\"item_notes[]\"></td>'
            +'<td><button type=\"button\" class=\"btn btn-sm btn-outline-danger remove-row-btn\"><i class=\"bi bi-trash\"></i></button></td></tr>';
    }
    document.getElementById('addRowBtn').addEventListener('click', function(){tbody.insertAdjacentHTML('beforeend', rowHTML());bindRow(tbody.lastElementChild);});
    function bindRow(row){
        row.querySelector('.remove-row-btn').addEventListener('click', function(){if(tbody.querySelectorAll('.line-item-row').length<=1){alert('At least one line required.');return;}row.remove();});
        var ps=row.querySelector('.product-select');
        var bs=row.querySelector('.batch-select');
        ps.addEventListener('change', function(){var opt=this.options[this.selectedIndex];row.querySelector('[name=\"product_name[]\"]').value=opt.text.replace(/\s*\[.*$/,'').trim();});
    }
    tbody.querySelectorAll('.line-item-row').forEach(bindRow);
})();
</script>
