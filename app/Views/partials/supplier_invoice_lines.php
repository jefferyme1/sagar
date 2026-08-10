<div class="form-card mb-3">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div class="section-heading mb-0">Supplier Invoice Lines</div>
    <button type="button" class="btn btn-success btn-sm" id="addRowBtn"><i class="bi bi-plus-circle me-1"></i>Add product line</button>
  </div>
  <p class="line-items-hint">Type product/SKU and use <kbd>Enter</kbd> through price, discount, rebate and VAT. Net cost includes rebate.</p>
  <?php if (isset($errors['items'])): ?><div class="alert alert-danger"><?= e($errors['items']) ?></div><?php endif; ?>
  <div class="table-responsive">
    <table class="table" id="lineItemsTable" data-pharma-line-items="buy" style="min-width:1280px;">
      <thead><tr><th>Product</th><th>Description</th><th>Qty</th><th>Matched</th><th>List £</th><th>Invoice £</th><th>Disc %</th><th>Rebate £</th><th>Net £</th><th>VAT</th><th>Line £</th><th></th></tr></thead>
      <tbody id="lineItemsBody">
      <?php foreach ($displayItems as $item):
        $up=(float)($item['unit_price']??0); $disc=(float)($item['discount_percent']??0);
        $rebate=(float)($item['rebate_per_unit']??0);
      ?>
        <tr class="line-item-row">
          <?php $useHiddenProductName=false; include __DIR__.'/product_picker_cell.php'; ?>
          <td><input name="product_name[]" class="form-control form-control-sm product-name-input field-locked" value="<?= e($item['product_name']??'') ?>" readonly tabindex="-1"></td>
          <td><input type="number" name="quantity_ordered[]" class="form-control form-control-sm qty-ordered" value="<?= e($item['quantity_ordered']??$item['quantity']??1) ?>" min=".01" step=".01" data-line-focus="1"></td>
          <td><input type="number" name="quantity_received[]" class="form-control form-control-sm field-locked" value="<?= e($item['quantity_received']??0) ?>" readonly tabindex="-1"></td>
          <td><input type="number" name="list_price[]" class="form-control form-control-sm list-price-input field-locked" value="<?= e($item['list_price']??$up) ?>" readonly tabindex="-1"></td>
          <td><input type="number" name="unit_price[]" class="form-control form-control-sm price-input" value="<?= e($up) ?>" min="0" step=".01" data-line-focus="1"></td>
          <td><input type="number" name="discount_percent[]" class="form-control form-control-sm discount-input" value="<?= e($disc) ?>" min="0" max="100" step=".01" data-line-focus="1"></td>
          <td><input type="number" name="rebate_per_unit[]" class="form-control form-control-sm rebate-input" value="<?= e($rebate) ?>" min="0" step=".0001" data-line-focus="1"></td>
          <td><input class="form-control form-control-sm net-cost-input field-locked" value="<?= e(number_format(\App\Helpers\LineItemHelper::netUnitCost($up,$disc,$rebate),4,'.','')) ?>" readonly tabindex="-1"></td>
          <td><select name="vat_rate[]" class="form-select form-select-sm vat-input" data-line-focus="1"><?php $vr=(float)($item['vat_rate']??20); ?><option value="0" <?= $vr==0?'selected':'' ?>>0%</option><option value="5" <?= $vr==5?'selected':'' ?>>5%</option><option value="20" <?= $vr==20?'selected':'' ?>>20%</option></select></td>
          <td><input class="form-control form-control-sm line-total field-locked" value="<?= e($item['line_total']??0) ?>" readonly tabindex="-1"></td>
          <td><button type="button" class="btn btn-sm btn-outline-danger remove-row-btn" tabindex="-1"><i class="bi bi-trash"></i></button></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr><td colspan="10" class="text-end">Net:</td><td><input id="subtotalDisplay" class="form-control form-control-sm" readonly></td><td></td></tr>
        <tr><td colspan="10" class="text-end">VAT:</td><td><input id="vatTotalDisplay" class="form-control form-control-sm" readonly></td><td></td></tr>
        <tr><td colspan="10" class="text-end fw-bold">Gross:</td><td><input id="grandTotalDisplay" class="form-control form-control-sm fw-bold" readonly></td><td></td></tr>
      </tfoot>
    </table>
  </div>
</div>
