<?php flash('flash_error'); ?>
<?php $allowedStatuses = $allowedStatuses ?? array_keys(\App\Models\DocumentControl::CREATE_STATUSES); ?>
<div class="page-header"><div><h1><i class="bi bi-plus-circle me-2"></i>New Document</h1><nav aria-label="breadcrumb"><ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li><li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/document-control">Document Control</a></li><li class="breadcrumb-item active">New Document</li></ol></nav></div><a href="<?= \App\Core\Url::base() ?>/document-control" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a></div>
<?php if (!empty($errors)): ?><div class="alert alert-danger">Please correct errors below.</div><?php endif; ?>
<form method="POST" action="<?= \App\Core\Url::base() ?>/document-control/create" enctype="multipart/form-data" novalidate>
<?php csrfField(); ?>
<div class="form-card mb-3"><div class="section-heading">Document Details</div><div class="row g-3">
<div class="col-md-4"><label class="form-label">Document Type</label><select class="form-select" name="document_type"><?php foreach (\App\Models\DocumentControl::TYPES as $val=>$label): ?><option value="<?= $val ?>" <?= $d['document_type']===$val?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
<div class="col-md-5"><label class="form-label">Title *</label><input type="text" class="form-control <?= isset($errors['title'])?'is-invalid':'' ?>" name="title" value="<?= e($d['title']) ?>" maxlength="255"></div>
<div class="col-md-3"><label class="form-label">Version</label><input type="text" class="form-control" name="version" value="<?= e($d['version']) ?>"></div>
<div class="col-md-3"><label class="form-label">Effective Date</label><input type="date" class="form-control" name="effective_date" value="<?= e($d['effective_date']) ?>"></div>
<div class="col-md-3"><label class="form-label">Review Date</label><input type="date" class="form-control" name="review_date" value="<?= e($d['review_date']) ?>"></div>
<div class="col-md-3"><label class="form-label">Owner</label><input type="text" class="form-control" name="owner" value="<?= e($d['owner']) ?>"></div>
<div class="col-md-3"><label class="form-label">Site (FK)</label><select class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>" name="site_id"><option value="">— Company-wide / Unassigned —</option><?php foreach (($sites ?? []) as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)($d['site_id']??0)===(int)$s['id']?'selected':'' ?>><?= e($s['site_name']) ?></option><?php endforeach; ?></select><?php if(isset($errors['site_id'])): ?><div class="invalid-feedback"><?= e($errors['site_id']) ?></div><?php endif; ?><div class="form-text">Leave blank for company-wide controlled documents.</div></div>
<div class="col-md-3"><label class="form-label">Status</label>
  <select class="form-select <?= isset($errors['status'])?'is-invalid':'' ?>" name="status">
    <?php foreach ($allowedStatuses as $val): ?>
    <option value="<?= e($val) ?>" <?= ($d['status']??'')===$val?'selected':'' ?>><?= e(\App\Models\DocumentControl::STATUSES[$val] ?? $val) ?></option>
    <?php endforeach; ?>
  </select>
  <?php if (isset($errors['status'])): ?><div class="invalid-feedback d-block"><?= e($errors['status']) ?></div><?php endif; ?>
  <div class="form-text">Draft or Under Review only. Prefer <strong>Advance status</strong> on the view to approve/effective.</div>
</div>
<input type="hidden" name="approval_status" value="<?= e($d['status'] ?? 'draft') ?>">
<div class="col-md-4"><label class="form-label">File (PDF/DOC)</label><?php
  $saName = 'doc_file';
  $saId = 'document_control_add_file';
  $saAccept = '.pdf,.doc,.docx,.xls,.xlsx,.jpg,.png';
  $saRequired = false;
  $saAriaLabel = 'Document control file';
  require __DIR__ . '/../partials/smart_attachment.php';
?></div>
<div class="col-md-4"><label class="form-label">Superseded By ID</label><select class="form-select" name="superseded_by_id"><option value="">— None —</option><?php foreach ($allDocs as $doc): ?><option value="<?= $doc['id'] ?>" <?= $d['superseded_by_id']==$doc['id']?'selected':'' ?>><?= e($doc['document_number']) ?> v<?= e($doc['version']) ?> — <?= e($doc['title']) ?></option><?php endforeach; ?></select></div>
<div class="col-12"><label class="form-label">Change History</label><textarea class="form-control" name="change_history" rows="2"><?= e($d['change_history']) ?></textarea></div>
</div></div>
<div class="d-flex justify-content-end gap-2"><a href="<?= \App\Core\Url::base() ?>/document-control" class="btn btn-outline-secondary">Cancel</a><button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Save Document</button></div>
</form>
