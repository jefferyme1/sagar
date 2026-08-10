<?php
/**
 * Writable live typeahead for FK / batch fields (portal-wide).
 *
 * Required vars:
 *   $lookupName     — form field name (e.g. product_id, batch_number)
 *   $lookupType     — product|batch|customer|supplier
 * Optional:
 *   $lookupValue    — submitted value (id or batch_number)
 *   $lookupLabel    — display text in the input
 *   $lookupRequired — bool
 *   $lookupPlaceholder
 *   $lookupValueMode — 'id' (default) or 'label' (store typed/picked label e.g. batch_number)
 *   $lookupFilterSelector — CSS selector of another lookup/hidden that supplies product_id for batch filter
 *   $lookupExtraClass
 *   $lookupErrors   — error message string
 */
$lookupName = $lookupName ?? 'lookup_id';
$lookupType = $lookupType ?? 'product';
$lookupValue = (string)($lookupValue ?? '');
$lookupLabel = (string)($lookupLabel ?? '');
$lookupRequired = !empty($lookupRequired);
$lookupPlaceholder = $lookupPlaceholder ?? ('Type to search ' . $lookupType . '…');
$lookupValueMode = $lookupValueMode ?? 'id';
$lookupFilterSelector = $lookupFilterSelector ?? '';
$lookupExtraClass = $lookupExtraClass ?? '';
$lookupErrors = $lookupErrors ?? '';
$lookupId = $lookupId ?? '';
$suggestUrl = \App\Core\Url::base() . '/lookup/suggest?type=' . rawurlencode($lookupType);
$uid = 'lk_' . preg_replace('/[^a-z0-9_]+/i', '_', $lookupName) . '_' . substr(md5($lookupName . $lookupType . $lookupValue), 0, 6);
?>
<div class="lookup-picker position-relative <?= e($lookupExtraClass) ?>"
     <?php if ($lookupId !== ''): ?>id="<?= e($lookupId) ?>"<?php endif; ?>
     data-lookup-picker
     data-lookup-type="<?= e($lookupType) ?>"
     data-suggest-url="<?= e($suggestUrl) ?>"
     data-value-mode="<?= e($lookupValueMode) ?>"
     <?php if ($lookupFilterSelector !== ''): ?>data-filter-selector="<?= e($lookupFilterSelector) ?>"<?php endif; ?>>
  <?php if ($lookupValueMode === 'id'): ?>
  <input type="hidden" name="<?= e($lookupName) ?>" class="lookup-value-input" id="<?= e($uid) ?>_val" value="<?= e($lookupValue) ?>" <?= $lookupRequired ? 'required' : '' ?>>
  <input type="text"
         class="form-control lookup-search-input <?= $lookupErrors !== '' ? 'is-invalid' : '' ?>"
         id="<?= e($uid) ?>_q"
         value="<?= e($lookupLabel) ?>"
         placeholder="<?= e($lookupPlaceholder) ?>"
         autocomplete="off"
         aria-autocomplete="list"
         aria-expanded="false"
         role="combobox"
         <?= $lookupRequired ? 'required' : '' ?>>
  <?php else: ?>
  <input type="text"
         name="<?= e($lookupName) ?>"
         class="form-control lookup-search-input lookup-value-input <?= $lookupErrors !== '' ? 'is-invalid' : '' ?>"
         id="<?= e($uid) ?>_q"
         value="<?= e($lookupValue !== '' ? $lookupValue : $lookupLabel) ?>"
         placeholder="<?= e($lookupPlaceholder) ?>"
         autocomplete="off"
         aria-autocomplete="list"
         aria-expanded="false"
         role="combobox"
         <?= $lookupRequired ? 'required' : '' ?>>
  <?php endif; ?>
  <div class="lookup-picker-dropdown product-picker-dropdown" role="listbox" hidden></div>
  <?php if ($lookupErrors !== ''): ?><div class="invalid-feedback d-block"><?= e($lookupErrors) ?></div><?php endif; ?>
</div>
