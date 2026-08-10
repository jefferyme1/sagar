<?php
use App\Models\FalsifiedMedicine;
$allowedStatuses = $allowedStatuses ?? null;
$statusOptions = $allowedStatuses
    ? array_intersect_key(FalsifiedMedicine::STATUSES, array_flip($allowedStatuses))
    : array_diff_key(FalsifiedMedicine::STATUSES, ['void' => true]);
function ukDateFMF(?string $d): string { return (!$d || $d==='0000-00-00') ? '' : e(substr($d,0,10)); }
?>
<?php if (!empty($errors['db'])): ?><div class="alert alert-danger"><?= e($errors['db']) ?></div><?php endif; ?>
<div class="alert alert-danger py-2" style="font-size:0.86rem;"><i class="bi bi-shield-slash me-2"></i>Any suspected falsified/counterfeit medicine must be quarantined until an RP decision is recorded.</div>
<div class="row g-3">
  <div class="col-md-4"><label class="form-label">Product filter</label>
    <?php
      $lookupName='product_id'; $lookupType='product';
      $lookupValue=(string)(int)($d['product_id']??0) ?: '';
      $lookupLabel=lookupLabelFromList($products??[], $d['product_id']??0, 'name', 'sku');
      $lookupRequired=false; $lookupPlaceholder='All products / type to filter…';
      $lookupErrors=''; $lookupValueMode='id'; $lookupFilterSelector=''; $lookupExtraClass='';
      require __DIR__.'/../partials/lookup_picker.php';
    ?>
  </div>
  <div class="col-md-5"><label class="form-label">Batch *</label>
    <?php
      $lookupName='batch_id'; $lookupType='batch';
      $lookupValue=(string)(int)($d['batch_id']??0) ?: '';
      $lookupLabel=lookupBatchLabelFromList($batches??[], $d['batch_id']??0);
      $lookupRequired=true; $lookupPlaceholder='Type to search batch…';
      $lookupErrors=$errors['batch_id']??''; $lookupValueMode='id';
      $lookupFilterSelector='input[name="product_id"]'; $lookupExtraClass='';
      require __DIR__.'/../partials/lookup_picker.php';
    ?>
  </div>
  <div class="col-md-3"><label class="form-label">Status *</label><select name="status" class="form-select <?= isset($errors['status'])?'is-invalid':'' ?>"><?php foreach($statusOptions as $k=>$v): ?><option value="<?= e($k) ?>" <?= ($d['status']??'')===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select><?php if(isset($errors['status'])): ?><div class="invalid-feedback"><?= e($errors['status']) ?></div><?php endif; ?><?php if (!empty($allowedStatuses)): ?><div class="form-text">One step only. Prefer <strong>Advance status</strong> on the view to close (e-sign).</div><?php endif; ?></div>
  <div class="col-md-3"><label class="form-label">Site *</label>
    <select name="site_id" class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>" required>
      <option value="">— Select site —</option>
      <?php foreach (($sites ?? []) as $st): ?>
      <option value="<?= (int)$st['id'] ?>" <?= (int)($d['site_id'] ?? 0)===(int)$st['id']?'selected':'' ?>><?= e($st['site_name']) ?><?= !empty($st['site_code']) ? ' ('.e($st['site_code']).')' : '' ?></option>
      <?php endforeach; ?>
    </select>
    <?php if(isset($errors['site_id'])): ?><div class="invalid-feedback"><?= e($errors['site_id']) ?></div><?php endif; ?>
  </div>
  <div class="col-md-6"><label class="form-label">Suspicion Reason *</label><textarea name="suspicion_reason" rows="4" class="form-control <?= isset($errors['suspicion_reason'])?'is-invalid':'' ?>" required><?= e($d['suspicion_reason'] ?? '') ?></textarea><?php if(isset($errors['suspicion_reason'])): ?><div class="invalid-feedback"><?= e($errors['suspicion_reason']) ?></div><?php endif; ?></div>
  <div class="col-md-3"><label class="form-label">Quarantine Decision *</label><select name="quarantine_decision" class="form-select <?= isset($errors['quarantine_decision'])?'is-invalid':'' ?>"><?php foreach(FalsifiedMedicine::DECISIONS as $k=>$v): ?><option value="<?= e($k) ?>" <?= ($d['quarantine_decision']??'')===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select><?php if(isset($errors['quarantine_decision'])): ?><div class="invalid-feedback"><?= e($errors['quarantine_decision']) ?></div><?php endif; ?></div>
  <div class="col-md-3"><label class="form-label">Linked CAPA</label><select name="capa_id" class="form-select"><option value="">— none —</option><?php foreach($capas as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)($d['capa_id']??0)===(int)$c['id']?'selected':'' ?>><?= e($c['capa_number'].' — '.$c['title']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-4"><label class="form-label">Evidence File</label><?php
    $saName = 'evidence';
    $saId = 'fm_evidence';
    $saAccept = '.pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png';
    $saRequired = false;
    $saInvalidClass = isset($errors['evidence']) ? 'is-invalid' : '';
    $saAriaLabel = 'Falsified medicine evidence file';
    require __DIR__ . '/../partials/smart_attachment.php';
  ?><?php if(isset($errors['evidence'])): ?><div class="invalid-feedback d-block"><?= e($errors['evidence']) ?></div><?php endif; ?><?php if(!empty($d['evidence_file'])): ?><div class="form-text">Current: <a href="<?= \App\Core\Url::base() ?>/<?= e($d['evidence_file']) ?>" target="_blank"><?= e(basename($d['evidence_file'])) ?></a></div><?php endif; ?></div>
  <div class="col-md-4"><label class="form-label">Photos File</label><?php
    $saName = 'photos';
    $saId = 'fm_photos';
    $saAccept = '.pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png';
    $saRequired = false;
    $saInvalidClass = isset($errors['photos']) ? 'is-invalid' : '';
    $saAriaLabel = 'Falsified medicine photos file';
    require __DIR__ . '/../partials/smart_attachment.php';
  ?><?php if(isset($errors['photos'])): ?><div class="invalid-feedback d-block"><?= e($errors['photos']) ?></div><?php endif; ?><?php if(!empty($d['photos_file'])): ?><div class="form-text">Current: <a href="<?= \App\Core\Url::base() ?>/<?= e($d['photos_file']) ?>" target="_blank"><?= e(basename($d['photos_file'])) ?></a></div><?php endif; ?></div>
  <div class="col-md-4"><label class="form-label">RP Review By</label><select name="rp_review_by" class="form-select"><option value="">— pending —</option><?php foreach($users as $u): ?><option value="<?= (int)$u['id'] ?>" <?= (int)($d['rp_review_by']??0)===(int)$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><label class="form-label">RP Review Date</label><input type="date" name="rp_review_date" class="form-control" value="<?= ukDateFMF($d['rp_review_date'] ?? '') ?>"></div>
  <div class="col-md-9"><label class="form-label">RP Decision</label><input type="text" name="rp_decision" class="form-control" value="<?= e($d['rp_decision'] ?? '') ?>" placeholder="e.g. maintain quarantine, notify MHRA, release after checks"></div>
  <div class="col-md-3"><label class="form-label d-block">MHRA Notification Required</label><label class="form-check"><input class="form-check-input" type="checkbox" name="mhra_notification_required" value="1" <?= !empty($d['mhra_notification_required'])?'checked':'' ?>> <span class="form-check-label">Yes</span></label></div>
  <div class="col-md-5"><label class="form-label">MHRA Reference</label><input type="text" name="mhra_notification_reference" class="form-control <?= isset($errors['mhra_notification_reference'])?'is-invalid':'' ?>" value="<?= e($d['mhra_notification_reference'] ?? '') ?>"><?php if(isset($errors['mhra_notification_reference'])): ?><div class="invalid-feedback"><?= e($errors['mhra_notification_reference']) ?></div><?php endif; ?></div>
  <div class="col-md-4"><label class="form-label">MHRA Notification Date</label><input type="date" name="mhra_notification_date" class="form-control" value="<?= ukDateFMF($d['mhra_notification_date'] ?? '') ?>"></div>
</div>
<?php if(!empty($trace)): ?><hr><div class="section-heading">Selected Batch</div><div class="row" style="font-size:0.86rem;"><div class="col-md-4"><strong><?= e($trace['product_name'] ?? '') ?></strong><div class="text-muted"><?= e($trace['sku'] ?? '') ?></div></div><div class="col-md-3">Batch: <strong><?= e($trace['batch_number'] ?? '') ?></strong></div><div class="col-md-2">Stock: <strong><?= number_format((float)($trace['quantity_available'] ?? 0),2) ?></strong></div><div class="col-md-3">Supplier: <?= e($trace['supplier_name'] ?? '—') ?></div></div><?php endif; ?>
