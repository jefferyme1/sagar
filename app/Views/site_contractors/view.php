<?php
use App\Models\SiteContractorAssignment;
flash('flash_success');
flash('flash_error');
$canEdit = hasAccess('company_sites', 'edit');
$nextStatuses = $nextStatuses ?? [];
$st = (string)($row['status'] ?? '');
?>
<div class="page-header">
  <div>
    <h1><?= e($row['contractor_name'] ?? 'Assignment') ?></h1>
    <p class="text-muted mb-0">
      <?= e($row['site_code'] ? $row['site_code'] . ' — ' : '') ?><?= e($row['site_name'] ?? '') ?>
      · <?= e(SiteContractorAssignment::STATUSES[$st] ?? $st) ?>
      <?php if (!empty($row['status_changed_at'])): ?>
      <span class="small">(changed <?= e($row['status_changed_at']) ?>)</span>
      <?php endif; ?>
    </p>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/company-site/<?= (int)$row['site_id'] ?>">Back to site</a>
    <?php if ($canEdit && !in_array($st, ['void', 'terminated'], true)): ?>
    <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/site-contractor/<?= (int)$id ?>/edit">Edit</a>
    <?php endif; ?>
  </div>
</div>
<?php if ($st === 'void'): ?>
<div class="alert alert-secondary">Voided<?= !empty($row['void_reason']) ? ': ' . e($row['void_reason']) : '' ?>. Contractor master retained; assignment not reusable.</div>
<?php endif; ?>
<div class="row g-3">
  <div class="col-lg-8">
    <div class="form-card">
      <p class="small text-muted mb-3">One Contractor Master → site assignment. Do not duplicate the contractor record.</p>
      <dl class="row mb-0" style="font-size:0.9rem;">
        <dt class="col-sm-3">Service</dt>
        <dd class="col-sm-9"><?= e(SiteContractorAssignment::SERVICE_TYPES[$row['service_type']] ?? $row['service_type']) ?></dd>
        <dt class="col-sm-3">Approval</dt>
        <dd class="col-sm-9"><?= e(SiteContractorAssignment::APPROVAL[$row['approval_status']] ?? $row['approval_status']) ?></dd>
        <dt class="col-sm-3">Site scope</dt>
        <dd class="col-sm-9">
          <?= e(SiteContractorAssignment::SCOPE_MODES[$row['scope_mode'] ?? ''] ?? ($row['scope_mode'] ?? 'include_sites')) ?>
          <?php
            $scopeSiteIds = $scopeSiteIds ?? [];
            $sitesById = [];
            foreach (($sites ?? []) as $s) { $sitesById[(int)$s['id']] = $s; }
            if (($row['scope_mode'] ?? 'include_sites') !== 'all_sites' && $scopeSiteIds):
          ?>
          <ul class="mb-0 mt-1 small">
            <?php foreach ($scopeSiteIds as $sid):
              $s = $sitesById[$sid] ?? null;
            ?>
            <li><?= e($s ? (($s['site_code']?$s['site_code'].' — ':'').$s['site_name']) : ('#'.$sid)) ?></li>
            <?php endforeach; ?>
          </ul>
          <?php elseif (($row['scope_mode'] ?? '') === 'all_sites'): ?>
          <div class="small text-muted">Applies to all sites in the company.</div>
          <?php endif; ?>
        </dd>
        <dt class="col-sm-3">Scope notes</dt>
        <dd class="col-sm-9" style="white-space:pre-wrap;"><?= e($row['scope'] ?: '—') ?></dd>
        <dt class="col-sm-3">Contract ref</dt>
        <dd class="col-sm-9"><?= e($row['contract_reference'] ?: '—') ?></dd>
        <dt class="col-sm-3">Dates</dt>
        <dd class="col-sm-9">Start <?= e(substr($row['start_date'] ?? '', 0, 10) ?: '—') ?> · Review <?= e(substr($row['expiry_review_date'] ?? '', 0, 10) ?: '—') ?> · Next due <?= e(substr($row['next_due_date'] ?? '', 0, 10) ?: '—') ?></dd>
        <dt class="col-sm-3">Emergency</dt>
        <dd class="col-sm-9"><?= e($row['emergency_contact'] ?: '—') ?> <?= e($row['emergency_phone'] ?: '') ?></dd>
        <dt class="col-sm-3">SLA notes</dt>
        <dd class="col-sm-9" style="white-space:pre-wrap;"><?= e($row['sla_notes'] ?: '—') ?></dd>
        <dt class="col-sm-3">Notes</dt>
        <dd class="col-sm-9" style="white-space:pre-wrap;"><?= e($row['notes'] ?: '—') ?></dd>
      </dl>
    </div>
  </div>
  <div class="col-lg-4">
    <?php if ($canEdit && !empty($nextStatuses)): ?>
    <div class="form-card">
      <div class="section-heading">Advance status</div>
      <p class="small text-muted mb-2">active→suspended|expired|terminated; suspended/expired→active|terminated. Void uses SoftLifecycle.</p>
      <?php foreach ($nextStatuses as $to): ?>
      <form method="POST" class="mb-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="<?= e($to) ?>">
        <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(SiteContractorAssignment::STATUSES[$to] ?? $to) ?></button>
      </form>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
