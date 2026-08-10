<?php
/** Shared payment cycle fields for supplier/customer forms.
 * Expects $d with payment_cycle, statement_day.
 */
use App\Helpers\PaymentTermHelper;
$cycle = \App\Helpers\PaymentTermHelper::normalizeCycle($d['payment_cycle'] ?? 'invoice_plus_days');
$sday = \App\Helpers\PaymentTermHelper::clampStatementDay((int)($d['statement_day'] ?? 1));
?>
<div class="col-md-3">
  <label class="form-label">Due date cycle</label>
  <select class="form-select" name="payment_cycle" id="partyPaymentCycle">
    <?php foreach (PaymentTermHelper::CYCLES as $ck => $cl): ?>
    <option value="<?= e($ck) ?>" <?= $cycle === $ck ? 'selected' : '' ?>><?= e($cl) ?></option>
    <?php endforeach; ?>
  </select>
  <div class="form-text">1st of month / statement day overrides “+ days” for due date.</div>
</div>
<div class="col-md-2" id="partyStatementDayWrap" <?= $cycle === 'statement_day' ? '' : 'hidden' ?>>
  <label class="form-label">Statement day</label>
  <input type="number" class="form-control" name="statement_day" min="1" max="28" value="<?= (int)$sday ?>">
</div>
<script>
(function () {
  var sel = document.getElementById('partyPaymentCycle');
  var wrap = document.getElementById('partyStatementDayWrap');
  if (!sel || !wrap) return;
  function sync() { wrap.hidden = sel.value !== 'statement_day'; }
  sel.addEventListener('change', sync);
  sync();
})();
</script>
