<?php
/**
 * Attention card — urgent actionable metric.
 * Expects: $attnValue, $attnLabel, optional $attnHint, $attnHref, $attnTone (danger|warning|info|success|neutral), $attnCta
 */
$attnValue = $attnValue ?? '0';
$attnLabel = $attnLabel ?? '';
$attnHint = $attnHint ?? '';
$attnHref = $attnHref ?? '';
$attnTone = $attnTone ?? 'neutral';
$attnCta = $attnCta ?? 'Open list';
$toneClass = 'attention-card--' . preg_replace('/[^a-z]/', '', strtolower((string)$attnTone));
$tag = $attnHref !== '' ? 'a' : 'div';
$hrefAttr = $attnHref !== '' ? ' href="' . e($attnHref) . '"' : '';
?>
<<?= $tag ?> class="attention-card <?= e($toneClass) ?>"<?= $hrefAttr ?>>
  <div class="attention-card__value"><?= e((string)$attnValue) ?></div>
  <div class="attention-card__label"><?= e($attnLabel) ?></div>
  <?php if ($attnHint !== ''): ?>
  <div class="attention-card__hint"><?= e($attnHint) ?></div>
  <?php endif; ?>
  <?php if ($attnHref !== ''): ?>
  <div class="attention-card__cta"><?= e($attnCta) ?> →</div>
  <?php endif; ?>
</<?= $tag ?>>
