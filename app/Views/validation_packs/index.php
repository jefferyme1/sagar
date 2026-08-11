<?php
use App\Models\ValidationPack;
function vpd($d)
{
    return (!$d || $d === '0000-00-00') ? '—' : e(date('d/m/Y', strtotime($d)));
}
$statusBadge = [
    'draft' => 'secondary',
    'in_progress' => 'info',
    'reviewed' => 'primary',
    'approved' => 'success',
    'void' => 'dark',
];
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><i class="bi bi-shield-check me-2"></i>Validation Packs</h1>
    <p class="text-muted mb-0">URS → IQ / OQ / PQ-UAT evidence register. Internal only — not MHRA approval.</p>
  </div>
  <?php if (hasAccess('validation_packs', 'create')): ?>
    <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/validation-pack/create">New Pack</a>
  <?php endif; ?>
</div>
<div class="row g-3 mb-3">
  <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= (int)$kpis['packs'] ?></div><div class="stat-label">Active packs</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= (int)$kpis['draft'] ?></div><div class="stat-label">Draft</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= (int)$kpis['in_progress'] ?></div><div class="stat-label">In progress / reviewed</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value text-success"><?= (int)$kpis['approved'] ?></div><div class="stat-label">Approved</div></div></div>
</div>
<div class="table-card">
  <table class="table" style="font-size:.83rem">
    <thead><tr><th>#</th><th>System</th><th>Type</th><th>CC / Site</th><th>Prepared</th><th>Status</th><th></th></tr></thead>
    <tbody>
      <?php if (empty($rows)): ?>
        <tr><td colspan="7" class="text-muted text-center py-4">No validation packs yet.</td></tr>
      <?php else: foreach ($rows as $r): ?>
        <tr>
          <td><a href="<?= \App\Core\Url::base() ?>/validation-pack/<?= (int)$r['id'] ?>"><?= e($r['pack_number']) ?></a></td>
          <td><strong><?= e($r['system_name']) ?></strong><br><small class="text-muted"><?= e($r['title']) ?></small></td>
          <td><?= e(ValidationPack::TYPES[$r['validation_type']] ?? $r['validation_type']) ?></td>
          <td>
            <?php if (!empty($r['change_control_id'])): ?><a href="<?= \App\Core\Url::base() ?>/change-control/<?= (int)$r['change_control_id'] ?>"><?= e($r['change_number'] ?: ('CC#' . $r['change_control_id'])) ?></a><br><?php endif; ?>
            <?= e($r['site_name'] ?? '—') ?>
          </td>
          <td><?= e($r['prepared_by_name'] ?: '—') ?></td>
          <td><span class="badge bg-<?= $statusBadge[$r['status']] ?? 'secondary' ?>"><?= e(ValidationPack::STATUS[$r['status']] ?? $r['status']) ?></span></td>
          <td class="d-flex gap-1">
            <a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::base() ?>/validation-pack/<?= (int)$r['id'] ?>">View</a>
            <?php if (hasAccess('validation_packs', 'edit') && !in_array($r['status'], ['approved', 'void'], true)): ?>
              <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/validation-pack/<?= (int)$r['id'] ?>/edit">Edit</a>
            <?php endif; ?>
            <?php if (hasAccess('validation_packs', 'void') && $r['status'] !== 'void'): ?>
              <?php
              $moduleSlug = 'validation_packs';
              $recordId = (int)$r['id'];
              $recordLabel = $r['pack_number'];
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
