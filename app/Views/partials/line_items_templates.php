<?php
/**
 * HTML templates for PharmaUI.lineItems — cloned when adding rows.
 * Modes: buy | sell | receiving | invoice
 */
?>
<template id="pharma-line-tpl-buy">
<tr class="line-item-row">
  <td class="line-product-cell">
    <input type="hidden" name="product_id[]" class="product-id-input" value="">
    <div class="product-picker position-relative">
      <input type="text" class="form-control form-control-sm product-picker-input" placeholder="Type product name or SKU…" autocomplete="off" data-line-focus="1">
      <div class="product-picker-dropdown" hidden></div>
    </div>
  </td>
  <td><input type="text" class="form-control form-control-sm product-name-input field-locked" name="product_name[]" readonly tabindex="-1" required></td>
  <td><input type="number" class="form-control form-control-sm qty-ordered" name="quantity_ordered[]" value="1" min="0.01" step="0.01" data-line-focus="1"></td>
  <td><input type="number" class="form-control form-control-sm field-locked" name="quantity_received[]" value="0" min="0" step="0.01" readonly tabindex="-1"></td>
  <td><input type="number" class="form-control form-control-sm list-price-input field-locked" name="list_price[]" value="0.00" min="0" step="0.01" readonly tabindex="-1" title="Catalogue / list price from product master"></td>
  <td><input type="number" class="form-control form-control-sm price-input" name="unit_price[]" value="0.00" min="0" step="0.01" data-line-focus="1" title="Supplier invoice price on this line"></td>
  <td><input type="number" class="form-control form-control-sm discount-input" name="discount_percent[]" value="0" min="0" max="100" step="0.01" data-line-focus="1" title="Line discount %"></td>
  <td><input type="number" class="form-control form-control-sm rebate-input" name="rebate_per_unit[]" value="0" min="0" step="0.0001" data-line-focus="1" title="Expected rebate per unit (e.g. month-end)"></td>
  <td><input type="number" class="form-control form-control-sm net-cost-input field-locked" name="net_unit_cost_display[]" value="0.0000" readonly tabindex="-1" title="Effective cost after discount &amp; rebate"></td>
  <td>
    <select class="form-select form-select-sm vat-input" name="vat_rate[]" data-line-focus="1">
      <option value="0">0%</option><option value="5">5%</option><option value="20" selected>20%</option>
    </select>
  </td>
  <td><input type="number" class="form-control form-control-sm line-total field-locked" value="0.00" readonly tabindex="-1"></td>
  <td><button type="button" class="btn btn-sm btn-outline-danger remove-row-btn" tabindex="-1"><i class="bi bi-trash"></i></button></td>
</tr>
</template>

<template id="pharma-line-tpl-sell">
<article class="line-item-row trade-line-ui-line" data-has-product="0">
  <div class="trade-line-ui-grid trade-line-ui-grid--so">
    <div class="trade-line-ui-field trade-line-ui-field--product">
      <label class="form-label trade-line-ui-field-label">Product</label>
      <div class="trade-line-ui-search">
        <div class="line-product-cell trade-line-ui-picker-cell">
          <input type="hidden" name="product_id[]" class="product-id-input" value="">
          <div class="product-picker position-relative">
            <input type="text" class="form-control form-control-sm product-picker-input" placeholder="Type product name or SKU…" autocomplete="off" data-line-focus="1">
            <div class="product-picker-dropdown" hidden></div>
          </div>
          <input type="hidden" name="product_name[]" class="product-name-hidden" value="">
        </div>
      </div>
      <div class="trade-line-ui-selected" hidden>
        <p class="trade-line-ui-name"></p>
        <div class="trade-line-ui-sku">
          <span class="trade-line-ui-sku-text"></span>
          <button type="button" class="trade-line-ui-change-product btn btn-link btn-sm p-0">Change</button>
        </div>
      </div>
    </div>
    <div class="trade-line-ui-field trade-line-ui-field--batch">
      <label class="form-label trade-line-ui-field-label">Batch</label>
      <select class="form-select form-select-sm batch-select" name="batch_id[]" data-line-focus="1"><option value="">— No batch —</option></select>
      <div class="form-text batch-info" style="font-size:0.68rem;"></div>
    </div>
    <div class="trade-line-ui-field trade-line-ui-field--expiry">
      <label class="form-label trade-line-ui-field-label">Expiry</label>
      <input type="text" class="form-control form-control-sm field-locked trade-line-ui-expiry-display" value="" readonly tabindex="-1">
    </div>
    <div class="trade-line-ui-field trade-line-ui-field--avail">
      <label class="form-label trade-line-ui-field-label">Avail.</label>
      <input type="text" class="form-control form-control-sm field-locked trade-line-ui-available-display" value="" readonly tabindex="-1">
    </div>
    <div class="trade-line-ui-field trade-line-ui-field--qty">
      <label class="form-label trade-line-ui-field-label">Qty</label>
      <input type="number" class="form-control form-control-sm qty-input" name="quantity_requested[]" value="1" min="0.01" step="0.01" data-line-focus="1">
      <input type="hidden" name="quantity_reserved[]" value="0">
      <input type="hidden" name="quantity_dispatched[]" value="0">
    </div>
    <div class="trade-line-ui-field trade-line-ui-field--rate">
      <label class="form-label trade-line-ui-field-label">Sell rate £</label>
      <input type="number" class="form-control form-control-sm price-input" name="unit_price[]" value="0.00" min="0" step="0.01" data-line-focus="1" title="Actual sell price on this order">
    </div>
    <div class="trade-line-ui-field trade-line-ui-field--vat">
      <label class="form-label trade-line-ui-field-label">VAT</label>
      <select class="form-select form-select-sm vat-input" name="vat_rate[]" data-line-focus="1">
        <option value="0">0%</option><option value="5">5%</option><option value="20" selected>20%</option>
      </select>
    </div>
    <div class="trade-line-ui-field trade-line-ui-field--total">
      <label class="form-label trade-line-ui-field-label">Total £</label>
      <input type="number" class="form-control form-control-sm line-total field-locked" value="0.00" readonly tabindex="-1">
    </div>
    <div class="trade-line-ui-field trade-line-ui-field--actions">
      <span class="trade-line-ui-field-label" aria-hidden="true">&nbsp;</span>
      <div class="trade-line-ui-actions">
        <button type="button" class="btn btn-outline-secondary btn-sm trade-line-ui-more-btn" aria-expanded="false" title="More options" aria-label="More options"><i class="bi bi-sliders" aria-hidden="true"></i></button>
        <button type="button" class="btn btn-sm btn-outline-danger remove-row-btn" tabindex="-1" title="Remove line" aria-label="Remove line"><i class="bi bi-trash" aria-hidden="true"></i></button>
      </div>
    </div>
  </div>
  <div class="trade-line-ui-more" hidden>
    <div class="trade-line-ui-more-grid">
      <div class="trade-line-ui-field">
        <label class="form-label trade-line-ui-field-label">Margin</label>
        <span class="trade-line-ui-status" data-margin-badge>Margin £0.00/unit</span>
      </div>
      <div class="trade-line-ui-field">
        <label class="form-label trade-line-ui-field-label">Discount %</label>
        <input type="number" class="form-control form-control-sm discount-input" name="discount_percent[]" value="0" min="0" max="100" step="0.01" data-line-focus="1">
      </div>
      <div class="trade-line-ui-field">
        <label class="form-label trade-line-ui-field-label">Notes</label>
        <input type="text" class="form-control form-control-sm" name="item_notes[]" placeholder="Optional" data-line-focus="1">
      </div>
      <div class="trade-line-ui-field">
        <label class="form-label trade-line-ui-field-label">List price £</label>
        <input type="number" class="form-control form-control-sm list-price-input field-locked" name="list_price[]" value="0.00" readonly tabindex="-1" title="List selling price">
      </div>
      <div class="trade-line-ui-field">
        <label class="form-label trade-line-ui-field-label">Cost £</label>
        <input type="number" class="form-control form-control-sm cost-basis-input field-locked" name="cost_basis[]" value="0.00" readonly tabindex="-1" title="Buy-side cost basis">
      </div>
      <div class="trade-line-ui-field">
        <label class="form-label trade-line-ui-field-label">Rebate £</label>
        <input type="number" class="form-control form-control-sm rebate-input" name="rebate_per_unit[]" value="0" min="0" step="0.0001" data-line-focus="1" title="Buy rebate allocated to this line">
      </div>
      <div class="trade-line-ui-field">
        <label class="form-label trade-line-ui-field-label">Margin/u £</label>
        <input type="number" class="form-control form-control-sm net-margin-input field-locked" name="net_unit_cost_display[]" value="0.0000" readonly tabindex="-1" title="Margin per unit after discount vs net cost">
      </div>
    </div>
  </div>
</article>
</template>

<template id="pharma-line-tpl-receiving">
<tr class="line-item-row">
  <td><input type="number" class="form-control form-control-sm field-locked" name="purchase_request_item_id[]" value="0" style="font-size:0.75rem;" readonly tabindex="-1"></td>
  <td class="line-product-cell">
    <input type="hidden" name="product_id[]" class="product-id-input" value="">
    <div class="product-picker position-relative">
      <input type="text" class="form-control form-control-sm product-picker-input" placeholder="Type product…" autocomplete="off" data-line-focus="1">
      <div class="product-picker-dropdown" hidden></div>
    </div>
    <input type="hidden" name="product_name[]" class="product-name-hidden" value="">
  </td>
  <td><input type="text" class="form-control form-control-sm" name="batch_number[]" placeholder="e.g. BATCH-2026-001" required data-line-focus="1"></td>
  <td><input type="date" class="form-control form-control-sm" name="expiry_date[]" required data-line-focus="1"></td>
  <td><input type="number" class="form-control form-control-sm field-locked" name="quantity_ordered[]" value="1" readonly tabindex="-1"></td>
  <td><input type="number" class="form-control form-control-sm qty-received" name="quantity_received[]" value="1" min="0.01" step="0.01" data-line-focus="1"></td>
  <td><input type="number" class="form-control form-control-sm qty-accepted" name="quantity_accepted[]" value="1" min="0" step="0.01" data-line-focus="1"></td>
  <td>
    <input type="number" class="form-control form-control-sm qty-rejected" name="quantity_rejected[]" value="0" min="0" step="0.01" data-line-focus="1">
    <input type="text" class="form-control form-control-sm mt-1" name="rejection_reason[]" placeholder="Reason" style="font-size:0.70rem;" data-line-focus="1">
  </td>
  <td><input type="text" class="form-control form-control-sm" name="storage_location[]" value="Ambient Shelf A1" data-line-focus="1"></td>
  <td><input type="text" class="form-control form-control-sm" name="item_notes[]" placeholder="Optional" data-line-focus="1"></td>
  <td><button type="button" class="btn btn-sm btn-outline-danger remove-row-btn" tabindex="-1"><i class="bi bi-trash"></i></button></td>
</tr>
</template>

<template id="pharma-line-tpl-invoice">
<tr class="line-item-row">
  <td class="line-product-cell">
    <input type="hidden" name="product_id[]" class="product-id-input" value="">
    <div class="product-picker position-relative">
      <input type="text" class="form-control form-control-sm product-picker-input" placeholder="Type product or description…" autocomplete="off" data-line-focus="1">
      <div class="product-picker-dropdown" hidden></div>
    </div>
  </td>
  <td><input type="text" class="form-control form-control-sm product-name-input" name="product_name[]" required data-line-focus="1"></td>
  <td><input type="number" class="form-control form-control-sm qty-input" name="quantity[]" value="1" min="0.01" step="0.01" data-line-focus="1"></td>
  <td><input type="number" class="form-control form-control-sm list-price-input field-locked" name="list_price[]" value="0.00" readonly tabindex="-1"></td>
  <td><input type="number" class="form-control form-control-sm price-input" name="unit_price[]" value="0.00" min="0" step="0.01" data-line-focus="1"></td>
  <td><input type="number" class="form-control form-control-sm discount-input" name="discount_percent[]" value="0" min="0" max="100" step="0.01" data-line-focus="1"></td>
  <td><input type="number" class="form-control form-control-sm rebate-input" name="rebate_per_unit[]" value="0" min="0" step="0.0001" data-line-focus="1"></td>
  <td><input type="number" class="form-control form-control-sm net-cost-input field-locked" name="net_unit_cost_display[]" value="0.0000" readonly tabindex="-1"></td>
  <td>
    <select class="form-select form-select-sm vat-input" name="vat_rate[]" data-line-focus="1">
      <option value="0">0%</option><option value="5">5%</option><option value="20" selected>20%</option>
    </select>
  </td>
  <td><input type="number" class="form-control form-control-sm line-total field-locked" value="0.00" readonly tabindex="-1"></td>
  <td><button type="button" class="btn btn-sm btn-outline-danger remove-row-btn" tabindex="-1"><i class="bi bi-trash"></i></button></td>
</tr>
</template>

<template id="pharma-line-tpl-trade">
<article class="line-item-row trade-line-ui-line" data-has-product="0">
  <div class="trade-line-ui-grid trade-line-ui-grid--si">
    <div class="trade-line-ui-field trade-line-ui-field--product">
      <label class="form-label trade-line-ui-field-label">Product</label>
      <div class="trade-line-ui-search">
        <div class="line-product-cell">
          <input type="hidden" name="product_id[]" class="product-id-input">
          <div class="product-picker position-relative">
            <input name="product_name[]" class="form-control form-control-sm product-picker-input" placeholder="Type name or SKU…" autocomplete="off" data-line-focus="1" required>
            <div class="product-picker-dropdown" hidden></div>
          </div>
        </div>
      </div>
      <div class="trade-line-ui-selected" hidden>
        <p class="trade-line-ui-name"></p>
        <div class="trade-line-ui-sku">
          <span class="trade-line-ui-sku-text"></span>
          <button type="button" class="trade-line-ui-change-product btn btn-link btn-sm p-0">Change</button>
        </div>
      </div>
    </div>
    <div class="trade-line-ui-field trade-line-ui-field--qty">
      <label class="form-label trade-line-ui-field-label">Qty</label>
      <input type="number" name="quantity[]" class="form-control form-control-sm qty-input" value="1" min=".01" step=".01" data-line-focus="1">
    </div>
    <div class="trade-line-ui-field trade-line-ui-field--batch">
      <label class="form-label trade-line-ui-field-label">Batch no.</label>
      <select name="batch_mode[]" class="form-select form-select-sm batch-mode-select mb-1" data-line-focus="1">
        <option value="pending">Pending / not known</option>
        <option value="stock">In stock — select</option>
        <option value="manual">Enter manually</option>
      </select>
      <select name="stock_batch_id[]" class="form-select form-select-sm stock-batch-select" data-line-focus="1" hidden><option value="">— Select batch —</option></select>
      <input name="batch_number[]" class="form-control form-control-sm manual-batch-input" placeholder="Batch number" data-line-focus="1" hidden>
    </div>
    <div class="trade-line-ui-field trade-line-ui-field--expiry">
      <label class="form-label trade-line-ui-field-label">Expiry</label>
      <input type="date" name="expiry_date[]" class="form-control form-control-sm expiry-input field-locked" data-line-focus="1" readonly tabindex="-1">
    </div>
    <div class="trade-line-ui-field trade-line-ui-field--rate">
      <label class="form-label trade-line-ui-field-label">Purchase rate £</label>
      <input type="number" name="rate[]" class="form-control form-control-sm rate-input" min="0" step=".0001" value="0" data-line-focus="1">
    </div>
    <div class="trade-line-ui-field trade-line-ui-field--vat">
      <label class="form-label trade-line-ui-field-label">VAT</label>
      <select name="vat_rate[]" class="form-select form-select-sm vat-input" data-line-focus="1"><option value="0">0%</option><option value="5">5%</option><option value="20" selected>20%</option></select>
    </div>
    <div class="trade-line-ui-field trade-line-ui-field--total">
      <label class="form-label trade-line-ui-field-label">Total £</label>
      <input class="form-control form-control-sm line-total field-locked" value="0.00" readonly tabindex="-1">
    </div>
    <div class="trade-line-ui-field trade-line-ui-field--actions">
      <span class="trade-line-ui-field-label" aria-hidden="true">&nbsp;</span>
      <div class="trade-line-ui-actions">
        <button type="button" class="btn btn-outline-secondary btn-sm trade-line-ui-more-btn" aria-expanded="false" title="More options" aria-label="More options"><i class="bi bi-sliders" aria-hidden="true"></i></button>
        <button type="button" class="btn btn-sm btn-outline-danger remove-row-btn" tabindex="-1" title="Remove line" aria-label="Remove line"><i class="bi bi-trash" aria-hidden="true"></i></button>
      </div>
    </div>
  </div>
  <div class="trade-line-ui-more" hidden>
    <div class="trade-line-ui-more-grid">
      <div class="trade-line-ui-field">
        <label class="form-label trade-line-ui-field-label">Disc %</label>
        <input type="number" name="discount_percent[]" class="form-control form-control-sm discount-input" min="0" max="100" step=".01" value="0" data-line-focus="1">
      </div>
      <div class="trade-line-ui-field">
        <label class="form-label trade-line-ui-field-label">Disc/Rebate £</label>
        <input type="number" name="discount_rebate_per_unit[]" class="form-control form-control-sm adjustment-input" min="0" step=".0001" value="0" data-line-focus="1">
      </div>
      <div class="trade-line-ui-field">
        <label class="form-label trade-line-ui-field-label">VAT £</label>
        <input class="form-control form-control-sm vat-amount field-locked" value="0.00" readonly tabindex="-1">
      </div>
      <div class="trade-line-ui-field">
        <label class="form-label trade-line-ui-field-label">Notes</label>
        <input name="item_notes[]" class="form-control form-control-sm" data-line-focus="1">
      </div>
    </div>
  </div>
</article>
</template>
