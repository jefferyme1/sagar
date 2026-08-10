<?php use App\Models\MhraInspection; ?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="form-card">
<form method="POST"><?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-3">
    <label>Site <span class="text-danger">*</span></label>
    <select name="site_id" class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>" required>
      <option value="">— Select site —</option>
      <?php foreach (($sites??[]) as $s): ?>
        <option value="<?= (int)$s['id'] ?>" <?= (int)($d['site_id']??0)===(int)$s['id']?'selected':'' ?>><?= e($s['site_name']) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if (isset($errors['site_id'])): ?><div class="invalid-feedback d-block"><?= e($errors['site_id']) ?></div><?php endif; ?>
    <div class="form-text">Site label synced from site profile (no free-text).</div>
  </div>
  <div class="col-md-3"><label>Type</label><select name="inspection_type" class="form-select"><?php foreach(MhraInspection::TYPES as $k=>$v): ?><option value="<?= e($k) ?>" <?= ($d['inspection_type']??'')===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><label>Date</label><input type="date" name="inspection_date" class="form-control" value="<?= e(substr($d['inspection_date']??'',0,10)) ?>"></div>
  <div class="col-md-3"><label>Status</label>
    <?php $allowedStatuses = $allowedStatuses ?? array_keys(MhraInspection::CREATE_STATUSES); ?>
    <select name="status" class="form-select <?= isset($errors['status'])?'is-invalid':'' ?>">
      <?php foreach ($allowedStatuses as $k): ?>
      <option value="<?= e($k) ?>" <?= ($d['status']??'')===$k?'selected':'' ?>><?= e(MhraInspection::STATUS[$k] ?? $k) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if (isset($errors['status'])): ?><div class="invalid-feedback d-block"><?= e($errors['status']) ?></div><?php endif; ?>
    <div class="form-text">One step only. Prefer <strong>Advance status</strong> on the view to close (e-sign).</div>
  </div>
  <div class="col-md-4"><label>Inspector</label><input name="inspector_name" class="form-control" value="<?= e($d['inspector_name']??'') ?>"></div>
  <div class="col-md-4"><label>Authority Ref</label><input name="authority_reference" class="form-control" value="<?= e($d['authority_reference']??'') ?>"></div>
  <div class="col-md-4"><label>Responsible User</label><select name="responsible_user_id" class="form-select"><option value="">—</option><?php foreach($users as $u): ?><option value="<?= $u['id'] ?>" <?= (int)($d['responsible_user_id']??0)===(int)$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-12"><label>Scope</label><textarea name="scope" class="form-control"><?= e($d['scope']??'') ?></textarea></div>
  <div class="col-12"><label>Findings</label><textarea name="findings" class="form-control"><?= e($d['findings']??'') ?></textarea></div>
  <div class="col-md-4"><label>Critical</label><textarea name="critical_findings" class="form-control"><?= e($d['critical_findings']??'') ?></textarea></div>
  <div class="col-md-4"><label>Major</label><textarea name="major_findings" class="form-control"><?= e($d['major_findings']??'') ?></textarea></div>
  <div class="col-md-4"><label>Minor</label><textarea name="minor_findings" class="form-control"><?= e($d['minor_findings']??'') ?></textarea></div>
  <div class="col-md-4"><label>CAPA</label><select name="capa_id" class="form-select"><option value="">—</option><?php foreach($capas as $c): ?><option value="<?= $c['id'] ?>" <?= (int)($d['capa_id']??0)===(int)$c['id']?'selected':'' ?>><?= e($c['capa_number'].' '.$c['title']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-4"><label>Closure Date</label><input type="date" name="closure_date" class="form-control" value="<?= e(substr($d['closure_date']??'',0,10)) ?>"></div>
  <div class="col-md-4"><label>Evidence Path</label><input name="evidence_file" class="form-control" value="<?= e($d['evidence_file']??'') ?>"></div>
  <div class="col-12"><label>Closure Status</label><textarea name="closure_status" class="form-control"><?= e($d['closure_status']??'') ?></textarea></div>
  <div class="col-12"><label>Next Inspection Prep Notes</label><textarea name="next_inspection_prep_notes" class="form-control"><?= e($d['next_inspection_prep_notes']??'') ?></textarea></div>
</div>
<p class="small text-muted mt-3 mb-2">Setting status to <strong>Closed</strong> requires an electronic signature below.</p>
<?php $esignSignatures = $esignSignatures ?? []; $esignRequired = false; require __DIR__ . '/../partials/esign_fields.php'; ?>
<div class="mt-4 text-end"><button class="btn btn-primary">Save</button></div>
</form>
</div>
