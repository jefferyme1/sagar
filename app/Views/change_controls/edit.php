<?php flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-pencil me-2"></i>Edit <?= e($cc['change_number']) ?></h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/change-control">Change Control</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/change-control/<?= $id ?>"><?= e($cc['change_number']) ?></a></li>
        <li class="breadcrumb-item active">Edit</li>
    </ol></nav>
    </div>
    <a href="<?= \App\Core\Url::base() ?>/change-control/<?= $id ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back to View</a>
</div>

<?php if (!empty($errors['db'])): ?><div class="alert alert-danger"><?= e($errors['db']) ?></div><?php endif; ?>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Please correct the errors below.</div><?php endif; ?>

<form method="POST" action="<?= \App\Core\Url::base() ?>/change-control/<?= $id ?>/edit" id="ccForm" novalidate>
<?php csrfField(); ?>

<div class="form-card mb-3">
    <div class="section-heading">Change Details — <?= e($cc['change_number']) ?></div>
    <div class="row g-3">
        <div class="col-md-8"><label class="form-label">Title <span class="text-danger">*</span></label><input type="text" class="form-control <?= isset($errors['title'])?'is-invalid':'' ?>" name="title" value="<?= e($d['title']) ?>"></div>
        <div class="col-md-2"><label class="form-label">Type</label><select class="form-select" name="change_type"><?php foreach (\App\Models\ChangeControl::TYPES as $val=>$label): ?><option value="<?= $val ?>" <?= $d['change_type']===$val?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label">Risk Rating</label><select class="form-select" name="risk_rating"><?php foreach (\App\Models\ChangeControl::RISK_RATINGS as $val=>$label): ?><option value="<?= $val ?>" <?= $d['risk_rating']===$val?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
        <div class="col-12"><label class="form-label">Description <span class="text-danger">*</span></label><textarea class="form-control <?= isset($errors['description'])?'is-invalid':'' ?>" name="description" rows="3"><?= e($d['description']) ?></textarea></div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="section-heading">Impact Assessment (controlled FKs + narrative)</div>
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label">Linked Risk Assessment</label>
            <select class="form-select <?= isset($errors['risk_assessment_id'])?'is-invalid':'' ?>" name="risk_assessment_id">
                <option value="">— Select risk record —</option>
                <?php foreach (($risks??[]) as $r): ?><option value="<?= $r['id'] ?>" <?= (int)($d['risk_assessment_id']??0)===(int)$r['id']?'selected':'' ?>><?= e($r['risk_number'].' — '.$r['title']) ?></option><?php endforeach; ?>
            </select>
            <?php if (isset($errors['risk_assessment_id'])): ?><div class="invalid-feedback d-block"><?= e($errors['risk_assessment_id']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-3">
            <label class="form-label">Primary SOP (FK)</label>
            <select class="form-select" name="primary_sop_id">
                <option value="">— none —</option>
                <?php foreach (($sops??[]) as $s): ?><option value="<?= $s['id'] ?>" <?= (int)($d['primary_sop_id']??0)===(int)$s['id']?'selected':'' ?>><?= e($s['sop_number'].' v'.$s['version']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Equipment asset (FK)</label>
            <select class="form-select" name="equipment_asset_id">
                <option value="">— none —</option>
                <?php foreach (($equipment??[]) as $e): ?><option value="<?= $e['id'] ?>" <?= (int)($d['equipment_asset_id']??0)===(int)$e['id']?'selected':'' ?>><?= e($e['asset_tag'].' — '.$e['asset_name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-12"><label class="form-label">Risk narrative</label><textarea class="form-control" name="risk_assessment" rows="2"><?= e($d['risk_assessment']??'') ?></textarea></div>
        <div class="col-md-4"><label class="form-label">SOP Impact notes</label><textarea class="form-control" name="sop_impact" rows="2"><?= e($d['sop_impact']??'') ?></textarea></div>
        <div class="col-md-4"><label class="form-label">Training Impact</label><textarea class="form-control" name="training_impact" rows="2"><?= e($d['training_impact']??'') ?></textarea></div>
        <div class="col-md-4"><label class="form-label">Equipment notes</label><textarea class="form-control" name="equipment_impact" rows="2"><?= e($d['equipment_impact']??'') ?></textarea></div>
        <div class="col-md-3"><label class="form-label">Site Impact (notes)</label><input type="text" class="form-control" name="site_impact" value="<?= e($d['site_impact']??'') ?>"></div>
        <div class="col-md-3"><label class="form-label">Site (FK)</label><select class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>" name="site_id"><option value="">— Unassigned —</option><?php foreach (($sites??[]) as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)($d['site_id']??0)===(int)$s['id']?'selected':'' ?>><?= e($s['site_name']) ?></option><?php endforeach; ?></select><?php if (isset($errors['site_id'])): ?><div class="invalid-feedback"><?= e($errors['site_id']) ?></div><?php endif; ?></div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="section-heading">Approval & Completion</div>
    <div class="row g-3">
        <div class="col-md-3"><label class="form-label">Requested By</label><select class="form-select" name="requested_by"><option value="">— Select —</option><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= $d['requested_by']==$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-3"><label class="form-label">Approved By (RP)</label><select class="form-select" name="approved_by"><option value="">— Select RP —</option><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= $d['approved_by']==$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label">Approval Date</label><input type="date" class="form-control" name="approval_date" value="<?= e($d['approval_date']) ?>"></div>
        <div class="col-md-2"><label class="form-label">Status</label>
            <?php $allowedStatuses = $allowedStatuses ?? [(string)($cc['status'] ?? 'draft')]; ?>
            <select class="form-select <?= isset($errors['status'])?'is-invalid':'' ?>" name="status">
                <?php foreach ($allowedStatuses as $val): ?>
                  <option value="<?= e($val) ?>" <?= ($d['status']??'')===$val?'selected':'' ?>><?= e(\App\Models\ChangeControl::STATUSES[$val] ?? $val) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['status'])): ?><div class="invalid-feedback d-block"><?= e($errors['status']) ?></div><?php endif; ?>
            <div class="form-text">Approval status syncs from workflow status.</div>
        </div>
        <input type="hidden" name="approval_status" value="<?= e(\App\Models\ChangeControl::approvalStatusFor($d['status'] ?? 'draft')) ?>">
        <div class="col-md-3"><label class="form-label">Completion Date</label><input type="date" class="form-control" name="completion_date" value="<?= e($d['completion_date']) ?>"></div>
        <div class="col-md-9"><label class="form-label">Completion Evidence</label><textarea class="form-control <?= isset($errors['completion_evidence'])?'is-invalid':'' ?>" name="completion_evidence" rows="2"><?= e($d['completion_evidence']) ?></textarea><?php if (isset($errors['completion_evidence'])): ?><div class="invalid-feedback d-block"><?= e($errors['completion_evidence']) ?></div><?php endif; ?></div>
    </div>
    <p class="small text-muted mt-2 mb-0">Prefer <strong>Advance status</strong> on the view for Approve / Close (e-sign). Edit allows one legal step only.</p>
</div>

<?php $esignSignatures = $esignSignatures ?? []; $esignRequired = false; require __DIR__ . '/../partials/esign_fields.php'; ?>

<div class="d-flex justify-content-end gap-2">
    <a href="<?= \App\Core\Url::base() ?>/change-control/<?= $id ?>" class="btn btn-outline-secondary">Cancel</a>
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Update Change Control</button>
</div>
</form>
