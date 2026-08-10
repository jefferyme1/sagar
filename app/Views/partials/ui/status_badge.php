<?php
/**
 * Portal UX status badge.
 *
 * Expected vars:
 * - string $label
 * - string $tone  success|warning|danger|info|secondary|dark
 */
$label = (string)($label ?? '');
$tone = (string)($tone ?? 'secondary');
$allowed = ['success', 'warning', 'danger', 'info', 'secondary', 'dark'];
if (!in_array($tone, $allowed, true)) {
    $tone = 'secondary';
}
?>
<span class="portal-ui-status portal-ui-status--<?= htmlspecialchars($tone, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
