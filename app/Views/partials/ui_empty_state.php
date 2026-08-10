<?php
/**
 * Empty state with next action.
 * Expects: $emptyTitle, $emptyText, optional $emptyActionHref, $emptyActionLabel, $emptyIcon
 */
$emptyTitle = $emptyTitle ?? 'Nothing here yet';
$emptyText = $emptyText ?? '';
$emptyActionHref = $emptyActionHref ?? '';
$emptyActionLabel = $emptyActionLabel ?? 'Get started';
$emptyIcon = $emptyIcon ?? 'bi-inbox';
?>
<div class="empty-state text-center py-5">
  <i class="bi <?= e($emptyIcon) ?> display-5 text-muted d-block mb-3" aria-hidden="true"></i>
  <div class="empty-state-title"><?= e($emptyTitle) ?></div>
  <?php if ($emptyText !== ''): ?>
  <p class="empty-state-text text-muted mb-3"><?= e($emptyText) ?></p>
  <?php endif; ?>
  <?php if ($emptyActionHref !== ''): ?>
  <a class="btn btn-primary btn-action-primary" href="<?= e($emptyActionHref) ?>"><?= e($emptyActionLabel) ?></a>
  <?php endif; ?>
</div>
