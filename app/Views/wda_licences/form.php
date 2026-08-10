<?php use App\Models\WdaLicence; flash('flash_error'); ?>
<div class="page-header"><div><h1><?= e($pageTitle) ?></h1></div>
<a href="<?= \App\Core\Url::base() ?>/company-sites" class="btn btn-outline-secondary">Back</a></div>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="form-card"><form method="POST"><?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-4"><label class="form-label">Company</label>
    <select name="company_id" class="form-select"><option value="">—</option>
      <?php foreach ($companies as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)($d['company_id']??0)===(int)$c['id']?'selected':'' ?>><?= e($c['company_name']) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-4"><label class="form-label">Licence number *</label><input name="licence_number" class="form-control" value="<?= e($d['licence_number']??'') ?>" required></div>
  <div class="col-md-4"><label class="form-label">Licence holder *</label><input name="licence_holder" class="form-control" value="<?= e($d['licence_holder']??'') ?>" required></div>
  <div class="col-md-4"><label class="form-label">Issuing authority</label><input name="issuing_authority" class="form-control" value="<?= e($d['issuing_authority']??'MHRA') ?>"></div>
  <div class="col-md-4"><label class="form-label">Named RP</label><input name="named_rp" class="form-control" value="<?= e($d['named_rp']??'') ?>"></div>
  <div class="col-md-4"><label class="form-label">Status</label>
    <?php $allowedStatuses = $allowedStatuses ?? array_keys(WdaLicence::CREATE_STATUSES); ?>
    <select name="status" class="form-select <?= isset($errors['status']) ? 'is-invalid' : '' ?>">
      <?php foreach ($allowedStatuses as $k): ?>
      <option value="<?= e($k) ?>" <?= ($d['status']??'')===$k?'selected':'' ?>><?= e(WdaLicence::STATUSES[$k] ?? $k) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if (!empty($errors['status'])): ?><div class="invalid-feedback d-block"><?= e($errors['status']) ?></div><?php endif; ?>
    <div class="form-text">Use Advance status on the view for suspend/expire.</div>
  </div>
  <div class="col-md-3"><label class="form-label">Issue date</label><input type="date" name="issue_date" class="form-control" value="<?= e(substr($d['issue_date']??'',0,10)) ?>"></div>
  <div class="col-md-3"><label class="form-label">Review date</label><input type="date" name="review_date" class="form-control" value="<?= e(substr($d['review_date']??'',0,10)) ?>"></div>
  <div class="col-md-3"><label class="form-label">Expiry date</label><input type="date" name="expiry_date" class="form-control" value="<?= e(substr($d['expiry_date']??'',0,10)) ?>"></div>
  <div class="col-md-3"><label class="form-label">Document path / ref</label><input name="licence_document" class="form-control" value="<?= e($d['licence_document']??'') ?>"></div>
  <div class="col-12"><label class="form-label">Authorised scope</label><textarea name="scope" class="form-control" rows="2"><?= e($d['scope']??'') ?></textarea></div>
  <div class="col-12"><label class="form-label">Additional conditions notes</label><textarea name="conditions_notes" class="form-control" rows="2"><?= e($d['conditions_notes']??'') ?></textarea></div>

  <div class="col-12"><div class="section-heading mb-1">Licence conditions</div>
    <p class="small text-muted">Tick conditions that apply on the current WDA(H). This is the controlled register — not free-text only.</p>
  </div>
  <?php foreach ($conditions as $cond): $code = $cond['condition_code']; ?>
  <div class="col-md-6">
    <div class="border rounded p-2 h-100">
      <div class="form-check">
        <input class="form-check-input" type="checkbox" name="condition_applies[<?= e($code) ?>]" id="cond_<?= e($code) ?>" value="1" <?= !empty($cond['applies'])?'checked':'' ?>>
        <label class="form-check-label" for="cond_<?= e($code) ?>"><?= e($cond['condition_label']) ?></label>
      </div>
      <input type="text" class="form-control form-control-sm mt-1" name="condition_notes[<?= e($code) ?>]" value="<?= e($cond['notes']??'') ?>" placeholder="Condition notes (optional)">
    </div>
  </div>
  <?php endforeach; ?>

  <div class="col-12"><div class="section-heading mb-1">Covered sites</div></div>
  <div class="col-12">
    <?php foreach ($sites as $s): ?>
    <div class="form-check form-check-inline">
      <input class="form-check-input" type="checkbox" name="site_ids[]" id="site_<?= (int)$s['id'] ?>" value="<?= (int)$s['id'] ?>" <?= in_array((int)$s['id'], array_map('intval', $siteIds), true)?'checked':'' ?>>
      <label class="form-check-label" for="site_<?= (int)$s['id'] ?>"><?= e($s['site_name']) ?><?= !empty($s['site_code'])?' ('.e($s['site_code']).')':'' ?></label>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<p class="small text-muted mt-3 mb-2">Moving status to <strong>Suspended</strong> or <strong>Expired</strong> requires an electronic signature below.</p>
<?php $esignSignatures = $esignSignatures ?? []; $esignRequired = false; require __DIR__ . '/../partials/esign_fields.php'; ?>
<div class="mt-4 text-end">
  <a href="<?= \App\Core\Url::base() ?>/company-sites" class="btn btn-outline-secondary">Cancel</a>
  <button class="btn btn-primary">Save WDA Licence</button>
</div>
</form></div>
