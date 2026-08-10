<?php $errors = $errors ?? []; ?>
<div class="page-header"><h1>New Calibration Certificate</h1></div>
<?php if (!empty($errors)): ?><div class="alert alert-danger">Please fix the highlighted fields.</div><?php endif; ?>
<div class="form-card">
  <form method="POST" enctype="multipart/form-data">
    <?php csrfField(); ?>
    <div class="row g-3">
      <div class="col-md-4">
        <label class="form-label">Asset</label>
        <select name="asset_id" class="form-select <?= isset($errors['asset_id']) ? 'is-invalid' : '' ?>">
          <?php foreach ($assets as $a): ?>
            <option value="<?= $a['id'] ?>" <?= (int)$d['asset_id'] === (int)$a['id'] ? 'selected' : '' ?>><?= e($a['asset_tag'] . ' — ' . $a['asset_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">Calibration Date</label>
        <input type="date" name="calibration_date" class="form-control <?= isset($errors['calibration_date']) ? 'is-invalid' : '' ?>" value="<?= e($d['calibration_date']) ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">Next Due</label>
        <input type="date" name="next_due_date" class="form-control <?= isset($errors['next_due_date']) ? 'is-invalid' : '' ?>" value="<?= e($d['next_due_date']) ?>">
      </div>
      <div class="col-md-2">
        <label class="form-label">Result</label>
        <select name="result" class="form-select">
          <option value="pass" <?= ($d['result'] ?? '') === 'pass' ? 'selected' : '' ?>>Pass</option>
          <option value="fail" <?= ($d['result'] ?? '') === 'fail' ? 'selected' : '' ?>>Fail</option>
          <option value="pending" <?= ($d['result'] ?? '') === 'pending' ? 'selected' : '' ?>>Pending</option>
          <option value="expired" <?= ($d['result'] ?? '') === 'expired' ? 'selected' : '' ?>>Expired</option>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Contractor</label>
        <select name="contractor_id" class="form-select">
          <option value="">— none —</option>
          <?php foreach ($contractors as $c): ?>
            <option value="<?= $c['id'] ?>" <?= (int)($d['contractor_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['contractor_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Certificate file upload</label>
        <?php
          $saName = 'certificate_upload';
          $saId = 'calibration_certificate_upload';
          $saAccept = '.pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.gif,.webp,.csv,.txt';
          $saRequired = false;
          $saInvalidClass = isset($errors['certificate_file']) ? 'is-invalid' : '';
          $saAriaLabel = 'Calibration certificate file';
          $saFormText = 'PDF / image / office docs. Stored under uploads/calibration/.';
          require __DIR__ . '/../partials/smart_attachment.php';
        ?>
        <?php if (isset($errors['certificate_file'])): ?><div class="invalid-feedback d-block"><?= e($errors['certificate_file']) ?></div><?php endif; ?>
      </div>
      <div class="col-md-4">
        <label class="form-label">Notes</label>
        <input name="notes" class="form-control" value="<?= e($d['notes']) ?>">
      </div>
    </div>
    <div class="mt-4 text-end"><button class="btn btn-primary">Save</button></div>
  </form>
</div>
