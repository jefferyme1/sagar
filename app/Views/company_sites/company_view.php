<?php
use App\Models\CompanySite;
flash('flash_success'); flash('flash_error');
$canEdit = hasAccess('company_sites', 'edit');
$canVoid = hasAccess('company_sites', 'void');
$canCreate = hasAccess('company_sites', 'create');
$nextStatuses = $nextStatuses ?? [];
?>
<div class="page-header">
  <div>
    <h1><?= e($company['company_name']) ?></h1>
    <p class="text-muted mb-0">
      <?= e(CompanySite::COMPANY_TYPES[$company['company_type'] ?? ''] ?? ($company['company_type'] ?? '—')) ?>
      · <?= e(CompanySite::COMPANY_STATUS[$company['status'] ?? ''] ?? ($company['status'] ?? '')) ?>
      <?php if (!empty($company['legal_name']) && ($company['legal_name'] !== $company['company_name'])): ?>
      · Legal: <?= e($company['legal_name']) ?>
      <?php endif; ?>
    </p>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <a href="<?= \App\Core\Url::base() ?>/company-sites" class="btn btn-outline-secondary">All companies</a>
    <?php if ($canEdit): ?>
    <a href="<?= \App\Core\Url::base() ?>/company-profile/<?= (int)$id ?>/edit" class="btn btn-primary">Edit company</a>
    <?php endif; ?>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="form-card"><dl class="row mb-0">
      <dt class="col-sm-3">Registration</dt><dd class="col-sm-9"><?= e($company['company_reg_number'] ?: '—') ?></dd>
      <dt class="col-sm-3">VAT</dt><dd class="col-sm-9"><?= e($company['vat_number'] ?: '—') ?></dd>
      <dt class="col-sm-3">WDA #</dt><dd class="col-sm-9"><?= e($company['wda_licence_number'] ?: '—') ?></dd>
      <dt class="col-sm-3">RP</dt><dd class="col-sm-9"><?= e($company['rp_name'] ?: '—') ?> · <?= e($company['rp_email'] ?: '') ?> · <?= e($company['rp_phone'] ?: '') ?></dd>
      <dt class="col-sm-3">Contact</dt><dd class="col-sm-9"><?= e($company['company_email'] ?: '—') ?> · <?= e($company['company_phone'] ?: '') ?></dd>
      <dt class="col-sm-3">Registered office</dt><dd class="col-sm-9"><?= nl2br(e($company['registered_office'] ?: '—')) ?></dd>
      <dt class="col-sm-3">Trading addresses</dt><dd class="col-sm-9"><?= nl2br(e($company['trading_addresses'] ?: '—')) ?></dd>
      <dt class="col-sm-3">GDP scope</dt><dd class="col-sm-9"><?= nl2br(e($company['gdp_scope'] ?: '—')) ?></dd>
    </dl></div>
  </div>
  <div class="col-lg-4">
    <?php if ($canEdit && !empty($nextStatuses)): ?>
    <div class="form-card">
      <div class="section-heading">Advance status</div>
      <p class="small text-muted mb-2">active↔inactive. No void enum.</p>
      <?php foreach ($nextStatuses as $to): ?>
      <form method="POST" class="mb-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_company_status" value="<?= e($to) ?>">
        <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(CompanySite::COMPANY_STATUS[$to] ?? $to) ?></button>
      </form>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<div class="table-card mt-3">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span>Sites</span>
    <?php if ($canCreate): ?>
    <a class="btn btn-sm btn-primary" href="<?= \App\Core\Url::base() ?>/company-site/create?company_id=<?= (int)$id ?>">Add Site</a>
    <?php endif; ?>
  </div>
  <table class="table" style="font-size:0.85rem">
    <thead><tr><th>Site</th><th>Type</th><th>Responsible</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php if (empty($sites)): ?>
      <tr><td colspan="5" class="text-muted">No sites yet. Click Add Site to create one under this company.</td></tr>
    <?php else: foreach ($sites as $s): ?>
      <tr>
        <td>
          <a href="<?= \App\Core\Url::base() ?>/company-site/<?= (int)$s['id'] ?>"><?= e($s['site_name']) ?></a>
          <?php if (!empty($s['site_code'])): ?><br><small class="text-muted"><?= e($s['site_code']) ?></small><?php endif; ?>
        </td>
        <td><?= e($s['site_type']) ?></td>
        <td><?= e($s['responsible_user_name'] ?: '—') ?></td>
        <td><?= e(CompanySite::STATUS[$s['status']] ?? $s['status']) ?></td>
        <td><a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/company-site/<?= (int)$s['id'] ?>/edit">Edit</a></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<div class="row g-3 mt-1">
  <div class="col-lg-6">
    <div class="table-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span>WDA licences</span>
        <?php if ($canCreate): ?>
        <a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::base() ?>/wda-licence/create?company_id=<?= (int)$id ?>">Add</a>
        <?php endif; ?>
      </div>
      <table class="table" style="font-size:0.85rem">
        <?php if (empty($licences)): ?>
        <tr><td class="text-muted">No WDA licences linked to this company.</td></tr>
        <?php else: foreach ($licences as $l): ?>
        <tr>
          <td>
            <a href="<?= \App\Core\Url::base() ?>/wda-licence/<?= (int)$l['id'] ?>"><?= e($l['licence_number']) ?></a><br>
            <small class="text-muted"><?= e($l['licence_holder'] ?? '') ?></small>
          </td>
          <td><?= e($l['status'] ?? '') ?></td>
        </tr>
        <?php endforeach; endif; ?>
      </table>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="table-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span>Contractors</span>
        <?php if ($canCreate): ?>
        <a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::base() ?>/site-contractor/create">Assign</a>
        <?php endif; ?>
      </div>
      <table class="table" style="font-size:0.85rem">
        <?php if (empty($contractors)): ?>
        <tr><td class="text-muted">No contractors resolved for this company's sites.</td></tr>
        <?php else: foreach ($contractors as $a): ?>
        <tr>
          <td>
            <a href="<?= \App\Core\Url::base() ?>/contractor/<?= (int)$a['contractor_id'] ?>"><?= e($a['contractor_name']) ?></a><br>
            <small class="text-muted"><?= e($a['service_type']) ?> · <?= e(\App\Models\SiteContractorAssignment::SCOPE_MODES[$a['scope_mode'] ?? ''] ?? ($a['scope_mode'] ?? 'include_sites')) ?></small>
          </td>
          <td><a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::base() ?>/site-contractor/<?= (int)$a['id'] ?>">View</a></td>
        </tr>
        <?php endforeach; endif; ?>
      </table>
    </div>
  </div>
</div>

<div class="table-card mt-3">
  <div class="card-header">Documents</div>
  <p class="small text-muted px-3 mb-2 pt-2">Multiple attachments (WDA, floor plan, insurance, policy, other). SoftLifecycle void — never hard delete.</p>
  <?php if ($canEdit): ?>
  <form method="POST" enctype="multipart/form-data" class="px-3 pb-3">
    <?php csrfField(); ?>
    <input type="hidden" name="upload_company_doc" value="1">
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
          $saId = 'company_doc_file';
          $saAccept = '.pdf,.jpg,.jpeg,.png,.gif,.webp,.doc,.docx,.xls,.xlsx';
          $saRequired = true;
          $saClass = 'form-control-sm';
          $saAriaLabel = 'Company document file';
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
            <input type="hidden" name="void_company_doc_id" value="<?= (int)$doc['id'] ?>">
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
