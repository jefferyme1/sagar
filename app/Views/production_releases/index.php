<?php
use App\Models\ProductionRelease;
$statusBadge = [
    'draft' => 'secondary',
    'pending_rp' => 'warning',
    'approved' => 'primary',
    'rejected' => 'danger',
    'released' => 'success',
    'void' => 'dark',
];
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><i class="bi bi-rocket-takeoff me-2"></i>Production Releases</h1>
    <p class="text-muted mb-0">RP-controlled release gate. Internal record only — not MHRA approval.</p>
  </div>
  <?php if (hasAccess('production_releases', 'create')): ?>
    <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/production-release/create">New Release Request</a>
  <?php endif; ?>
</div>
<div class="row g-3 mb-3">
  <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= (int)$kpis['open'] ?></div><div class="stat-label">Open</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value text-warning"><?= (int)$kpis['pending_rp'] ?></div><div class="stat-label">Pending RP</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value text-success"><?= (int)$kpis['released'] ?></div><div class="stat-label">Released</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value text-danger"><?= (int)$kpis['rejected'] ?></div><div class="stat-label">Rejected</div></div></div>
</div>
<div class="table-card">
  <table class="table" style="font-size:.83rem">
    <thead><tr><th>#</th><th>Title</th><th>Env / Version</th><th>Validation</th><th>Requested</th><th>Status</th><th></th></tr></thead>
    <tbody>
      <?php if (empty($rows)): ?>
        <tr><td colspan="7" class="text-muted text-center py-4">No production release requests yet.</td></tr>
      <?php else: foreach ($rows as $r): ?>
        <tr>
          <td><a href="<?= \App\Core\Url::base() ?>/production-release/<?= (int)$r['id'] ?>"><?= e($r['release_number']) ?></a></td>
          <td><?= e($r['title']) ?></td>
          <td><?= e(ProductionRelease::ENVIRONMENTS[$r['target_environment']] ?? $r['target_environment']) ?><br><small><?= e($r['version_label'] ?: '—') ?></small></td>
          <td><?php if (!empty($r['validation_pack_id'])): ?><a href="<?= \App\Core\Url::base() ?>/validation-pack/<?= (int)$r['validation_pack_id'] ?>"><?= e($r['validation_pack_number'] ?: '#' . $r['validation_pack_id']) ?></a> <span class="badge bg-light text-dark border"><?= e($r['validation_pack_status'] ?? '') ?></span><?php else: ?>—<?php endif; ?></td>
          <td><?= e($r['requested_by_name'] ?: '—') ?></td>
          <td><span class="badge bg-<?= $statusBadge[$r['status']] ?? 'secondary' ?>"><?= e(ProductionRelease::STATUS[$r['status']] ?? $r['status']) ?></span></td>
          <td class="d-flex gap-1">
            <a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::base() ?>/production-release/<?= (int)$r['id'] ?>">View</a>
            <?php if (hasAccess('production_releases', 'edit') && in_array($r['status'], ['draft', 'rejected'], true)): ?>
              <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/production-release/<?= (int)$r['id'] ?>/edit">Edit</a>
            <?php endif; ?>
            <?php if (hasAccess('production_releases', 'void') && $r['status'] !== 'void'): ?>
              <?php
              $moduleSlug = 'production_releases';
              $recordId = (int)$r['id'];
              $recordLabel = $r['release_number'];
              $voidButtonRequiredAction = 'void';
              require __DIR__ . '/../partials/void_button.php';
              unset($voidButtonRequiredAction);
              ?>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
