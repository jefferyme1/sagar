<?php use App\Models\Audit; function ukDateAudF(?string $d): string { return (!$d||$d==='0000-00-00')?'':e(substr($d,0,10)); } ?>
<?php if(!empty($errors['db'])): ?><div class="alert alert-danger"><?= e($errors['db']) ?></div><?php endif; ?>
<div class="row g-3">
 <div class="col-md-4"><label class="form-label">Audit Type *</label><select name="audit_type" class="form-select"><?php foreach(Audit::TYPES as $k=>$v): ?><option value="<?= e($k) ?>" <?= ($d['audit_type']??'')===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
 <div class="col-md-5"><label class="form-label">Title *</label><input name="title" class="form-control <?= isset($errors['title'])?'is-invalid':'' ?>" value="<?= e($d['title']??'') ?>" required><?php if(isset($errors['title'])): ?><div class="invalid-feedback"><?= e($errors['title']) ?></div><?php endif; ?></div>
 <div class="col-md-3"><label class="form-label">Audit Date *</label><input type="date" name="audit_date" class="form-control" value="<?= ukDateAudF($d['audit_date']??date('Y-m-d')) ?>" required></div>
 <div class="col-md-4"><label class="form-label">Auditor Name</label><input name="auditor_name" class="form-control" value="<?= e($d['auditor_name']??'') ?>"></div>
 <div class="col-md-4"><label class="form-label">Auditor User</label><select name="auditor_user_id" class="form-select"><option value="">— none —</option><?php foreach($users as $u): ?><option value="<?= (int)$u['id'] ?>" <?= (int)($d['auditor_user_id']??0)===(int)$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
 <div class="col-md-4"><label class="form-label">Site</label><select name="site_id" class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>"><option value="">— Unassigned —</option><?php foreach(($sites??[]) as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)($d['site_id']??0)===(int)$s['id']?'selected':'' ?>><?= e($s['site_name']) ?></option><?php endforeach; ?></select><?php if(isset($errors['site_id'])): ?><div class="invalid-feedback"><?= e($errors['site_id']) ?></div><?php endif; ?></div>
 <div class="col-md-2"><label class="form-label">Rating</label><select name="overall_rating" class="form-select"><?php foreach(Audit::RATINGS as $k=>$v): ?><option value="<?= e($k) ?>" <?= ($d['overall_rating']??'')===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
 <div class="col-md-2"><label class="form-label">Status</label>
  <?php $allowedStatuses = $allowedStatuses ?? array_keys(Audit::CREATE_STATUSES); ?>
  <select name="status" class="form-select <?= isset($errors['status'])?'is-invalid':'' ?>">
   <?php foreach ($allowedStatuses as $k): ?>
    <option value="<?= e($k) ?>" <?= ($d['status']??'')===$k?'selected':'' ?>><?= e(Audit::STATUSES[$k] ?? $k) ?></option>
   <?php endforeach; ?>
  </select>
  <?php if (isset($errors['status'])): ?><div class="invalid-feedback d-block"><?= e($errors['status']) ?></div><?php endif; ?>
  <div class="form-text">One step only. Prefer <strong>Advance status</strong> on the view to close (e-sign).</div>
 </div>
 <div class="col-12"><label class="form-label">Scope *</label><textarea name="scope" rows="3" class="form-control <?= isset($errors['scope'])?'is-invalid':'' ?>" required><?= e($d['scope']??'') ?></textarea><?php if(isset($errors['scope'])): ?><div class="invalid-feedback"><?= e($errors['scope']) ?></div><?php endif; ?></div>
 <div class="col-12"><label class="form-label">Findings Summary</label><textarea name="findings_summary" rows="3" class="form-control"><?= e($d['findings_summary']??'') ?></textarea></div>
 <div class="col-md-4"><label class="form-label">Critical Findings</label><textarea name="critical_findings" rows="3" class="form-control"><?= e($d['critical_findings']??'') ?></textarea></div>
 <div class="col-md-4"><label class="form-label">Major Findings</label><textarea name="major_findings" rows="3" class="form-control"><?= e($d['major_findings']??'') ?></textarea></div>
 <div class="col-md-4"><label class="form-label">Minor Findings</label><textarea name="minor_findings" rows="3" class="form-control"><?= e($d['minor_findings']??'') ?></textarea></div>
 <div class="col-md-3"><label class="form-label d-block">CAPA Required</label><label class="form-check"><input class="form-check-input" type="checkbox" name="capa_required" value="1" <?= !empty($d['capa_required'])?'checked':'' ?>> Yes</label></div>
 <div class="col-md-5"><label class="form-label">Linked CAPA</label><select name="capa_id" class="form-select <?= isset($errors['capa_id'])?'is-invalid':'' ?>"><option value="">— none —</option><?php foreach($capas as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)($d['capa_id']??0)===(int)$c['id']?'selected':'' ?>><?= e($c['capa_number'].' — '.$c['title']) ?></option><?php endforeach; ?></select><?php if(isset($errors['capa_id'])): ?><div class="invalid-feedback"><?= e($errors['capa_id']) ?></div><?php endif; ?></div>
 <div class="col-md-4"><label class="form-label">Next Audit Due</label><input type="date" name="next_audit_due" class="form-control" value="<?= ukDateAudF($d['next_audit_due']??'') ?>"></div>
 <div class="col-12"><label class="form-label">Closure Notes</label><textarea name="closure_notes" rows="3" class="form-control <?= isset($errors['closure_notes'])?'is-invalid':'' ?>"><?= e($d['closure_notes']??'') ?></textarea><?php if(isset($errors['closure_notes'])): ?><div class="invalid-feedback"><?= e($errors['closure_notes']) ?></div><?php endif; ?></div>
</div>
