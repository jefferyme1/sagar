<?php
/**
 * Portal UX page header.
 *
 * Expected vars:
 * - string $title
 * - string|null $subtitle
 * - string|null $actionsHtml  pre-rendered action buttons/links (escaped by caller)
 */
$title = (string)($title ?? '');
$subtitle = isset($subtitle) ? (string)$subtitle : '';
$actionsHtml = isset($actionsHtml) ? (string)$actionsHtml : '';
?>
<div class="portal-ui-page-header">
  <div class="portal-ui-page-header__text">
    <h1 class="portal-ui-page-title"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
    <?php if ($subtitle !== ''): ?>
      <p class="portal-ui-page-subtitle"><?= htmlspecialchars($subtitle, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
  </div>
  <?php if ($actionsHtml !== ''): ?>
    <div class="portal-ui-page-actions portal-ui-action-group">
      <?= $actionsHtml ?>
    </div>
  <?php endif; ?>
</div>
