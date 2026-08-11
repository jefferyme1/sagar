<?php
use App\Models\GdpGapAnalysis;
$badge = ['green' => 'success', 'amber' => 'warning', 'red' => 'danger'];
$lifeBadge = ['draft' => 'secondary', 'final' => 'primary', 'void' => 'dark'];
function ukDateGapV(?string $d): string
{
    if (!$d || $d === '0000-00-00') {
        return '—';
    }
    try {
        return (new DateTime($d))->format('d/m/Y');
    } catch (Exception $e) {
        return e($d);
    }
}
$canEdit = hasAccess('gdp_gap_analysis', 'edit') && ($analysis['status'] ?? '') === 'draft';
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1>
      <i class="bi bi-clipboard-data me-2"></i><?= e($analysis['analysis_number']) ?>
      <span class="badge bg-<?= $lifeBadge[$analysis['status'] ?? 'draft'] ?? 'secondary' ?>"><?= e(GdpGapAnalysis::LIFECYCLE[$analysis['status'] ?? 'draft'] ?? 'draft') ?></span>
    </h1>
    <p class="text-muted mb-0">
      Assessment <?= ukDateGapV($analysis['assessment_date']) ?>
      · <?= e(GdpGapAnalysis::OVERALL[$analysis['overall_status']] ?? $analysis['overall_status']) ?>
    </p>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <a class="btn btn-outline-success" href="?export=json"><i class="bi bi-download me-1"></i>Export JSON</a>
    <?php if (hasAccess('inspection_packs', 'create')): ?>
      <a class="btn btn-outline-primary" href="<?= \App\Core\Url::base() ?>/inspection-pack/create<?= !empty($analysis['mhra_inspection_id']) ? ('?mhra_inspection_id=' . (int)$analysis['mhra_inspection_id']) : '' ?>">Raise Inspection Pack</a>
    <?php endif; ?>
    <a href="<?= \App\Core\Url::base() ?>/gdp-gap-analysis" class="btn btn-outline-secondary">Back</a>
  </div>
</div>

<div class="alert alert-light border small">Internal readiness snapshot only — not MHRA approval or GDP certification.</div>

<div class="row g-3 mb-3">
  <div class="col-md-3"><div class="stat-card"><div class="stat-icon bg-success"><i class="bi bi-check"></i></div><div><div class="stat-value"><?= (int)$analysis['green_count'] ?></div><div class="stat-label">Green</div></div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-icon bg-warning"><i class="bi bi-exclamation"></i></div><div><div class="stat-value"><?= (int)$analysis['amber_count'] ?></div><div class="stat-label">Amber</div></div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-icon bg-danger"><i class="bi bi-x"></i></div><div><div class="stat-value"><?= (int)$analysis['red_count'] ?></div><div class="stat-label">Red</div></div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-icon bg-primary"><i class="bi bi-person"></i></div><div><div class="stat-value" style="font-size:1rem;"><?= e($analysis['assessed_by_name'] ?: '—') ?></div><div class="stat-label">Assessed By</div></div></div></div>
</div>

<div class="row g-3 mb-3">
  <div class="col-md-8">
    <div class="form-card mb-3">
      <div class="section-heading">Summary</div>
      <p class="mb-2"><?= nl2br(e($analysis['summary'] ?: 'No summary recorded.')) ?></p>
      <dl class="row mb-0" style="font-size:.88rem">
        <dt class="col-sm-3">Site</dt><dd class="col-sm-9"><?= e($analysis['site_name'] ?? '—') ?></dd>
        <dt class="col-sm-3">MHRA</dt>
        <dd class="col-sm-9">
          <?php if (!empty($analysis['mhra_inspection_id'])): ?>
            <a href="<?= \App\Core\Url::base() ?>/mhra-inspection/<?= (int)$analysis['mhra_inspection_id'] ?>"><?= e($analysis['inspection_number'] ?: ('#' . $analysis['mhra_inspection_id'])) ?></a>
          <?php else: ?>—<?php endif; ?>
        </dd>
        <?php if (($analysis['status'] ?? '') === 'final'): ?>
          <dt class="col-sm-3">Finalized</dt>
          <dd class="col-sm-9"><?= e($analysis['finalized_by_name'] ?: '—') ?> · <?= e($analysis['finalized_at'] ?: '—') ?></dd>
        <?php endif; ?>
      </dl>
    </div>
  </div>
  <div class="col-md-4">
    <?php $nextStatuses = $nextStatuses ?? []; ?>
    <?php if ($canEdit && !empty($nextStatuses)): ?>
    <div class="form-card mb-3">
      <div class="section-heading">Advance status</div>
      <p class="small text-muted">draft→final locks checklist edits. Internal snapshot only — not MHRA approval. Finalize requires e-sign.</p>
      <?php foreach ($nextStatuses as $to): ?>
        <?php if ($to === 'final'): ?>
        <form method="POST" class="mb-2 border rounded p-2">
          <?php csrfField(); ?>
          <input type="hidden" name="advance_status" value="final">
          <p class="small mb-2">→ <strong>Final</strong> — electronic signature required.</p>
          <?php $esignSignatures = $esignSignatures ?? []; require __DIR__ . '/../partials/esign_fields.php'; ?>
          <button class="btn btn-primary w-100">→ Final</button>
        </form>
        <?php else: ?>
        <form method="POST" class="mb-2">
          <?php csrfField(); ?>
          <input type="hidden" name="advance_status" value="<?= e($to) ?>">
          <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(GdpGapAnalysis::LIFECYCLE[$to] ?? $to) ?></button>
        </form>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if (hasAccess('gdp_gap_analysis', 'void') && ($analysis['status'] ?? '') !== 'void'): ?>
    <div class="form-card">
      <div class="section-heading">Void</div>
      <?php $moduleSlug = 'gdp_gap_analysis'; $recordId = (int)$id; $recordLabel = $analysis['analysis_number']; $voidButtonRequiredAction = 'void'; require __DIR__ . '/../partials/void_button.php'; unset($voidButtonRequiredAction); ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<div class="table-card">
  <div class="card-header"><span>Checklist Items</span></div>
  <div class="table-responsive">
    <table class="table" style="font-size:0.82rem;">
      <thead><tr><th>Item</th><th>Module</th><th>Status</th><th>Evidence</th><th>Action / Edit</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($items as $it): ?>
          <tr>
            <td><strong><?= e($it['item_label']) ?></strong></td>
            <td><?= e($it['linked_module']) ?></td>
            <td><span class="badge bg-<?= $badge[$it['status']] ?>"><?= strtoupper(e($it['status'])) ?></span></td>
            <td><?= e($it['evidence_summary']) ?></td>
            <td>
              <?php if ($canEdit): ?>
                <form method="POST" class="row g-1">
                  <?php csrfField(); ?>
                  <input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>">
                  <div class="col-md-3">
                    <select name="status" class="form-select form-select-sm">
                      <?php foreach (GdpGapAnalysis::STATUSES as $k => $v): ?>
                        <option value="<?= e($k) ?>" <?= $it['status'] === $k ? 'selected' : '' ?>><?= e($k) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-md-4"><input name="evidence_summary" class="form-control form-control-sm" value="<?= e($it['evidence_summary']) ?>"></div>
                  <div class="col-md-4"><input name="action_required" class="form-control form-control-sm" value="<?= e($it['action_required']) ?>"></div>
                  <div class="col-md-1"><button class="btn btn-sm btn-outline-primary">Save</button></div>
                </form>
              <?php else: ?>
                <?= e($it['action_required'] ?: '—') ?>
              <?php endif; ?>
            </td>
            <td>
              <?php if (!empty($it['source_route'])): ?>
                <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?><?= e($it['source_route']) ?>">Open</a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
