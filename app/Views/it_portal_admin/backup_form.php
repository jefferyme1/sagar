<?php use App\Models\ItPortalAdmin; ?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<div class="form-card">
  <form method="POST"><?php csrfField(); ?>
    <div class="row g-3">
      <div class="col-md-3"><label>Date</label><input type="date" name="backup_date" class="form-control" value="<?= e($d['backup_date']) ?>"></div>
      <div class="col-md-3"><label>Type</label><select name="backup_type" class="form-select"><option value="database">Database</option><option value="files">Files</option><option value="full">Full</option></select></div>
      <div class="col-md-3">
        <label>Status</label>
        <select name="status" class="form-select">
          <?php foreach (ItPortalAdmin::BACKUP_CREATE_STATUSES as $k => $v): ?>
          <option value="<?= e($k) ?>" <?= ($d['status'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="form-text">Verified only via Advance on the register.</div>
      </div>
      <div class="col-md-3"><label>Verified By</label><select name="verified_by" class="form-select"><option value="">—</option><?php foreach($users as $u): ?><option value="<?= $u['id'] ?>"><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-6"><label>Storage Location</label><input name="storage_location" class="form-control" value="<?= e($d['storage_location']) ?>"></div>
      <div class="col-md-6"><label>File Reference</label><input name="file_reference" class="form-control" value="<?= e($d['file_reference']) ?>"></div>
      <div class="col-md-3"><label>Verified Date</label><input type="date" name="verified_date" class="form-control" value="<?= e($d['verified_date']) ?>"></div>
      <div class="col-md-3"><label class="form-check mt-4"><input class="form-check-input" type="checkbox" name="restore_tested" value="1"> Restore Tested</label></div>
      <div class="col-12"><label>Notes</label><textarea name="notes" class="form-control"><?= e($d['notes']) ?></textarea></div>
    </div>
    <div class="mt-4 text-end"><button class="btn btn-primary">Save</button></div>
  </form>
</div>
