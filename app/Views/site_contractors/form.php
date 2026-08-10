<?php
use App\Models\SiteContractorAssignment;
flash('flash_success');
flash('flash_error');
?>
<div class="page-header">
  <div>
    <h1><?= e($pageTitle) ?></h1>
    <p class="text-muted mb-0">One Contractor Master record → assign to one or more sites. Do not duplicate the contractor.</p>
    <div class="alert alert-info mt-2 mb-0 py-2" style="font-size:0.85rem;">
      <strong>Phase 1:</strong> Select existing contractor + site. Site Profile will show this link.
    </div>
  </div>
  <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/company-sites">Back</a>
</div>
<?php if (!empty($errors)): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<div class="form-card">
<form method="POST"><?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-4">
    <label class="form-label">Anchor site *</label>
    <select name="site_id" class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>" required>
      <option value="">— Select site —</option>
      <?php foreach ($sites as $s): ?>
      <option value="<?= (int)$s['id'] ?>" <?= (int)($d['site_id']??0)===(int)$s['id']?'selected':'' ?>><?= e(($s['site_code']?$s['site_code'].' — ':'').$s['site_name']) ?></option>
      <?php endforeach; ?>
    </select>
    <div class="form-text">Home site for this assignment (company scope derived from it).</div>
  </div>
  <div class="col-md-4">
    <label class="form-label">Contractor (Master) *</label>
    <select name="contractor_id" class="form-select <?= isset($errors['contractor_id'])?'is-invalid':'' ?>" required>
      <option value="">— Select contractor —</option>
      <?php foreach ($contractors as $c): ?>
      <option value="<?= (int)$c['id'] ?>" <?= (int)($d['contractor_id']??0)===(int)$c['id']?'selected':'' ?>><?= e($c['contractor_name'].' — '.$c['service_type']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-4">
    <label class="form-label">Service on this site *</label>
    <select name="service_type" class="form-select">
      <?php foreach (SiteContractorAssignment::SERVICE_TYPES as $k=>$v): ?>
      <option value="<?= e($k) ?>" <?= ($d['service_type']??'')===$k?'selected':'' ?>><?= e($v) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-4">
    <label class="form-label">Site scope *</label>
    <select name="scope_mode" id="scope_mode" class="form-select <?= isset($errors['scope_mode'])?'is-invalid':'' ?>">
      <?php foreach (SiteContractorAssignment::SCOPE_MODES as $k=>$v): ?>
      <option value="<?= e($k) ?>" <?= ($d['scope_mode']??'include_sites')===$k?'selected':'' ?>><?= e($v) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-8" id="scope_sites_wrap">
    <label class="form-label">Sites in scope <?= isset($errors['scope_site_ids'])?'*':'' ?></label>
    <div class="border rounded p-2 <?= isset($errors['scope_site_ids'])?'border-danger':'' ?>" style="max-height:160px;overflow:auto;">
      <?php
        $scopeSiteIds = $scopeSiteIds ?? [];
        foreach ($sites as $s):
          $sid = (int)$s['id'];
      ?>
      <div class="form-check">
        <input class="form-check-input" type="checkbox" name="scope_site_ids[]" id="scope_site_<?= $sid ?>" value="<?= $sid ?>"
          <?= in_array($sid, $scopeSiteIds, true) ? 'checked' : '' ?>>
        <label class="form-check-label" for="scope_site_<?= $sid ?>"><?= e(($s['site_code']?$s['site_code'].' — ':'').$s['site_name']) ?></label>
      </div>
      <?php endforeach; ?>
    </div>
    <?php if (!empty($errors['scope_site_ids'])): ?><div class="invalid-feedback d-block"><?= e($errors['scope_site_ids']) ?></div><?php endif; ?>
    <div class="form-text">All sites = every site in the company. Selected / Exclude use the checkboxes.</div>
  </div>
  <div class="col-12"><label class="form-label">Scope notes</label><textarea name="scope" class="form-control" rows="2"><?= e($d['scope']??'') ?></textarea></div>
<script>
(function(){
  var mode=document.getElementById('scope_mode');
  var wrap=document.getElementById('scope_sites_wrap');
  function sync(){ if(!mode||!wrap) return; wrap.style.opacity = mode.value==='all_sites' ? '0.45' : '1'; }
  if(mode){ mode.addEventListener('change', sync); sync(); }
})();
</script>
  <div class="col-md-3"><label class="form-label">Contract / agreement ref</label><input name="contract_reference" class="form-control" value="<?= e($d['contract_reference']??'') ?>"></div>
  <div class="col-md-3"><label class="form-label">Start</label><input type="date" name="start_date" class="form-control" value="<?= e(substr($d['start_date']??'',0,10)) ?>"></div>
  <div class="col-md-3"><label class="form-label">Expiry / review</label><input type="date" name="expiry_review_date" class="form-control" value="<?= e(substr($d['expiry_review_date']??'',0,10)) ?>"></div>
  <div class="col-md-3"><label class="form-label">Frequency</label><input name="service_frequency" class="form-control" value="<?= e($d['service_frequency']??'') ?>" placeholder="e.g. Monthly"></div>
  <div class="col-md-3"><label class="form-label">Emergency contact</label><input name="emergency_contact" class="form-control" value="<?= e($d['emergency_contact']??'') ?>"></div>
  <div class="col-md-3"><label class="form-label">Emergency phone</label><input name="emergency_phone" class="form-control" value="<?= e($d['emergency_phone']??'') ?>"></div>
  <div class="col-md-3"><label class="form-label">Insurance</label>
    <select name="insurance_status" class="form-select">
      <?php foreach (['unknown'=>'Unknown','valid'=>'Valid','expired'=>'Expired','not_required'=>'Not required'] as $k=>$v): ?>
      <option value="<?= e($k) ?>" <?= ($d['insurance_status']??'')===$k?'selected':'' ?>><?= e($v) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-3"><label class="form-label">Approval</label>
    <select name="approval_status" class="form-select">
      <?php foreach (SiteContractorAssignment::APPROVAL as $k=>$v): ?>
      <option value="<?= e($k) ?>" <?= ($d['approval_status']??'')===$k?'selected':'' ?>><?= e($v) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-3"><label class="form-label">Last service</label><input type="date" name="last_service_date" class="form-control" value="<?= e(substr($d['last_service_date']??'',0,10)) ?>"></div>
  <div class="col-md-3"><label class="form-label">Next due</label><input type="date" name="next_due_date" class="form-control" value="<?= e(substr($d['next_due_date']??'',0,10)) ?>"></div>
  <div class="col-md-3"><label class="form-label">Internal owner</label>
    <select name="internal_owner_id" class="form-select"><option value="">—</option>
      <?php foreach ($users as $u): ?>
      <option value="<?= (int)$u['id'] ?>" <?= (int)($d['internal_owner_id']??0)===(int)$u['id']?'selected':'' ?>><?= e($u['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-3"><label class="form-label">Status</label>
    <select name="status" class="form-select <?= isset($errors['status'])?'is-invalid':'' ?>">
      <?php
      $allowedStatuses = $allowedStatuses ?? array_keys(SiteContractorAssignment::CREATE_STATUSES);
      foreach ($allowedStatuses as $k):
        $v = SiteContractorAssignment::STATUSES[$k] ?? $k;
      ?>
      <option value="<?= e($k) ?>" <?= ($d['status']??'')===$k?'selected':'' ?>><?= e($v) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if (!empty($errors['status'])): ?><div class="invalid-feedback d-block"><?= e($errors['status']) ?></div><?php endif; ?>
    <div class="form-text">Illegal jumps blocked — use Advance on the view. Void via SoftLifecycle.</div>
  </div>
  <div class="col-12"><label class="form-label">SLA notes</label><textarea name="sla_notes" class="form-control" rows="2"><?= e($d['sla_notes']??'') ?></textarea></div>
  <div class="col-12"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2"><?= e($d['notes']??'') ?></textarea></div>
</div>
<div class="mt-4 text-end">
  <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/company-sites">Cancel</a>
  <button class="btn btn-primary">Save assignment</button>
</div>
</form>
</div>
