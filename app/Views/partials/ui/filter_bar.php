<?php
/**
 * Portal UX filter bar wrapper.
 *
 * Expected vars:
 * - string $contentHtml  pre-rendered filter form content (escaped by caller)
 */
$contentHtml = isset($contentHtml) ? (string)$contentHtml : '';
?>
<div class="portal-ui-filter-bar">
  <?= $contentHtml ?>
</div>
