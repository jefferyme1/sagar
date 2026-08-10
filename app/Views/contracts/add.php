<?php flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-plus-circle me-2"></i>New Contract</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/contract">Contracts</a></li>
        <li class="breadcrumb-item active">New Contract</li>
    </ol></nav></div>
    <a href="<?= \App\Core\Url::base() ?>/contract" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Please correct the errors below.</div><?php endif; ?>

<form method="POST" action="<?= \App\Core\Url::base() ?>/contract/create" novalidate>
<?php csrfField(); ?>
<div class="form-card mb-3">
    <div class="section-heading">Contract Details</div>
    <div class="row g-3">
        <div class="col-md-5">
            <label class="form-label">Supplier <span class="text-danger">*</span></label>
            <?php
              $lookupName='supplier_id'; $lookupType='supplier'; $lookupId='';
              $lookupValue=(string)(int)($d['supplier_id']??0) ?: '';
              $lookupLabel=lookupLabelFromList($suppliers??[], $d['supplier_id']??0, 'company_name');
              $lookupRequired=true; $lookupPlaceholder='Type to search supplier…';
              $lookupErrors=$errors['supplier_id']??''; $lookupValueMode='id'; $lookupFilterSelector=''; $lookupExtraClass='';
              require __DIR__.'/../partials/lookup_picker.php';
            ?>
            <?php if (isset($errors['supplier_id'])): ?><div class="invalid-feedback d-block"><?= e($errors['supplier_id']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-3">
            <label class="form-label">Contract Type <span class="text-danger">*</span></label>
            <select class="form-select <?= isset($errors['contract_type'])?'is-invalid':'' ?>" name="contract_type">
                <?php foreach (['supply_agreement'=>'Supply Agreement','framework'=>'Framework','nda'=>'NDA','quality_agreement'=>'Quality Agreement','distribution'=>'Distribution','other'=>'Other'] as $v=>$l): ?>
                <option value="<?= $v ?>" <?= $d['contract_type']===$v?'selected':'' ?>><?= $l ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Status</label>
            <select class="form-select" name="status">
                <?php foreach (['draft','active','expired','renewed','terminated'] as $st): ?><option value="<?= $st ?>" <?= $d['status']===$st?'selected':'' ?>><?= ucfirst($st) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-8">
            <label class="form-label">Contract Title <span class="text-danger">*</span></label>
            <input type="text" class="form-control <?= isset($errors['title'])?'is-invalid':'' ?>" name="title" value="<?= e($d['title']) ?>">
            <?php if (isset($errors['title'])): ?><div class="invalid-feedback"><?= e($errors['title']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-4">
            <label class="form-label">Document Reference</label>
            <input type="text" class="form-control" name="document_reference" value="<?= e($d['document_reference']) ?>">
        </div>
        <div class="col-12">
            <label class="form-label">Description</label>
            <textarea class="form-control" name="description" rows="3"><?= e($d['description']) ?></textarea>
        </div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="section-heading">Dates & Value</div>
    <div class="row g-3">
        <div class="col-md-2"><label class="form-label">Start Date <span class="text-danger">*</span></label><input type="date" class="form-control" name="start_date" value="<?= e($d['start_date']) ?>"></div>
        <div class="col-md-2"><label class="form-label">End Date</label><input type="date" class="form-control" name="end_date" value="<?= e($d['end_date']) ?>"></div>
        <div class="col-md-2"><label class="form-label">Renewal Date</label><input type="date" class="form-control" name="renewal_date" value="<?= e($d['renewal_date']) ?>"></div>
        <div class="col-md-2"><label class="form-label">Review Date</label><input type="date" class="form-control" name="review_date" value="<?= e($d['review_date']) ?>"></div>
        <div class="col-md-3"><label class="form-label">Reviewed By</label><select class="form-select" name="reviewed_by"><option value="">—</option><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= $d['reviewed_by']==$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label">Contract Value (£)</label><input type="number" step="0.01" min="0" class="form-control" name="contract_value" value="<?= e($d['contract_value']) ?>"></div>
        <div class="col-md-2"><label class="form-label">Currency</label><input type="text" class="form-control" name="currency" value="<?= e($d['currency'] ?: 'GBP') ?>" maxlength="3"></div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="section-heading">Signatories</div>
    <div class="row g-3">
        <div class="col-md-4"><label class="form-label">Our Signatory</label><input type="text" class="form-control" name="signatory_name" value="<?= e($d['signatory_name']) ?>"></div>
        <div class="col-md-4"><label class="form-label">Supplier Signatory</label><input type="text" class="form-control" name="supplier_signatory_name" value="<?= e($d['supplier_signatory_name']) ?>"></div>
        <div class="col-12"><label class="form-label">Key Terms</label><textarea class="form-control" name="key_terms" rows="4"><?= e($d['key_terms']) ?></textarea></div>
    </div>
</div>

<div class="d-flex justify-content-end gap-2">
    <a href="<?= \App\Core\Url::base() ?>/contract" class="btn btn-outline-secondary">Cancel</a>
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Save Contract</button>
</div>
</form>
