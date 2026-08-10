<?php use App\Models\TemperatureMapping; ?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="form-card">
<form method="POST"><?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-4"><label>Asset</label><select name="asset_id" class="form-select <?= isset($errors['asset_id'])?'is-invalid':'' ?>"><option value="">—</option><?php foreach($assets as $a): ?><option value="<?= $a['id'] ?>" <?= (int)($d['asset_id']??0)===(int)$a['id']?'selected':'' ?>><?= e($a['asset_tag'].' — '.$a['asset_name'].' / '.$a['site']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><label>Site <span class="text-danger">*</span></label>
    <select name="site_id" class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>" required>
      <option value="">— Select site —</option>
      <?php foreach (($sites ?? []) as $st): ?>
      <option value="<?= (int)$st['id'] ?>" <?= (int)($d['site_id'] ?? 0)===(int)$st['id']?'selected':'' ?>><?= e($st['site_name']) ?><?= !empty($st['site_code']) ? ' ('.e($st['site_code']).')' : '' ?></option>
      <?php endforeach; ?>
    </select>
    <?php if (isset($errors['site_id'])): ?><div class="invalid-feedback"><?= e($errors['site_id']) ?></div><?php endif; ?>
  </div>
  <div class="col-md-4"><label>Fridge / Area</label><input name="fridge_area" class="form-control <?= isset($errors['fridge_area'])?'is-invalid':'' ?>" value="<?= e($d['fridge_area']??'') ?>"></div>
  <div class="col-md-2"><label>Mapping Date</label><input type="date" name="mapping_date" class="form-control" value="<?= e(substr($d['mapping_date']??'',0,10)) ?>"></div>
  <div class="col-md-2"><label>Next Due</label><input type="date" name="next_mapping_due" class="form-control" value="<?= e(substr($d['next_mapping_due']??'',0,10)) ?>"></div>
  <div class="col-md-4"><label>Contractor</label><select name="contractor_id" class="form-select"><option value="">—</option><?php foreach($contractors as $c): ?><option value="<?= $c['id'] ?>" <?= (int)($d['contractor_id']??0)===(int)$c['id']?'selected':'' ?>><?= e($c['contractor_name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><label>Result</label><select name="result" class="form-select"><?php foreach(TemperatureMapping::RESULTS as $k=>$v): ?><option value="<?= e($k) ?>" <?= ($d['result']??'')===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><label>Status</label>
    <?php $allowedStatuses = $allowedStatuses ?? array_keys(TemperatureMapping::CREATE_STATUSES); ?>
    <select name="status" class="form-select <?= isset($errors['status'])?'is-invalid':'' ?>">
      <?php foreach ($allowedStatuses as $k): ?>
      <option value="<?= e($k) ?>" <?= ($d['status']??'')===$k?'selected':'' ?>><?= e(TemperatureMapping::STATUS[$k] ?? $k) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if (isset($errors['status'])): ?><div class="invalid-feedback d-block"><?= e($errors['status']) ?></div><?php endif; ?>
    <div class="form-text">One step only. Prefer <strong>Advance status</strong> on the view to approve (e-sign).</div>
  </div>
  <div class="col-md-2"><label>Report File Path</label><input name="mapping_report_file" class="form-control" value="<?= e($d['mapping_report_file']??'') ?>"></div>
  <div class="col-md-4"><label>Approved By</label><select name="approved_by" class="form-select"><option value="">—</option><?php foreach($users as $u): ?><option value="<?= $u['id'] ?>" <?= (int)($d['approved_by']??0)===(int)$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><label>Approval Date</label><input type="date" name="approval_date" class="form-control" value="<?= e(substr($d['approval_date']??'',0,10)) ?>"></div>
  <div class="col-12"><label>Notes</label><textarea name="notes" class="form-control"><?= e($d['notes']??'') ?></textarea></div>
  <div class="col-12"><div class="alert alert-info mb-0" style="font-size:0.8rem;"><i class="bi bi-info-circle me-1"></i><strong>Mapping interval:</strong> Next due date is set by AARJAY risk assessment / SOP (and after significant change). It is <em>not</em> a universal MHRA rule that every fridge must be remapped every six months.</div></div>
</div>
<p class="small text-muted mt-3 mb-2">Setting status to <strong>Approved</strong> requires an electronic signature below.</p>
<?php $esignSignatures = $esignSignatures ?? []; $esignRequired = false; require __DIR__ . '/../partials/esign_fields.php'; ?>
<div class="mt-4 text-end"><button class="btn btn-primary">Save</button></div>
</form>
</div>
