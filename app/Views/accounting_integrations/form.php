<?php
use App\Models\AccountingIntegration;
$allowedStatuses = $allowedStatuses ?? array_keys(AccountingIntegration::CREATE_STATUSES);
?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<div class="alert alert-info">Store only public/sandbox identifiers here. Do not paste client secrets or OAuth tokens until encrypted credential storage is implemented.</div>
<?php if (!empty($errors['status'])): ?><div class="alert alert-danger"><?= e($errors['status']) ?></div><?php endif; ?>
<div class="form-card">
  <form method="POST">
    <?php csrfField(); ?>
    <div class="row g-3">
      <div class="col-md-3">
        <label>Provider</label>
        <select name="provider" class="form-select">
          <?php foreach (AccountingIntegration::PROVIDERS as $k => $v): ?>
          <option value="<?= e($k) ?>" <?= ($d['provider'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label>Display Name</label>
        <input name="display_name" class="form-control" value="<?= e($d['display_name'] ?? '') ?>">
      </div>
      <div class="col-md-3">
        <label>Status</label>
        <select name="status" class="form-select">
          <?php foreach ($allowedStatuses as $k): ?>
          <option value="<?= e($k) ?>" <?= ($d['status'] ?? '') === $k ? 'selected' : '' ?>><?= e(AccountingIntegration::STATUSES[$k] ?? $k) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="form-text">Illegal jumps blocked — use Advance on the list.</div>
      </div>
      <div class="col-md-4">
        <label>Client ID / App ID</label>
        <input name="client_id" class="form-control" value="<?= e($d['client_id'] ?? '') ?>">
      </div>
      <div class="col-md-4">
        <label>Tenant / Realm ID</label>
        <input name="tenant_id" class="form-control" value="<?= e($d['tenant_id'] ?? '') ?>">
      </div>
      <div class="col-md-4">
        <label>API Base URL</label>
        <input name="api_base_url" class="form-control" value="<?= e($d['api_base_url'] ?? '') ?>">
      </div>
      <?php foreach (['sales_invoices', 'purchase_invoices', 'contractor_invoices', 'payments', 'vat_report'] as $f): ?>
      <div class="col-md-2">
        <label class="form-check">
          <input class="form-check-input" type="checkbox" name="sync_<?= $f ?>" value="1" <?= !empty($d['sync_' . $f]) ? 'checked' : '' ?>>
          <?= e(ucwords(str_replace('_', ' ', $f))) ?>
        </label>
      </div>
      <?php endforeach; ?>
      <div class="col-12">
        <label>Notes</label>
        <textarea name="notes" class="form-control" rows="4"><?= e($d['notes'] ?? '') ?></textarea>
      </div>
    </div>
    <div class="mt-4 text-end">
      <a href="<?= \App\Core\Url::base() ?>/accounting-integration" class="btn btn-outline-secondary">Cancel</a>
      <button class="btn btn-primary">Save</button>
    </div>
  </form>
</div>
