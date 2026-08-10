<?php
use App\Models\SiteCompliance;
$errors = $errors ?? [];
?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<?php if ($errors): ?><div class="alert alert-danger">Please complete required fields.</div><?php endif; ?>
<div class="form-card">
  <form method="POST">
    <?php csrfField(); ?>
    <div class="row g-3">
      <div class="col-md-4">
        <label class="form-label">Site *</label>
        <select name="site_id" class="form-select <?= isset($errors['site_id']) ? 'is-invalid' : '' ?>" required>
          <option value="">— Select site profile —</option>
          <?php foreach ($sites as $s): ?>
            <option value="<?= (int)$s['id'] ?>" <?= (int)($d['site_id'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>>
              <?= e(($s['site_code'] ? $s['site_code'] . ' · ' : '') . $s['site_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?php if (isset($errors['site_id'])): ?><div class="invalid-feedback"><?= e($errors['site_id']) ?></div><?php endif; ?>
        <div class="form-text">From Company &amp; Sites — not free text.</div>
      </div>
      <div class="col-md-4">
        <label class="form-label">Date *</label>
        <input type="date" name="record_date" class="form-control <?= isset($errors['record_date']) ? 'is-invalid' : '' ?>" value="<?= e($d['record_date'] ?? '') ?>" required>
      </div>
      <div class="col-md-4">
        <label class="form-label">Status</label>
        <?php $allowedStatuses = $allowedStatuses ?? array_keys(SiteCompliance::CREATE_STATUSES); ?>
        <select name="status" class="form-select <?= isset($errors['status']) ? 'is-invalid' : '' ?>">
          <?php foreach ($allowedStatuses as $k): ?>
            <option value="<?= e($k) ?>" <?= ($d['status'] ?? '') === $k ? 'selected' : '' ?>><?= e(SiteCompliance::STATUS[$k] ?? $k) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if (isset($errors['status'])): ?><div class="invalid-feedback d-block"><?= e($errors['status']) ?></div><?php endif; ?>
        <div class="form-text">One step only. Prefer <strong>Advance status</strong> on the view to close (e-sign).</div>
      </div>

      <?php if ($module === 'premises_checks'): ?>
        <div class="col-md-4">
          <label class="form-label">Area *</label>
          <input name="area" class="form-control <?= isset($errors['area']) ? 'is-invalid' : '' ?>" value="<?= e($d['area'] ?? '') ?>" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Checked By</label>
          <select name="staff_id" class="form-select">
            <option value="">—</option>
            <?php foreach ($users as $u): ?>
              <option value="<?= $u['id'] ?>" <?= (int)($d['staff_id'] ?? 0) === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php foreach (['storage_condition', 'cleanliness', 'security', 'pest_signs', 'fire_exits', 'lighting', 'damage'] as $f): ?>
          <div class="col-md-3">
            <label class="form-label"><?= e(ucwords(str_replace('_', ' ', $f))) ?></label>
            <input name="<?= $f ?>" class="form-control" value="<?= e($d[$f] ?? '') ?>">
          </div>
        <?php endforeach; ?>

      <?php elseif ($module === 'cleaning_logs'): ?>
        <div class="col-md-4">
          <label class="form-label">Area Cleaned *</label>
          <input name="area" class="form-control <?= isset($errors['area']) ? 'is-invalid' : '' ?>" value="<?= e($d['area'] ?? '') ?>" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Staff</label>
          <select name="staff_id" class="form-select">
            <option value="">—</option>
            <?php foreach ($users as $u): ?>
              <option value="<?= $u['id'] ?>" <?= (int)($d['staff_id'] ?? 0) === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-12"><label class="form-label">Checklist</label><textarea name="checklist" class="form-control" rows="3"><?= e($d['checklist'] ?? '') ?></textarea></div>
        <div class="col-12"><label class="form-label">Issue Notes</label><textarea name="issue_notes" class="form-control" rows="2"><?= e($d['issue_notes'] ?? '') ?></textarea></div>

      <?php elseif ($module === 'pest_control_logs'): ?>
        <div class="col-md-4">
          <label class="form-label">Contractor</label>
          <select name="contractor_id" class="form-select">
            <option value="">—</option>
            <?php foreach ($contractors as $c): ?>
              <option value="<?= $c['id'] ?>" <?= (int)($d['contractor_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['contractor_name']) ?></option>
            <?php endforeach; ?>
          </select>
          <div class="form-text">Prefer contractors assigned to this site for pest control.</div>
        </div>
        <div class="col-md-4"><label class="form-label">Report Ref</label><input name="report_reference" class="form-control" value="<?= e($d['report_reference'] ?? '') ?>"></div>
        <div class="col-md-4"><label class="form-label">Next Visit</label><input type="date" name="next_due_date" class="form-control" value="<?= e($d['next_due_date'] ?? '') ?>"></div>
        <div class="col-12"><label class="form-label">Findings</label><textarea name="findings" class="form-control" rows="3"><?= e($d['findings'] ?? '') ?></textarea></div>
        <div class="col-12"><label class="form-label">Actions</label><textarea name="actions" class="form-control" rows="2"><?= e($d['actions'] ?? '') ?></textarea></div>
        <div class="col-12"><label class="form-label">Trends</label><textarea name="trends" class="form-control" rows="2"><?= e($d['trends'] ?? '') ?></textarea></div>

      <?php else: ?>
        <div class="col-md-4">
          <label class="form-label">Record Type *</label>
          <input name="record_type" class="form-control <?= isset($errors['record_type']) ? 'is-invalid' : '' ?>" value="<?= e($d['record_type'] ?? 'alarm_test') ?>" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Contractor</label>
          <select name="contractor_id" class="form-select">
            <option value="">—</option>
            <?php foreach ($contractors as $c): ?>
              <option value="<?= $c['id'] ?>" <?= (int)($d['contractor_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['contractor_name']) ?></option>
            <?php endforeach; ?>
          </select>
          <div class="form-text">Prefer contractors assigned to this site for fire safety.</div>
        </div>
        <div class="col-md-4"><label class="form-label">Next Due</label><input type="date" name="next_due_date" class="form-control" value="<?= e($d['next_due_date'] ?? '') ?>"></div>
        <div class="col-12"><label class="form-label">Details</label><textarea name="details" class="form-control" rows="3"><?= e($d['details'] ?? '') ?></textarea></div>
        <div class="col-12"><label class="form-label">Actions</label><textarea name="actions" class="form-control" rows="2"><?= e($d['actions'] ?? '') ?></textarea></div>
        <div class="col-12"><label class="form-label">Emergency Contacts</label><textarea name="emergency_contacts" class="form-control" rows="2"><?= e($d['emergency_contacts'] ?? '') ?></textarea></div>
      <?php endif; ?>

      <div class="col-12"><label class="form-label">Follow-up Action</label><textarea name="follow_up_action" class="form-control" rows="2"><?= e($d['follow_up_action'] ?? '') ?></textarea></div>
    </div>
    <p class="small text-muted mt-3 mb-2">Setting status to <strong>Closed</strong> requires an electronic signature below.</p>
    <?php $esignSignatures = $esignSignatures ?? []; $esignRequired = false; require __DIR__ . '/../partials/esign_fields.php'; ?>
    <div class="mt-4 text-end"><button class="btn btn-primary">Save</button></div>
  </form>
</div>
