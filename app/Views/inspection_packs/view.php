<?php
use App\Models\InspectionPack;
$statusBadge = [
    'draft' => 'secondary',
    'prepared' => 'info',
    'reviewed' => 'primary',
    'issued' => 'success',
    'void' => 'dark',
];
$next = InspectionPack::TRANSITIONS[$pack['status']] ?? [];
$pct = (int)($completeness['percent'] ?? 0);
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><?= e($pack['pack_number']) ?> <span class="badge bg-<?= $statusBadge[$pack['status']] ?? 'secondary' ?>"><?= e(InspectionPack::STATUS[$pack['status']] ?? $pack['status']) ?></span></h1>
    <p class="text-muted mb-0"><?= e($pack['title']) ?></p>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <a class="btn btn-outline-success" href="?export=json"><i class="bi bi-download me-1"></i>Export JSON</a>
    <?php if (hasAccess('inspection_packs', 'edit') && $pack['status'] !== 'void'): ?>
      <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/inspection-pack/<?= (int)$id ?>/edit">Edit</a>
    <?php endif; ?>
    <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/inspection-pack">Back</a>
  </div>
</div>

<div class="alert alert-light border small">Internal evidence checklist only — not an MHRA approval or GDP certification claim.</div>

<div class="row g-3 mb-3">
  <div class="col-md-8">
    <div class="form-card">
      <div class="section-heading">Pack details</div>
      <dl class="row mb-0" style="font-size:.9rem">
        <dt class="col-sm-4">Context</dt><dd class="col-sm-8"><?= e($pack['inspection_context'] ?: '—') ?></dd>
        <dt class="col-sm-4">Period</dt><dd class="col-sm-8"><?= e(substr($pack['period_start'] ?? '', 0, 10) ?: '—') ?> → <?= e(substr($pack['period_end'] ?? '', 0, 10) ?: '—') ?></dd>
        <dt class="col-sm-4">Prepared by</dt><dd class="col-sm-8"><?= e($pack['prepared_by_name'] ?: '—') ?></dd>
        <dt class="col-sm-4">MHRA inspection</dt>
        <dd class="col-sm-8">
          <?php if (!empty($pack['mhra_inspection_id'])): ?>
            <a href="<?= \App\Core\Url::base() ?>/mhra-inspection/<?= (int)$pack['mhra_inspection_id'] ?>"><?= e($pack['inspection_number'] ?: ('#' . $pack['mhra_inspection_id'])) ?></a>
          <?php else: ?>—<?php endif; ?>
        </dd>
        <dt class="col-sm-4">Notes</dt><dd class="col-sm-8"><?= nl2br(e($pack['notes'] ?: '—')) ?></dd>
      </dl>
    </div>
  </div>
  <div class="col-md-4">
    <div class="form-card mb-3">
      <div class="section-heading">Evidence readiness</div>
      <div class="stat-value mb-1"><?= $pct ?>%</div>
      <div class="progress mb-2" style="height:8px"><div class="progress-bar" style="width:<?= $pct ?>%"></div></div>
      <p class="small text-muted mb-0"><?= (int)$completeness['with_summary'] ?> of <?= (int)$completeness['included'] ?> included sections have a summary (<?= (int)$completeness['total'] ?> total).</p>
    </div>
    <?php if (hasAccess('inspection_packs', 'edit') && $next): ?>
    <div class="form-card mb-3">
      <div class="section-heading">Advance status</div>
      <?php foreach ($next as $to): ?>
        <form method="POST" class="mb-2">
          <?php csrfField(); ?>
          <input type="hidden" name="advance_status" value="<?= e($to) ?>">
          <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(InspectionPack::STATUS[$to] ?? $to) ?></button>
        </form>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if (hasAccess('inspection_packs', 'void') && $pack['status'] !== 'void'): ?>
    <div class="form-card">
      <div class="section-heading">Void</div>
      <?php
      $moduleSlug = 'inspection_packs';
      $recordId = (int)$id;
      $recordLabel = $pack['pack_number'];
      $voidButtonRequiredAction = 'void';
      require __DIR__ . '/../partials/void_button.php';
      unset($voidButtonRequiredAction);
      ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<div class="table-card">
  <div class="card-header">Evidence Sections</div>
  <table class="table" style="font-size:.83rem">
    <thead><tr><th>Section</th><th>Included</th><th>Evidence Summary</th><th>Route</th><th>Format</th><th>Edit</th></tr></thead>
    <tbody>
      <?php foreach ($items as $it): ?>
        <tr>
          <td><strong><?= e($it['section_title']) ?></strong><br><small><?= e($it['section_key']) ?></small></td>
          <td><?= $it['included'] ? 'Yes' : 'No' ?></td>
          <td><?= e($it['evidence_summary']) ?></td>
          <td><a href="<?= \App\Core\Url::base() ?><?= e($it['source_route']) ?>"><?= e($it['source_route']) ?></a></td>
          <td><?= e($it['export_format']) ?></td>
          <td>
            <?php if (hasAccess('inspection_packs', 'edit') && $pack['status'] !== 'void'): ?>
              <form method="POST" class="row g-1">
                <?php csrfField(); ?>
                <input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>">
                <div class="col-2"><input type="checkbox" name="included" value="1" <?= $it['included'] ? 'checked' : '' ?>></div>
                <div class="col-4"><input name="evidence_summary" class="form-control form-control-sm" value="<?= e($it['evidence_summary']) ?>"></div>
                <div class="col-3"><input name="source_route" class="form-control form-control-sm" value="<?= e($it['source_route']) ?>"></div>
                <div class="col-2"><input name="export_format" class="form-control form-control-sm" value="<?= e($it['export_format']) ?>"></div>
                <div class="col-1"><button class="btn btn-sm btn-outline-primary">Save</button></div>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
