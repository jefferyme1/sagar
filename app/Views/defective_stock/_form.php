<?php
use App\Models\DefectiveStock;
$allowedStatuses = $allowedStatuses ?? null;
$statusOptions = $allowedStatuses
    ? array_intersect_key(DefectiveStock::STATUSES, array_flip($allowedStatuses))
    : array_diff_key(DefectiveStock::STATUSES, ['void' => true]);
function ukDateDSF(?string $d): string { return (!$d||$d==='0000-00-00')?'':e(substr($d,0,10)); }
?>
<?php if(!empty($errors['db'])): ?><div class="alert alert-danger"><?= e($errors['db']) ?></div><?php endif; ?>
<div class="alert alert-warning py-2" style="font-size:0.86rem;"><i class="bi bi-exclamation-triangle me-2"></i>Defective stock must be quarantined until QA/RP review, return-to-supplier, release or disposal is documented.</div>
<div class="row g-3">
 <div class="col-md-4"><label class="form-label">Product filter</label><select name="product_id" class="form-select"><option value="">All products / selected by batch</option><?php foreach($products as $p): ?><option value="<?= (int)$p['id'] ?>" <?= (int)($d['product_id']??0)===(int)$p['id']?'selected':'' ?>><?= e($p['name']) ?><?= $p['sku']?' ('.e($p['sku']).')':'' ?></option><?php endforeach; ?></select></div>
 <div class="col-md-5"><label class="form-label">Batch *</label><select name="batch_id" class="form-select <?= isset($errors['batch_id'])?'is-invalid':'' ?>" required><option value="">— Select batch —</option><?php foreach($batches as $b): ?><option value="<?= (int)$b['id'] ?>" <?= (int)($d['batch_id']??0)===(int)$b['id']?'selected':'' ?>><?= e(($b['product_name']??'').' — '.$b['batch_number'].' / stock '.number_format((float)($b['quantity_available']??0),2).' / '.$b['status']) ?></option><?php endforeach; ?></select><?php if(isset($errors['batch_id'])): ?><div class="invalid-feedback"><?= e($errors['batch_id']) ?></div><?php endif; ?></div>
 <div class="col-md-3"><label class="form-label">Reported Date *</label><input type="date" name="reported_date" class="form-control <?= isset($errors['reported_date'])?'is-invalid':'' ?>" value="<?= ukDateDSF($d['reported_date']??date('Y-m-d')) ?>" required><?php if(isset($errors['reported_date'])): ?><div class="invalid-feedback"><?= e($errors['reported_date']) ?></div><?php endif; ?></div>
 <div class="col-md-3"><label class="form-label">Site *</label>
  <select name="site_id" class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>" required>
   <option value="">— Select site —</option>
   <?php foreach (($sites ?? []) as $st): ?>
   <option value="<?= (int)$st['id'] ?>" <?= (int)($d['site_id'] ?? 0)===(int)$st['id']?'selected':'' ?>><?= e($st['site_name']) ?><?= !empty($st['site_code']) ? ' ('.e($st['site_code']).')' : '' ?></option>
   <?php endforeach; ?>
  </select>
  <?php if(isset($errors['site_id'])): ?><div class="invalid-feedback"><?= e($errors['site_id']) ?></div><?php endif; ?>
 </div>
 <div class="col-md-6"><label class="form-label">Damage / Defect Description *</label><textarea name="damage_description" rows="4" class="form-control <?= isset($errors['damage_description'])?'is-invalid':'' ?>" required><?= e($d['damage_description']??'') ?></textarea><?php if(isset($errors['damage_description'])): ?><div class="invalid-feedback"><?= e($errors['damage_description']) ?></div><?php endif; ?></div>
 <div class="col-md-3"><label class="form-label">Quarantine Decision *</label><select name="quarantine_decision" class="form-select"><?php foreach(DefectiveStock::DECISIONS as $k=>$v): ?><option value="<?= e($k) ?>" <?= ($d['quarantine_decision']??'')===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
 <div class="col-md-3"><label class="form-label">Status *</label><select name="status" class="form-select <?= isset($errors['status'])?'is-invalid':'' ?>"><?php foreach($statusOptions as $k=>$v): ?><option value="<?= e($k) ?>" <?= ($d['status']??'')===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select><?php if(isset($errors['status'])): ?><div class="invalid-feedback"><?= e($errors['status']) ?></div><?php endif; ?><?php if (!empty($allowedStatuses)): ?><div class="form-text">One step only. Prefer <strong>Advance status</strong> on the view (e-sign on close/dispose/release).</div><?php endif; ?></div>
 <div class="col-md-4"><label class="form-label">Photos / Evidence</label><?php
   $saName = 'photos';
   $saId = 'defective_photos';
   $saAccept = '.pdf,.doc,.docx,.jpg,.jpeg,.png';
   $saRequired = false;
   $saAriaLabel = 'Defective stock photos or evidence';
   require __DIR__ . '/../partials/smart_attachment.php';
 ?><?php if(!empty($d['photos_file'])): ?><div class="form-text">Current: <a href="<?= \App\Core\Url::base() ?>/<?= e($d['photos_file']) ?>" target="_blank"><?= e(basename($d['photos_file'])) ?></a></div><?php endif; ?></div>
 <div class="col-md-4"><label class="form-label">QA Review By</label><select name="qa_review_by" class="form-select"><option value="">— pending —</option><?php foreach($users as $u): ?><option value="<?= (int)$u['id'] ?>" <?= (int)($d['qa_review_by']??0)===(int)$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
 <div class="col-md-4"><label class="form-label">QA Review Date</label><input type="date" name="qa_review_date" class="form-control" value="<?= ukDateDSF($d['qa_review_date']??'') ?>"></div>
 <div class="col-md-12"><label class="form-label">QA Decision</label><input type="text" name="qa_decision" class="form-control" value="<?= e($d['qa_decision']??'') ?>"></div>
 <div class="col-md-3"><label class="form-label d-block">Disposal Required</label><label class="form-check"><input class="form-check-input" type="checkbox" name="disposal_required" value="1" <?= !empty($d['disposal_required'])?'checked':'' ?>> <span class="form-check-label">Yes</span></label></div>
 <div class="col-md-3"><label class="form-label">Disposal Date</label><input type="date" name="disposal_date" class="form-control" value="<?= ukDateDSF($d['disposal_date']??'') ?>"></div>
 <div class="col-md-3"><label class="form-label">Disposal Method</label><input type="text" name="disposal_method" class="form-control <?= isset($errors['disposal_method'])?'is-invalid':'' ?>" value="<?= e($d['disposal_method']??'') ?>"><?php if(isset($errors['disposal_method'])): ?><div class="invalid-feedback"><?= e($errors['disposal_method']) ?></div><?php endif; ?></div>
 <div class="col-md-3"><label class="form-label">Disposal Reference</label><input type="text" name="disposal_reference" class="form-control" value="<?= e($d['disposal_reference']??'') ?>"></div>
 <div class="col-md-6"><label class="form-label">Linked Deviation</label><select name="deviation_id" class="form-select"><option value="">— none —</option><?php foreach($deviations as $x): ?><option value="<?= (int)$x['id'] ?>" <?= (int)($d['deviation_id']??0)===(int)$x['id']?'selected':'' ?>><?= e($x['deviation_number'].' — '.$x['title']) ?></option><?php endforeach; ?></select></div>
 <div class="col-md-6"><label class="form-label">Linked CAPA</label><select name="capa_id" class="form-select"><option value="">— none —</option><?php foreach($capas as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)($d['capa_id']??0)===(int)$c['id']?'selected':'' ?>><?= e($c['capa_number'].' — '.$c['title']) ?></option><?php endforeach; ?></select></div>
</div>
<?php if(!empty($trace)): ?><hr><div class="section-heading">Selected Batch</div><div class="row" style="font-size:0.86rem;"><div class="col-md-4"><strong><?= e($trace['product_name']??'') ?></strong></div><div class="col-md-3">Batch: <strong><?= e($trace['batch_number']??'') ?></strong></div><div class="col-md-2">Stock: <strong><?= number_format((float)($trace['quantity_available']??0),2) ?></strong></div><div class="col-md-3">Supplier: <?= e($trace['supplier_name']??'—') ?></div></div><?php endif; ?>
