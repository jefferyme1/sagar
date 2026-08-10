<?php flash('flash_error'); ?>
<div class="page-header"><div><h1><i class="bi bi-pencil me-2"></i>Edit <?= e($risk['risk_number']) ?></h1><nav aria-label="breadcrumb"><ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li><li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/risk-assessment">Risk Assessments</a></li><li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/risk-assessment/<?= $id ?>"><?= e($risk['risk_number']) ?></a></li><li class="breadcrumb-item active">Edit</li></ol></nav></div><a href="<?= \App\Core\Url::base() ?>/risk-assessment/<?= $id ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a></div>
<form method="POST" action="<?= \App\Core\Url::base() ?>/risk-assessment/<?= $id ?>/edit" novalidate>
<?php csrfField(); ?>
<div class="form-card mb-3"><div class="section-heading">Risk Details — <?= e($risk['risk_number']) ?></div><div class="row g-3">
<div class="col-md-3"><label class="form-label">Risk Area</label><select class="form-select" name="risk_area"><?php foreach (\App\Models\RiskAssessment::AREAS as $val=>$label): ?><option value="<?= $val ?>" <?= $d['risk_area']===$val?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
<div class="col-md-5"><label class="form-label">Title *</label><input type="text" class="form-control" name="title" value="<?= e($d['title']) ?>"></div>
<div class="col-md-2"><label class="form-label">Likelihood</label><select class="form-select" name="likelihood"><option value="rare" <?= $d['likelihood']==='rare'?'selected':'' ?>>Rare</option><option value="unlikely" <?= $d['likelihood']==='unlikely'?'selected':'' ?>>Unlikely</option><option value="possible" <?= $d['likelihood']==='possible'?'selected':'' ?>>Possible</option><option value="likely" <?= $d['likelihood']==='likely'?'selected':'' ?>>Likely</option><option value="almost_certain" <?= $d['likelihood']==='almost_certain'?'selected':'' ?>>Almost Certain</option></select></div>
<div class="col-md-2"><label class="form-label">Impact</label><select class="form-select" name="impact"><option value="negligible" <?= $d['impact']==='negligible'?'selected':'' ?>>Negligible</option><option value="minor" <?= $d['impact']==='minor'?'selected':'' ?>>Minor</option><option value="moderate" <?= $d['impact']==='moderate'?'selected':'' ?>>Moderate</option><option value="major" <?= $d['impact']==='major'?'selected':'' ?>>Major</option><option value="catastrophic" <?= $d['impact']==='catastrophic'?'selected':'' ?>>Catastrophic</option></select></div>
<div class="col-12"><label class="form-label">Risk Description *</label><textarea class="form-control" name="risk_description" rows="3"><?= e($d['risk_description']) ?></textarea></div>
<div class="col-md-3"><label class="form-label">Risk Rating</label><select class="form-select" name="risk_rating"><?php foreach (\App\Models\RiskAssessment::RATINGS as $val=>$label): ?><option value="<?= $val ?>" <?= $d['risk_rating']===$val?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
<div class="col-md-3"><label class="form-label">Owner</label><input type="text" class="form-control" name="owner" value="<?= e($d['owner']) ?>"></div>
<div class="col-md-3"><label class="form-label">Site</label><select class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>" name="site_id"><option value="">— Unassigned —</option><?php foreach (($sites??[]) as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)($d['site_id']??0)===(int)$s['id']?'selected':'' ?>><?= e($s['site_name']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-3"><label class="form-label">Review Date</label><input type="date" class="form-control" name="review_date" value="<?= e($d['review_date']) ?>"></div>
<div class="col-md-3"><label class="form-label">Status</label>
<?php $allowedStatuses = $allowedStatuses ?? [(string)($risk['status'] ?? 'active')]; ?>
<select class="form-select <?= isset($errors['status'])?'is-invalid':'' ?>" name="status">
<?php foreach ($allowedStatuses as $val): ?><option value="<?= e($val) ?>" <?= ($d['status']??'')===$val?'selected':'' ?>><?= e(\App\Models\RiskAssessment::STATUSES[$val] ?? $val) ?></option><?php endforeach; ?>
</select>
<?php if (isset($errors['status'])): ?><div class="invalid-feedback d-block"><?= e($errors['status']) ?></div><?php endif; ?>
</div>
<div class="col-12"><label class="form-label">Mitigation</label><textarea class="form-control <?= isset($errors['mitigation'])?'is-invalid':'' ?>" name="mitigation" rows="3"><?= e($d['mitigation']) ?></textarea><?php if (isset($errors['mitigation'])): ?><div class="invalid-feedback d-block"><?= e($errors['mitigation']) ?></div><?php endif; ?></div>
</div></div>
<p class="small text-muted mb-3">One step at a time. Prefer <strong>Advance status</strong> on the view to close (e-sign).</p>
<?php $esignSignatures = $esignSignatures ?? []; $esignRequired = false; require __DIR__ . '/../partials/esign_fields.php'; ?>
<div class="d-flex justify-content-end gap-2"><a href="<?= \App\Core\Url::base() ?>/risk-assessment/<?= $id ?>" class="btn btn-outline-secondary">Cancel</a><button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Update Risk</button></div>
</form>
