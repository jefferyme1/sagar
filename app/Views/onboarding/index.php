<?php
/** @var array $steps */
/** @var array $identity */
$doneCount = 0;
foreach ($steps as $s) {
    if (!empty($s['done'])) {
        $doneCount++;
    }
}
?>
<div class="form-card">
  <div class="section-heading"><i class="bi bi-rocket-takeoff me-2"></i>Commercial Pilot onboarding</div>
  <p class="text-muted">Complete these steps for a single-tenant sellable install. Product version:
    <code><?= e($identity['product_version'] ?? '') ?></code>
    <?php if (!empty($identity['installation_id'])): ?>
      · Installation <code><?= e($identity['installation_id']) ?></code>
    <?php endif; ?>
  </p>
  <p class="mb-3"><strong><?= (int)$doneCount ?></strong> of <strong><?= count($steps) ?></strong> complete.</p>
  <div class="list-group">
    <?php foreach ($steps as $s): ?>
        <a href="<?= e(\App\Core\Url::to($s['href'])) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
        <span>
          <?php if (!empty($s['done'])): ?>
            <i class="bi bi-check-circle-fill text-success me-2"></i>
          <?php else: ?>
            <i class="bi bi-circle me-2 text-muted"></i>
          <?php endif; ?>
          <?= e($s['label']) ?>
        </span>
        <span class="badge <?= !empty($s['done']) ? 'bg-success' : 'bg-secondary' ?>"><?= !empty($s['done']) ? 'Done' : 'Todo' ?></span>
      </a>
    <?php endforeach; ?>
  </div>
  <div class="alert alert-light border mt-3 small mb-0">
    This portal is a GDP-oriented wholesale operations and QMS <em>support</em> system.
    It is not MHRA-approved and does not certify GDP compliance.
  </div>
</div>
