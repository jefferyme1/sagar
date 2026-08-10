<?php
use App\Models\MhraInspection;
function mvd($d){return (!$d||$d==='0000-00-00')?'—':e(date('d/m/Y',strtotime($d)));}
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><?= e($row['inspection_number']) ?></h1>
    <p class="text-muted mb-0"><?= e($row['site_name'] ?? '—') ?> · <?= e(MhraInspection::STATUS[$row['status']] ?? $row['status']) ?></p>
  </div>
  <div class="d-flex gap-2">
    <?php if (hasAccess('gdp_gap_analysis', 'create')): ?>
      <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/gdp-gap-analysis/create?mhra_inspection_id=<?= (int)$id ?>"><i class="bi bi-clipboard-data me-1"></i>Raise Gap Analysis</a>
    <?php endif; ?>
    <?php if (hasAccess('inspection_packs', 'create')): ?>
      <a class="btn btn-outline-primary" href="<?= \App\Core\Url::base() ?>/inspection-pack/create?mhra_inspection_id=<?= (int)$id ?>"><i class="bi bi-file-earmark-zip me-1"></i>Raise Inspection Pack</a>
    <?php endif; ?>
    <?php if (hasAccess('mhra_inspections', 'edit') && !in_array($row['status'], ['closed', 'void'], true)): ?>
      <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/mhra-inspection/<?= (int)$id ?>/edit">Edit</a>
    <?php endif; ?>
  </div>
</div>
<div class="form-card"><dl class="row"><dt class="col-sm-3">Date / Type</dt><dd class="col-sm-9"><?= mvd($row['inspection_date']) ?> / <?= e($row['inspection_type']) ?></dd><dt class="col-sm-3">Inspector / Ref</dt><dd class="col-sm-9"><?= e($row['inspector_name']?:'—') ?> / <?= e($row['authority_reference']?:'—') ?></dd><dt class="col-sm-3">Scope</dt><dd class="col-sm-9"><?= nl2br(e($row['scope'])) ?></dd><dt class="col-sm-3">Findings</dt><dd class="col-sm-9"><?= nl2br(e($row['findings']?:'—')) ?></dd><dt class="col-sm-3">Critical/Major/Minor</dt><dd class="col-sm-9"><?= nl2br(e(($row['critical_findings']?:'None')."\n".($row['major_findings']?:'None')."\n".($row['minor_findings']?:'None'))) ?></dd><dt class="col-sm-3">CAPA</dt><dd class="col-sm-9"><?= e($row['capa_number']?:'—') ?></dd><dt class="col-sm-3">Closure</dt><dd class="col-sm-9"><?= nl2br(e($row['closure_status']?:'—')) ?></dd></dl></div>

<?php $nextStatuses = $nextStatuses ?? []; ?>
<?php if (hasAccess('mhra_inspections', 'edit') && !empty($nextStatuses)): ?>
<div class="form-card mt-3">
  <div class="section-heading">Advance status</div>
  <p class="small text-muted mb-2">Forward path only. Critical/major findings cannot skip CAPA path. Close requires e-sign. Void uses SoftLifecycle.</p>
  <?php foreach ($nextStatuses as $to): ?>
    <?php if ($to === 'closed'): ?>
    <form method="POST" class="mb-2 border rounded p-2">
      <?php csrfField(); ?>
      <input type="hidden" name="advance_status" value="closed">
      <p class="small mb-2">→ <strong>Closed</strong> — electronic signature required.</p>
      <label class="form-label small mb-0">Closure status notes</label>
      <textarea name="closure_status" class="form-control form-control-sm mb-2" rows="3" required><?= e($row['closure_status'] ?? '') ?></textarea>
      <?php $esignSignatures = $esignSignatures ?? []; require __DIR__ . '/../partials/esign_fields.php'; ?>
      <button class="btn btn-sm btn-success w-100">→ Closed</button>
    </form>
    <?php else: ?>
    <form method="POST" class="mb-2">
      <?php csrfField(); ?>
      <input type="hidden" name="advance_status" value="<?= e($to) ?>">
      <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(MhraInspection::STATUS[$to] ?? $to) ?></button>
    </form>
    <?php endif; ?>
  <?php endforeach; ?>
</div>
<?php endif; ?>
