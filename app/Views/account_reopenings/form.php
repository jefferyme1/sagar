<?php
use App\Models\AccountReopening;
$allowedStatuses = $allowedStatuses ?? array_keys(AccountReopening::CREATE_STATUSES);
?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<?php if (!empty($errors)): ?>
<div class="alert alert-danger"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
<?php endif; ?>
<div class="form-card">
<form method="POST"><?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-4"><label>Customer</label><select name="customer_id" class="form-select"><option value="">—</option><?php foreach($customers as $c): ?><option value="<?= $c['id'] ?>" <?= (int)($d['customer_id']??0)===(int)$c['id']?'selected':'' ?>><?= e($c['customer_name'].' / '.$c['account_status'].' / '.$c['risk_rating']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><label>Request Date</label><input type="date" name="request_date" class="form-control" value="<?= e(substr($d['request_date']??'',0,10)) ?>"></div>
  <div class="col-md-2"><label>Risk Update</label><select name="risk_rating_update" class="form-select"><option value="low" <?= ($d['risk_rating_update']??'')==='low'?'selected':'' ?>>low</option><option value="medium" <?= ($d['risk_rating_update']??'')==='medium'?'selected':'' ?>>medium</option><option value="high" <?= ($d['risk_rating_update']??'')==='high'?'selected':'' ?>>high</option><option value="critical" <?= ($d['risk_rating_update']??'')==='critical'?'selected':'' ?>>critical</option></select></div>
  <div class="col-md-2"><label>Decision</label><select name="decision" class="form-select"><?php foreach(AccountReopening::DECISIONS as $k=>$v): ?><option value="<?= e($k) ?>" <?= ($d['decision']??'')===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><label>Status</label><select name="status" class="form-select"><?php foreach($allowedStatuses as $k): ?><option value="<?= e($k) ?>" <?= ($d['status']??'')===$k?'selected':'' ?>><?= e(AccountReopening::STATUS[$k]??$k) ?></option><?php endforeach; ?></select><div class="form-text">Illegal jumps blocked — use Advance on the view.</div></div>
  <div class="col-12"><label>Reason inactive/suspended</label><textarea name="inactive_reason" class="form-control"><?= e($d['inactive_reason']??'') ?></textarea></div>
  <div class="col-12"><label>New licence check</label><textarea name="new_licence_check" class="form-control"><?= e($d['new_licence_check']??'') ?></textarea></div>
  <div class="col-12"><label>Updated questionnaire</label><textarea name="updated_questionnaire" class="form-control"><?= e($d['updated_questionnaire']??'') ?></textarea></div>
  <div class="col-12"><label>Complaint / issue review</label><textarea name="complaint_issue_review" class="form-control"><?= e($d['complaint_issue_review']??'') ?></textarea></div>
  <div class="col-md-4"><label>RP Approved By</label><select name="rp_approved_by" class="form-select"><option value="">—</option><?php foreach($users as $u): ?><option value="<?= $u['id'] ?>" <?= (int)($d['rp_approved_by']??0)===(int)$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-4"><label>RP Approval Date</label><input type="date" name="rp_approval_date" class="form-control" value="<?= e(substr($d['rp_approval_date']??'',0,10)) ?>"></div>
  <div class="col-md-4"><label>Evidence File</label><input name="evidence_file" class="form-control" value="<?= e($d['evidence_file']??'') ?>"></div>
  <div class="col-12"><label>Conditions</label><textarea name="conditions" class="form-control"><?= e($d['conditions']??'') ?></textarea></div>
</div>
<div class="mt-4 text-end"><button class="btn btn-primary">Save</button></div>
</form>
</div>
