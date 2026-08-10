<?php
$tradeBatches = [];
try {
    $batchRows = \App\Core\Database::connection()->query(
        "SELECT id, product_id, batch_number, expiry_date, quantity_available, site
         FROM stock_batches
         WHERE status='available' AND quantity_available>0
         ORDER BY expiry_date ASC LIMIT 750"
    )->fetchAll();
    foreach ($batchRows as $b) {
        $tradeBatches[(string)(int)$b['product_id']][] = [
            'id'=>(int)$b['id'], 'batch_number'=>$b['batch_number'],
            'expiry_date'=>$b['expiry_date'], 'quantity_available'=>(float)$b['quantity_available'],
            'site'=>$b['site'] ?? '',
        ];
    }
} catch (\Throwable $e) {
}
$tradeBatchJson = htmlspecialchars(json_encode($tradeBatches, JSON_HEX_APOS | JSON_HEX_QUOT) ?: '{}', ENT_QUOTES, 'UTF-8');
$isBuySide = (($tradeRateSource ?? 'selling') === 'cost');
$rateLabel = $isBuySide ? 'Purchase rate £' : 'Selling rate £';
$totalLabel = 'Total £';
$gridMod = $isBuySide ? 'trade-line-ui-grid--si' : 'trade-line-ui-grid--ci';
$tradeInvoiceType = (string)($tradeInvoiceType ?? '');
$tradeDeferBatch = $tradeDeferBatch ?? ($tradeInvoiceType === 'proforma');
$composeDesc = static function (array $item): string {
    $name = trim((string)($item['product_name'] ?? $item['pn'] ?? ''));
    $strength = trim((string)($item['strength'] ?? ''));
    $form = trim((string)($item['form'] ?? ''));
    $pack = trim((string)($item['pack_size'] ?? ''));
    $parts = array_values(array_filter([$name, $strength, $form], static fn($p) => $p !== ''));
    $desc = implode(' ', $parts);
    if ($pack !== '') {
        $desc .= ($desc !== '' ? ' ' : '') . '(' . $pack . ')';
    }
    return $desc;
};
?>
<div class="form-card mb-3 trade-line-ui<?= $tradeDeferBatch ? ' trade-line-ui--proforma' : '' ?>">
  <div class="d-flex justify-content-between align-items-center mb-2 trade-line-ui-section-head">
    <div class="section-heading mb-0">Products</div>
    <button type="button" class="btn btn-success btn-sm" id="addRowBtn"><i class="bi bi-plus-circle me-1"></i>Add product</button>
  </div>
  <?php if ($tradeDeferBatch): ?>
  <div class="alert alert-info py-2 small mb-2">
    <strong>Proforma:</strong> batch number and expiry are <em>not</em> required here.
    They come from Goods Receiving or stock allocation later. Leave batch as <strong>Pending</strong> unless you already know the stock.
  </div>
  <?php endif; ?>
  <p class="line-items-hint">
    Type a product and choose the suggestion.
    <?php if ($isBuySide): ?>
      Enter <strong>Invoice qty</strong> (billed) and <strong>Received qty</strong> (arrived). Short/over with a reason posts to Goods Receiving — no double entry.
    <?php elseif ($tradeDeferBatch): ?>
      Batch defaults to <strong>Pending / not known</strong> for proforma.
    <?php else: ?>
      For batch choose <strong>In stock</strong>, <strong>Enter manually</strong>, or <strong>Pending</strong>.
    <?php endif; ?>
    Press <kbd>Enter</kbd> to move to the next editable field.
  </p>
  <?php if (isset($errors['items'])): ?><div class="alert alert-danger py-2"><?= e($errors['items']) ?></div><?php endif; ?>

  <div id="lineItemsTable" class="trade-line-ui-root"
       data-pharma-line-items="trade"
       data-rate-source="<?= e($tradeRateSource ?? 'selling') ?>"
       data-batches-json="<?= $tradeBatchJson ?>"
       <?= $tradeDeferBatch ? 'data-defer-batch="1"' : '' ?>>
    <div id="lineItemsBody" class="trade-line-ui-body">
    <?php foreach ($displayItems as $item):
      $rate=(float)($item['rate'] ?? $item['unit_price'] ?? 0);
      $discount=(float)($item['discount_percent'] ?? 0);
      $adjust=(float)($item['discount_rebate_per_unit'] ?? $item['rebate_per_unit'] ?? 0);
      $qty=(float)($item['quantity'] ?? $item['qty'] ?? 1);
      $effective=max(0,$rate*(1-$discount/100)-$adjust);
      $net=(float)($item['line_total'] ?? round($qty*$effective,2));
      $vatRate=(float)($item['vat_rate'] ?? 20);
      $vatAmount=(float)($item['vat_amount'] ?? round($net*$vatRate/100,2));
      $mode=$item['batch_mode'] ?? (!empty($item['stock_batch_id'])?'stock':(!empty($item['batch_number'])?'manual':'pending'));
      if ($tradeDeferBatch && empty($item['stock_batch_id']) && empty($item['batch_number'])) {
          $mode = 'pending';
      }
      $pid=(int)($item['product_id'] ?? 0);
      $selectedBatch=(int)($item['stock_batch_id'] ?? $item['batch_id'] ?? 0);
      $storedName = trim((string)($item['product_name'] ?? $item['pn'] ?? ''));
      $sku = trim((string)($item['sku'] ?? ''));
      $composed = $composeDesc($item);
      $hasProduct = $pid > 0 || $storedName !== '';
    ?>
      <article class="line-item-row trade-line-ui-line" data-has-product="<?= $hasProduct ? '1' : '0' ?>">
        <div class="trade-line-ui-grid <?= e($gridMod) ?>">
          <div class="trade-line-ui-field trade-line-ui-field--product">
            <label class="form-label trade-line-ui-field-label">Product</label>
            <div class="trade-line-ui-search"<?= $hasProduct ? ' hidden' : '' ?>>
              <div class="line-product-cell">
                <input type="hidden" name="product_id[]" class="product-id-input" value="<?= $pid ?>">
                <div class="product-picker position-relative">
                  <input name="product_name[]" class="form-control form-control-sm product-picker-input"
                         value="<?= e($storedName) ?>"
                         placeholder="Type name or SKU…" autocomplete="off" data-line-focus="1" required>
                  <div class="product-picker-dropdown" hidden></div>
                </div>
              </div>
            </div>
            <div class="trade-line-ui-selected"<?= $hasProduct ? '' : ' hidden' ?>>
              <p class="trade-line-ui-name"><?= e($composed !== '' ? $composed : $storedName) ?></p>
              <div class="trade-line-ui-sku">
                <span class="trade-line-ui-sku-text"><?php if ($sku !== ''): ?>SKU: <?= e($sku) ?><?php endif; ?></span>
                <button type="button" class="trade-line-ui-change-product btn btn-link btn-sm p-0">Change</button>
              </div>
            </div>
          </div>
          <div class="trade-line-ui-field trade-line-ui-field--qty">
            <label class="form-label trade-line-ui-field-label"><?= $isBuySide ? 'Invoice qty' : 'Qty' ?></label>
            <input type="number" name="quantity[]" class="form-control form-control-sm qty-input" value="<?= e(formatQty($qty)) ?>" min="0" step="any" data-line-focus="1">
          </div>
          <?php if ($isBuySide):
            $recvQty = (float)($item['quantity_received'] ?? 0);
          ?>
          <div class="trade-line-ui-field trade-line-ui-field--recv">
            <label class="form-label trade-line-ui-field-label">Received qty</label>
            <input type="number" name="quantity_received[]" class="form-control form-control-sm" value="<?= e(formatQty($recvQty)) ?>" min="0" step="any" data-line-focus="1" title="What actually arrived. Posts to Goods Receiving.">
          </div>
          <?php endif; ?>
          <div class="trade-line-ui-field trade-line-ui-field--batch">
            <label class="form-label trade-line-ui-field-label"><?= $isBuySide ? 'Batch no.' : 'Batch' ?></label>
            <select name="batch_mode[]" class="form-select form-select-sm batch-mode-select mb-1" data-line-focus="1">
              <option value="pending" <?= $mode==='pending'?'selected':'' ?>>Pending / not known</option>
              <option value="stock" <?= $mode==='stock'?'selected':'' ?>>In stock — select</option>
              <option value="manual" <?= $mode==='manual'?'selected':'' ?>>Enter manually</option>
            </select>
            <select name="stock_batch_id[]" class="form-select form-select-sm stock-batch-select" data-line-focus="1" <?= $mode==='stock'?'':'hidden' ?>>
              <option value="">— Select batch —</option>
              <?php foreach(($tradeBatches[(string)$pid]??[]) as $b): ?>
              <option value="<?= $b['id'] ?>" data-batch="<?= e($b['batch_number']) ?>" data-expiry="<?= e($b['expiry_date']) ?>" data-avail="<?= e($b['quantity_available']) ?>" <?= $selectedBatch===$b['id']?'selected':'' ?>><?= e($b['batch_number']) ?> · Exp <?= e($b['expiry_date']) ?> · Qty <?= e($b['quantity_available']) ?></option>
              <?php endforeach; ?>
            </select>
            <input name="batch_number[]" class="form-control form-control-sm manual-batch-input" value="<?= e($item['batch_number'] ?? '') ?>" placeholder="Batch number" data-line-focus="1" <?= $mode==='manual'?'':'hidden' ?>>
          </div>
          <div class="trade-line-ui-field trade-line-ui-field--expiry">
            <label class="form-label trade-line-ui-field-label">Expiry</label>
            <input type="date" name="expiry_date[]" class="form-control form-control-sm expiry-input <?= $mode!=='manual'?'field-locked':'' ?>" value="<?= e($item['expiry_date'] ?? '') ?>" data-line-focus="1" <?= $mode!=='manual'?'readonly tabindex="-1"':'' ?>>
          </div>
          <div class="trade-line-ui-field trade-line-ui-field--rate">
            <label class="form-label trade-line-ui-field-label"><?= e($rateLabel) ?></label>
            <input type="number" name="rate[]" class="form-control form-control-sm rate-input" value="<?= e($rate) ?>" min="0" step=".0001" data-line-focus="1">
          </div>
          <div class="trade-line-ui-field trade-line-ui-field--vat">
            <label class="form-label trade-line-ui-field-label">VAT</label>
            <select name="vat_rate[]" class="form-select form-select-sm vat-input" data-line-focus="1"><option value="0" <?= $vatRate==0?'selected':'' ?>>0%</option><option value="5" <?= $vatRate==5?'selected':'' ?>>5%</option><option value="20" <?= $vatRate==20?'selected':'' ?>>20%</option></select>
          </div>
          <div class="trade-line-ui-field trade-line-ui-field--total">
            <label class="form-label trade-line-ui-field-label"><?= e($totalLabel) ?></label>
            <input class="form-control form-control-sm line-total field-locked" value="<?= e(number_format($net,2,'.','')) ?>" readonly tabindex="-1">
          </div>
          <div class="trade-line-ui-field trade-line-ui-field--actions">
            <span class="trade-line-ui-field-label" aria-hidden="true">&nbsp;</span>
            <div class="trade-line-ui-actions">
              <button type="button" class="btn btn-outline-secondary btn-sm trade-line-ui-more-btn"
                      aria-expanded="false" title="More options" aria-label="More options">
                <i class="bi bi-sliders" aria-hidden="true"></i>
              </button>
              <button type="button" class="btn btn-sm btn-outline-danger remove-row-btn" tabindex="-1"
                      title="Remove line" aria-label="Remove line">
                <i class="bi bi-trash" aria-hidden="true"></i>
              </button>
            </div>
          </div>
        </div>

        <div class="trade-line-ui-more" hidden>
          <div class="trade-line-ui-more-grid">
            <div class="trade-line-ui-field">
              <label class="form-label trade-line-ui-field-label">Disc %</label>
              <input type="number" name="discount_percent[]" class="form-control form-control-sm discount-input" value="<?= e($discount) ?>" min="0" max="100" step=".01" data-line-focus="1">
            </div>
            <div class="trade-line-ui-field">
              <label class="form-label trade-line-ui-field-label">Disc/Rebate £</label>
              <input type="number" name="discount_rebate_per_unit[]" class="form-control form-control-sm adjustment-input" value="<?= e($adjust) ?>" min="0" step=".0001" data-line-focus="1">
            </div>
            <div class="trade-line-ui-field">
              <label class="form-label trade-line-ui-field-label">VAT £</label>
              <input class="form-control form-control-sm vat-amount field-locked" value="<?= e(number_format($vatAmount,2,'.','')) ?>" readonly tabindex="-1">
            </div>
            <div class="trade-line-ui-field">
              <label class="form-label trade-line-ui-field-label">Notes</label>
              <input name="item_notes[]" class="form-control form-control-sm" value="<?= e($item['notes'] ?? '') ?>" data-line-focus="1">
            </div>
            <?php if ($isBuySide):
              $phQtyForm = (float)($item['pharmacy_use_qty'] ?? 0);
              if ($phQtyForm <= 0 && ($item['line_purpose'] ?? '') === 'pharmacy_use') {
                  $phQtyForm = $qty;
              }
              $shortReason = (string)($item['shortfall_reason'] ?? '');
            ?>
            <div class="trade-line-ui-field">
              <label class="form-label trade-line-ui-field-label">Pharmacy qty</label>
              <input type="number" name="pharmacy_use_qty[]" class="form-control form-control-sm"
                     value="<?= e(formatQty($phQtyForm)) ?>"
                     min="0" step="any" data-line-focus="1"
                     title="Default 0 = all wholesale. Enter how many of this line go to pharmacy.">
              <div class="form-text">0 = wholesale. Partial OK (e.g. 50 of 100).</div>
            </div>
            <div class="trade-line-ui-field">
              <label class="form-label trade-line-ui-field-label">Shortfall reason</label>
              <input name="shortfall_reason[]" class="form-control form-control-sm" value="<?= e($shortReason) ?>"
                     placeholder="If received &lt; invoice: short / later delivery / dispute…" data-line-focus="1">
            </div>
            <input type="hidden" name="line_purpose[]" value="<?= e((string)($item['line_purpose'] ?? 'wholesale')) ?>">
            <?php endif; ?>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
    </div>
  </div>

  <div class="trade-line-ui-totals">
    <div class="trade-line-ui-totals-table">
      <div class="trade-line-ui-totals-row">
        <span>Total without VAT:</span>
        <input id="subtotalDisplay" class="form-control form-control-sm" readonly>
      </div>
      <div class="trade-line-ui-totals-row">
        <span>Total VAT:</span>
        <input id="vatTotalDisplay" class="form-control form-control-sm" readonly>
      </div>
      <div class="trade-line-ui-totals-row trade-line-ui-totals-row--grand">
        <span>Final total:</span>
        <input id="grandTotalDisplay" class="form-control form-control-sm fw-bold" readonly>
      </div>
    </div>
  </div>
  <div class="mt-2 d-flex gap-3 flex-wrap small">
    <?php foreach ([0,5,20] as $rate): ?><span>VAT <?= $rate ?>%: <strong id="vatBreakdown<?= $rate ?>">£0.00</strong></span><?php endforeach; ?>
  </div>
</div>
