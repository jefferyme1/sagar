<?php use App\Models\CompanySite; ?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1>
<p class="text-muted mb-0">Sites are configurable — never hard-code only Woodhall/Grovehill.</p>
</div>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>
<div class="form-card"><form method="POST"><?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-4">
    <label class="form-label">Company *</label>
    <select name="company_id" class="form-select <?= isset($errors['company_id'])?'is-invalid':'' ?>" required>
      <option value="">— Select company —</option>
      <?php foreach (($companies ?? []) as $c): ?>
      <option value="<?= (int)$c['id'] ?>" <?= (int)($d['company_id']??0)===(int)$c['id']?'selected':'' ?>><?= e($c['company_name']) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if (isset($errors['company_id'])): ?><div class="invalid-feedback d-block"><?= e($errors['company_id']) ?></div><?php endif; ?>
  </div>
  <div class="col-md-4"><label class="form-label">Site Name *</label><input name="site_name" class="form-control" value="<?= e($d['site_name']??'') ?>" required></div>
  <div class="col-md-4"><label class="form-label">Site Code</label><input name="site_code" class="form-control" value="<?= e($d['site_code']??'') ?>" placeholder="e.g. WH-01"></div>
  <div class="col-md-4"><label class="form-label">Type</label><select name="site_type" class="form-select"><?php foreach(CompanySite::SITE_TYPES as $k=>$v): ?><option value="<?= e($k) ?>" <?= ($d['site_type']??'')===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-4"><label class="form-label">Status</label>
    <?php $allowedStatuses = $allowedStatuses ?? array_keys(CompanySite::CREATE_STATUSES); ?>
    <select name="status" class="form-select <?= isset($errors['status'])?'is-invalid':'' ?>">
      <?php foreach ($allowedStatuses as $k): ?>
      <option value="<?= e($k) ?>" <?= ($d['status']??'')===$k?'selected':'' ?>><?= e(CompanySite::STATUS[$k] ?? $k) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if(isset($errors['status'])): ?><div class="invalid-feedback d-block"><?= e($errors['status']) ?></div><?php endif; ?>
    <div class="form-text">Illegal jumps blocked — use Advance status on the site view.</div>
  </div>
  <div class="col-md-4"><label class="form-label">Postcode</label><input name="postcode" class="form-control" value="<?= e($d['postcode']??'') ?>"></div>
  <div class="col-12"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2"><?= e($d['address']??'') ?></textarea></div>
  <div class="col-12"><label class="form-label">Storage Description</label><textarea name="storage_description" class="form-control" rows="2"><?= e($d['storage_description']??'') ?></textarea></div>
  <div class="col-md-4"><label class="form-label">Responsible User</label><select name="responsible_user_id" class="form-select"><option value="">—</option><?php foreach($users as $u): ?><option value="<?= $u['id'] ?>" <?= (int)($d['responsible_user_id']??0)===(int)$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><label class="form-label">Fridge</label><select name="fridge_available" class="form-select"><option value="1" <?= !empty($d['fridge_available'])?'selected':'' ?>>Yes</option><option value="0" <?= empty($d['fridge_available'])?'selected':'' ?>>No</option></select></div>
  <div class="col-md-2"><label class="form-label">Logger</label><select name="logger_available" class="form-select"><option value="1" <?= !empty($d['logger_available'])?'selected':'' ?>>Yes</option><option value="0" <?= empty($d['logger_available'])?'selected':'' ?>>No</option></select></div>
  <div class="col-md-4"><label class="form-label">Cleaning responsibility</label><input name="cleaning_responsibility" class="form-control" value="<?= e($d['cleaning_responsibility']??'') ?>"></div>
  <div class="col-md-8"><label class="form-label">Security details</label><input name="security_details" class="form-control" value="<?= e($d['security_details']??'') ?>"></div>

  <div class="col-12"><div class="section-heading mb-0">GDP activities at this site</div>
    <p class="small text-muted mb-2">Multi-select controlled activities (not free-text).</p>
  </div>
  <div class="col-12">
    <?php foreach (($activityOptions ?? \App\Models\WdaLicence::SITE_ACTIVITIES) as $code => $label): ?>
    <div class="form-check form-check-inline">
      <input class="form-check-input" type="checkbox" name="site_activities[]" id="act_<?= e($code) ?>" value="<?= e($code) ?>"
        <?= in_array($code, $siteActivities ?? [], true) ? 'checked' : '' ?>>
      <label class="form-check-label" for="act_<?= e($code) ?>"><?= e($label) ?></label>
    </div>
    <?php endforeach; ?>
  </div>

  <div class="col-12"><div class="section-heading mb-0">Contractors (from Contractor Master)</div>
    <p class="small text-muted mb-2">Pest and fire must be linked as site assignments — free-text names are no longer accepted.</p>
  </div>
  <div class="col-md-6">
    <label class="form-label">Pest control contractor</label>
    <select name="pest_contractor_id" class="form-select">
      <option value="">— Not assigned —</option>
      <?php foreach (($pestContractors ?? []) as $c): ?>
      <option value="<?= (int)$c['id'] ?>" <?= (int)($pestContractorId ?? 0)===(int)$c['id']?'selected':'' ?>><?= e($c['contractor_name']) ?> (<?= e($c['service_type']) ?>)</option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-6">
    <label class="form-label">Fire &amp; safety contractor</label>
    <select name="fire_contractor_id" class="form-select">
      <option value="">— Not assigned —</option>
      <?php foreach (($fireContractors ?? []) as $c): ?>
      <option value="<?= (int)$c['id'] ?>" <?= (int)($fireContractorId ?? 0)===(int)$c['id']?'selected':'' ?>><?= e($c['contractor_name']) ?> (<?= e($c['service_type']) ?>)</option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-12">
    <div class="alert alert-secondary mb-0 py-2" style="font-size:0.85rem;">
      More services (cleaning, calibration, etc.):
      <a href="<?= \App\Core\Url::base() ?>/site-contractor/create<?= !empty($id)?'?site_id='.(int)$id:'' ?>">Assign Contractor to Site</a>
      <?php if (empty($pestContractors) && empty($fireContractors)): ?>
      · First <a href="<?= \App\Core\Url::base() ?>/contractor/create">add contractors</a> to the master list.
      <?php endif; ?>
    </div>
  </div>
</div>
<div class="mt-4 text-end"><button class="btn btn-primary">Save Site</button></div>
</form></div>
