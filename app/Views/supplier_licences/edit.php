<?php flash('flash_error'); ?>

<div class="page-header">
    <div>
        <h1><i class="bi bi-pencil-square me-2"></i>Edit Licence</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/supplier">Suppliers</a></li>
                <li class="breadcrumb-item">
                    <a href="<?= \App\Core\Url::base() ?>/supplier/<?= $supplierId ?>"><?= e($supplier['company_name']) ?></a>
                </li>
                <li class="breadcrumb-item active">Edit Licence</li>
            </ol>
        </nav>
    </div>
    <a href="<?= \App\Core\Url::base() ?>/supplier/<?= $supplierId ?>?tab=licences" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back
    </a>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    <strong>Please correct the following:</strong>
    <ul class="mb-0 mt-1">
        <?php foreach ($errors as $err): ?>
        <li><?= e($err) ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<form method="POST" action="<?= \App\Core\Url::base() ?>/supplier/<?= $supplierId ?>/licence/<?= $licId ?>/edit" novalidate>
    <?php csrfField(); ?>
    <input type="hidden" name="supplier_id" value="<?= $supplierId ?>">

    <div class="form-card">
        <div class="section-heading">
            <i class="bi bi-patch-check me-2"></i>Licence for <?= e($supplier['company_name']) ?>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Licence Type <span class="text-danger">*</span></label>
                <select class="form-select <?= isset($errors['licence_type']) ? 'is-invalid' : '' ?>"
                        name="licence_type_select" id="licenceTypeSelect"
                        onchange="document.getElementById('otherTypeWrap').style.display=this.value==='Other'?'block':'none'">
                    <option value="">— Select licence type —</option>
                    <?php foreach ($licenceTypes as $lt): ?>
                    <option value="<?= e($lt) ?>" <?= $d['licence_type_select'] === $lt ? 'selected' : '' ?>>
                        <?= e($lt) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['licence_type'])): ?>
                <div class="invalid-feedback d-block"><?= e($errors['licence_type']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-6" id="otherTypeWrap"
                 style="display:<?= $d['licence_type_select'] === 'Other' ? 'block' : 'none' ?>;">
                <label class="form-label">Custom Licence Type <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="licence_type_other"
                       value="<?= e($d['licence_type_other']) ?>" maxlength="100">
            </div>
            <div class="col-md-6">
                <label class="form-label">Licence Number <span class="text-danger">*</span></label>
                <input type="text" class="form-control <?= isset($errors['licence_number']) ? 'is-invalid' : '' ?>"
                       name="licence_number" value="<?= e($d['licence_number']) ?>" maxlength="150">
                <?php if (isset($errors['licence_number'])): ?>
                <div class="invalid-feedback"><?= e($errors['licence_number']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-6">
                <label class="form-label">Issuing Authority <span class="text-danger">*</span></label>
                <input type="text" class="form-control <?= isset($errors['issuing_authority']) ? 'is-invalid' : '' ?>"
                       name="issuing_authority" value="<?= e($d['issuing_authority']) ?>" maxlength="150">
                <?php if (isset($errors['issuing_authority'])): ?>
                <div class="invalid-feedback"><?= e($errors['issuing_authority']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-4">
                <label class="form-label">Issue Date</label>
                <input type="date" class="form-control" name="issue_date" value="<?= e($d['issue_date']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Expiry Date <span class="text-danger">*</span></label>
                <input type="date" class="form-control <?= isset($errors['expiry_date']) ? 'is-invalid' : '' ?>"
                       name="expiry_date" value="<?= e($d['expiry_date']) ?>">
                <?php if (isset($errors['expiry_date'])): ?>
                <div class="invalid-feedback"><?= e($errors['expiry_date']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="is_active"
                           id="isActiveCheck" value="1" <?= $d['is_active'] !== '0' ? 'checked' : '' ?>>
                    <label class="form-check-label" for="isActiveCheck">Licence Active</label>
                </div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Document Reference</label>
                <input type="text" class="form-control" name="document_ref"
                       value="<?= e($d['document_ref']) ?>" maxlength="255">
            </div>
            <div class="col-md-6">
                <label class="form-label">Notes</label>
                <textarea class="form-control" name="notes" rows="2"><?= e($d['notes']) ?></textarea>
            </div>
        </div>

        <div class="mt-3 p-2 rounded" style="background:#f8f9fa;font-size:0.8rem;color:#6c757d;">
            <i class="bi bi-shield-check me-1"></i>
            Changes to this licence record are logged with old/new values for UK GDP compliance.
            This record has <strong>retention_flag=1</strong> (minimum 5-year retention).
        </div>

        <hr class="my-4">
        <div class="d-flex justify-content-between">
            <small class="text-muted">
                <i class="bi bi-clock me-1"></i>
                Created: <?= e($licence['created_at'] ?? '—') ?>
            </small>
            <div class="d-flex gap-2">
                <a href="<?= \App\Core\Url::base() ?>/supplier/<?= $supplierId ?>?tab=licences" class="btn btn-outline-secondary">
                    Cancel
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-circle me-1"></i>Save Changes
                </button>
            </div>
        </div>
    </div>
</form>
