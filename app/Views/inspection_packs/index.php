<?php
use App\Models\InspectionPack;
function ipd($d)
{
    return (!$d || $d === '0000-00-00') ? '—' : e(date('d/m/Y', strtotime($d)));
}
$statusBadge = [
    'draft' => 'secondary',
    'prepared' => 'info',
    'reviewed' => 'primary',
    'issued' => 'success',
    'void' => 'dark',
];
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><i class="bi bi-file-earmark-zip me-2"></i>Inspection Report Packs</h1>
    <p class="text-muted mb-0">Structured evidence packs for MHRA / internal inspection. Not an MHRA approval claim.</p>
  </div>
  <?php if (hasAccess('inspection_packs', 'create')): ?>
    <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/inspection-pack/create">New Pack</a>
  <?php endif; ?>
</div>
<div class="row g-3 mb-3">
  <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= (int)$kpis['packs'] ?></div><div class="stat-label">Active packs</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= (int)$kpis['draft'] ?></div><div class="stat-label">Draft</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= (int)$kpis['prepared'] ?></div><div class="stat-label">Prepared+</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= (int)$kpis['issued'] ?></div><div class="stat-label">Issued</div></div></div>
</div>
<div class="table-card">
  <table class="table" style="font-size:.83rem">
    <thead><tr><th>#</th><th>Title</th><th>MHRA link</th><th>Period</th><th>Prepared By</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
      <?php if (empty($rows)): ?>
        <tr><td colspan="7" class="text-muted text-center py-4">No inspection packs yet.</td></tr>
      <?php else: foreach ($rows as $r): ?>
        <tr>
          <td><a href="<?= \App\Core\Url::base() ?>/inspection-pack/<?= (int)$r['id'] ?>"><?= e($r['pack_number']) ?></a></td>
          <td><?= e($r['title']) ?><br><small class="text-muted"><?= e($r['inspection_context']) ?></small></td>
          <td><?php if (!empty($r['mhra_inspection_id'])): ?><a href="<?= \App\Core\Url::base() ?>/mhra-inspection/<?= (int)$r['mhra_inspection_id'] ?>"><?= e($r['inspection_number'] ?: ('#' . $r['mhra_inspection_id'])) ?></a><?php else: ?>—<?php endif; ?></td>
          <td><?= ipd($r['period_start']) ?> → <?= ipd($r['period_end']) ?></td>
          <td><?= e($r['prepared_by_name'] ?: '—') ?></td>
          <td><span class="badge bg-<?= $statusBadge[$r['status']] ?? 'secondary' ?>"><?= e(InspectionPack::STATUS[$r['status']] ?? $r['status']) ?></span></td>
          <td class="d-flex gap-1">
            <a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::base() ?>/inspection-pack/<?= (int)$r['id'] ?>">View</a>
            <?php if (hasAccess('inspection_packs', 'edit') && $r['status'] !== 'void'): ?>
              <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/inspection-pack/<?= (int)$r['id'] ?>/edit">Edit</a>
            <?php endif; ?>
            <?php if (hasAccess('inspection_packs', 'void') && $r['status'] !== 'void'): ?>
              <?php
              $moduleSlug = 'inspection_packs';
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
