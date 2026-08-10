<?php flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-plus-circle me-2"></i>Edit SOP</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/sop">SOPs</a></li>
        <li class="breadcrumb-item active">Edit SOP</li>
    </ol></nav>
    <p class="text-muted mt-2 mb-0" style="font-size:0.8rem;">Central controlled SOP library — updating an SOP should trigger change control, role review, and read-and-sign tasks per 07-gdp-compliance.md §7.1</p>
    </div>
    <a href="<?= \App\Core\Url::base() ?>/sop" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<?php if (!empty($errors['db'])): ?><div class="alert alert-danger"><?= e($errors['db']) ?></div><?php endif; ?>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Please correct the errors below.</div><?php endif; ?>

<form method="POST" action="<?= \App\Core\Url::base() ?>/sop/<?= $id ?>/edit" id="sopForm" enctype="multipart/form-data" novalidate>
<?php csrfField(); ?>

<div class="form-card mb-3">
    <div class="section-heading">SOP Identification & Version</div>
    <div class="row g-3">
        <div class="col-md-3"><label class="form-label">SOP Number <span class="text-danger">*</span></label><input type="text" class="form-control <?= isset($errors['sop_number'])?'is-invalid':'' ?>" name="sop_number" value="<?= e($d['sop_number']) ?>" placeholder="e.g. SOP-001"></div>
        <div class="col-md-5"><label class="form-label">Title <span class="text-danger">*</span></label><input type="text" class="form-control <?= isset($errors['title'])?'is-invalid':'' ?>" name="title" value="<?= e($d['title']) ?>" placeholder="e.g. Cold Chain Management and Temperature Monitoring" maxlength="255"></div>
        <div class="col-md-1"><label class="form-label">Version <span class="text-danger">*</span></label><input type="text" class="form-control" name="version" value="<?= e($d['version']) ?>" placeholder="1.0"></div>
        <div class="col-md-3"><label class="form-label">Status</label>
          <?php $allowedStatuses = $allowedStatuses ?? array_keys(\App\Models\Sop::CREATE_STATUSES); ?>
          <select class="form-select <?= isset($errors['status'])?'is-invalid':'' ?>" name="status">
            <?php foreach ($allowedStatuses as $val): ?>
            <option value="<?= e($val) ?>" <?= ($d['status']??'')===$val?'selected':'' ?>><?= e(\App\Models\Sop::STATUSES[$val] ?? $val) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($errors['status'])): ?><div class="invalid-feedback d-block"><?= e($errors['status']) ?></div><?php endif; ?>
          <div class="form-text">One step only. Prefer <strong>Advance status</strong> on the view to approve/effective (e-sign).</div>
        </div>
    </div>
    <div class="row g-3 mt-1">
        <div class="col-md-3"><label class="form-label">Effective Date</label><input type="date" class="form-control" name="effective_date" value="<?= e($d['effective_date']) ?>"></div>
        <div class="col-md-3"><label class="form-label">Review Date</label><input type="date" class="form-control" name="review_date" value="<?= e($d['review_date']) ?>"></div>
        <div class="col-md-3"><label class="form-label">Author</label><input type="text" class="form-control" name="author" value="<?= e($d['author']) ?>" placeholder="e.g. QA Manager"></div>
        <div class="col-md-3"><label class="form-label">Approved By (RP)</label><select class="form-select" name="approved_by"><option value="">— Select RP —</option><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= $d['approved_by']==$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="section-heading">Applicability & File</div>
    <div class="row g-3">
        <div class="col-md-3"><label class="form-label">Primary Site (FK)</label><select class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>" name="site_id"><option value="">— Company-wide / Unassigned —</option><?php foreach (($sites ?? []) as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)($d['site_id']??0)===(int)$s['id']?'selected':'' ?>><?= e($s['site_name']) ?></option><?php endforeach; ?></select><?php if(isset($errors['site_id'])): ?><div class="invalid-feedback"><?= e($errors['site_id']) ?></div><?php endif; ?></div>
        <div class="col-md-3"><label class="form-label">Applicable Site (label)</label><select class="form-select" name="applicable_site"><option value="Both" <?= ($d['applicable_site']??'')==='Both'?'selected':'' ?>>Both</option><option value="All" <?= ($d['applicable_site']??'')==='All'?'selected':'' ?>>All</option><?php foreach (($sites ?? []) as $s): ?><option value="<?= e($s['site_name']) ?>" <?= ($d['applicable_site']??'')===$s['site_name']?'selected':'' ?>><?= e($s['site_name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-3"><label class="form-label">Applicable Roles</label><input type="text" class="form-control" name="applicable_roles" value="<?= e($d['applicable_roles']) ?>" placeholder="warehouse,qa,rp,driver"></div>
        <div class="col-md-3"><label class="form-label">Superseded By (SOP ID)</label><select class="form-select" name="superseded_by_id"><option value="">— None —</option><?php foreach ($allSops as $s): ?><option value="<?= $s['id'] ?>" <?= $d['superseded_by_id']==$s['id']?'selected':'' ?>><?= e($s['sop_number']) ?> v<?= e($s['version']) ?> — <?= e($s['title']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-3"><label class="form-label">SOP File (PDF/DOC)</label><?php
              $saName = 'sop_file';
              $saId = 'sop_edit_file';
              $saAccept = '.pdf,.doc,.docx';
              $saRequired = false;
              $saAriaLabel = 'SOP file PDF or DOC';
              $saFormText = 'PDF/DOC 20MB max';
              require __DIR__ . '/../partials/smart_attachment.php';
            ?></div>
        <div class="col-md-3">
          <label class="form-label">Critical SOP (full e-sign)</label>
          <select name="requires_full_esign" class="form-select">
            <option value="0" <?= empty($d['requires_full_esign'])?'selected':'' ?>>No — acknowledge OK</option>
            <option value="1" <?= !empty($d['requires_full_esign'])?'selected':'' ?>>Yes — require EsignService</option>
          </select>
        </div>
        <div class="col-12"><label class="form-label">Change History</label><textarea class="form-control" name="change_history" rows="3" placeholder="v2.1 - Added Fridge 3... v2.0 - Initial..."><?= e($d['change_history']) ?></textarea></div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="section-heading">Revision change pack</div>
    <p class="small text-muted">Why / what / who / scope / training impact — link Change Control where applicable.</p>
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Why change</label><textarea name="why_change" class="form-control" rows="2"><?= e($d['why_change'] ?? '') ?></textarea></div>
        <div class="col-md-6"><label class="form-label">What changed</label><textarea name="what_changed" class="form-control" rows="2"><?= e($d['what_changed'] ?? '') ?></textarea></div>
        <div class="col-md-6"><label class="form-label">Who / what affected</label><textarea name="who_affected" class="form-control" rows="2"><?= e($d['who_affected'] ?? '') ?></textarea></div>
        <div class="col-md-3"><label class="form-label">Change scope</label>
          <select name="change_scope" class="form-select">
            <option value="">—</option>
            <?php foreach (\App\Models\Sop::CHANGE_SCOPES as $k=>$lab): ?>
            <option value="<?= e($k) ?>" <?= ($d['change_scope']??'')===$k?'selected':'' ?>><?= e($lab) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3"><label class="form-label">Linked Change Control ID</label><input type="number" name="linked_change_control_id" class="form-control" value="<?= e($d['linked_change_control_id'] ?? '') ?>"></div>
        <div class="col-12"><label class="form-label">Training impact</label><textarea name="training_impact" class="form-control" rows="2" placeholder="Re-sign required? Roles affected…"><?= e($d['training_impact'] ?? '') ?></textarea></div>
    </div>
</div>

<p class="small text-muted mb-3">Moving status to <strong>Approved</strong> / <strong>Effective</strong> requires an electronic signature below.</p>
<?php $esignSignatures = $esignSignatures ?? []; $esignRequired = false; require __DIR__ . '/../partials/esign_fields.php'; ?>

<div class="d-flex justify-content-end gap-2">
    <a href="<?= \App\Core\Url::base() ?>/sop/<?= (int)$id ?>" class="btn btn-outline-secondary">Cancel</a>
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Update SOP</button>
</div>
</form>
