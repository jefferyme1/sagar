<?php
/** Product typeahead cell — shared across line-item tables and trade-line UI. */
$pid = (int)($item['product_id'] ?? 0);
$pickerLabel = trim((string)($item['picker_label'] ?? ''));
if ($pickerLabel === '' && $pid) {
    $pickerLabel = trim((string)($item['product_name'] ?? $item['pn'] ?? ''));
}
$pname = trim((string)($item['product_name'] ?? $item['pn'] ?? ''));
$hiddenName = !empty($useHiddenProductName);
$asTradeLineUi = !empty($tradeLineUiPicker);
?>
<?php if ($asTradeLineUi): ?>
<div class="line-product-cell trade-line-ui-picker-cell">
<?php else: ?>
<td class="line-product-cell">
<?php endif; ?>
  <input type="hidden" name="product_id[]" class="product-id-input" value="<?= $pid ?>">
  <div class="product-picker position-relative">
    <input type="text" class="form-control form-control-sm product-picker-input" value="<?= e($pickerLabel) ?>" placeholder="Type product name or SKU…" autocomplete="off" data-line-focus="1">
    <div class="product-picker-dropdown" hidden></div>
  </div>
  <?php if ($hiddenName): ?>
  <input type="hidden" name="product_name[]" class="product-name-hidden" value="<?= e($pname) ?>">
  <?php endif; ?>
<?php if ($asTradeLineUi): ?>
</div>
<?php else: ?>
</td>
<?php endif; ?>
