<?php use App\Models\TemperatureReview; ?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="form-card">
<form method="POST"><?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-3"><label>Site *</label>
    <select name="site_id" class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>" required>
      <option value="">— Select site —</option>
      <?php foreach (($sites ?? []) as $st): ?>
      <option value="<?= (int)$st['id'] ?>" <?= (int)($d['site_id'] ?? 0) === (int)$st['id'] ? 'selected' : '' ?>><?= e($st['site_name']) ?><?= !empty($st['site_code']) ? ' (' . e($st['site_code']) . ')' : '' ?></option>
      <?php endforeach; ?>
    </select>
    <?php if (isset($errors['site_id'])): ?><div class="invalid-feedback d-block"><?= e($errors['site_id']) ?></div><?php endif; ?>
  </div>
  <div class="col-md-4"><label>Asset</label><select name="asset_id" class="form-select"><option value="">—</option><?php foreach($assets as $a): ?><option value="<?= $a['id'] ?>" <?= (int)($d['asset_id']??0)===(int)$a['id']?'selected':'' ?>><?= e($a['asset_tag'].' — '.$a['asset_name'].' / '.$a['logger_id']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><label>Logger ID</label><input name="logger_id" class="form-control" value="<?= e($d['logger_id']??'') ?>"></div>
  <div class="col-md-3"><label>Review Date</label><input type="date" name="review_date" class="form-control" value="<?= e(substr($d['review_date']??'',0,10)) ?>"></div>
  <div class="col-md-3"><label>Period Start</label><input type="date" name="period_start" class="form-control" value="<?= e(substr($d['period_start']??'',0,10)) ?>"></div>
  <div class="col-md-3"><label>Period End</label><input type="date" name="period_end" class="form-control" value="<?= e(substr($d['period_end']??'',0,10)) ?>"></div>
  <div class="col-md-2"><label>Min Temp</label><input type="number" step="0.01" name="min_temp" class="form-control" value="<?= e($d['min_temp']??'') ?>"></div>
  <div class="col-md-2"><label>Max Temp</label><input type="number" step="0.01" name="max_temp" class="form-control" value="<?= e($d['max_temp']??'') ?>"></div>
  <div class="col-md-2"><label>Alarm Count</label><input type="number" name="alarm_count" class="form-control" value="<?= e($d['alarm_count']??'0') ?>"></div>
  <div class="col-md-3"><label>Portal Source</label><select name="portal_source" class="form-select"><?php foreach(TemperatureReview::SOURCES as $k=>$v): ?><option value="<?= e($k) ?>" <?= ($d['portal_source']??'')===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><label>Status</label>
    <?php $allowedStatuses = $allowedStatuses ?? array_keys(TemperatureReview::CREATE_STATUSES); ?>
    <select name="status" class="form-select <?= isset($errors['status'])?'is-invalid':'' ?>">
      <?php foreach ($allowedStatuses as $k): ?>
      <option value="<?= e($k) ?>" <?= ($d['status']??'')===$k?'selected':'' ?>><?= e(TemperatureReview::STATUS[$k] ?? $k) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if (isset($errors['status'])): ?><div class="invalid-feedback d-block"><?= e($errors['status']) ?></div><?php endif; ?>
    <div class="form-text">One step only. Prefer <strong>Advance status</strong> on the view to close (e-sign).</div>
  </div>
  <div class="col-md-3"><label>Reviewed By</label><select name="reviewed_by" class="form-select"><option value="">—</option><?php foreach($users as $u): ?><option value="<?= $u['id'] ?>" <?= (int)($d['reviewed_by']??0)===(int)$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><label>Reviewed Date</label><input type="date" name="reviewed_date" class="form-control" value="<?= e(substr($d['reviewed_date']??'',0,10)) ?>"></div>
  <div class="col-md-3"><label>Report File Path</label><input name="report_file" class="form-control" value="<?= e($d['report_file']??'') ?>"></div>
  <div class="col-md-3"><label class="form-check mt-4"><input class="form-check-input" type="checkbox" name="deviation_required" value="1" <?= !empty($d['deviation_required'])?'checked':'' ?>> Deviation Required</label></div>
  <div class="col-md-4"><label>Deviation</label><select name="deviation_id" class="form-select"><option value="">—</option><?php foreach($deviations as $x): ?><option value="<?= $x['id'] ?>" <?= (int)($d['deviation_id']??0)===(int)$x['id']?'selected':'' ?>><?= e($x['deviation_number'].' '.$x['title']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-4"><label>CAPA</label><select name="capa_id" class="form-select"><option value="">—</option><?php foreach($capas as $c): ?><option value="<?= $c['id'] ?>" <?= (int)($d['capa_id']??0)===(int)$c['id']?'selected':'' ?>><?= e($c['capa_number'].' '.$c['title']) ?></option><?php endforeach; ?></select></div>
  <div class="col-12"><label>Notes</label><textarea name="notes" class="form-control"><?= e($d['notes']??'') ?></textarea></div>
</div>
<p class="small text-muted mt-3 mb-2">Setting status to <strong>Closed</strong> requires an electronic signature below.</p>
<?php $esignSignatures = $esignSignatures ?? []; $esignRequired = false; require __DIR__ . '/../partials/esign_fields.php'; ?>
<div class="mt-4 text-end"><a class="btn btn-outline-info" href="?suggest=1<?= !empty($d['asset_id'])?'&asset_id='.(int)$d['asset_id']:'' ?>">Suggest from Logs</a> <button class="btn btn-primary">Save</button></div>
</form>
</div>
