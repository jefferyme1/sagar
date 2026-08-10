<?php use App\Models\ItPortalAdmin; ?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<div class="form-card">
  <form method="POST"><?php csrfField(); ?>
    <div class="row g-3">
      <div class="col-md-4"><label>Developer Name</label><input name="developer_name" class="form-control" value="<?= e($d['developer_name']) ?>"></div>
      <div class="col-md-4"><label>Company</label><input name="company" class="form-control" value="<?= e($d['company']) ?>"></div>
      <div class="col-md-4">
        <label>Status</label>
        <select name="status" class="form-select">
          <?php foreach (ItPortalAdmin::ACCESS_CREATE_STATUSES as $k => $v): ?>
          <option value="<?= e($k) ?>" <?= ($d['status'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="form-text">Advance / revoke on the IT Admin register.</div>
      </div>
      <div class="col-12"><label>Access Reason</label><textarea name="access_reason" class="form-control"><?= e($d['access_reason']) ?></textarea></div>
      <div class="col-md-4"><label>Start</label><input type="datetime-local" name="access_start" class="form-control" value="<?= e($d['access_start']) ?>"></div>
      <div class="col-md-4"><label>End</label><input type="datetime-local" name="access_end" class="form-control" value="<?= e($d['access_end']) ?>"></div>
      <div class="col-md-4"><label>Approved By</label><select name="approved_by" class="form-select"><option value="">—</option><?php foreach($users as $u): ?><option value="<?= $u['id'] ?>"><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
      <div class="col-12"><label>Access Scope</label><textarea name="access_scope" class="form-control"><?= e($d['access_scope']) ?></textarea></div>
      <div class="col-12"><label>Approval Notes</label><textarea name="approval_notes" class="form-control"><?= e($d['approval_notes']) ?></textarea></div>
    </div>
    <div class="mt-4 text-end"><button class="btn btn-primary">Save</button></div>
  </form>
</div>
