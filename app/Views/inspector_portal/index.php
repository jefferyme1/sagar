<?php
$base = \App\Core\Url::base();
$s = $summary ?? [];
?>
<?php flash('flash_success'); flash('flash_error'); ?>

<div class="page-header">
  <div>
    <h1><i class="bi bi-clipboard2-check me-2"></i>Inspector Portal</h1>
    <p class="text-muted mb-0" style="max-width:42rem">Read-only inspection readiness overview. No create, edit or delete actions are available from this portal.</p>
  </div>
</div>

<div class="alert alert-info py-2 small mb-4">
  <i class="bi bi-info-circle me-1"></i>View-only mode — use linked modules for detail; write actions are disabled here.
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-md-4 col-xl-2">
    <div class="stat-card"><div class="stat-value"><?= (int)($s['wda_total'] ?? 0) ?></div><div class="stat-label">WDA licences</div></div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="stat-card"><div class="stat-value text-warning"><?= (int)($s['wda_review_due_90'] ?? 0) ?></div><div class="stat-label">WDA review ≤90d</div></div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="stat-card"><div class="stat-value"><?= (int)($s['sops_effective'] ?? 0) ?></div><div class="stat-label">Effective SOPs</div></div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="stat-card"><div class="stat-value text-danger"><?= (int)($s['open_recalls'] ?? 0) ?></div><div class="stat-label">Open recalls</div></div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="stat-card"><div class="stat-value text-danger"><?= (int)($s['open_complaints'] ?? 0) ?></div><div class="stat-label">Open complaints</div></div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="stat-card"><div class="stat-value"><?= e((string)($s['training_compliance_pct'] ?? 0)) ?>%</div><div class="stat-label">Training compliance</div></div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="stat-card">
      <div class="stat-value"><?= (int)($s['excursions_open'] ?? 0) ?></div>
      <div class="stat-label">Open temp excursions</div>
      <div class="small text-muted mt-1">Pending RP: <?= (int)($s['excursions_pending_rp'] ?? 0) ?></div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="stat-card">
      <div class="stat-value"><?= (int)($s['training_completed'] ?? 0) ?> / <?= (int)($s['training_total'] ?? 0) ?></div>
      <div class="stat-label">Training matrix completed</div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="stat-card">
      <div class="stat-value"><?= (int)($s['inspection_packs'] ?? 0) ?></div>
      <div class="stat-label">Inspection packs</div>
      <div class="mt-2"><a href="<?= $base ?>/inspection-pack" class="small">View inspection packs →</a></div>
    </div>
  </div>
</div>

<div class="form-card mb-3">
  <div class="section-heading">WDA licence summary</div>
  <div class="table-responsive">
    <table class="table table-sm mb-0" style="font-size:.85rem">
      <thead><tr><th>Licence</th><th>Type</th><th>Company</th><th>Review date</th><th>Status</th></tr></thead>
      <tbody>
      <?php if (empty($s['wda_rows'])): ?>
        <tr><td colspan="5" class="text-muted text-center py-3">No WDA licences on record.</td></tr>
      <?php else: foreach ($s['wda_rows'] as $w): ?>
        <tr>
          <td><?= e($w['licence_number'] ?? '—') ?></td>
          <td><?= e($w['licence_type'] ?? '—') ?></td>
          <td><?= e($w['company_name'] ?? '—') ?></td>
          <td><?= e(substr((string)($w['review_date'] ?? ''), 0, 10) ?: '—') ?></td>
          <td><?= e($w['status'] ?? '—') ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="form-card">
  <div class="section-heading">Read-only module links</div>
  <div class="d-flex flex-wrap gap-2">
    <a class="btn btn-sm btn-outline-secondary" href="<?= $base ?>/company-sites">Company &amp; Sites / WDA</a>
    <a class="btn btn-sm btn-outline-secondary" href="<?= $base ?>/sop">SOPs</a>
    <a class="btn btn-sm btn-outline-secondary" href="<?= $base ?>/recall">Recalls</a>
    <a class="btn btn-sm btn-outline-secondary" href="<?= $base ?>/complaint">Complaints</a>
    <a class="btn btn-sm btn-outline-secondary" href="<?= $base ?>/temperature-excursion">Temp excursions</a>
    <a class="btn btn-sm btn-outline-secondary" href="<?= $base ?>/training-matrix">Training matrix</a>
    <a class="btn btn-sm btn-outline-secondary" href="<?= $base ?>/inspection-pack">Inspection packs</a>
    <a class="btn btn-sm btn-outline-secondary" href="<?= $base ?>/gdp-gap-analysis">GDP Gap Analysis</a>
  </div>
</div>
