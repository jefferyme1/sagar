<?php
use App\Models\ScheduledJob;
$id = (int)($id ?? 0);
$allowedStatuses = $allowedStatuses ?? [];
?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<div class="alert alert-info">This module records scheduler definitions and dry-runs. Configure real cron on the server only after staging validation.</div>
<div class="form-card">
<form method="POST"><?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-4"><label>Job Name</label><input name="job_name" class="form-control" value="<?= e($d['job_name']??'') ?>"></div>
  <div class="col-md-3"><label>Type</label><select name="job_type" class="form-select"><?php foreach(ScheduledJob::TYPES as $k=>$v): ?><option value="<?= e($k) ?>" <?= ($d['job_type']??'')===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><label>Cron</label><input name="frequency_cron" class="form-control" value="<?= e($d['frequency_cron']??'') ?>"></div>
  <div class="col-md-2">
    <label>Status</label>
    <?php if ($id): ?>
      <input type="text" class="form-control" value="<?= e(ScheduledJob::STATUS[$d['status']??''] ?? ($d['status']??'')) ?>" disabled>
      <input type="hidden" name="status" value="<?= e($d['status']??'active') ?>">
      <div class="form-text">Advance on view.</div>
    <?php else: ?>
      <select name="status" class="form-select">
        <?php foreach ($allowedStatuses ?: array_keys(ScheduledJob::CREATE_STATUSES) as $k): ?>
        <option value="<?= e($k) ?>" <?= ($d['status']??'')===$k?'selected':'' ?>><?= e(ScheduledJob::CREATE_STATUSES[$k] ?? $k) ?></option>
        <?php endforeach; ?>
      </select>
    <?php endif; ?>
  </div>
  <div class="col-md-4"><label>Next Run</label><input type="datetime-local" name="next_run_at" class="form-control" value="<?= e(str_replace(' ','T',substr($d['next_run_at']??'',0,16))) ?>"></div>
  <div class="col-md-4"><label>Handler</label><input name="handler" class="form-control" value="<?= e($d['handler']??'') ?>" placeholder="e.g. EmailReminder::generateDue"></div>
  <div class="col-md-4"><label>Config JSON</label><input name="config_json" class="form-control" value="<?= e($d['config_json']??'{}') ?>"></div>
  <div class="col-12"><label>Notes</label><textarea name="notes" class="form-control"><?= e($d['notes']??'') ?></textarea></div>
</div>
<div class="mt-4 text-end"><button class="btn btn-primary">Save</button></div>
</form>
</div>
