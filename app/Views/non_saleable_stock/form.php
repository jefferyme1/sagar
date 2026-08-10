<?php use App\Models\NonSaleableStock; ?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<?php if (!empty($errors['db'])): ?><div class="alert alert-danger"><?= e($errors['db']) ?></div><?php endif; ?>
<div class="form-card">
<form method="POST"><?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-3"><label>Type</label>
    <select name="record_type" class="form-select">
      <?php foreach (NonSaleableStock::TYPES as $k => $v): ?>
      <option value="<?= e($k) ?>" <?= ($d['record_type'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-5"><label>Batch</label>
    <select name="batch_id" class="form-select <?= isset($errors['batch_id']) ? 'is-invalid' : '' ?>">
      <option value="">—</option>
      <?php foreach ($batches as $b): ?>
      <option value="<?= (int)$b['id'] ?>" <?= (int)($d['batch_id'] ?? 0) === (int)$b['id'] ? 'selected' : '' ?>><?= e(($b['product_name'] ?? '') . ' — ' . $b['batch_number'] . ' / exp ' . $b['expiry_date'] . ' / qty ' . number_format((float)$b['quantity_available'], 2)) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if (isset($errors['batch_id'])): ?><div class="invalid-feedback d-block"><?= e($errors['batch_id']) ?></div><?php endif; ?>
  </div>
  <div class="col-md-2"><label>Quantity</label><input type="number" step="0.01" name="quantity" class="form-control" value="<?= e($d['quantity'] ?? '1') ?>"></div>
  <div class="col-md-2"><label>Last Sold</label><input type="date" name="last_sold_date" class="form-control" value="<?= e(substr((string)($d['last_sold_date'] ?? ''), 0, 10)) ?>"></div>

  <div class="col-md-4"><label>Site</label>
    <select name="site_id" class="form-select">
      <option value="">— From batch / select —</option>
      <?php foreach (($sites ?? []) as $st): ?>
      <option value="<?= (int)$st['id'] ?>" <?= (int)($d['site_id'] ?? 0) === (int)$st['id'] ? 'selected' : '' ?>><?= e($st['site_name']) ?><?= !empty($st['site_code']) ? ' (' . e($st['site_code']) . ')' : '' ?></option>
      <?php endforeach; ?>
    </select>
    <div class="form-text">Prefer site profile. Legacy site text is synced as a snapshot.</div>
  </div>

  <div class="col-12"><label>Reason</label>
    <textarea name="reason" class="form-control <?= isset($errors['reason']) ? 'is-invalid' : '' ?>"><?= e($d['reason'] ?? '') ?></textarea>
    <?php if (isset($errors['reason'])): ?><div class="invalid-feedback d-block"><?= e($errors['reason']) ?></div><?php endif; ?>
  </div>
  <div class="col-md-4"><label>Suggested Action</label>
    <select name="suggested_action" class="form-select">
      <?php foreach (NonSaleableStock::ACTIONS as $k => $v): ?>
      <option value="<?= e($k) ?>" <?= ($d['suggested_action'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-4"><label>Status</label>
    <?php $allowedStatuses = $allowedStatuses ?? array_keys(NonSaleableStock::CREATE_STATUSES); ?>
    <select name="status" class="form-select <?= isset($errors['status']) ? 'is-invalid' : '' ?>">
      <?php foreach ($allowedStatuses as $k): ?>
      <option value="<?= e($k) ?>" <?= ($d['status'] ?? '') === $k ? 'selected' : '' ?>><?= e(NonSaleableStock::STATUS[$k] ?? $k) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if (isset($errors['status'])): ?><div class="invalid-feedback d-block"><?= e($errors['status']) ?></div><?php endif; ?>
    <div class="form-text">One step only. Prefer <strong>Advance status</strong> on the view (e-sign on dispose/close).</div>
  </div>
  <div class="col-md-4"><label>Disposal Ref</label><input name="disposal_reference" class="form-control" value="<?= e($d['disposal_reference'] ?? '') ?>"></div>
  <div class="col-12"><label>Action Taken</label><textarea name="action_taken" class="form-control"><?= e($d['action_taken'] ?? '') ?></textarea></div>
  <div class="col-md-6"><label>Deviation</label>
    <select name="deviation_id" class="form-select"><option value="">—</option>
      <?php foreach ($deviations as $x): ?>
      <option value="<?= (int)$x['id'] ?>" <?= (int)($d['deviation_id'] ?? 0) === (int)$x['id'] ? 'selected' : '' ?>><?= e($x['deviation_number'] . ' ' . $x['title']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-6"><label>CAPA</label>
    <select name="capa_id" class="form-select"><option value="">—</option>
      <?php foreach ($capas as $c): ?>
      <option value="<?= (int)$c['id'] ?>" <?= (int)($d['capa_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['capa_number'] . ' ' . $c['title']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
</div>
<?php $esignSignatures = $esignSignatures ?? []; require __DIR__ . '/../partials/esign_fields.php'; ?>
<div class="mt-4 text-end"><button class="btn btn-primary">Save</button></div>
</form>
</div>
