<?php
use App\Models\AccountingIntegration;
flash('flash_success');
flash('flash_error');
?>
<div class="page-header">
  <div>
    <h1><i class="bi bi-plug me-2"></i>Accounting Integrations</h1>
    <p class="text-muted mb-0">Stage 4 stubs for Xero / QuickBooks / accounting API sync. Dry-run only; no external API call is made.</p>
  </div>
  <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/accounting-integration/create">New Integration</a>
</div>
<div class="row g-3 mb-3">
  <?php foreach (AccountingIntegration::SYNC_TYPES as $k => $v): ?>
  <div class="col-md-2"><div class="stat-card"><div class="stat-value"><?= (int)($counts[$k] ?? 0) ?></div><div class="stat-label"><?= e($v) ?></div></div></div>
  <?php endforeach; ?>
</div>
<div class="table-card mb-3">
  <div class="card-header">Integration Settings</div>
  <p class="small text-muted px-3 mb-0 pt-2">Status via Advance (no e-sign). Form locks illegal jumps.</p>
  <table class="table" style="font-size:.84rem">
    <thead>
      <tr><th>Provider</th><th>Name</th><th>Status</th><th>Client/Tenant</th><th>Enabled Syncs</th><th>Dry Run</th><th>Actions</th></tr>
    </thead>
    <tbody>
    <?php foreach ($settings as $s):
      $st = (string)($s['status'] ?? 'not_configured');
      $next = AccountingIntegration::TRANSITIONS[$st] ?? [];
    ?>
      <tr>
        <td><?= e(AccountingIntegration::PROVIDERS[$s['provider']] ?? $s['provider']) ?></td>
        <td><?= e($s['display_name']) ?></td>
        <td>
          <span class="badge bg-secondary"><?= e(AccountingIntegration::STATUSES[$st] ?? $st) ?></span>
          <?php if (!empty($s['status_changed_at'])): ?>
          <div class="text-muted" style="font-size:.7rem"><?= e($s['status_changed_at']) ?></div>
          <?php endif; ?>
          <?php if (hasAccess('accounting_integrations', 'edit') && !empty($next)): ?>
          <div class="mt-1 d-flex flex-wrap gap-1">
            <?php foreach ($next as $to): ?>
            <form method="POST" class="d-inline">
              <?php csrfField(); ?>
              <input type="hidden" name="integration_id" value="<?= (int)$s['id'] ?>">
              <input type="hidden" name="advance_status" value="<?= e($to) ?>">
              <button class="btn btn-sm btn-outline-primary">→ <?= e(AccountingIntegration::STATUSES[$to] ?? $to) ?></button>
            </form>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </td>
        <td><code><?= e($s['client_id'] ?: '—') ?></code><br><small><?= e($s['tenant_id'] ?: '') ?></small></td>
        <td>
          <?php foreach (['sales_invoices', 'purchase_invoices', 'contractor_invoices', 'payments', 'vat_report'] as $f): ?>
            <?php if (!empty($s['sync_' . $f])): ?><span class="badge bg-info text-dark"><?= e(str_replace('_', ' ', $f)) ?></span> <?php endif; ?>
          <?php endforeach; ?>
        </td>
        <td>
          <form method="POST" class="d-flex gap-1">
            <?php csrfField(); ?>
            <input type="hidden" name="dry_run_id" value="<?= (int)$s['id'] ?>">
            <select name="sync_type" class="form-select form-select-sm">
              <?php foreach (AccountingIntegration::SYNC_TYPES as $k => $v): ?>
              <option value="<?= e($k) ?>"><?= e($v) ?></option>
              <?php endforeach; ?>
            </select>
            <button class="btn btn-sm btn-outline-primary">Run</button>
          </form>
        </td>
        <td><a href="<?= \App\Core\Url::base() ?>/accounting-integration/<?= (int)$s['id'] ?>/edit" class="btn btn-sm btn-outline-secondary">Edit</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<div class="table-card">
  <div class="card-header">Recent Sync Logs</div>
  <table class="table" style="font-size:.82rem">
    <thead><tr><th>Date</th><th>Provider</th><th>Type</th><th>Status</th><th>Attempted</th><th>Message</th></tr></thead>
    <tbody>
    <?php foreach ($logs as $l): ?>
      <tr>
        <td><?= e($l['created_at']) ?></td>
        <td><?= e($l['provider'] ?: '—') ?></td>
        <td><?= e($l['sync_type']) ?></td>
        <td><?= e($l['status']) ?></td>
        <td><?= (int)$l['records_attempted'] ?></td>
        <td><?= e($l['message']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
