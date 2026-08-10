<?php
use App\Models\CompanySite;
flash('flash_success'); flash('flash_error');
$wizard = (int)($wizard ?? 0);
$allowedStatuses = $allowedStatuses ?? array_keys(CompanySite::COMPANY_CREATE_STATUSES);
?>
<div class="page-header">
  <div>
    <h1><?= e($pageTitle) ?></h1>
    <?php if ($wizard === 2): ?>
    <p class="text-muted mb-0">Step 2 of 2 — legal name, registration, VAT, RP and addresses.</p>
    <?php endif; ?>
  </div>
  <div class="d-flex gap-2">
    <?php if (!empty($id)): ?>
    <a href="<?= \App\Core\Url::base() ?>/company-profile/<?= (int)$id ?>" class="btn btn-outline-secondary">View hub</a>
    <?php endif; ?>
    <a href="<?= \App\Core\Url::base() ?>/company-sites" class="btn btn-outline-secondary">Back</a>
  </div>
</div>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="form-card">
<form method="POST"><?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-5"><label class="form-label">Company name *</label><input name="company_name" class="form-control <?= isset($errors['company_name'])?'is-invalid':'' ?>" value="<?= e($d['company_name']??'') ?>" required></div>
  <div class="col-md-3"><label class="form-label">Company type</label>
    <select name="company_type" class="form-select <?= isset($errors['company_type'])?'is-invalid':'' ?>">
      <?php foreach (CompanySite::COMPANY_TYPES as $k=>$v): ?>
      <option value="<?= e($k) ?>" <?= ($d['company_type']??'')===$k?'selected':'' ?>><?= e($v) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-2"><label class="form-label">WDA licence #</label><input name="wda_licence_number" class="form-control" value="<?= e($d['wda_licence_number']??'') ?>"></div>
  <div class="col-md-2"><label class="form-label">Status</label>
    <select name="status" class="form-select <?= isset($errors['status']) ? 'is-invalid' : '' ?>">
      <?php foreach ($allowedStatuses as $k): ?>
      <option value="<?= e($k) ?>" <?= ($d['status']??'')===$k?'selected':'' ?>><?= e(CompanySite::COMPANY_STATUS[$k] ?? $k) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if (!empty($errors['status'])): ?><div class="invalid-feedback d-block"><?= e($errors['status']) ?></div><?php endif; ?>
    <div class="form-text">Only legal next steps. Prefer Advance on the hub for toggles.</div>
  </div>
  <div class="col-md-4"><label class="form-label">Legal name</label><input name="legal_name" class="form-control" value="<?= e($d['legal_name']??'') ?>"></div>
  <div class="col-md-4"><label class="form-label">Company registration #</label><input name="company_reg_number" class="form-control" value="<?= e($d['company_reg_number']??'') ?>"></div>
  <div class="col-md-4"><label class="form-label">VAT number</label><input name="vat_number" class="form-control" value="<?= e($d['vat_number']??'') ?>"></div>
  <div class="col-md-4"><label class="form-label">Company email</label><input name="company_email" class="form-control" value="<?= e($d['company_email']??'') ?>"></div>
  <div class="col-md-4"><label class="form-label">Company phone</label><input name="company_phone" class="form-control" value="<?= e($d['company_phone']??'') ?>"></div>
  <div class="col-md-4"><label class="form-label">RP name</label><input name="rp_name" class="form-control" value="<?= e($d['rp_name']??'') ?>"></div>
  <div class="col-md-4"><label class="form-label">RP email</label><input name="rp_email" class="form-control" value="<?= e($d['rp_email']??'') ?>"></div>
  <div class="col-md-4"><label class="form-label">RP phone</label><input name="rp_phone" class="form-control" value="<?= e($d['rp_phone']??'') ?>"></div>
  <div class="col-md-4"><label class="form-label">Deputy RP</label><input name="deputy_rp_name" class="form-control" value="<?= e($d['deputy_rp_name']??'') ?>"></div>
  <div class="col-md-6"><label class="form-label">Deputy RP email</label><input name="deputy_rp_email" class="form-control" value="<?= e($d['deputy_rp_email']??'') ?>"></div>
  <div class="col-12"><label class="form-label">Registered office</label><textarea name="registered_office" class="form-control" rows="2"><?= e($d['registered_office']??'') ?></textarea></div>
  <div class="col-12"><label class="form-label">Trading addresses</label><textarea name="trading_addresses" class="form-control" rows="2"><?= e($d['trading_addresses']??'') ?></textarea></div>
  <div class="col-12"><label class="form-label">GDP scope</label><textarea name="gdp_scope" class="form-control" rows="2"><?= e($d['gdp_scope']??'') ?></textarea></div>
</div>
<div class="mt-4 text-end">
  <a href="<?= \App\Core\Url::base() ?>/company-sites" class="btn btn-outline-secondary">Cancel</a>
  <button class="btn btn-primary"><?= $wizard === 2 ? 'Save &amp; open company hub' : 'Save Company' ?></button>
</div>
</form>
</div>
