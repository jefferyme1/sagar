<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header"><div><h1><i class="bi bi-pencil-square me-2"></i>Edit <?= e($form['form_number']) ?></h1><nav aria-label="breadcrumb"><ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li><li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/forms-templates">Forms & Templates</a></li><li class="breadcrumb-item active">Edit</li></ol></nav></div></div>
<div class="form-card">
<form method="POST" enctype="multipart/form-data">
    <?php csrfField(); ?>
    <?php include __DIR__ . '/_form.php'; ?>
    <p class="small text-muted mt-3 mb-2">Moving status to <strong>Approved</strong> / <strong>Effective</strong> requires an electronic signature below.</p>
    <?php $esignSignatures = $esignSignatures ?? []; $esignRequired = false; require __DIR__ . '/../partials/esign_fields.php'; ?>
    <div class="d-flex justify-content-end gap-2 mt-4"><a href="<?= \App\Core\Url::base() ?>/forms-templates/<?= (int)$id ?>" class="btn btn-outline-secondary">Cancel</a><button class="btn btn-primary"><i class="bi bi-save me-1"></i>Save Changes</button></div>
</form>
</div>
