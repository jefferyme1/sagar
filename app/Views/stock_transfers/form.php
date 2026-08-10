<?php
use App\Models\StockTransfer;
?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="form-card">
<form method="POST"><?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-3">
    <label class="form-label">From Site *</label>
    <select name="from_site_id" class="form-select <?= isset($errors['from_site_id'])?'is-invalid':'' ?>">
      <option value="">— Select site profile —</option>
      <?php foreach ($siteProfiles as $s): ?>
      <option value="<?= (int)$s['id'] ?>" <?= (int)($d['from_site_id']??0)===(int)$s['id']?'selected':'' ?>><?= e(($s['site_code']?$s['site_code'].' · ':'').$s['site_name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-3">
    <label class="form-label">To Site *</label>
    <select name="to_site_id" class="form-select <?= isset($errors['to_site_id'])?'is-invalid':'' ?>">
      <option value="">— Select site profile —</option>
      <?php foreach ($siteProfiles as $s): ?>
      <option value="<?= (int)$s['id'] ?>" <?= (int)($d['to_site_id']??0)===(int)$s['id']?'selected':'' ?>><?= e(($s['site_code']?$s['site_code'].' · ':'').$s['site_name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-4">
    <label class="form-label">Source Batch *</label>
    <?php
      $batchLabel = '';
      if (!empty($d['batch_id'])) {
        foreach (($batches ?? []) as $b) {
          if ((int)$b['id'] === (int)$d['batch_id']) {
            $batchLabel = ($b['product_name'] ?? '') . ' — ' . ($b['batch_number'] ?? '') . ' / qty ' . number_format((float)($b['quantity_available'] ?? 0), 2);
            break;
          }
        }
      }
      $lookupName='batch_id'; $lookupType='batch'; $lookupId='';
      $lookupValue=(string)(int)($d['batch_id']??0) ?: '';
      $lookupLabel=$batchLabel;
      $lookupRequired=true; $lookupPlaceholder='Type batch or product name…';
      $lookupErrors=$errors['batch_id']??''; $lookupValueMode='id'; $lookupFilterSelector=''; $lookupExtraClass='';
      require __DIR__.'/../partials/lookup_picker.php';
    ?>
  </div>
  <div class="col-md-2">
    <label class="form-label">Quantity *</label>
    <input type="number" step="0.01" name="quantity" class="form-control <?= isset($errors['quantity'])?'is-invalid':'' ?>" value="<?= e($d['quantity']??'1') ?>">
  </div>
  <div class="col-12">
    <label class="form-label">Reason *</label>
    <textarea name="reason" class="form-control <?= isset($errors['reason'])?'is-invalid':'' ?>"><?= e($d['reason']??'') ?></textarea>
  </div>
  <div class="col-md-4">
    <label class="form-label">Purpose *</label>
    <select name="purpose" class="form-select <?= isset($errors['purpose'])?'is-invalid':'' ?>">
      <?php foreach (StockTransfer::PURPOSES as $k=>$v): ?>
      <option value="<?= e($k) ?>" <?= ($d['purpose']??'wholesale_site_transfer')===$k?'selected':'' ?>><?= e($v) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-4 d-flex align-items-end">
    <div class="form-check mb-2">
      <input type="checkbox" class="form-check-input" name="requires_rp_approval" value="1" id="stRequiresRp"
        <?= !empty($d['requires_rp_approval']) || in_array(($d['temperature_requirement']??''), ['cold_chain_2_8','frozen','controlled_drug'], true) ? 'checked' : '' ?>>
      <label class="form-check-label" for="stRequiresRp">RP approval recommended</label>
    </div>
  </div>
  <div class="col-md-4"><label class="form-label">Transport Method</label><input name="transport_method" class="form-control" value="<?= e($d['transport_method']??'') ?>"></div>
  <div class="col-md-4">
    <label class="form-label">Temperature Requirement</label>
    <select name="temperature_requirement" class="form-select"><?php foreach (StockTransfer::TEMP_REQ as $k=>$v): ?><option value="<?= e($k) ?>" <?= ($d['temperature_requirement']??'')===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select>
  </div>
  <div class="col-md-4">
    <label class="form-label">Status (header only)</label>
    <select name="status" class="form-select">
      <?php foreach (['draft'=>'Draft','pending_approval'=>'Pending Approval','approved'=>'Approved'] as $k=>$v): ?>
      <option value="<?= e($k) ?>" <?= ($d['status']??'')===$k?'selected':'' ?>><?= e($v) ?></option>
      <?php endforeach; ?>
    </select>
    <div class="form-text">Send/Receive only from the transfer view (controlled workflow).</div>
  </div>
  <div class="col-md-3">
    <label class="form-label">Requested By</label>
    <select name="requested_by" class="form-select"><option value="">—</option><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= (int)($d['requested_by']??0)===(int)$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select>
  </div>
  <div class="col-md-3">
    <label class="form-label">Approver</label>
    <select name="approved_by" class="form-select <?= isset($errors['approved_by'])?'is-invalid':'' ?>"><option value="">—</option><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= (int)($d['approved_by']??0)===(int)$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select>
    <div class="form-text">Routine ambient: warehouse/QA. Cold-chain / CD: mark RP recommended.</div>
  </div>
  <div class="col-md-3"><label class="form-label">Approval Date</label><input type="date" name="approval_date" class="form-control" value="<?= e(substr($d['approval_date']??'',0,10)) ?>"></div>
</div>
<div class="mt-4 text-end">
  <a href="<?= \App\Core\Url::base() ?>/stock-transfer" class="btn btn-outline-secondary">Cancel</a>
  <button class="btn btn-primary">Save</button>
</div>
</form>
</div>
<p class="small text-muted mt-2">Sites come from Company &amp; Sites profiles (not free-text). Quantity cannot exceed source batch available stock.</p>
