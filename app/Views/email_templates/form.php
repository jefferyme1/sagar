<?php
use App\Models\EmailTemplate;
$allowedStatuses = $allowedStatuses ?? array_keys(EmailTemplate::CREATE_STATUSES);
?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<?php if (!empty($errors)): ?>
<div class="alert alert-danger"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
<?php endif; ?>
<div class="form-card">
<form method="POST"><?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-4"><label>Name</label><input name="template_name" class="form-control" value="<?= e($d['template_name']??'') ?>"></div>
  <div class="col-md-4"><label>Type</label><select name="template_type" class="form-select"><?php foreach(EmailTemplate::TYPES as $k=>$v): ?><option value="<?= e($k) ?>" <?= ($d['template_type']??'')===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-4"><label>Status</label><select name="status" class="form-select"><?php foreach($allowedStatuses as $k): ?><option value="<?= e($k) ?>" <?= ($d['status']??'')===$k?'selected':'' ?>><?= e(EmailTemplate::STATUS[$k]??$k) ?></option><?php endforeach; ?></select><div class="form-text">Illegal jumps blocked — use Advance on the view.</div></div>
  <div class="col-12"><label>Subject Template</label><input name="subject_template" class="form-control" value="<?= e($d['subject_template']??'') ?>"></div>
  <div class="col-12"><label>Body Template</label><textarea name="body_template" rows="10" class="form-control"><?= e($d['body_template']??'') ?></textarea></div>
  <div class="col-12"><label>Available Tokens</label><input name="available_tokens" class="form-control" value="<?= e($d['available_tokens']??'') ?>"></div>
</div>
<div class="mt-4 text-end"><button class="btn btn-primary">Save</button></div>
</form>
</div>
