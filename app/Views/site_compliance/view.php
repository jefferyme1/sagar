<?php
use App\Models\SiteCompliance;
function scv(?string $d): string
{
    return (!$d || $d === '0000-00-00') ? '—' : e(date('d/m/Y', strtotime($d)));
}
$base = [
    'premises_checks' => 'premises-check',
    'cleaning_logs' => 'cleaning-log',
    'pest_control_logs' => 'pest-control',
    'fire_safety_records' => 'fire-safety',
][$module];
$ref = $row[$cfg['ref']] ?? ('#' . $id);
$siteLabel = trim(($row['site_code'] ? $row['site_code'] . ' · ' : '') . ($row['site_name'] ?? $row['site_profile_name'] ?? ''));
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><?= e($ref) ?></h1>
    <p class="text-muted mb-0"><?= e($cfg['title']) ?> · <?= e(SiteCompliance::STATUS[$row['status']] ?? $row['status']) ?></p>
  </div>
  <div class="d-flex gap-2">
    <?php if (($row['status'] ?? '') !== 'void' && !in_array($row['status'] ?? '', ['closed'], true) && hasAccess($module, 'edit')): ?>
      <a href="<?= \App\Core\Url::base() ?>/<?= $base ?>/<?= (int)$id ?>/edit" class="btn btn-primary">Edit</a>
    <?php endif; ?>
    <a href="<?= \App\Core\Url::base() ?>/<?= $base ?>" class="btn btn-outline-secondary">Back</a>
  </div>
</div>
<?php if (($row['status'] ?? '') === 'void'): ?>
  <div class="alert alert-secondary">Voided<?= !empty($row['void_reason']) ? ': ' . e($row['void_reason']) : '' ?>. Retained for audit.</div>
<?php endif; ?>
<div class="form-card">
  <div class="section-heading">Record</div>
  <dl class="row mb-0">
    <dt class="col-sm-3">Site</dt><dd class="col-sm-9"><?= e($siteLabel ?: '—') ?></dd>
    <dt class="col-sm-3">Date</dt><dd class="col-sm-9"><?= scv($row[$cfg['date']] ?? null) ?></dd>
    <dt class="col-sm-3">Status</dt><dd class="col-sm-9"><?= e(SiteCompliance::STATUS[$row['status']] ?? $row['status']) ?></dd>
    <?php if ($module === 'premises_checks'): ?>
      <dt class="col-sm-3">Area</dt><dd class="col-sm-9"><?= e($row['area'] ?? '—') ?></dd>
      <dt class="col-sm-3">Checked by</dt><dd class="col-sm-9"><?= e($row['staff_name'] ?? '—') ?></dd>
      <?php foreach (['storage_condition','cleanliness','security','pest_signs','fire_exits','lighting','damage'] as $f): ?>
        <dt class="col-sm-3"><?= e(ucwords(str_replace('_',' ',$f))) ?></dt><dd class="col-sm-9"><?= e($row[$f] ?? '—') ?></dd>
      <?php endforeach; ?>
    <?php elseif ($module === 'cleaning_logs'): ?>
      <dt class="col-sm-3">Area cleaned</dt><dd class="col-sm-9"><?= e($row['area_cleaned'] ?? '—') ?></dd>
      <dt class="col-sm-3">Staff</dt><dd class="col-sm-9"><?= e($row['staff_name'] ?? '—') ?></dd>
      <dt class="col-sm-3">Checklist</dt><dd class="col-sm-9"><?= nl2br(e($row['checklist'] ?? '—')) ?></dd>
      <dt class="col-sm-3">Issue notes</dt><dd class="col-sm-9"><?= nl2br(e($row['issue_notes'] ?? '—')) ?></dd>
    <?php elseif ($module === 'pest_control_logs'): ?>
      <dt class="col-sm-3">Contractor</dt><dd class="col-sm-9"><?= e($row['contractor_name'] ?? '—') ?></dd>
      <dt class="col-sm-3">Report ref</dt><dd class="col-sm-9"><?= e($row['report_reference'] ?? '—') ?></dd>
      <dt class="col-sm-3">Next visit</dt><dd class="col-sm-9"><?= scv($row['next_visit_date'] ?? null) ?></dd>
      <dt class="col-sm-3">Findings</dt><dd class="col-sm-9"><?= nl2br(e($row['findings'] ?? '—')) ?></dd>
      <dt class="col-sm-3">Actions</dt><dd class="col-sm-9"><?= nl2br(e($row['actions'] ?? '—')) ?></dd>
      <dt class="col-sm-3">Trends</dt><dd class="col-sm-9"><?= nl2br(e($row['trends'] ?? '—')) ?></dd>
    <?php else: ?>
      <dt class="col-sm-3">Type</dt><dd class="col-sm-9"><?= e($row['record_type'] ?? '—') ?></dd>
      <dt class="col-sm-3">Contractor</dt><dd class="col-sm-9"><?= e($row['contractor_name'] ?? '—') ?></dd>
      <dt class="col-sm-3">Next due</dt><dd class="col-sm-9"><?= scv($row['next_due_date'] ?? null) ?></dd>
      <dt class="col-sm-3">Details</dt><dd class="col-sm-9"><?= nl2br(e($row['details'] ?? '—')) ?></dd>
      <dt class="col-sm-3">Actions</dt><dd class="col-sm-9"><?= nl2br(e($row['actions'] ?? '—')) ?></dd>
      <dt class="col-sm-3">Emergency contacts</dt><dd class="col-sm-9"><?= nl2br(e($row['emergency_contacts'] ?? '—')) ?></dd>
    <?php endif; ?>
    <?php if (!empty($row['follow_up_action'])): ?>
      <dt class="col-sm-3">Follow-up</dt><dd class="col-sm-9"><?= nl2br(e($row['follow_up_action'])) ?></dd>
    <?php endif; ?>
    <dt class="col-sm-3">Created by</dt><dd class="col-sm-9"><?= e($row['created_by_name'] ?? '—') ?></dd>
  </dl>
</div>

<?php $nextStatuses = $nextStatuses ?? []; ?>
<?php if (hasAccess($module, 'edit') && !empty($nextStatuses)): ?>
<div class="form-card mt-3">
  <div class="section-heading">Advance status</div>
  <p class="small text-muted mb-2">Forward path only. Close requires e-sign. Void uses SoftLifecycle.</p>
  <?php foreach ($nextStatuses as $to): ?>
    <?php if ($to === 'closed'): ?>
    <form method="POST" class="mb-2 border rounded p-2">
      <?php csrfField(); ?>
      <input type="hidden" name="advance_status" value="closed">
      <p class="small mb-2">→ <strong>Closed</strong> — electronic signature required.</p>
      <?php if (in_array($module, ['premises_checks', 'cleaning_logs'], true) && in_array($row['status'], ['issue_found', 'follow_up_required'], true)): ?>
      <label class="form-label small mb-0">Follow-up action</label>
      <textarea name="follow_up_action" class="form-control form-control-sm mb-2" rows="2"><?= e($row['follow_up_action'] ?? '') ?></textarea>
      <?php endif; ?>
      <?php $esignSignatures = $esignSignatures ?? []; require __DIR__ . '/../partials/esign_fields.php'; ?>
      <button class="btn btn-sm btn-success w-100">→ Closed</button>
    </form>
    <?php elseif ($to === 'follow_up_required' && in_array($module, ['premises_checks', 'cleaning_logs'], true)): ?>
    <form method="POST" class="mb-2 border rounded p-2">
      <?php csrfField(); ?>
      <input type="hidden" name="advance_status" value="follow_up_required">
      <p class="small mb-2">→ <strong>Follow-up Required</strong></p>
      <label class="form-label small mb-0">Follow-up action</label>
      <textarea name="follow_up_action" class="form-control form-control-sm mb-2" rows="2"><?= e($row['follow_up_action'] ?? '') ?></textarea>
      <button class="btn btn-sm btn-outline-warning w-100">→ Follow-up Required</button>
    </form>
    <?php else: ?>
    <form method="POST" class="mb-2">
      <?php csrfField(); ?>
      <input type="hidden" name="advance_status" value="<?= e($to) ?>">
      <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(SiteCompliance::STATUS[$to] ?? $to) ?></button>
    </form>
    <?php endif; ?>
  <?php endforeach; ?>
</div>
<?php endif; ?>
