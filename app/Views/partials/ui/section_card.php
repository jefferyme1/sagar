<?php
/**
 * Portal UX section card.
 *
 * Expected vars:
 * - string|null $heading
 * - string $bodyHtml  pre-rendered body (escaped by caller)
 */
$heading = isset($heading) ? (string)$heading : '';
$bodyHtml = isset($bodyHtml) ? (string)$bodyHtml : '';
?>
<section class="portal-ui-section-card">
  <?php if ($heading !== ''): ?>
    <h2 class="portal-ui-section-card__heading"><?= htmlspecialchars($heading, ENT_QUOTES, 'UTF-8') ?></h2>
  <?php endif; ?>
  <div class="portal-ui-section-card__body">
    <?= $bodyHtml ?>
  </div>
</section>
