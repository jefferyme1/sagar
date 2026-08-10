<?php
/**
 * Shared page header — one H1 + optional subtitle + actions.
 * Expects: $uiTitle (string), optional $uiSubtitle, $uiActionsHtml
 */
$uiTitle = $uiTitle ?? ($pageTitle ?? 'Page');
$uiSubtitle = $uiSubtitle ?? '';
$uiActionsHtml = $uiActionsHtml ?? '';
$uiIcon = $uiIcon ?? '';
?>
<div class="page-header">
  <div>
    <h1 class="page-header-title">
      <?php if ($uiIcon !== ''): ?><i class="bi <?= e($uiIcon) ?> me-2" aria-hidden="true"></i><?php endif; ?>
      <?= e($uiTitle) ?>
    </h1>
    <?php if ($uiSubtitle !== ''): ?>
    <p class="page-header-subtitle"><?= e($uiSubtitle) ?></p>
    <?php endif; ?>
  </div>
  <?php if ($uiActionsHtml !== ''): ?>
  <div class="d-flex gap-2 flex-wrap page-header-actions"><?= $uiActionsHtml ?></div>
  <?php endif; ?>
</div>
