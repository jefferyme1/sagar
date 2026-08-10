<?php flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-pencil me-2"></i>Edit <?= e($dev['deviation_number']) ?></h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/deviation">Deviations</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/deviation/<?= $id ?>"><?= e($dev['deviation_number']) ?></a></li>
        <li class="breadcrumb-item active">Edit</li>
    </ol></nav>
    </div>
    <a href="<?= \App\Core\Url::base() ?>/deviation/<?= $id ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back to View</a>
</div>

<?php if (!empty($errors['db'])): ?><div class="alert alert-danger"><?= e($errors['db']) ?></div><?php endif; ?>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Please correct the errors below.</div><?php endif; ?>

<form method="POST" action="<?= \App\Core\Url::base() ?>/deviation/<?= $id ?>/edit" id="devForm" novalidate>
<?php csrfField(); ?>

<div class="form-card mb-3">
    <div class="section-heading">What Went Wrong? — <?= e($dev['deviation_number']) ?></div>
    <div class="row g-3">
        <div class="col-md-8"><label class="form-label">Title <span class="text-danger">*</span></label><input type="text" class="form-control <?= isset($errors['title'])?'is-invalid':'' ?>" name="title" value="<?= e($d['title']) ?>"></div>
        <div class="col-md-2"><label class="form-label">Date <span class="text-danger">*</span></label><input type="date" class="form-control" name="deviation_date" value="<?= e($d['deviation_date']) ?>"></div>
        <div class="col-md-2"><label class="form-label">Status</label>
            <?php $allowedStatuses = $allowedStatuses ?? [(string)($dev['status'] ?? 'open')]; ?>
            <select class="form-select <?= isset($errors['status'])?'is-invalid':'' ?>" name="status">
                <?php foreach ($allowedStatuses as $val): ?>
                  <option value="<?= e($val) ?>" <?= ($d['status']??'')===$val?'selected':'' ?>><?= e(\App\Models\Deviation::STATUSES[$val] ?? $val) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['status'])): ?><div class="invalid-feedback d-block"><?= e($errors['status']) ?></div><?php endif; ?>
            <div class="form-text">One step only. Prefer <strong>Advance status</strong> on the view to close (e-sign).</div>
        </div>
        <div class="col-12"><label class="form-label">Description <span class="text-danger">*</span></label><textarea class="form-control <?= isset($errors['description'])?'is-invalid':'' ?>" name="description" rows="3"><?= e($d['description']) ?></textarea></div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="section-heading">Classification & Assignment</div>
    <div class="row g-3">
        <div class="col-md-3"><label class="form-label">Type</label><select class="form-select" name="deviation_type"><?php foreach (\App\Models\Deviation::TYPES as $val=>$label): ?><option value="<?= $val ?>" <?= $d['deviation_type']===$val?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label">Severity</label><select class="form-select" name="severity"><?php foreach (\App\Models\Deviation::SEVERITIES as $val=>$label): ?><option value="<?= $val ?>" <?= $d['severity']===$val?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-3"><label class="form-label">Reported By</label><select class="form-select" name="reported_by"><option value="">— Select —</option><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= $d['reported_by']==$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-3"><label class="form-label">Assigned To</label><select class="form-select" name="assigned_to"><option value="">— Select QA/RP —</option><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= $d['assigned_to']==$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-4"><label class="form-label">Site</label><select class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>" name="site_id"><option value="">— Unassigned —</option><?php foreach (($sites ?? []) as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)($d['site_id'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['site_name']) ?></option><?php endforeach; ?></select><?php if (isset($errors['site_id'])): ?><div class="invalid-feedback"><?= e($errors['site_id']) ?></div><?php endif; ?></div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="section-heading">Immediate Action, Root Cause, Impact</div>
    <div class="row g-3">
        <div class="col-12"><label class="form-label">Immediate Action</label><textarea class="form-control" name="immediate_action" rows="2"><?= e($d['immediate_action']) ?></textarea></div>
        <div class="col-md-6"><label class="form-label">Root Cause</label><textarea class="form-control" name="root_cause" rows="3"><?= e($d['root_cause']) ?></textarea></div>
        <div class="col-md-6"><label class="form-label">Impact Assessment</label><textarea class="form-control" name="impact_assessment" rows="3"><?= e($d['impact_assessment']) ?></textarea></div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="section-heading">Links</div>
    <div class="row g-3">
        <div class="col-md-4"><label class="form-label">Product</label>
            <?php
              $lookupName='product_id'; $lookupType='product';
              $lookupValue=(string)(int)($d['product_id']??0) ?: '';
              $lookupLabel=lookupLabelFromList($products??[], $d['product_id']??0, 'name', 'sku');
              $lookupRequired=false; $lookupPlaceholder='Type to search product (optional)…';
              $lookupErrors=''; $lookupValueMode='id'; $lookupFilterSelector=''; $lookupExtraClass='';
              require __DIR__.'/../partials/lookup_picker.php';
            ?>
        </div>
        <div class="col-md-4"><label class="form-label">Batch</label>
            <?php
              $lookupName='batch_id'; $lookupType='batch';
              $lookupValue=(string)(int)($d['batch_id']??0) ?: '';
              $lookupLabel=lookupBatchLabelFromList($batches??[], $d['batch_id']??0);
              $lookupRequired=false; $lookupPlaceholder='Type to search batch (optional)…';
              $lookupErrors=''; $lookupValueMode='id';
              $lookupFilterSelector='input[name="product_id"]'; $lookupExtraClass='';
              require __DIR__.'/../partials/lookup_picker.php';
            ?>
        </div>
        <div class="col-md-4"><label class="form-label">Dispatch</label><select class="form-select" name="dispatch_id"><option value="">— None —</option><?php foreach ($dispatches as $disp): ?><option value="<?= $disp['id'] ?>" <?= $d['dispatch_id']==$disp['id']?'selected':'' ?>><?= e($disp['dispatch_number']) ?></option><?php endforeach; ?></select></div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="section-heading">Closure</div>
    <div class="row g-3">
        <div class="col-md-3"><label class="form-label">Closure Date</label><input type="date" class="form-control" name="closure_date" value="<?= e($d['closure_date']) ?>"></div>
        <div class="col-md-9"><label class="form-label">Closure Notes</label><input type="text" class="form-control" name="closure_notes" value="<?= e($d['closure_notes']) ?>"></div>
    </div>
    <p class="small text-muted mt-2 mb-0">Setting status to <strong>Closed</strong> requires an electronic signature below.</p>
</div>

<?php $esignSignatures = $esignSignatures ?? []; $esignRequired = false; require __DIR__ . '/../partials/esign_fields.php'; ?>

<div class="d-flex justify-content-end gap-2">
    <a href="<?= \App\Core\Url::base() ?>/deviation/<?= $id ?>" class="btn btn-outline-secondary">Cancel</a>
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Update Deviation</button>
</div>
</form>
