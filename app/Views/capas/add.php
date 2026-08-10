<?php flash('flash_error'); ?>
<div class="portal-ui-page">
<?php
$title = 'New CAPA';
$subtitle = 'Hub that Deviation, Audit, Complaint, Inspection, Recall feed into. Every CAPA must have root cause, corrective & preventive actions, owner, due date, effectiveness check per GDP.';
ob_start();
?>
    <a href="<?= \App\Core\Url::base() ?>/capa" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
<?php
$actionsHtml = ob_get_clean();
require __DIR__ . '/../partials/ui/page_header.php';
?>
<nav aria-label="breadcrumb" class="mb-3"><ol class="breadcrumb mb-0">
    <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/capa">CAPA</a></li>
    <li class="breadcrumb-item active">New CAPA</li>
</ol></nav>

<?php if (!empty($errors['db'])): ?><div class="alert alert-danger portal-ui-validation-summary"><?= e($errors['db']) ?></div><?php endif; ?>
<?php if (!empty($errors)): ?><div class="alert alert-danger portal-ui-validation-summary"><i class="bi bi-exclamation-triangle-fill me-2"></i>Please correct the errors below.</div><?php endif; ?>

<form method="POST" action="<?= \App\Core\Url::base() ?>/capa/create" id="capaForm" class="portal-ui-form portal-ui-form--sticky-actions" novalidate>
<?php csrfField(); ?>

<?php
$heading = 'CAPA Details';
ob_start();
?>
    <div class="row g-3">
        <div class="col-md-8">
            <label class="form-label">Title <span class="text-danger">*</span></label>
            <input type="text" class="form-control <?= isset($errors['title'])?'is-invalid':'' ?>" name="title" value="<?= e($d['title']) ?>" placeholder="e.g. Fridge 2 Door Alarm Maintenance & Staff Retraining" maxlength="255">
            <?php if (isset($errors['title'])): ?><div class="invalid-feedback"><?= e($errors['title']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-2">
            <label class="form-label">Priority</label>
            <select class="form-select" name="priority">
                <?php foreach (\App\Models\Capa::PRIORITIES as $val=>$label): ?><option value="<?= $val ?>" <?= $d['priority']===$val?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Status</label>
            <select class="form-select" name="status">
                <?php foreach (\App\Models\Capa::CREATE_STATUSES as $val=>$label): ?><option value="<?= $val ?>" <?= $d['status']===$val?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select>
            <div class="form-text">Starts Open / In Progress. Advance from the CAPA view.</div>
        </div>
        <div class="col-12">
            <label class="form-label">Description</label>
            <textarea class="form-control" name="description" rows="2" placeholder="What is this CAPA about?"><?= e($d['description']) ?></textarea>
        </div>
    </div>
<?php
$bodyHtml = ob_get_clean();
require __DIR__ . '/../partials/ui/section_card.php';
?>


<div class="portal-ui-section-card portal-ui-form-section">
    <h2 class="portal-ui-section-card__heading">Source — Where CAPA Came From (FK required except Other)</h2>
    <div class="row g-3">
        <div class="col-md-3">
            <label class="form-label">Source Type</label>
            <select class="form-select <?= isset($errors['source_type'])?'is-invalid':'' ?>" name="source_type" id="sourceTypeSelect">
                <?php foreach (\App\Models\Capa::SOURCE_TYPES as $val=>$label): ?><option value="<?= $val ?>" <?= ($d['source_type']??'')===$val?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select>
            <?php if (isset($errors['source_type'])): ?><div class="invalid-feedback d-block"><?= e($errors['source_type']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-4 source-wrap" data-source="deviation" id="deviationSelectWrap">
            <label class="form-label">Linked Deviation <span class="text-danger">*</span></label>
            <select class="form-select <?= isset($errors['deviation_id'])?'is-invalid':'' ?>" name="deviation_id">
                <option value="">— Select deviation —</option>
                <?php foreach ($deviations as $dev): ?><option value="<?= $dev['id'] ?>" <?= (int)($d['deviation_id']??0)===(int)$dev['id']?'selected':'' ?>><?= e($dev['deviation_number']) ?> — <?= e($dev['title']) ?><?= isset($dev['severity'])?' ('.e($dev['severity']).')':'' ?></option><?php endforeach; ?>
            </select>
            <?php if (isset($errors['deviation_id'])): ?><div class="invalid-feedback d-block"><?= e($errors['deviation_id']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-5 source-wrap" data-source="supplier_audit" id="auditSelectWrap">
            <label class="form-label">Linked Supplier Audit <span class="text-danger">*</span></label>
            <select class="form-select <?= isset($errors['supplier_audit_id'])?'is-invalid':'' ?>" name="supplier_audit_id">
                <option value="">— Select audit —</option>
                <?php foreach ($audits as $aud): ?><option value="<?= $aud['id'] ?>" <?= (int)($d['supplier_audit_id']??0)===(int)$aud['id']?'selected':'' ?>><?= e($aud['report_reference']) ?> — <?= e($aud['company_name'] ?? '') ?></option><?php endforeach; ?>
            </select>
            <?php if (isset($errors['supplier_audit_id'])): ?><div class="invalid-feedback d-block"><?= e($errors['supplier_audit_id']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-5 source-wrap" data-source="complaint" id="complaintSelectWrap">
            <label class="form-label">Linked Complaint <span class="text-danger">*</span></label>
            <select class="form-select <?= isset($errors['complaint_id'])?'is-invalid':'' ?>" name="complaint_id">
                <option value="">— Select complaint —</option>
                <?php foreach (($complaints??[]) as $co): ?><option value="<?= $co['id'] ?>" <?= (int)($d['complaint_id']??0)===(int)$co['id']?'selected':'' ?>><?= e($co['complaint_number']) ?> — <?= e($co['title']) ?></option><?php endforeach; ?>
            </select>
            <?php if (isset($errors['complaint_id'])): ?><div class="invalid-feedback d-block"><?= e($errors['complaint_id']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-5 source-wrap" data-source="inspection" id="inspectionSelectWrap">
            <label class="form-label">Linked MHRA Inspection <span class="text-danger">*</span></label>
            <select class="form-select <?= isset($errors['mhra_inspection_id'])?'is-invalid':'' ?>" name="mhra_inspection_id">
                <option value="">— Select inspection —</option>
                <?php foreach (($inspections??[]) as $ins): ?><option value="<?= $ins['id'] ?>" <?= (int)($d['mhra_inspection_id']??0)===(int)$ins['id']?'selected':'' ?>><?= e($ins['inspection_number']) ?> — <?= e($ins['site']??'') ?></option><?php endforeach; ?>
            </select>
            <?php if (isset($errors['mhra_inspection_id'])): ?><div class="invalid-feedback d-block"><?= e($errors['mhra_inspection_id']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-5 source-wrap" data-source="recall" id="recallSelectWrap">
            <label class="form-label">Linked Recall <span class="text-danger">*</span></label>
            <select class="form-select <?= isset($errors['recall_id'])?'is-invalid':'' ?>" name="recall_id">
                <option value="">— Select recall —</option>
                <?php foreach (($recalls??[]) as $rec): ?><option value="<?= $rec['id'] ?>" <?= (int)($d['recall_id']??0)===(int)$rec['id']?'selected':'' ?>><?= e($rec['recall_number']) ?> — <?= e($rec['batch_number']??'') ?></option><?php endforeach; ?>
            </select>
            <?php if (isset($errors['recall_id'])): ?><div class="invalid-feedback d-block"><?= e($errors['recall_id']) ?></div><?php endif; ?>
        </div>
    </div>
    <div class="alert alert-info mt-3 mb-0" style="font-size:0.78rem;">
        <i class="bi bi-link-45deg me-1"></i>Non-<em>Other</em> sources require the matching record FK. Creating from a Deviation or Complaint sets that record to <code>pending_capa</code> and writes the reverse link.
    </div>
</div>

<div class="portal-ui-section-card portal-ui-form-section">
    <h2 class="portal-ui-section-card__heading">Root Cause, Corrective & Preventive Actions</h2>
    <div class="row g-3">
        <div class="col-12">
            <label class="form-label">Root Cause Analysis</label>
            <textarea class="form-control" name="root_cause" rows="3" placeholder="Why did it happen? 5 Whys, Ishikawa..."><?= e($d['root_cause']) ?></textarea>
        </div>
        <div class="col-md-6">
            <label class="form-label">Corrective Action (fix now)</label>
            <textarea class="form-control" name="corrective_action" rows="3" placeholder="What corrective action to fix the immediate issue?"><?= e($d['corrective_action']) ?></textarea>
        </div>
        <div class="col-md-6">
            <label class="form-label">Preventive Action (avoid recurrence)</label>
            <textarea class="form-control" name="preventive_action" rows="3" placeholder="What preventive action to avoid recurrence? Update SOP, retrain, add checklist..."><?= e($d['preventive_action']) ?></textarea>
        </div>
    </div>
</div>

<div class="portal-ui-section-card portal-ui-form-section">
    <h2 class="portal-ui-section-card__heading">Assignment, Due Date & Effectiveness Check</h2>
    <div class="row g-3">
        <div class="col-md-3">
            <label class="form-label">Assigned To (Owner)</label>
            <select class="form-select" name="assigned_to">
                <option value="">— Select Owner —</option>
                <?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= $d['assigned_to']==$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Site</label>
            <select class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>" name="site_id">
                <option value="">— Unassigned —</option>
                <?php foreach (($sites ?? []) as $s): ?>
                  <option value="<?= (int)$s['id'] ?>" <?= (int)($d['site_id'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['site_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['site_id'])): ?><div class="invalid-feedback"><?= e($errors['site_id']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-2">
            <label class="form-label">Due Date</label>
            <input type="date" class="form-control" name="due_date" value="<?= e($d['due_date']) ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label">Effectiveness Check (How will effectiveness be verified?)</label>
            <textarea class="form-control" name="effectiveness_check" rows="2" placeholder="e.g. Audit next 10 dispatches, 30-day temp monitoring..."><?= e($d['effectiveness_check']) ?></textarea>
        </div>
        <div class="col-md-3">
            <label class="form-label">Effectiveness Check Date</label>
            <input type="date" class="form-control" name="effectiveness_check_date" value="<?= e($d['effectiveness_check_date']) ?>">
        </div>
    </div>
</div>

<div class="portal-ui-section-card portal-ui-form-section">
    <h2 class="portal-ui-section-card__heading">Closure (if closed)</h2>
    <div class="row g-3">
        <div class="col-md-3"><label class="form-label">Closure Date</label><input type="date" class="form-control" name="closure_date" value="<?= e($d['closure_date']) ?>"></div>
        <div class="col-md-9"><label class="form-label">Closure Notes</label><input type="text" class="form-control" name="closure_notes" value="<?= e($d['closure_notes']) ?>" placeholder="Closure rationale, effectiveness passed..."></div>
    </div>
    <p class="small text-muted mt-2 mb-0">Creating as Closed/Completed requires an electronic signature below.</p>
</div>

<?php $esignSignatures = $esignSignatures ?? []; $esignRequired = false; require __DIR__ . '/../partials/esign_fields.php'; ?>

<div class="portal-ui-sticky-dock">
<div class="portal-ui-sticky-actions-clearance" aria-hidden="true"></div>
<?php ob_start(); ?>
    <a href="<?= \App\Core\Url::base() ?>/capa" class="btn btn-outline-secondary">Cancel</a>
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Save CAPA</button>
<?php
$actionsHtml = ob_get_clean();
require __DIR__ . '/../partials/ui/sticky_actions.php';
?>
</div>
</form>
</div>

<script>
(function(){
  function syncSource(){
    var v = document.getElementById('sourceTypeSelect')?.value || 'other';
    document.querySelectorAll('.source-wrap').forEach(function(el){
      el.style.display = (el.getAttribute('data-source') === v) ? 'block' : 'none';
    });
  }
  document.getElementById('sourceTypeSelect')?.addEventListener('change', syncSource);
  syncSource();
})();
</script>
