<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header"><div><h1><i class="bi bi-ui-checks-grid me-2"></i>New Form / Template</h1><nav aria-label="breadcrumb"><ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li><li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/forms-templates">Forms & Templates</a></li><li class="breadcrumb-item active">New</li></ol></nav></div></div>
<div class="form-card">
<form method="POST" enctype="multipart/form-data">
    <?php csrfField(); ?>
    <?php include __DIR__ . '/_form.php'; ?>
    <div class="d-flex justify-content-end gap-2 mt-4"><a href="<?= \App\Core\Url::base() ?>/forms-templates" class="btn btn-outline-secondary">Cancel</a><button class="btn btn-primary"><i class="bi bi-save me-1"></i>Create Form / Template</button></div>
</form>
</div>
