<?php
use App\Models\CompanySite;
flash('flash_success'); flash('flash_error');
$nextStatuses = $nextStatuses ?? [];
$canEdit = hasAccess('company_sites', 'edit');
$canVoid = hasAccess('company_sites', 'void');
?>
<div class="page-header">
  <div>
    <h1><?= e($site['site_name']) ?><?php if (!empty($site['site_code'])): ?> <small class="text-muted">(<?= e($site['site_code']) ?>)</small><?php endif; ?></h1>
    <p class="text-muted mb-0"><?= e($site['address'] ?? '') ?><?= !empty($site['postcode']) ? ' · '.e($site['postcode']) : '' ?> · <?= e(CompanySite::STATUS[$site['status']] ?? $site['status']) ?></p>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-primary" href="<?= \App\Core\Url::base() ?>/site-contractor/create?site_id=<?= (int)$id ?>">Assign Contractor</a>
    <?php if ($canEdit): ?>
    <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/company-site/<?= (int)$id ?>/edit">Edit Site</a>
    <?php endif; ?>
  </div>
</div>
<div class="alert alert-info py-2" style="font-size:0.85rem;"><strong>Master Spec:</strong> Contractors come from Contractor Master via assignments — not duplicated inside this site.</div>
<div class="row g-3">
  <div class="col-lg-8">
<div class="form-card"><dl class="row mb-0">
  <dt class="col-sm-3">Company</dt><dd class="col-sm-9"><?php if (!empty($site['company_id'])): ?><a href="<?= \App\Core\Url::base() ?>/company-profile/<?= (int)$site['company_id'] ?>"><?= e($site['company_name'] ?? 'Company') ?></a><?php else: ?><?= e($site['company_name'] ?? '—') ?><?php endif; ?></dd>
  <dt class="col-sm-3">Type / Status</dt><dd class="col-sm-9"><?= e($site['site_type']) ?> / <?= e(CompanySite::STATUS[$site['status']] ?? $site['status']) ?></dd>
  <dt class="col-sm-3">Responsible</dt><dd class="col-sm-9"><?= e($site['responsible_user_name'] ?: '—') ?></dd>
  <dt class="col-sm-3">Storage</dt><dd class="col-sm-9"><?= nl2br(e($site['storage_description'] ?: '—')) ?></dd>
  <dt class="col-sm-3">Security</dt><dd class="col-sm-9"><?= e($site['security_details'] ?: '—') ?></dd>
  <?php
    $pestName = '—'; $fireName = '—';
    foreach (($contractors ?? []) as $a) {
      if (($a['service_type'] ?? '') === 'pest_control' && $pestName === '—') {
        $pestName = $a['contractor_name'];
      }
      if (($a['service_type'] ?? '') === 'fire_safety' && $fireName === '—') {
        $fireName = $a['contractor_name'];
      }
    }
  ?>
  <dt class="col-sm-3">Pest control</dt><dd class="col-sm-9"><?= e($pestName) ?></dd>
  <dt class="col-sm-3">Fire &amp; safety</dt><dd class="col-sm-9"><?= e($fireName) ?></dd>
  <dt class="col-sm-3">GDP activities</dt><dd class="col-sm-9"><?php
    $labels = [];
    foreach (($siteActivities ?? []) as $code) {
      if (isset(\App\Models\WdaLicence::SITE_ACTIVITIES[$code])) {
        $labels[] = \App\Models\WdaLicence::SITE_ACTIVITIES[$code];
      }
    }
    echo $labels ? e(implode(', ', $labels)) : '—';
  ?></dd>
</dl></div>
  </div>
  <div class="col-lg-4">
    <?php if ($canEdit && !empty($nextStatuses)): ?>
    <div class="form-card">
      <div class="section-heading">Advance status</div>
      <p class="small text-muted mb-2">Active ↔ Under review ↔ Inactive. No void enum.</p>
      <?php foreach ($nextStatuses as $to): ?>
      <form method="POST" class="mb-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="<?= e($to) ?>">
        <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(CompanySite::STATUS[$to] ?? $to) ?></button>
      </form>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<div class="table-card mt-3">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span>Assigned Contractors (from Contractor Master)</span>
    <a class="btn btn-sm btn-primary" href="<?= \App\Core\Url::base() ?>/site-contractor/create?site_id=<?= (int)$id ?>">Assign</a>
  </div>
  <table class="table" style="font-size:0.85rem">
    <thead><tr><th>Contractor</th><th>Service</th><th>Approval / Status</th><th>Next due</th><th>Emergency</th><th></th></tr></thead>
    <tbody>
    <?php if (empty($contractors)): ?>
      <tr><td colspan="6" class="text-muted">No assignments yet. Click Assign to link a contractor from the master list.</td></tr>
    <?php else: foreach ($contractors as $a): ?>
      <tr>
        <td><a href="<?= \App\Core\Url::base() ?>/contractor/<?= (int)$a['contractor_id'] ?>"><?= e($a['contractor_name']) ?></a></td>
        <td><?= e($a['service_type']) ?></td>
        <td><?= e($a['approval_status']) ?> / <?= e($a['status']) ?></td>
        <td><?= e($a['next_due_date'] ?: '—') ?></td>
        <td><?= e($a['emergency_contact'] ?: $a['main_contact'] ?: '—') ?> <?= e($a['emergency_phone'] ?: $a['phone'] ?: '') ?></td>
        <td class="text-nowrap">
          <a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::base() ?>/site-contractor/<?= (int)$a['id'] ?>">View</a>
          <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/site-contractor/<?= (int)$a['id'] ?>/edit">Edit</a>
          <?php if (hasAccess('company_sites','void')): ?>
          <form method="POST" action="<?= \App\Core\Url::base() ?>/site-contractor/void" class="d-inline" onsubmit="var r=prompt('Void assignment?\nMandatory reason:'); if(!r||!r.trim()){alert('Reason required');return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;">
            <?php csrfField(); ?>
            <input type="hidden" name="void_id" value="<?= (int)$a['id'] ?>">
            <input type="hidden" name="void_reason" value="">
            <button type="submit" class="btn btn-sm btn-outline-warning">Void</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<div class="row g-3 mt-1">
  <div class="col-lg-6"><div class="table-card"><div class="card-header">Assets for this site</div>
    <table class="table"><?php foreach ($evidence['assets'] as $a): ?><tr><td><?= e($a['asset_tag']) ?></td><td><?= e($a['asset_name']) ?></td><td><?= e($a['status']) ?></td></tr><?php endforeach; ?></table>
  </div></div>
  <div class="col-lg-6"><div class="table-card"><div class="card-header">Recent Premises Checks</div>
    <table class="table"><?php foreach ($evidence['premises'] as $p): ?><tr><td><?= e($p['check_number']) ?></td><td><?= e($p['check_date']) ?></td><td><?= e($p['status']) ?></td></tr><?php endforeach; ?></table>
  </div></div>
</div>

<div class="table-card mt-3">
  <div class="card-header">Site documents</div>
  <p class="small text-muted px-3 mb-2 pt-2">Multiple attachments (WDA, floor plan, insurance, policy, other). SoftLifecycle void — never hard delete.</p>
  <?php if ($canEdit): ?>
  <form method="POST" enctype="multipart/form-data" class="px-3 pb-3">
    <?php csrfField(); ?>
    <input type="hidden" name="upload_site_doc" value="1">
    <div class="row g-2 align-items-end">
      <div class="col-md-3">
        <label class="form-label">Title *</label>
        <input name="doc_title" class="form-control form-control-sm" required>
      </div>
      <div class="col-md-2">
        <label class="form-label">Type</label>
        <select name="doc_type" class="form-select form-select-sm">
          <?php foreach (CompanySite::DOC_TYPES as $k=>$v): ?>
          <option value="<?= e($k) ?>"><?= e($v) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">File *</label>
        <?php
          $saName = 'doc_file';
          $saId = 'site_doc_file';
          $saAccept = '.pdf,.jpg,.jpeg,.png,.gif,.webp,.doc,.docx,.xls,.xlsx';
          $saRequired = true;
          $saClass = 'form-control-sm';
          $saAriaLabel = 'Site document file';
          require __DIR__ . '/../partials/smart_attachment.php';
        ?>
      </div>
      <div class="col-md-2">
        <label class="form-label">Notes</label>
        <input name="doc_notes" class="form-control form-control-sm">
      </div>
      <div class="col-md-2">
        <button class="btn btn-sm btn-primary w-100">Upload</button>
      </div>
    </div>
  </form>
  <?php endif; ?>
  <table class="table" style="font-size:0.85rem">
    <thead><tr><th>Title</th><th>Type</th><th>File</th><th>Uploaded</th><th></th></tr></thead>
    <tbody>
    <?php if (empty($documents)): ?>
      <tr><td colspan="5" class="text-muted">No documents yet.</td></tr>
    <?php else: foreach ($documents as $doc): ?>
      <tr>
        <td><?= e($doc['title']) ?></td>
        <td><?= e(CompanySite::DOC_TYPES[$doc['doc_type']] ?? $doc['doc_type']) ?></td>
        <td>
          <?php if (!empty($doc['file_path'])): ?>
          <a href="<?= e(fileUrl($doc['file_path'])) ?>" target="_blank" rel="noopener"><?= e($doc['original_filename'] ?: basename($doc['file_path'])) ?></a>
          <?php else: ?>—<?php endif; ?>
        </td>
        <td><?= e($doc['uploaded_by_name'] ?: '—') ?><br><small class="text-muted"><?= e($doc['created_at'] ?? '') ?></small></td>
        <td>
          <?php if ($canVoid): ?>
          <form method="POST" class="d-inline" onsubmit="var r=prompt('Void this document?\nMandatory reason:'); if(!r||!r.trim()){alert('Reason required');return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;">
            <?php csrfField(); ?>
            <input type="hidden" name="void_site_doc_id" value="<?= (int)$doc['id'] ?>">
            <input type="hidden" name="void_reason" value="">
            <button type="submit" class="btn btn-sm btn-outline-warning">Void</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
