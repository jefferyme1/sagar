<?php
$salesLineBatches = [];
try {
    $rows = \App\Core\Database::connection()->query(
        "SELECT id, product_id, batch_number, expiry_date, quantity_available, site
         FROM stock_batches
         WHERE status='available' AND quantity_available>0
         ORDER BY expiry_date ASC LIMIT 500"
    )->fetchAll();
    foreach ($rows as $batch) {
        $salesLineBatches[(string)(int)$batch['product_id']][] = [
            'id' => (int)$batch['id'],
            'batch_number' => $batch['batch_number'],
            'expiry_date' => $batch['expiry_date'],
            'quantity_available' => (float)$batch['quantity_available'],
            'site' => $batch['site'] ?? '',
        ];
    }
} catch (\Throwable $e) {
}
$salesLineBatchesJson = htmlspecialchars(
    json_encode($salesLineBatches, JSON_HEX_APOS | JSON_HEX_QUOT) ?: '{}',
    ENT_QUOTES,
    'UTF-8'
);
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
<div class="form-card mb-3 trade-line-ui">
  <div class="d-flex align-items-center justify-content-between mb-3 trade-line-ui-section-head">
    <div class="section-heading mb-0">Order Lines</div>
    <button type="button" class="btn btn-success btn-sm" id="addRowBtn">
      <i class="bi bi-plus-circle me-1"></i>Add product line
    </button>
  </div>
  <p class="line-items-hint mb-2">
    <i class="bi bi-keyboard me-1"></i>Type product or SKU → select → <kbd>Enter</kbd> moves through editable fields.
    <kbd>Enter</kbd> on Notes adds another line. Margin includes the buy rebate.
  </p>
  <?php if (isset($errors['items'])): ?>
  <div class="alert alert-danger py-2 mb-3"><?= e($errors['items']) ?></div>
  <?php endif; ?>

  <div id="lineItemsTable" class="trade-line-ui-root"
       data-pharma-line-items="sell"
       data-batches-json="<?= $salesLineBatchesJson ?>">
    <div id="lineItemsBody" class="trade-line-ui-body">
    <?php foreach ($displayItems as $item):
        $list = (float)($item['list_price'] ?? $item['up'] ?? $item['unit_price'] ?? 0);
        $sell = (float)($item['up'] ?? $item['unit_price'] ?? 0);
        $discount = (float)($item['discount_percent'] ?? 0);
        $cost = (float)($item['cost_basis'] ?? 0);
        $rebate = (float)($item['rebate_per_unit'] ?? 0);
        $margin = \App\Helpers\LineItemHelper::marginPerUnit($sell, $discount, $cost, $rebate);
        $pid = (int)($item['product_id'] ?? 0);
        $selectedBatch = (int)($item['batch_id'] ?? 0);
        $storedName = trim((string)($item['pn'] ?? $item['product_name'] ?? ''));
        $sku = trim((string)($item['sku'] ?? ''));
        $composed = $composeDesc($item);
        $hasProduct = $pid > 0 || $storedName !== '';
        $selectedExpiry = '';
        $selectedAvail = '';
        foreach (($salesLineBatches[(string)$pid] ?? []) as $batch) {
            if ($selectedBatch === $batch['id']) {
                $selectedExpiry = (string)$batch['expiry_date'];
                $selectedAvail = (string)$batch['quantity_available'];
                break;
            }
        }
    ?>
      <article class="line-item-row trade-line-ui-line" data-has-product="<?= $hasProduct ? '1' : '0' ?>">
        <div class="trade-line-ui-grid trade-line-ui-grid--so">
          <div class="trade-line-ui-field trade-line-ui-field--product">
            <label class="form-label trade-line-ui-field-label">Product</label>
            <div class="trade-line-ui-search"<?= $hasProduct ? ' hidden' : '' ?>>
              <?php $tradeLineUiPicker = true; $useHiddenProductName = true; include __DIR__ . '/product_picker_cell.php'; ?>
            </div>
            <div class="trade-line-ui-selected"<?= $hasProduct ? '' : ' hidden' ?>>
              <p class="trade-line-ui-name"><?= e($composed !== '' ? $composed : $storedName) ?></p>
              <div class="trade-line-ui-sku">
                <span class="trade-line-ui-sku-text"><?php if ($sku !== ''): ?>SKU: <?= e($sku) ?><?php endif; ?></span>
                <button type="button" class="trade-line-ui-change-product btn btn-link btn-sm p-0">Change</button>
              </div>
            </div>
          </div>
          <div class="trade-line-ui-field trade-line-ui-field--batch">
            <label class="form-label trade-line-ui-field-label">Batch</label>
            <select class="form-select form-select-sm batch-select" name="batch_id[]" data-line-focus="1">
              <option value="">— No batch —</option>
              <?php foreach (($salesLineBatches[(string)$pid] ?? []) as $batch): ?>
              <option value="<?= $batch['id'] ?>"
                      data-batch="<?= e($batch['batch_number']) ?>"
                      data-expiry="<?= e($batch['expiry_date']) ?>"
                      data-avail="<?= e($batch['quantity_available']) ?>"
                      <?= $selectedBatch === $batch['id'] ? 'selected' : '' ?>>
                <?= e($batch['batch_number']) ?> | Exp:<?= e($batch['expiry_date']) ?> | Avail:<?= e($batch['quantity_available']) ?>
              </option>
              <?php endforeach; ?>
            </select>
            <div class="form-text batch-info" style="font-size:.68rem;"></div>
          </div>
          <div class="trade-line-ui-field trade-line-ui-field--expiry">
            <label class="form-label trade-line-ui-field-label">Expiry</label>
            <input type="text" class="form-control form-control-sm field-locked trade-line-ui-expiry-display" value="<?= e($selectedExpiry) ?>" readonly tabindex="-1">
          </div>
          <div class="trade-line-ui-field trade-line-ui-field--avail">
            <label class="form-label trade-line-ui-field-label">Avail.</label>
            <input type="text" class="form-control form-control-sm field-locked trade-line-ui-available-display" value="<?= e($selectedAvail) ?>" readonly tabindex="-1">
          </div>
          <div class="trade-line-ui-field trade-line-ui-field--qty">
            <label class="form-label trade-line-ui-field-label">Qty</label>
            <input type="number" class="form-control form-control-sm qty-input" name="quantity_requested[]"
                   value="<?= e($item['qty'] ?? $item['quantity_requested'] ?? 1) ?>" min=".01" step=".01" data-line-focus="1">
            <input type="hidden" name="quantity_reserved[]" value="<?= e($item['qty_reserved'] ?? $item['quantity_reserved'] ?? 0) ?>">
            <input type="hidden" name="quantity_dispatched[]" value="<?= e($item['qty_dispatched'] ?? $item['quantity_dispatched'] ?? 0) ?>">
            <?php if (!empty($item['qty_reserved']) || !empty($item['qty_dispatched'])): ?>
            <small class="text-muted">Res <?= e($item['qty_reserved'] ?? 0) ?> / Disp <?= e($item['qty_dispatched'] ?? 0) ?></small>
            <?php endif; ?>
          </div>
          <div class="trade-line-ui-field trade-line-ui-field--rate">
            <label class="form-label trade-line-ui-field-label">Sell rate £</label>
            <input type="number" class="form-control form-control-sm price-input" name="unit_price[]"
                   value="<?= e(number_format($sell, 2, '.', '')) ?>" min="0" step=".01" data-line-focus="1">
          </div>
          <div class="trade-line-ui-field trade-line-ui-field--vat">
            <label class="form-label trade-line-ui-field-label">VAT</label>
            <select class="form-select form-select-sm vat-input" name="vat_rate[]" data-line-focus="1">
              <?php $vr = (float)($item['vr'] ?? $item['vat_rate'] ?? 20); ?>
              <option value="0" <?= $vr == 0 ? 'selected' : '' ?>>0%</option>
              <option value="5" <?= $vr == 5 ? 'selected' : '' ?>>5%</option>
              <option value="20" <?= $vr == 20 ? 'selected' : '' ?>>20%</option>
            </select>
          </div>
          <div class="trade-line-ui-field trade-line-ui-field--total">
            <label class="form-label trade-line-ui-field-label">Total £</label>
            <input type="number" class="form-control form-control-sm line-total field-locked"
                   value="<?= e(number_format((float)($item['lt'] ?? $item['line_total'] ?? 0), 2, '.', '')) ?>" readonly tabindex="-1">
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
              <label class="form-label trade-line-ui-field-label">Margin</label>
              <span class="trade-line-ui-status" data-margin-badge>Margin £<?= e(number_format($margin, 2, '.', '')) ?>/unit</span>
            </div>
            <div class="trade-line-ui-field">
              <label class="form-label trade-line-ui-field-label">Discount %</label>
              <input type="number" class="form-control form-control-sm discount-input" name="discount_percent[]"
                     value="<?= e($discount) ?>" min="0" max="100" step=".01" data-line-focus="1">
            </div>
            <div class="trade-line-ui-field">
              <label class="form-label trade-line-ui-field-label">Notes</label>
              <input class="form-control form-control-sm" name="item_notes[]" value="<?= e($item['notes'] ?? '') ?>"
                     placeholder="Optional" data-line-focus="1">
            </div>
            <div class="trade-line-ui-field">
              <label class="form-label trade-line-ui-field-label">List price £</label>
              <input type="number" class="form-control form-control-sm list-price-input field-locked" name="list_price[]"
                     value="<?= e(number_format($list, 2, '.', '')) ?>" readonly tabindex="-1">
            </div>
            <div class="trade-line-ui-field">
              <label class="form-label trade-line-ui-field-label">Cost £</label>
              <input type="number" class="form-control form-control-sm cost-basis-input field-locked" name="cost_basis[]"
                     value="<?= e(number_format($cost, 4, '.', '')) ?>" readonly tabindex="-1">
            </div>
            <div class="trade-line-ui-field">
              <label class="form-label trade-line-ui-field-label">Rebate £</label>
              <input type="number" class="form-control form-control-sm rebate-input" name="rebate_per_unit[]"
                     value="<?= e($rebate) ?>" min="0" step=".0001" data-line-focus="1">
            </div>
            <div class="trade-line-ui-field">
              <label class="form-label trade-line-ui-field-label">Margin/u £</label>
              <input type="number" class="form-control form-control-sm net-margin-input field-locked"
                     name="net_unit_cost_display[]" value="<?= e(number_format($margin, 4, '.', '')) ?>" readonly tabindex="-1">
            </div>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
    </div>
  </div>

  <div class="trade-line-ui-totals">
    <div class="trade-line-ui-totals-table">
      <div class="trade-line-ui-totals-row">
        <span>Subtotal:</span>
        <input id="subtotalDisplay" class="form-control form-control-sm" readonly>
      </div>
      <div class="trade-line-ui-totals-row">
        <span>VAT:</span>
        <input id="vatTotalDisplay" class="form-control form-control-sm" readonly>
      </div>
      <div class="trade-line-ui-totals-row trade-line-ui-totals-row--grand">
        <span>Grand Total:</span>
        <input id="grandTotalDisplay" class="form-control form-control-sm fw-bold" readonly>
      </div>
    </div>
  </div>
  <div class="alert alert-info mt-3 mb-0 small">
    Example: buy invoice £1.00 − £0.20 rebate = £0.80 net cost; sell £0.90 gives £0.10 margin per unit.
  </div>
</div>
