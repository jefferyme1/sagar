<?php
/**
 * Portal UX sticky action bar.
 *
 * Expected vars:
 * - string $actionsHtml  pre-rendered buttons/links (escaped by caller)
 */
$actionsHtml = isset($actionsHtml) ? (string)$actionsHtml : '';
?>
<div class="portal-ui-sticky-actions portal-ui-action-group">
  <?= $actionsHtml ?>
</div>
