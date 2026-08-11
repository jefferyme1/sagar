<?php
/**
 * Void control for GDP records — requires reason; never hard-deletes.
 *
 * @var string $moduleSlug permission module
 * @var int $recordId
 * @var string $recordLabel human label for confirm dialog
 * @var string|null $voidButtonRequiredAction optional local-only permission action
 *        (e.g. 'void'). When unset, defaults to legacy 'delete' so untouched
 *        consumers keep prior behaviour. Never read from request input.
 */
$voidButtonAction = (isset($voidButtonRequiredAction) && is_string($voidButtonRequiredAction) && $voidButtonRequiredAction !== '')
    ? $voidButtonRequiredAction
    : 'delete';
if (!hasAccess($moduleSlug, $voidButtonAction)) {
    return;
}
$rid = (int)$recordId;
$label = $recordLabel ?? ('record #' . $rid);
?>
<form method="POST" class="d-inline" onsubmit="var r=prompt('Void <?= e(addslashes($label)) ?>?\nMandatory reason (GDP retention):'); if(!r||!r.trim()){alert('Reason is required.'); return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;">
    <?php csrfField(); ?>
    <input type="hidden" name="void_id" value="<?= $rid ?>">
    <input type="hidden" name="void_reason" value="">
    <button type="submit" class="btn btn-sm btn-outline-warning" title="Void (retain record)"><i class="bi bi-slash-circle"></i></button>
</form>
