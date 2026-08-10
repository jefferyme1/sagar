<?php flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-plus-circle me-2"></i>New Deviation</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/deviation">Deviations</a></li>
        <li class="breadcrumb-item active">New Deviation</li>
    </ol></nav>
    <p class="text-muted mt-2 mb-0" style="font-size:0.8rem;">Anything that went wrong — capture immediate action, root cause, impact, product/batch/dispatch links, and raise CAPA directly from here (per 07-gdp-compliance.md §7.4 developer note).</p>
    </div>
    <a href="<?= \App\Core\Url::base() ?>/deviation" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<?php if (!empty($errors['db'])): ?><div class="alert alert-danger"><?= e($errors['db']) ?></div><?php endif; ?>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Please correct the errors below.</div><?php endif; ?>

<form method="POST" action="<?= \App\Core\Url::base() ?>/deviation/create" id="devForm" novalidate>
<?php csrfField(); ?>

<div class="form-card mb-3">
    <div class="section-heading">What Went Wrong?</div>
    <div class="row g-3">
        <div class="col-md-8">
            <label class="form-label">Title <span class="text-danger">*</span></label>
            <input type="text" class="form-control <?= isset($errors['title'])?'is-invalid':'' ?>" name="title" value="<?= e($d['title']) ?>" placeholder="e.g. Temperature Excursion - Fridge 2" maxlength="255">
            <?php if (isset($errors['title'])): ?><div class="invalid-feedback"><?= e($errors['title']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-2">
            <label class="form-label">Date <span class="text-danger">*</span></label>
            <input type="date" class="form-control <?= isset($errors['deviation_date'])?'is-invalid':'' ?>" name="deviation_date" value="<?= e($d['deviation_date']) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">Status</label>
            <select class="form-select" name="status">
                <?php foreach (\App\Models\Deviation::CREATE_STATUSES as $val=>$label): ?><option value="<?= $val ?>" <?= $d['status']===$val?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select>
            <div class="form-text">Advance from the deviation view.</div>
        </div>
        <div class="col-12">
            <label class="form-label">Description (What went wrong) <span class="text-danger">*</span></label>
            <textarea class="form-control <?= isset($errors['description'])?'is-invalid':'' ?>" name="description" rows="3" placeholder="Describe what went wrong, where, when, who discovered it..."><?= e($d['description']) ?></textarea>
            <?php if (isset($errors['description'])): ?><div class="invalid-feedback"><?= e($errors['description']) ?></div><?php endif; ?>
        </div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="section-heading">Classification & Assignment</div>
    <div class="row g-3">
        <div class="col-md-3">
            <label class="form-label">Deviation Type</label>
            <select class="form-select" name="deviation_type">
                <?php foreach (\App\Models\Deviation::TYPES as $val=>$label): ?><option value="<?= $val ?>" <?= $d['deviation_type']===$val?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Severity</label>
            <select class="form-select" name="severity">
                <?php foreach (\App\Models\Deviation::SEVERITIES as $val=>$label): ?><option value="<?= $val ?>" <?= $d['severity']===$val?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Reported By</label>
            <select class="form-select" name="reported_by">
                <option value="">— Select —</option>
                <?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= $d['reported_by']==$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label">Assigned To (QA/RP)</label>
            <select class="form-select" name="assigned_to">
                <option value="">— Select QA/RP —</option>
                <?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= $d['assigned_to']==$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label">Site</label>
            <select class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>" name="site_id">
                <option value="">— Unassigned —</option>
                <?php foreach (($sites ?? []) as $s): ?>
                  <option value="<?= (int)$s['id'] ?>" <?= (int)($d['site_id'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['site_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['site_id'])): ?><div class="invalid-feedback"><?= e($errors['site_id']) ?></div><?php endif; ?>
        </div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="section-heading">Immediate Action, Root Cause, Impact (GDP Required)</div>
    <div class="row g-3">
        <div class="col-12">
            <label class="form-label">Immediate Action / Containment</label>
            <textarea class="form-control" name="immediate_action" rows="2" placeholder="What was done immediately to contain? e.g. Quarantined batch, notified RP, stopped dispatch..."><?= e($d['immediate_action']) ?></textarea>
        </div>
        <div class="col-md-6">
            <label class="form-label">Root Cause</label>
            <textarea class="form-control" name="root_cause" rows="3" placeholder="Why did it happen? e.g. Door alarm battery low, SOP not followed, training gap..."><?= e($d['root_cause']) ?></textarea>
        </div>
        <div class="col-md-6">
            <label class="form-label">Impact Assessment / Product Quality Impact</label>
            <textarea class="form-control" name="impact_assessment" rows="3" placeholder="Impact on product quality, patient safety, GDP compliance..."><?= e($d['impact_assessment']) ?></textarea>
        </div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="section-heading">Links — Product / Batch / Dispatch (Traceability)</div>
    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label">Product Affected</label>
            <?php
              $lookupName='product_id'; $lookupType='product';
              $lookupValue=(string)(int)($d['product_id']??0) ?: '';
              $lookupLabel=lookupLabelFromList($products??[], $d['product_id']??0, 'name', 'sku');
              $lookupRequired=false; $lookupPlaceholder='Type to search product (optional)…';
              $lookupErrors=''; $lookupValueMode='id'; $lookupFilterSelector=''; $lookupExtraClass='';
              require __DIR__.'/../partials/lookup_picker.php';
            ?>
        </div>
        <div class="col-md-4">
            <label class="form-label">Batch Affected</label>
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
        <div class="col-md-4">
            <label class="form-label">Dispatch Affected</label>
            <select class="form-select" name="dispatch_id">
                <option value="">— No specific dispatch —</option>
                <?php foreach ($dispatches as $disp): ?><option value="<?= $disp['id'] ?>" <?= $d['dispatch_id']==$disp['id']?'selected':'' ?>><?= e($disp['dispatch_number']) ?></option><?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="alert alert-info mt-3 mb-0" style="font-size:0.78rem;">
        <i class="bi bi-link-45deg me-1"></i><strong>GDP Note:</strong> Linking to Product/Batch/Dispatch creates full traceability for recall and audit. Batch/Stock traceability screen will show this deviation if linked. Also enables "Raise CAPA" from deviation record per §7.4 developer note.
    </div>
</div>

<div class="form-card mb-3">
    <div class="section-heading">Closure (if closed)</div>
    <div class="row g-3">
        <div class="col-md-3"><label class="form-label">Closure Date</label><input type="date" class="form-control" name="closure_date" value="<?= e($d['closure_date']) ?>"></div>
        <div class="col-md-9"><label class="form-label">Closure Notes</label><input type="text" class="form-control" name="closure_notes" value="<?= e($d['closure_notes']) ?>" placeholder="Closure rationale, disposition decision..."></div>
    </div>
    <p class="small text-muted mt-2 mb-0">Creating as Closed requires an electronic signature below.</p>
</div>

<?php $esignSignatures = $esignSignatures ?? []; $esignRequired = false; require __DIR__ . '/../partials/esign_fields.php'; ?>

<div class="d-flex justify-content-end gap-2">
    <a href="<?= \App\Core\Url::base() ?>/deviation" class="btn btn-outline-secondary">Cancel</a>
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Save Deviation</button>
</div>
</form>
