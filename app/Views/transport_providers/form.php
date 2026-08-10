<?php
use App\Models\TransportProvider;
$errors = $errors ?? [];
$statusOptions = $statusOptions ?? TransportProvider::CREATE_STATUSES;
?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="form-card"><form method="POST"><?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-4"><label class="form-label">Company Name</label><input name="company_name" class="form-control <?= isset($errors['company_name'])?'is-invalid':'' ?>" value="<?= e($d['company_name']??'') ?>"></div>
  <div class="col-md-4"><label class="form-label">Linked Contractor</label><select name="contractor_id" class="form-select"><option value="">—</option><?php foreach($contractors as $c): ?><option value="<?= $c['id'] ?>" <?= (int)($d['contractor_id']??0)===(int)$c['id']?'selected':'' ?>><?= e($c['contractor_name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-4"><label class="form-label">Approval Status</label>
    <select name="approval_status" class="form-select <?= isset($errors['approval_status'])?'is-invalid':'' ?>">
      <?php foreach($statusOptions as $k=>$v): if($k==='void') continue; ?>
      <option value="<?= e($k) ?>" <?= ($d['approval_status']??'')===$k?'selected':'' ?>><?= e($v) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if (!empty($id)): ?><div class="form-text">Prefer Advance on the view for status changes.</div><?php endif; ?>
  </div>
  <div class="col-md-3"><label class="form-label">Main Contact</label><input name="contact_name" class="form-control" value="<?= e($d['contact_name']??'') ?>"></div>
  <div class="col-md-3"><label class="form-label">Email</label><input name="email" class="form-control" value="<?= e($d['email']??'') ?>"></div>
  <div class="col-md-3"><label class="form-label">Phone</label><input name="phone" class="form-control" value="<?= e($d['phone']??'') ?>"></div>
  <div class="col-md-3"><label class="form-label">Emergency Phone</label><input name="emergency_phone" class="form-control" value="<?= e($d['emergency_phone']??'') ?>"></div>
  <div class="col-md-4"><label class="form-label">Website</label><input name="website" class="form-control" value="<?= e($d['website']??'') ?>"></div>
  <div class="col-md-4"><label class="form-label">Portal Link</label><input name="portal_link" class="form-control" value="<?= e($d['portal_link']??'') ?>"></div>
  <div class="col-md-4"><label class="form-label">Temperature Capability</label><select name="temperature_capability" class="form-select"><?php foreach(TransportProvider::CAPABILITY as $k=>$v): ?><option value="<?= e($k) ?>" <?= ($d['temperature_capability']??'')===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-4"><label class="form-label">GDP Declaration File</label><input name="gdp_declaration_file" class="form-control" value="<?= e($d['gdp_declaration_file']??'') ?>"></div>
  <div class="col-md-4"><label class="form-label">Insurance File</label><input name="insurance_file" class="form-control" value="<?= e($d['insurance_file']??'') ?>"></div>
  <div class="col-md-4"><label class="form-label">Licence File</label><input name="licence_file" class="form-control" value="<?= e($d['licence_file']??'') ?>"></div>
  <div class="col-md-4"><label class="form-label">Technical Agreement</label><select name="technical_agreement_id" class="form-select"><option value="">—</option><?php foreach($agreements as $a): ?><option value="<?= $a['id'] ?>" <?= (int)($d['technical_agreement_id']??0)===(int)$a['id']?'selected':'' ?>><?= e($a['agreement_number'].' — '.$a['party_name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><label class="form-label">Review Date</label><input type="date" name="review_date" class="form-control" value="<?= e(substr($d['review_date']??'',0,10)) ?>"></div>
  <div class="col-md-3"><label class="form-label">Approved By</label><select name="approved_by" class="form-select"><option value="">—</option><?php foreach($users as $u): ?><option value="<?= $u['id'] ?>" <?= (int)($d['approved_by']??0)===(int)$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><label class="form-label">Approval Date</label><input type="date" name="approval_date" class="form-control" value="<?= e(substr($d['approval_date']??'',0,10)) ?>"></div>
  <div class="col-12"><label class="form-label">Collection Responsibility</label><textarea name="collection_responsibility" class="form-control"><?= e($d['collection_responsibility']??'') ?></textarea></div>
  <div class="col-12"><label class="form-label">Notes</label><textarea name="notes" class="form-control"><?= e($d['notes']??'') ?></textarea></div>
</div>
<div class="mt-4 text-end">
  <a href="<?= \App\Core\Url::base() ?>/transport-provider<?= $id ? '/'.(int)$id : '' ?>" class="btn btn-outline-secondary">Cancel</a>
  <button class="btn btn-primary">Save</button>
</div>
</form></div>
