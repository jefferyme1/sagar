<?php
use App\Models\GdpGapAnalysis;
$badge = ['green' => 'success', 'amber' => 'warning', 'red' => 'danger'];
$lifeBadge = ['draft' => 'secondary', 'final' => 'primary', 'void' => 'dark'];
function ukDateGap(?string $d): string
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
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><i class="bi bi-clipboard-data me-2"></i>GDP Gap Analysis</h1>
    <p class="text-muted mb-0">Live inspection-readiness checklist from current module data. Internal tool only — not MHRA approval.</p>
  </div>
  <div class="d-flex gap-2">
    <?php if (hasAccess('gdp_gap_analysis', 'create')): ?>
      <a href="<?= \App\Core\Url::base() ?>/gdp-gap-analysis/create" class="btn btn-primary">New Assessment</a>
      <a href="<?= \App\Core\Url::base() ?>/gdp-gap-analysis?create=snapshot" class="btn btn-outline-primary">Quick Snapshot</a>
    <?php endif; ?>
  </div>
</div>

<div class="alert alert-light border small">Green/amber/red scores are derived from portal records for AARJAY internal preparation. They do <strong>not</strong> certify GDP compliance or MHRA approval.</div>

<div class="row g-3 mb-3">
  <div class="col-md-4"><div class="stat-card"><div class="stat-icon bg-success"><i class="bi bi-check-circle"></i></div><div><div class="stat-value"><?= (int)$liveCounts['green'] ?></div><div class="stat-label">Green</div></div></div></div>
  <div class="col-md-4"><div class="stat-card"><div class="stat-icon bg-warning"><i class="bi bi-exclamation-triangle"></i></div><div><div class="stat-value"><?= (int)$liveCounts['amber'] ?></div><div class="stat-label">Amber</div></div></div></div>
  <div class="col-md-4"><div class="stat-card"><div class="stat-icon bg-danger"><i class="bi bi-x-octagon"></i></div><div><div class="stat-value"><?= (int)$liveCounts['red'] ?></div><div class="stat-label">Red</div></div></div></div>
</div>

<div class="table-card mb-3">
  <div class="card-header"><span>Live Readiness Preview</span></div>
  <div class="table-responsive">
    <table class="table" style="font-size:0.83rem;">
      <thead><tr><th>Item</th><th>Module</th><th>Status</th><th>Evidence</th><th>Action</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($liveItems as $it): ?>
          <tr>
            <td><strong><?= e($it['item_label']) ?></strong></td>
            <td><?= e($it['linked_module']) ?></td>
            <td><span class="badge bg-<?= $badge[$it['status']] ?>"><?= strtoupper(e($it['status'])) ?></span></td>
            <td><?= e($it['evidence_summary']) ?></td>
            <td><?= e($it['action_required'] ?: '—') ?></td>
            <td><?php if (!empty($it['source_route'])): ?><a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?><?= e($it['source_route']) ?>">Open</a><?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="table-card">
  <div class="card-header"><span>Saved Assessments (<?= (int)$total ?>)</span></div>
  <div class="table-responsive">
    <table class="table" style="font-size:0.83rem;">
      <thead><tr><th>Analysis #</th><th>Date</th><th>Site / MHRA</th><th>Assessed By</th><th>Lifecycle</th><th>Overall</th><th>G/A/R</th><th>Actions</th></tr></thead>
      <tbody>
        <?php if (empty($analyses)): ?>
          <tr><td colspan="8" class="text-center text-muted py-4">No saved gap analyses yet.</td></tr>
        <?php else: foreach ($analyses as $a): ?>
          <tr>
            <td><a href="<?= \App\Core\Url::base() ?>/gdp-gap-analysis/<?= (int)$a['id'] ?>"><?= e($a['analysis_number']) ?></a></td>
            <td><?= ukDateGap($a['assessment_date']) ?></td>
            <td>
              <?= e($a['site_name'] ?? '—') ?>
              <?php if (!empty($a['mhra_inspection_id'])): ?>
                <br><a href="<?= \App\Core\Url::base() ?>/mhra-inspection/<?= (int)$a['mhra_inspection_id'] ?>"><?= e($a['inspection_number'] ?: ('#' . $a['mhra_inspection_id'])) ?></a>
              <?php endif; ?>
            </td>
            <td><?= e($a['assessed_by_name'] ?: '—') ?></td>
            <td><span class="badge bg-<?= $lifeBadge[$a['status'] ?? 'draft'] ?? 'secondary' ?>"><?= e(GdpGapAnalysis::LIFECYCLE[$a['status'] ?? 'draft'] ?? ($a['status'] ?? 'draft')) ?></span></td>
            <td><?= e(GdpGapAnalysis::OVERALL[$a['overall_status']] ?? $a['overall_status']) ?></td>
            <td><span class="text-success"><?= (int)$a['green_count'] ?></span> / <span class="text-warning"><?= (int)$a['amber_count'] ?></span> / <span class="text-danger"><?= (int)$a['red_count'] ?></span></td>
            <td class="d-flex gap-1">
              <a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::base() ?>/gdp-gap-analysis/<?= (int)$a['id'] ?>">View</a>
              <?php if (hasAccess('gdp_gap_analysis', 'void') && ($a['status'] ?? '') !== 'void'): ?>
                <?php $moduleSlug = 'gdp_gap_analysis'; $recordId = (int)$a['id']; $recordLabel = $a['analysis_number']; $voidButtonRequiredAction = 'void'; require __DIR__ . '/../partials/void_button.php'; unset($voidButtonRequiredAction); ?>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
