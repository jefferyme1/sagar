<?php
/** @var list<array<string,mixed>> $creditRows */
/** @var list<array<string,mixed>> $creditTracked */
/** @var float $creditRemainingTotal */
/** @var float $creditUsedTotal */
/** @var array $buckets */
/** @var list<string> $guidelines */
$creditRows = $creditRows ?? [];
$creditTracked = $creditTracked ?? [];
$creditRemainingTotal = (float)($creditRemainingTotal ?? 0);
$creditUsedTotal = (float)($creditUsedTotal ?? 0);
$buckets = $buckets ?? ['overdue' => [], 'd7' => [], 'd14' => [], 'd30' => [], 'totals' => []];
$guidelines = $guidelines ?? [];
$totals = $buckets['totals'] ?? [];
$canSetCredit = hasAccess('suppliers', 'edit') || hasAccess('accounts_finance', 'edit');
$showAll = isset($_GET['all']) && (string)$_GET['all'] === '1';
$displayRows = $showAll ? $creditRows : ($creditTracked !== [] ? $creditTracked : $creditRows);
function cfGbp($n): string { return '£' . number_format((float)$n, 2); }
function cfDate(?string $d): string {
    if (!$d || $d === '0000-00-00') return '—';
    return e(date('d/m/Y', strtotime($d)));
}
$levelClass = [
    'critical' => 'cf-level-critical',
    'warn' => 'cf-level-warn',
    'watch' => 'cf-level-watch',
    'ok' => 'cf-level-ok',
    'unknown' => 'cf-level-unknown',
];
$levelLabel = [
    'critical' => 'Exhausted',
    'warn' => 'High use',
    'watch' => 'Watch',
    'ok' => 'OK',
    'unknown' => 'No limit set',
];
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><i class="bi bi-graph-up-arrow me-2"></i>Cash Flow &amp; Credit</h1>
    <p class="text-muted mb-0">Supplier credit remaining and payment calendar. Used = posted open supplier invoices (not drafts/paid/void). Not a bank feed.</p>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a class="btn btn-outline-primary" href="<?= \App\Core\Url::base() ?>/accounts/payment-tracker">Payment Tracker</a>
    <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/supplier">Suppliers</a>
    <?php if (hasAccess('accounts_finance', 'export')): ?>
    <a class="btn btn-outline-success" href="?export=csv">Export credit CSV</a>
    <?php endif; ?>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-md-3"><div class="stat-card"><div class="stat-value text-success"><?= cfGbp($creditRemainingTotal) ?></div><div class="stat-label">Credit remaining (tracked)</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= cfGbp($creditUsedTotal) ?></div><div class="stat-label">Credit used (open SI)</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value text-danger"><?= cfGbp($totals['overdue_out'] ?? 0) ?></div><div class="stat-label">Overdue payables (out)</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= (int)count(array_filter($creditRows, static fn($r) => in_array($r['level'] ?? '', ['critical','warn'], true))) ?></div><div class="stat-label">Suppliers at risk</div></div></div>
</div>

<?php if ($creditTracked === []): ?>
<div class="alert alert-warning mb-3">
  <strong>No supplier credit limits set yet.</strong>
  Enter Alliance (or any wholesaler) limit below — Remaining will then show Limit − open posted invoices.
</div>
<?php endif; ?>

<div class="form-card mb-3">
  <div class="section-heading"><i class="bi bi-lightbulb me-2"></i>Purchase guidelines</div>
  <ul class="mb-0">
    <?php foreach ($guidelines as $tip): ?>
    <li><?= e($tip) ?></li>
    <?php endforeach; ?>
  </ul>
</div>

<?php if ($canSetCredit && $creditRows): ?>
<div class="form-card mb-3">
  <div class="section-heading"><i class="bi bi-cash-stack me-2"></i>Set / update supplier credit</div>
  <form method="post" class="row g-2 align-items-end">
    <?php csrfField(); ?>
    <div class="col-md-4">
      <label class="form-label">Supplier</label>
      <select class="form-select" name="quick_credit_supplier_id" required>
        <option value="">Select…</option>
        <?php foreach ($creditRows as $r): ?>
        <option value="<?= (int)$r['id'] ?>"><?= e($r['company_name']) ?><?= $r['credit_limit'] !== null ? ' — ' . cfGbp($r['credit_limit']) : ' — no limit' ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2">
      <label class="form-label">Credit limit (£)</label>
      <input type="number" class="form-control" name="credit_limit" min="0" step="0.01" placeholder="e.g. 5000" required>
    </div>
    <div class="col-md-2">
      <label class="form-label">DD day (1–28)</label>
      <input type="number" class="form-control" name="direct_debit_day" min="1" max="28" placeholder="15">
    </div>
    <div class="col-md-2">
      <label class="form-label">Warn at %</label>
      <input type="number" class="form-control" name="credit_warning_pct" min="50" max="95" value="80">
    </div>
    <div class="col-md-2">
      <button type="submit" class="btn btn-primary w-100">Save credit</button>
    </div>
  </form>
</div>
<?php endif; ?>

<div class="table-card mb-4">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <strong>Supplier credit</strong>
    <div class="d-flex align-items-center gap-3">
      <span class="small text-muted">Used = received / pending / part-paid / overdue SI</span>
      <?php if ($creditTracked !== []): ?>
        <?php if ($showAll): ?>
          <a class="small" href="?">Show tracked only</a>
        <?php else: ?>
          <a class="small" href="?all=1">Show all suppliers</a>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
  <?php if (!$displayRows): ?>
  <div class="p-3 text-muted">No suppliers found.</div>
  <?php else: ?>
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead>
        <tr>
          <th>Supplier</th>
          <th>Limit</th>
          <th>Used</th>
          <th>Remaining</th>
          <th>%</th>
          <th>Open SI</th>
          <th>Next DD</th>
          <th>Status</th>
          <th>Suggestion</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($displayRows as $r):
          $lvl = (string)($r['level'] ?? 'unknown');
        ?>
        <tr class="<?= e($levelClass[$lvl] ?? '') ?>">
          <td class="fw-semibold"><?= e($r['company_name']) ?></td>
          <td><?= $r['credit_limit'] !== null ? cfGbp($r['credit_limit']) : '—' ?></td>
          <td><?= cfGbp($r['credit_used'] ?? 0) ?></td>
          <td class="fw-semibold"><?= $r['credit_remaining'] !== null ? cfGbp($r['credit_remaining']) : '—' ?></td>
          <td><?= $r['credit_used_pct'] !== null ? e((string)$r['credit_used_pct']) . '%' : '—' ?></td>
          <td><?= (int)($r['open_invoice_count'] ?? 0) ?></td>
          <td>
            <?php if (!empty($r['next_direct_debit_date'])): ?>
              <?= cfDate($r['next_direct_debit_date']) ?>
              <div class="small text-muted">Day <?= (int)$r['direct_debit_day'] ?></div>
            <?php else: ?>
              <span class="text-muted">—</span>
            <?php endif; ?>
          </td>
          <td><span class="badge text-bg-light border"><?= e($levelLabel[$lvl] ?? $lvl) ?></span></td>
          <td class="small" style="max-width:280px"><?= e($r['suggestion'] ?? '') ?></td>
          <td class="text-nowrap">
            <a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::base() ?>/supplier/<?= (int)$r['id'] ?>">View</a>
            <?php if (hasAccess('suppliers', 'edit')): ?>
            <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/supplier/<?= (int)$r['id'] ?>/edit">Edit</a>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<?php
$sections = [
  'overdue' => 'Overdue',
  'd7' => 'Due in 7 days',
  'd14' => 'Due in 8–14 days',
  'd30' => 'Due in 15–30 days',
];
?>
<div class="row g-3 row-cash-cards">
  <?php foreach ($sections as $key => $title):
    $rows = $buckets[$key] ?? [];
  ?>
  <div class="col-lg-6">
    <div class="table-card h-100">
      <div class="card-header"><strong><?= e($title) ?></strong>
        <span class="small text-muted ms-2"><?= count($rows) ?> item(s)</span>
      </div>
      <?php if (!$rows): ?>
      <div class="p-3 text-muted small">Nothing in this window.</div>
      <?php else: ?>
      <div class="table-responsive">
        <table class="table table-sm mb-0">
          <thead><tr><th>Dir</th><th>Party</th><th>Ref</th><th>Due</th><th>Amount</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach (array_slice($rows, 0, 12) as $p): ?>
            <tr>
              <td><?= ($p['direction'] ?? '') === 'out' ? 'Out' : 'In' ?></td>
              <td><?= e($p['party_name'] ?? '—') ?></td>
              <td><?= e($p['invoice_reference'] ?? '—') ?></td>
              <td><?= cfDate($p['due_date'] ?? null) ?></td>
              <td><?= cfGbp($p['amount'] ?? 0) ?></td>
              <td><?= e($p['payment_status'] ?? '') ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<style>
.cf-level-critical { background: #fff1f2; }
.cf-level-warn { background: #fff7ed; }
.cf-level-watch { background: #fefce8; }
.cf-level-ok { background: #f8fafc; }
.cf-level-unknown { background: #f1f5f9; }
</style>
