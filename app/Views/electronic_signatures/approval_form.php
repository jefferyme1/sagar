<div class="page-header">
  <h1><?= e($pageTitle) ?></h1>
  <p class="text-muted mb-0">GDP electronic approval — signature profile + phrase + account password required.</p>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger">
  <?= e(implode(' ', array_values($errors))) ?>
</div>
<?php endif; ?>

<div class="form-card">
  <form method="POST" autocomplete="off">
    <?php csrfField(); ?>
    <input type="hidden" name="return_route" value="<?= e($_GET['return_route'] ?? $_POST['return_route'] ?? '') ?>">
    <input type="hidden" name="return_id" value="<?= e($_GET['return_id'] ?? $_POST['return_id'] ?? '') ?>">
    <div class="row g-3">
      <div class="col-md-4">
        <label class="form-label">Record Type <span class="text-danger">*</span></label>
        <input name="record_type" class="form-control <?= isset($errors['record_type']) ? 'is-invalid' : '' ?>" value="<?= e($d['record_type']) ?>" required>
      </div>
      <div class="col-md-2">
        <label class="form-label">Record ID</label>
        <input name="record_id" class="form-control" value="<?= e($d['record_id']) ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Signer</label>
        <input class="form-control" value="<?= e(\App\Core\Session::get('user_name')) ?> (<?= e(\App\Core\Session::get('user_role')) ?>)" disabled>
        <div class="form-text">You can only sign as yourself.</div>
      </div>
      <div class="col-12">
        <label class="form-label">Approval Context <span class="text-danger">*</span></label>
        <input name="approval_context" class="form-control <?= isset($errors['approval_context']) ? 'is-invalid' : '' ?>" value="<?= e($d['approval_context']) ?>" required placeholder="e.g. CAPA CAPA-2026-0001 closure approval">
      </div>
      <div class="col-12">
        <label class="form-label">Meaning of signature <span class="text-danger">*</span></label>
        <input name="meaning" class="form-control <?= isset($errors['meaning']) ? 'is-invalid' : '' ?>" value="<?= e($d['meaning']) ?>" required>
      </div>
      <div class="col-12">
        <label class="form-label">Notes</label>
        <textarea name="notes" class="form-control" rows="2"><?= e($d['notes']) ?></textarea>
      </div>
      <div class="col-12">
        <?php
        $esignSignatures = $signatures;
        require __DIR__ . '/../partials/esign_fields.php';
        ?>
      </div>
    </div>
    <div class="mt-4 text-end">
      <a href="<?= \App\Core\Url::base() ?>/electronic-signature" class="btn btn-outline-secondary me-2">Cancel</a>
      <button class="btn btn-primary" type="submit"><i class="bi bi-pen me-1"></i>Authenticate &amp; Sign</button>
    </div>
  </form>
</div>
