<?php use App\Models\PremisesEquipment; flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><?= e($pageTitle) ?></h1>
    <p class="text-muted mb-0">Contractor / Service Provider Master — assign to sites without duplicating this record.</p>
  </div>
  <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/premises-equipment">Back</a>
</div>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>
<div class="form-card">
<form method="POST"><?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-4"><label class="form-label">Name *</label><input name="contractor_name" class="form-control" value="<?= e($d['contractor_name']??'') ?>" required></div>
  <div class="col-md-3"><label class="form-label">Service type</label>
    <select name="service_type" class="form-select">
      <?php foreach (PremisesEquipment::CONTRACTOR_TYPES as $k=>$v): ?>
      <option value="<?= e($k) ?>" <?= ($d['service_type']??'')===$k?'selected':'' ?>><?= e($v) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-3"><label class="form-label">Main contact</label><input name="main_contact" class="form-control" value="<?= e($d['main_contact']??'') ?>"></div>
  <div class="col-md-2"><label class="form-label">Payment</label>
    <select name="payment_status" class="form-select">
      <?php foreach (['pending'=>'Pending','paid'=>'Paid','part_paid'=>'Part paid','overdue'=>'Overdue'] as $k=>$v): ?>
      <option value="<?= e($k) ?>" <?= ($d['payment_status']??'')===$k?'selected':'' ?>><?= e($v) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-3"><label class="form-label">Email</label><input name="email" class="form-control" value="<?= e($d['email']??'') ?>"></div>
  <div class="col-md-3"><label class="form-label">Phone</label><input name="phone" class="form-control" value="<?= e($d['phone']??'') ?>"></div>
  <div class="col-md-3"><label class="form-label">Emergency phone</label><input name="emergency_phone" class="form-control" value="<?= e($d['emergency_phone']??'') ?>"></div>
  <div class="col-md-3"><label class="form-label">Accounts email</label><input name="accounts_email" class="form-control" value="<?= e($d['accounts_email']??'') ?>"></div>
  <div class="col-md-4"><label class="form-label">Website</label><input name="website" class="form-control" value="<?= e($d['website']??'') ?>"></div>
  <div class="col-md-4"><label class="form-label">Portal</label><input name="portal_link" class="form-control" value="<?= e($d['portal_link']??'') ?>"></div>
  <div class="col-md-4"><label class="form-label">Insurance file path</label><input name="insurance_file" class="form-control" value="<?= e($d['insurance_file']??'') ?>"></div>
  <div class="col-md-4"><label class="form-label">Agreement file path</label><input name="service_agreement_file" class="form-control" value="<?= e($d['service_agreement_file']??'') ?>"></div>
  <div class="col-12"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2"><?= e($d['notes']??'') ?></textarea></div>
</div>
<div class="mt-4 text-end"><button class="btn btn-primary">Save Contractor</button></div>
</form>
</div>
