<?php
/**
 * Trade Gate override: reason + e-sign (required by TradeGateService when override is used).
 * $partyLabel: 'customer' | 'supplier'
 * $esignSignatures from controller; $errors optional.
 */
$partyLabel = $partyLabel ?? 'customer';
$reasonValue = $reasonValue ?? ($_POST['trade_override_reason'] ?? '');
$esignSignatures = $esignSignatures ?? [];
$errors = $errors ?? [];
?>
<div class="col-12 mt-3">
  <label class="form-label">RP / Deputy RP trade override reason <span class="text-muted">(only if <?= e($partyLabel) ?> not approved)</span></label>
  <input type="text" name="trade_override_reason" class="form-control <?= isset($errors['customer_id']) || isset($errors['supplier_id']) ? 'is-invalid' : '' ?>" placeholder="Min. 15 characters — required for RP/Deputy RP override of blocked <?= e($partyLabel) ?>" value="<?= e($reasonValue) ?>">
  <div class="form-text">Unapproved, inactive, or expired-licence parties are blocked unless an RP/Deputy RP records a reason and e-signs below. Admins cannot override alone.</div>
</div>
<?php
$esignRequired = false;
require __DIR__ . '/esign_fields.php';
?>
<p class="form-text text-muted mt-n2 mb-0">Electronic signature is required only when using a trade override (reason filled). Leave blank for normal approved parties.</p>
