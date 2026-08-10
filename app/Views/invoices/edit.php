<?php
use App\Models\Invoice;
$allowedStatuses = $allowedStatuses ?? [(string)($d['status'] ?? 'draft')];
if (!empty($errors['db'])): ?>
<div class="alert alert-danger"><?= e($errors['db']) ?></div>
<?php endif; ?>

<div class="page-header">
    <div>
        <h1>
            <i class="bi bi-pencil-square me-2"></i>
            Edit Invoice
            <span class="text-muted fw-normal ms-1" style="font-size:1.1rem;"><?= e($invoice['invoice_number']) ?></span>
        </h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/invoice">Invoices</a></li>
                <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/invoice/<?= $id ?>"><?= e($invoice['invoice_number']) ?></a></li>
                <li class="breadcrumb-item active">Edit</li>
            </ol>
        </nav>
    </div>
    <a href="<?= \App\Core\Url::base() ?>/invoice/<?= $id ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back
    </a>
</div>

<form method="POST" action="<?= \App\Core\Url::base() ?>/invoice/<?= $id ?>/edit" id="invoiceForm" novalidate>
    <?php csrfField(); ?>

    <div class="form-card mb-3">
        <div class="section-heading">Invoice Details</div>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Supplier <span class="text-danger">*</span></label>
                <?php
                  $lookupName='supplier_id'; $lookupType='supplier'; $lookupId='';
                  $lookupValue=(string)(int)($d['supplier_id']??0) ?: '';
                  $lookupLabel=lookupLabelFromList($suppliers??[], $d['supplier_id']??0, 'company_name');
                  $lookupRequired=true; $lookupPlaceholder='Type to search supplier…';
                  $lookupErrors=$errors['supplier_id']??''; $lookupValueMode='id'; $lookupFilterSelector=''; $lookupExtraClass='';
                  require __DIR__.'/../partials/lookup_picker.php';
                ?>
                <?php if (isset($errors['supplier_id'])): ?>
                <div class="invalid-feedback d-block"><?= e($errors['supplier_id']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-2">
                <label class="form-label">Invoice Date <span class="text-danger">*</span></label>
                <input type="date" class="form-control <?= isset($errors['invoice_date']) ? 'is-invalid' : '' ?>"
                       name="invoice_date" value="<?= e($d['invoice_date']) ?>">
                <?php if (isset($errors['invoice_date'])): ?>
                <div class="invalid-feedback"><?= e($errors['invoice_date']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-2">
                <label class="form-label">Due Date <span class="text-danger">*</span></label>
                <input type="date" class="form-control <?= isset($errors['due_date']) ? 'is-invalid' : '' ?>"
                       name="due_date" value="<?= e($d['due_date']) ?>">
                <?php if (isset($errors['due_date'])): ?>
                <div class="invalid-feedback"><?= e($errors['due_date']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-2">
                <label class="form-label">Status</label>
                <select class="form-select <?= isset($errors['status']) ? 'is-invalid' : '' ?>" name="status">
                    <?php foreach ($allowedStatuses as $st): ?>
                    <option value="<?= e($st) ?>" <?= $d['status'] === $st ? 'selected' : '' ?>>
                        <?= e(Invoice::STATUSES[$st] ?? ucfirst($st)) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['status'])): ?>
                <div class="invalid-feedback"><?= e($errors['status']) ?></div>
                <?php endif; ?>
                <div class="form-text">Illegal jumps blocked — use Advance on the view.</div>
            </div>
            <div class="col-md-2">
                <label class="form-label">Notes</label>
                <input type="text" class="form-control" name="notes"
                       value="<?= e($d['notes']) ?>" maxlength="500">
            </div>
        </div>
    </div>

    <div class="form-card mb-3">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div class="section-heading mb-0">Line Items</div>
            <button type="button" class="btn btn-success btn-sm" id="addRowBtn">
                <i class="bi bi-plus-circle me-1"></i>Add Row
            </button>
        </div>

        <?php if (isset($errors['items'])): ?>
        <div class="alert alert-danger py-2 mb-3"><?= e($errors['items']) ?></div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table" id="lineItemsTable" style="min-width:700px;">
                <thead>
                    <tr>
                        <th style="width:35%;">Product / Description</th>
                        <th style="width:10%;">Qty</th>
                        <th style="width:15%;">Unit Price (£)</th>
                        <th style="width:12%;">VAT Rate</th>
                        <th style="width:15%;">Line Total (£)</th>
                        <th style="width:5%;"></th>
                    </tr>
                </thead>
                <tbody id="lineItemsBody">
                <?php foreach ($itemsToRender as $item): ?>
                <tr class="line-item-row">
                    <td>
                        <input type="text" class="form-control form-control-sm" name="product_name[]"
                               value="<?= e($item['product_name'] ?? '') ?>"
                               placeholder="Product name">
                    </td>
                    <td>
                        <input type="number" class="form-control form-control-sm qty-input" name="quantity[]"
                               value="<?= e($item['quantity'] ?? 1) ?>" min="0.01" step="0.01">
                    </td>
                    <td>
                        <input type="number" class="form-control form-control-sm price-input" name="unit_price[]"
                               value="<?= e(number_format((float)($item['unit_price']??0),2,'.','')) ?>"
                               min="0" step="0.01">
                    </td>
                    <td>
                        <select class="form-select form-select-sm vat-input" name="vat_rate[]">
                            <option value="0"  <?= (float)($item['vat_rate']??20)==0  ? 'selected':'' ?>>0%</option>
                            <option value="5"  <?= (float)($item['vat_rate']??20)==5  ? 'selected':'' ?>>5%</option>
                            <option value="20" <?= (float)($item['vat_rate']??20)==20 ? 'selected':'' ?>>20%</option>
                        </select>
                    </td>
                    <td>
                        <input type="number" class="form-control form-control-sm line-total" name="line_total_display[]"
                               value="<?= e(number_format((float)($item['line_total']??0),2,'.','')) ?>"
                               readonly style="background:#f8fafc;">
                    </td>
                    <td>
                        <button type="button" class="btn btn-sm btn-outline-danger remove-row-btn">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" class="text-end fw-semibold" style="font-size:0.85rem;">Subtotal:</td>
                        <td><input type="text" class="form-control form-control-sm" id="subtotalDisplay" readonly style="background:#f8fafc;font-weight:600;"></td>
                        <td></td>
                    </tr>
                    <tr>
                        <td colspan="4" class="text-end fw-semibold" style="font-size:0.85rem;">VAT Total:</td>
                        <td><input type="text" class="form-control form-control-sm" id="vatTotalDisplay" readonly style="background:#f8fafc;font-weight:600;"></td>
                        <td></td>
                    </tr>
                    <tr>
                        <td colspan="4" class="text-end fw-bold" style="font-size:1rem;color:#1a3c5e;">Grand Total (£):</td>
                        <td><input type="text" class="form-control form-control-sm" id="grandTotalDisplay" readonly style="background:#f0f4f8;font-weight:700;font-size:1rem;color:#1a3c5e;border-color:#1a3c5e;"></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center">
        <small class="text-muted">
            <i class="bi bi-clock me-1"></i>Last updated: <?= e($invoice['updated_at']) ?>
        </small>
        <div class="d-flex gap-2">
            <a href="<?= \App\Core\Url::base() ?>/invoice/<?= $id ?>" class="btn btn-outline-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-circle me-1"></i>Save Changes
            </button>
        </div>
    </div>
</form>

<script>
(function () {
    var tbody = document.getElementById('lineItemsBody');
    function rowHTML() {
        return '<tr class="line-item-row">'
            + '<td><input type="text" class="form-control form-control-sm" name="product_name[]" placeholder="Product name"></td>'
            + '<td><input type="number" class="form-control form-control-sm qty-input" name="quantity[]" value="1" min="0.01" step="0.01"></td>'
            + '<td><input type="number" class="form-control form-control-sm price-input" name="unit_price[]" value="0.00" min="0" step="0.01"></td>'
            + '<td><select class="form-select form-select-sm vat-input" name="vat_rate[]"><option value="0">0%</option><option value="5">5%</option><option value="20" selected>20%</option></select></td>'
            + '<td><input type="number" class="form-control form-control-sm line-total" name="line_total_display[]" value="0.00" readonly style="background:#f8fafc;"></td>'
            + '<td><button type="button" class="btn btn-sm btn-outline-danger remove-row-btn"><i class="bi bi-trash"></i></button></td>'
            + '</tr>';
    }
    document.getElementById('addRowBtn').addEventListener('click', function () {
        tbody.insertAdjacentHTML('beforeend', rowHTML());
        bindRow(tbody.lastElementChild);
        recalcAll();
    });
    function calcRow(row) {
        var qty   = parseFloat(row.querySelector('.qty-input').value)  || 0;
        var price = parseFloat(row.querySelector('.price-input').value) || 0;
        row.querySelector('.line-total').value = (Math.round(qty * price * 100) / 100).toFixed(2);
    }
    function recalcAll() {
        var rows = tbody.querySelectorAll('.line-item-row');
        var subtotal = 0, vatTotal = 0;
        rows.forEach(function (row) {
            calcRow(row);
            var lt = parseFloat(row.querySelector('.line-total').value) || 0;
            var vr = parseFloat(row.querySelector('.vat-input').value)  || 0;
            subtotal += lt;
            vatTotal += Math.round(lt * (vr / 100) * 100) / 100;
        });
        var grand = Math.round((subtotal + vatTotal) * 100) / 100;
        document.getElementById('subtotalDisplay').value   = subtotal.toFixed(2);
        document.getElementById('vatTotalDisplay').value   = vatTotal.toFixed(2);
        document.getElementById('grandTotalDisplay').value = grand.toFixed(2);
    }
    function bindRow(row) {
        row.querySelector('.qty-input').addEventListener('input', recalcAll);
        row.querySelector('.price-input').addEventListener('input', recalcAll);
        row.querySelector('.vat-input').addEventListener('change', recalcAll);
        row.querySelector('.remove-row-btn').addEventListener('click', function () {
            if (tbody.querySelectorAll('.line-item-row').length <= 1) { alert('At least one line item required.'); return; }
            row.remove(); recalcAll();
        });
    }
    tbody.querySelectorAll('.line-item-row').forEach(bindRow);
    recalcAll();
})();
</script>
