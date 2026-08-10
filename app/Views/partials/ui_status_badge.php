<?php
/**
 * Semantic status badge.
 * Expects: $statusKey (draft|pending|approved|…), $statusLabel (optional display text)
 */
$statusKey = preg_replace('/[^a-z_]/', '', strtolower((string)($statusKey ?? 'draft')));
$statusLabel = $statusLabel ?? ucwords(str_replace('_', ' ', $statusKey));
$map = [
    'draft' => 'draft',
    'pending' => 'pending',
    'submitted' => 'pending',
    'confirmed' => 'approved',
    'approved' => 'approved',
    'active' => 'active',
    'inactive' => 'inactive',
    'rejected' => 'rejected',
    'overdue' => 'overdue',
    'paid' => 'paid',
    'void' => 'void',
    'cancelled' => 'void',
    'success' => 'success',
    'danger' => 'danger',
    'warning' => 'warning',
    'info' => 'info',
];
$mod = $map[$statusKey] ?? 'draft';
?>
<span class="status-badge status-badge--<?= e($mod) ?>"><?= e($statusLabel) ?></span>
