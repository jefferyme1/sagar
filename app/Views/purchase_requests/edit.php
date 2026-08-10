<?php flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-pencil me-2"></i>Edit <?= e($pr['request_number']) ?></h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/purchase-request">Purchase Requests</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/purchase-request/<?= $id ?>"><?= e($pr['request_number']) ?></a></li>
        <li class="breadcrumb-item active">Edit</li>
    </ol></nav>
    </div>
    <a href="<?= \App\Core\Url::base() ?>/purchase-request/<?= $id ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back to View</a>
</div>

<?php if (!empty($errors['db'])): ?><div class="alert alert-danger"><?= e($errors['db']) ?></div><?php endif; ?>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Please correct the errors below.</div><?php endif; ?>

<form method="POST" action="<?= \App\Core\Url::base() ?>/purchase-request/<?= $id ?>/edit" id="prForm" enctype="multipart/form-data" novalidate>
<?php csrfField(); ?>

<div class="form-card mb-3">
    <div class="section-heading">Supplier & Order Method — <?= e($pr['request_number']) ?></div>
    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label">Supplier <span class="text-danger">*</span></label>
            <?php
              $lookupName='supplier_id'; $lookupType='supplier'; $lookupId='purchaseSupplierSelect';
              $lookupValue=(string)(int)($d['supplier_id']??0) ?: '';
              $lookupLabel=lookupLabelFromList($suppliers??[], $d['supplier_id']??0, 'company_name');
              $lookupRequired=true; $lookupPlaceholder='Type to search supplier…';
              $lookupErrors=$errors['supplier_id']??''; $lookupValueMode='id'; $lookupFilterSelector=''; $lookupExtraClass='';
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
            <label class="form-label">Order Method</label>
            <select class="form-select" name="order_method">
                <?php foreach (['phone'=>'Phone','email'=>'Email','text'=>'Text / SMS','web_portal'=>'Web Portal','sales_rep'=>'Sales Rep','other'=>'Other'] as $val=>$label): ?>
                <option value="<?= $val ?>" <?= $d['order_method']===$val?'selected':'' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2"><label class="form-label">Order Date</label><input type="date" class="form-control" name="order_date" value="<?= e($d['order_date']) ?>"></div>
        <div class="col-md-2"><label class="form-label">Expected Delivery</label><input type="date" class="form-control" name="expected_delivery_date" value="<?= e($d['expected_delivery_date']) ?>"></div>
        <div class="col-md-2">
            <label class="form-label">Status</label>
            <select class="form-select" name="status">
                <?php foreach (($allowedStatuses ?? ['draft']) as $st): ?>
                <option value="<?= e($st) ?>" <?= ($d['status']??'')===$st?'selected':'' ?>><?= e(\App\Models\PurchaseRequest::STATUSES[$st] ?? ucwords(str_replace('_',' ',$st))) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2"><label class="form-label">Payment Terms</label><select class="form-select payment-terms-select" name="payment_terms_code"><?php foreach(\App\Helpers\PaymentTermHelper::OPTIONS as $code=>$term): ?><option value="<?= e($code) ?>" data-days="<?= (int)$term['days'] ?>" <?= ($d['payment_terms_code']??'net_30')===$code?'selected':'' ?>><?= e($term['label']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label">Payment Due</label><input type="date" class="form-control" name="payment_due_date" value="<?= e($d['payment_due_date']??'') ?>"></div>
    </div>
    <div class="row g-3 mt-1">
        <div class="col-md-3"><label class="form-label">Ordered By</label><select class="form-select" name="ordered_by"><option value="">— Select User —</option><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= $d['ordered_by']==$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-3">
            <label class="form-label">Supplier Confirmation File</label>
            <?php if (!empty($pr['supplier_confirmation_file'])): ?><div class="mb-1"><a href="<?= \App\Core\Url::base() ?>/<?= e($pr['supplier_confirmation_file']) ?>" target="_blank" class="text-decoration-none"><i class="bi bi-paperclip me-1"></i>Current confirmation — View</a></div><?php endif; ?>
            <?php
              $saName = 'supplier_confirmation_file';
              $saId = 'pr_edit_supplier_confirmation_file';
              $saAccept = '.pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx';
              $saRequired = false;
              $saAriaLabel = 'Supplier confirmation file';
              require __DIR__ . '/../partials/smart_attachment.php';
            ?>
            <div class="form-text" style="font-size:0.70rem;">Leave empty to keep existing</div>
        </div>
        <div class="col-md-3">
            <label class="form-label">Supplier Invoice File</label>
            <?php if (!empty($pr['supplier_invoice_file'])): ?><div class="mb-1"><a href="<?= \App\Core\Url::base() ?>/<?= e($pr['supplier_invoice_file']) ?>" target="_blank" class="text-decoration-none"><i class="bi bi-paperclip me-1"></i>Current invoice — View</a></div><?php endif; ?>
            <?php
              $saName = 'supplier_invoice_file';
              $saId = 'pr_edit_supplier_invoice_file';
              $saAccept = '.pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx';
              $saRequired = false;
              $saAriaLabel = 'Supplier invoice file';
              require __DIR__ . '/../partials/smart_attachment.php';
            ?>
        </div>
        <div class="col-md-3"><label class="form-label">Notes</label><input type="text" class="form-control" name="notes" value="<?= e($d['notes']) ?>"></div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div class="section-heading mb-0">Request Lines</div>
        <button type="button" class="btn btn-success btn-sm" id="addRowBtn"><i class="bi bi-plus-circle me-1"></i>Add product line</button>
    </div>
    <p class="line-items-hint mb-2"><i class="bi bi-keyboard me-1"></i>Type product → pick → <kbd>Enter</kbd> through fields → adds next line. Rebates reduce net cost on buy lines.</p>
    <div class="table-responsive">
        <table class="table" id="lineItemsTable" data-pharma-line-items="buy" style="min-width:1280px;">
            <thead><tr>
                <th>Product</th><th>Description</th><th>Qty</th><th>Rcvd</th><th>List £</th><th>Invoice £</th><th>Disc %</th><th>Rebate £</th><th>Net £</th><th>VAT</th><th>Line £</th><th></th>
            </tr></thead>
            <tbody id="lineItemsBody">
            <?php foreach ($displayItems as $item):
                $list = (float)($item['list_price'] ?? $item['unit_price'] ?? 0);
                $up = (float)($item['unit_price'] ?? 0);
                $disc = (float)($item['discount_percent'] ?? 0);
                $rebate = (float)($item['rebate_per_unit'] ?? 0);
                $net = \App\Helpers\LineItemHelper::netUnitCost($up, $disc, $rebate);
            ?>
            <tr class="line-item-row">
                <?php $useHiddenProductName = false; include __DIR__ . '/../partials/product_picker_cell.php'; ?>
                <td><input type="text" class="form-control form-control-sm product-name-input field-locked" name="product_name[]" value="<?= e($item['product_name'] ?? '') ?>" readonly tabindex="-1" required></td>
                <td><input type="number" class="form-control form-control-sm qty-ordered" name="quantity_ordered[]" value="<?= e($item['quantity_ordered'] ?? 1) ?>" min="0.01" step="0.01" data-line-focus="1"></td>
                <td><input type="number" class="form-control form-control-sm" name="quantity_received[]" value="<?= e($item['quantity_received'] ?? 0) ?>" min="0" step="0.01" data-line-focus="1"></td>
                <td><input type="number" class="form-control form-control-sm list-price-input field-locked" name="list_price[]" value="<?= e(number_format($list, 2, '.', '')) ?>" readonly tabindex="-1"></td>
                <td><input type="number" class="form-control form-control-sm price-input" name="unit_price[]" value="<?= e(number_format($up, 2, '.', '')) ?>" min="0" step="0.01" data-line-focus="1"></td>
                <td><input type="number" class="form-control form-control-sm discount-input" name="discount_percent[]" value="<?= e($disc) ?>" min="0" max="100" step="0.01" data-line-focus="1"></td>
                <td><input type="number" class="form-control form-control-sm rebate-input" name="rebate_per_unit[]" value="<?= e($rebate) ?>" min="0" step="0.0001" data-line-focus="1"></td>
                <td><input type="number" class="form-control form-control-sm net-cost-input field-locked" name="net_unit_cost_display[]" value="<?= e(number_format($net, 4, '.', '')) ?>" readonly tabindex="-1"></td>
                <td><select class="form-select form-select-sm vat-input" name="vat_rate[]" data-line-focus="1"><option value="0" <?= (float)($item['vat_rate']??20)==0?'selected':'' ?>>0%</option><option value="5" <?= (float)($item['vat_rate']??20)==5?'selected':'' ?>>5%</option><option value="20" <?= (float)($item['vat_rate']??20)==20?'selected':'' ?>>20%</option></select></td>
                <td><input type="number" class="form-control form-control-sm line-total field-locked" value="<?= e(number_format((float)($item['line_total']??0),2,'.','')) ?>" readonly tabindex="-1"></td>
                <td><button type="button" class="btn btn-sm btn-outline-danger remove-row-btn" tabindex="-1"><i class="bi bi-trash"></i></button></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr><td colspan="10" class="text-end fw-semibold">Subtotal:</td><td><input type="text" class="form-control form-control-sm" id="subtotalDisplay" readonly style="background:#f8fafc;font-weight:600;"></td><td></td></tr>
                <tr><td colspan="10" class="text-end fw-semibold">VAT Total:</td><td><input type="text" class="form-control form-control-sm" id="vatTotalDisplay" readonly style="background:#f8fafc;font-weight:600;"></td><td></td></tr>
                <tr><td colspan="10" class="text-end fw-semibold">Effective cost:</td><td><input type="text" class="form-control form-control-sm" id="netCostTotalDisplay" readonly style="background:#e8f5e9;font-weight:600;"></td><td></td></tr>
                <tr><td colspan="10" class="text-end fw-bold" style="color:#1a3c5e;">Grand Total:</td><td><input type="text" class="form-control form-control-sm" id="grandTotalDisplay" readonly style="background:#f0f4f8;font-weight:700;color:#1a3c5e;"></td><td></td></tr>
            </tfoot>
        </table>
    </div>
</div>

<div class="d-flex justify-content-end gap-2 flex-wrap">
    <div class="me-auto" style="min-width:280px;flex:1">
      <?php $partyLabel = 'supplier'; $reasonValue = ($_POST['trade_override_reason'] ?? ''); require __DIR__ . '/../partials/trade_override_fields.php'; ?>
    </div>
    <a href="<?= \App\Core\Url::base() ?>/purchase-request/<?= $id ?>" class="btn btn-outline-secondary align-self-end">Cancel</a>
    <button type="submit" class="btn btn-primary align-self-end"><i class="bi bi-check-circle me-1"></i>Update Purchase Request</button>
</div>
</form>

