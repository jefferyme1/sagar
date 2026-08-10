<?php use App\Models\Training; $errors = $errors ?? []; $signatures = $signatures ?? []; $statusOptions = $statusOptions ?? Training::SIGNOFF_CREATE_STATUSES; $requiresFullEsign = !empty($requiresFullEsign); ?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="alert alert-info py-2" style="font-size:.86rem;">
  <?php if ($requiresFullEsign): ?>
  This is a <strong>critical SOP</strong>: full Signature Profile + phrase + password required.
  <?php else: ?>
  Day-to-day acknowledge: tick <strong>I have read and understood</strong>, enter your name stamp, and confirm with your password.
  Critical SOPs (flag on SOP master) still require full e-sign.
  <?php endif; ?>
</div>
<div class="form-card">
<form method="POST"><?php csrfField(); ?>
<div class="row g-3">
    <div class="col-md-4"><label class="form-label">Staff</label>
        <select name="user_id" class="form-select <?= isset($errors['user_id'])?'is-invalid':'' ?>"><?php foreach($users as $u): ?>
        <option value="<?= $u['id'] ?>" <?= (int)($d['user_id']??0)===(int)$u['id']?'selected':'' ?>><?= e($u['name']) ?></option>
        <?php endforeach; ?></select>
    </div>
    <div class="col-md-5"><label class="form-label">SOP</label>
        <select name="sop_id" class="form-select <?= isset($errors['sop_id'])?'is-invalid':'' ?>"><?php foreach($sops as $s): ?>
        <option value="<?= $s['id'] ?>" <?= (int)($d['sop_id']??0)===(int)$s['id']?'selected':'' ?>><?= e($s['sop_number'].' v'.$s['version'].' — '.$s['title']) ?></option>
        <?php endforeach; ?></select>
        <div class="form-text">Signoff binds to this SOP’s version and content hash at save.</div>
    </div>
    <div class="col-md-3"><label class="form-label">Status</label>
        <select name="status" class="form-select <?= isset($errors['status'])?'is-invalid':'' ?>"><?php foreach($statusOptions as $k=>$v): if($k==='void') continue; ?>
        <option value="<?= e($k) ?>" <?= ($d['status']??'')===$k?'selected':'' ?>><?= e($v) ?></option>
        <?php endforeach; ?></select>
    </div>
    <div class="col-md-4"><label class="form-label">Matrix requirement (optional)</label>
        <select name="matrix_id" class="form-select">
            <option value="">— none —</option>
            <?php foreach(($matrix??[]) as $mx): ?>
            <option value="<?= $mx['id'] ?>" <?= (int)($d['matrix_id']??0)===(int)$mx['id']?'selected':'' ?>><?= e($mx['training_title']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2"><label class="form-label">Due</label><input type="date" name="due_date" class="form-control" value="<?= e(substr($d['due_date']??'',0,10)) ?>"></div>
    <div class="col-md-2"><label class="form-label">Read Date</label><input type="date" name="read_date" class="form-control" value="<?= e(substr($d['read_date']??'',0,10)) ?>"></div>
    <div class="col-md-2"><label class="form-label">Quiz Score</label><input type="number" step="0.01" name="quiz_score" class="form-control" value="<?= e($d['quiz_score']??'') ?>"></div>

    <div class="col-12">
      <div class="form-check border rounded p-3">
        <input class="form-check-input <?= isset($errors['acknowledge_confirmed'])?'is-invalid':'' ?>" type="checkbox" name="acknowledge_confirmed" value="1" id="ackBox" <?= !empty($d['acknowledge_confirmed'])?'checked':'' ?>>
        <label class="form-check-label" for="ackBox"><strong>I have read and understood</strong> this SOP version and will follow it in my GDP duties.</label>
      </div>
    </div>
    <div class="col-md-4">
      <label class="form-label">Name stamp *</label>
      <input name="name_stamp" class="form-control <?= isset($errors['name_stamp'])?'is-invalid':'' ?>" value="<?= e($d['name_stamp']??'') ?>" placeholder="Your full name">
    </div>
    <div class="col-md-4">
      <label class="form-label">Your password *</label>
      <input type="password" name="esign_password" class="form-control <?= isset($errors['esign_password'])?'is-invalid':'' ?>" autocomplete="current-password" placeholder="Confirm acknowledgement">
    </div>
    <div class="col-md-4">
      <label class="form-label">Meaning / attestation (optional)</label>
      <input name="electronic_signature" class="form-control" value="<?= e($d['electronic_signature']??'') ?>" placeholder="I have read and understood…">
    </div>

    <div class="col-12 <?= $requiresFullEsign ? '' : 'opacity-75' ?>">
      <div class="section-heading" style="font-size:.9rem">Full e-sign<?= $requiresFullEsign ? ' (required for this SOP)' : ' (optional / critical SOPs only)' ?></div>
    </div>
    <div class="col-md-4">
      <label class="form-label">Signature profile<?= $requiresFullEsign ? ' *' : '' ?></label>
      <select name="signature_id" class="form-select <?= isset($errors['signature_id'])?'is-invalid':'' ?>">
        <option value="">— Select profile —</option>
        <?php foreach ($signatures as $sg): ?>
          <option value="<?= (int)$sg['id'] ?>" <?= (int)($d['signature_id']??0)===(int)$sg['id']?'selected':'' ?>><?= e($sg['signature_label'].' ('.$sg['purpose'].')') ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label">Signature phrase<?= $requiresFullEsign ? ' *' : '' ?></label>
      <input type="password" name="signature_phrase" class="form-control <?= isset($errors['signature_phrase'])?'is-invalid':'' ?>" autocomplete="off">
    </div>
    <?php if (!empty($d['sop_content_hash'])): ?>
    <div class="col-12"><label class="form-label">Bound content hash</label>
        <code class="d-block p-2 bg-light rounded"><?= e($d['sop_content_hash']) ?></code>
    </div>
    <?php endif; ?>
</div>
<div class="mt-4 text-end">
    <a href="<?= \App\Core\Url::base() ?>/sop-signoff" class="btn btn-outline-secondary">Cancel</a>
    <button class="btn btn-primary">Save</button>
</div>
</form>
</div>
