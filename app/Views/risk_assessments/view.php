<?php
function ukDateRisk(?string $d): string { if (!$d || $d==='0000-00-00') return '—'; try { return (new DateTime($d))->format('d/m/Y'); } catch(Exception $e){ return htmlspecialchars($d);} }
$ratingBadge = ['low'=>'<span class="badge bg-success">Low</span>','medium'=>'<span class="badge bg-warning text-dark">Medium</span>','high'=>'<span class="badge bg-danger">High</span>','critical'=>'<span class="badge bg-dark">Critical</span>'];
$statusBadge = ['draft'=>'<span class="badge bg-secondary">Draft</span>','active'=>'<span class="badge bg-success">Active</span>','under_review'=>'<span class="badge bg-warning text-dark">Under Review</span>','closed'=>'<span class="badge bg-dark">Closed</span>','void'=>'<span class="badge bg-danger">Void</span>'];
$nextStatuses = $nextStatuses ?? [];
$canEdit = hasAccess('risk_assessments','edit') && !in_array($risk['status'],['closed','void'],true);
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><i class="bi bi-shield-exclamation me-2"></i><?= e($risk['risk_number']) ?> <?= $ratingBadge[$risk['risk_rating']] ?? '' ?> <?= $statusBadge[$risk['status']] ?? '' ?></h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
      <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/risk-assessment">Risk Assessments</a></li>
      <li class="breadcrumb-item active"><?= e($risk['risk_number']) ?></li>
    </ol></nav>
  </div>
  <div class="d-flex gap-2">
    <?php if ($canEdit): ?><a href="<?= \App\Core\Url::base() ?>/risk-assessment/<?= $id ?>/edit" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit</a><?php endif; ?>
    <a href="<?= \App\Core\Url::base() ?>/risk-assessment" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
  </div>
</div>
<div class="row g-3 mb-4">
  <div class="col-md-8">
    <div class="form-card">
      <div class="section-heading">Risk Details</div>
      <div style="font-size:0.9rem;">
        <h5><?= e($risk['title']) ?></h5>
        <p style="white-space:pre-wrap;"><?= e($risk['risk_description']) ?></p>
        <hr>
        <div class="row g-3">
          <div class="col-md-3"><strong>Area:</strong> <?= e($risk['risk_area']) ?></div>
          <div class="col-md-3"><strong>Likelihood:</strong> <?= e($risk['likelihood']) ?></div>
          <div class="col-md-3"><strong>Impact:</strong> <?= e($risk['impact']) ?></div>
          <div class="col-md-3"><strong>Rating:</strong> <?= $ratingBadge[$risk['risk_rating']] ?? e($risk['risk_rating']) ?></div>
          <div class="col-12"><strong>Mitigation:</strong><div class="p-2 bg-light rounded mt-1" style="white-space:pre-wrap;"><?= e($risk['mitigation'] ?: '—') ?></div></div>
          <div class="col-md-4"><strong>Owner:</strong> <?= e($risk['owner'] ?? '—') ?></div>
          <div class="col-md-4"><strong>Site:</strong> <?= e($risk['site_name'] ?? '—') ?></div>
          <div class="col-md-4"><strong>Review Date:</strong> <?= ukDateRisk($risk['review_date']) ?></div>
          <div class="col-md-4"><strong>Status:</strong> <?= $statusBadge[$risk['status']] ?? e($risk['status']) ?></div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="form-card mb-3">
      <div class="section-heading">Meta</div>
      <div style="font-size:0.85rem;">
        <div class="mb-2"><strong>Created:</strong> <?= ukDateRisk($risk['created_at']) ?> by <?= e($risk['created_by_name'] ?? 'System') ?></div>
        <div class="mb-2"><strong>Updated:</strong> <?= ukDateRisk($risk['updated_at']) ?></div>
      </div>
    </div>
    <?php if ($canEdit && !empty($nextStatuses)): ?>
    <div class="form-card">
      <div class="section-heading">Advance status</div>
      <p class="small text-muted mb-2">Forward path only. Close requires mitigation + e-sign.</p>
      <?php foreach ($nextStatuses as $to): ?>
        <?php if ($to === 'closed'): ?>
        <form method="POST" class="mb-2 border rounded p-2">
          <?php csrfField(); ?>
          <input type="hidden" name="advance_status" value="closed">
          <p class="small mb-2">→ <strong>Closed</strong> — electronic signature required.</p>
          <?php $esignSignatures = $esignSignatures ?? []; require __DIR__ . '/../partials/esign_fields.php'; ?>
          <button class="btn btn-sm btn-success w-100">→ Closed</button>
        </form>
        <?php else: ?>
        <form method="POST" class="mb-2">
          <?php csrfField(); ?>
          <input type="hidden" name="advance_status" value="<?= e($to) ?>">
          <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(\App\Models\RiskAssessment::STATUSES[$to] ?? $to) ?></button>
        </form>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
<div class="d-flex justify-content-end gap-2 mt-3"><a href="<?= \App\Core\Url::base() ?>/risk-assessment" class="btn btn-outline-secondary">Back to List</a></div>
