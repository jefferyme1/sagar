<?php
/**
 * Portal UX empty state.
 *
 * Expected vars:
 * - string $message
 * - string|null $iconClass  optional Bootstrap icon class
 * - string|null $actionHtml optional CTA HTML (escaped by caller)
 */
$message = (string)($message ?? 'No records found.');
$iconClass = isset($iconClass) ? (string)$iconClass : 'bi bi-inbox';
$actionHtml = isset($actionHtml) ? (string)$actionHtml : '';
?>
<div class="portal-ui-empty-state">
  <?php if ($iconClass !== ''): ?>
    <i class="portal-ui-empty-state__icon <?= htmlspecialchars($iconClass, ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
  <?php endif; ?>
  <p class="portal-ui-empty-state__message"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
  <?php if ($actionHtml !== ''): ?>
    <div class="portal-ui-action-group mt-3 justify-content-center">
      <?= $actionHtml ?>
    </div>
  <?php endif; ?>
</div>
