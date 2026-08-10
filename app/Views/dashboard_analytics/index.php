<?php
function anum($n, string $kind = 'auto'){
  if (!is_numeric($n)) return e((string)$n);
  if ($kind === 'money' || ($kind === 'auto' && is_float($n) && abs($n - (int)$n) > 0.00001)) {
    return '£' . number_format((float)$n, 2);
  }
  return (string)(int)$n;
}
$base = \App\Core\Url::base();
$kpiMeta = [
  'open_capas' => [
    'label' => 'Open CAPAs',
    'icon'  => 'bi-wrench',
    'tone'  => 'bg-warning-soft',
    'href'  => $base . '/capa',
  ],
  'open_deviations' => [
    'label' => 'Open Deviations',
    'icon'  => 'bi-exclamation-triangle',
    'tone'  => 'bg-danger-soft',
    'href'  => $base . '/deviation',
  ],
  'open_recalls' => [
    'label' => 'Open Recalls',
    'icon'  => 'bi-megaphone',
    'tone'  => 'bg-danger-soft',
    'href'  => $base . '/recall',
  ],
  'stock_expiring_90' => [
    'label' => 'Stock Expiring (90d)',
    'icon'  => 'bi-boxes',
    'tone'  => 'bg-warning-soft',
    'href'  => $base . '/batch',
  ],
  'training_overdue' => [
    'label' => 'Training Overdue',
    'icon'  => 'bi-mortarboard',
    'tone'  => 'bg-info-soft',
    'href'  => $base . '/training-matrix',
  ],
  'calibration_due_60' => [
    'label' => 'Calibration Due (60d)',
    'icon'  => 'bi-speedometer',
    'tone'  => 'bg-accent-soft',
    'href'  => $base . '/premises-equipment',
  ],
  'accounts_outstanding' => [
    'label' => 'Accounts Outstanding',
    'icon'  => 'bi-cash-coin',
    'tone'  => 'bg-primary-soft',
    'href'  => $base . '/accounts',
  ],
];
$devMax = 1;
foreach ($deviationTrend as $r) { $devMax = max($devMax, (int)$r['count']); }
$capaMax = 1;
foreach ($capaStatus as $r) { $capaMax = max($capaMax, (int)$r['count']); }
$trainMax = 1;
foreach ($trainingStatus as $r) { $trainMax = max($trainMax, (int)$r['count']); }
?>
<?php flash('flash_success'); flash('flash_error'); ?>

<div class="page-header">
  <div>
    <h1><i class="bi bi-graph-up-arrow me-2"></i>Dashboard Analytics</h1>
    <p class="text-muted mb-0" style="max-width:42rem">
      Live management overview across QMS, stock risk, training, calibration and accounts.
      KPI cards open the related module; trends below use lightweight CSS bars (no chart library).
    </p>
  </div>
  <a class="btn btn-primary" href="?snapshot=1"><i class="bi bi-camera me-1"></i>Save Snapshot</a>
</div>

<div class="row g-3 mb-4">
<?php foreach ($summary as $k => $v):
  $meta = $kpiMeta[$k] ?? [
    'label' => ucwords(str_replace('_', ' ', $k)),
    'icon'  => 'bi-bar-chart',
    'tone'  => 'bg-primary-soft',
    'href'  => $base . '/',
  ];
  $isMoney = ($k === 'accounts_outstanding');
?>
  <div class="col-sm-6 col-lg-4 col-xl-3">
    <a class="stat-card-link" href="<?= e($meta['href']) ?>" title="Open <?= e($meta['label']) ?>">
      <div class="stat-card h-100">
        <div class="stat-icon <?= e($meta['tone']) ?>"><i class="bi <?= e($meta['icon']) ?>"></i></div>
        <div>
          <div class="stat-value"><?= $isMoney ? anum($v, 'money') : anum($v, 'count') ?></div>
          <div class="stat-label"><?= e($meta['label']) ?></div>
        </div>
      </div>
    </a>
  </div>
<?php endforeach; ?>
</div>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="table-card h-100">
      <div class="card-header d-flex align-items-center justify-content-between">
        <span><i class="bi bi-graph-up me-2"></i>Deviation Trend</span>
        <a href="<?= e($base) ?>/deviation" class="small text-accent">View deviations →</a>
      </div>
      <div class="p-3">
        <?php if (empty($deviationTrend)): ?>
          <p class="text-muted mb-0 small">No deviation data yet.</p>
        <?php else: ?>
          <?php foreach (array_reverse($deviationTrend) as $r):
            $pct = (int)round(((int)$r['count'] / $devMax) * 100);
          ?>
          <div class="analytics-bar-row">
            <div class="analytics-bar-label" title="<?= e($r['period']) ?>"><?= e($r['period']) ?></div>
            <div class="analytics-bar-track"><div class="analytics-bar-fill" style="width:<?= $pct ?>%"></div></div>
            <div class="analytics-bar-value"><?= (int)$r['count'] ?></div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
      <div class="table-responsive border-top">
        <table class="table mb-0" style="font-size:0.83rem">
          <thead><tr><th>Period</th><th class="text-end">Count</th></tr></thead>
          <tbody>
          <?php foreach ($deviationTrend as $r): ?>
            <tr><td><?= e($r['period']) ?></td><td class="text-end"><?= (int)$r['count'] ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="table-card h-100">
      <div class="card-header d-flex align-items-center justify-content-between">
        <span><i class="bi bi-wrench me-2"></i>CAPA by Status</span>
        <a href="<?= e($base) ?>/capa" class="small text-accent">View CAPAs →</a>
      </div>
      <div class="p-3">
        <?php if (empty($capaStatus)): ?>
          <p class="text-muted mb-0 small">No CAPA data yet.</p>
        <?php else: ?>
          <?php foreach ($capaStatus as $r):
            $pct = (int)round(((int)$r['count'] / $capaMax) * 100);
            $fillClass = in_array(strtolower((string)$r['status']), ['open','in_progress','pending'], true) ? 'is-warn' : '';
          ?>
          <div class="analytics-bar-row">
            <div class="analytics-bar-label" title="<?= e($r['status']) ?>"><?= e($r['status']) ?></div>
            <div class="analytics-bar-track"><div class="analytics-bar-fill <?= $fillClass ?>" style="width:<?= $pct ?>%"></div></div>
            <div class="analytics-bar-value"><?= (int)$r['count'] ?></div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
      <div class="table-responsive border-top">
        <table class="table mb-0" style="font-size:0.83rem">
          <thead><tr><th>Status</th><th class="text-end">Count</th></tr></thead>
          <tbody>
          <?php foreach ($capaStatus as $r): ?>
            <tr><td><?= e($r['status']) ?></td><td class="text-end"><?= (int)$r['count'] ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mt-1">
  <div class="col-lg-6">
    <div class="table-card h-100">
      <div class="card-header d-flex align-items-center justify-content-between">
        <span><i class="bi bi-boxes me-2"></i>Stock Risk by Status</span>
        <a href="<?= e($base) ?>/batch" class="small text-accent">View stock →</a>
      </div>
      <div class="table-responsive">
        <table class="table mb-0" style="font-size:0.83rem">
          <thead><tr><th>Status</th><th class="text-end">Batches</th><th class="text-end">Qty</th></tr></thead>
          <tbody>
          <?php if (empty($stockRisk)): ?>
            <tr><td colspan="3" class="text-muted text-center py-4">No stock risk rows.</td></tr>
          <?php else: foreach ($stockRisk as $r): ?>
            <tr>
              <td><?= e($r['status']) ?></td>
              <td class="text-end"><?= (int)$r['batches'] ?></td>
              <td class="text-end"><?= number_format((float)$r['qty'], 2) ?></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="table-card h-100">
      <div class="card-header d-flex align-items-center justify-content-between">
        <span><i class="bi bi-mortarboard me-2"></i>Training by Status</span>
        <a href="<?= e($base) ?>/training-matrix" class="small text-accent">View training →</a>
      </div>
      <div class="p-3">
        <?php if (empty($trainingStatus)): ?>
          <p class="text-muted mb-0 small">No training data yet.</p>
        <?php else: ?>
          <?php foreach ($trainingStatus as $r):
            $pct = (int)round(((int)$r['count'] / $trainMax) * 100);
            $fillClass = (stripos((string)$r['status'], 'overdue') !== false || strtolower((string)$r['status']) === 'pending') ? 'is-danger' : '';
          ?>
          <div class="analytics-bar-row">
            <div class="analytics-bar-label" title="<?= e($r['status']) ?>"><?= e($r['status']) ?></div>
            <div class="analytics-bar-track"><div class="analytics-bar-fill <?= $fillClass ?>" style="width:<?= $pct ?>%"></div></div>
            <div class="analytics-bar-value"><?= (int)$r['count'] ?></div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
      <div class="table-responsive border-top">
        <table class="table mb-0" style="font-size:0.83rem">
          <thead><tr><th>Status</th><th class="text-end">Count</th></tr></thead>
          <tbody>
          <?php foreach ($trainingStatus as $r): ?>
            <tr><td><?= e($r['status']) ?></td><td class="text-end"><?= (int)$r['count'] ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="table-card mt-3">
  <div class="card-header d-flex align-items-center justify-content-between">
    <span><i class="bi bi-percent me-2"></i>VAT by Period</span>
    <a href="<?= e($base) ?>/accounts" class="small text-accent">Accounts →</a>
  </div>
  <div class="table-responsive">
    <table class="table mb-0" style="font-size:0.83rem">
      <thead><tr><th>Period</th><th>Source</th><th class="text-end">VAT</th><th class="text-end">Gross</th></tr></thead>
      <tbody>
      <?php if (empty($vatPeriod)): ?>
        <tr><td colspan="4" class="text-muted text-center py-4">No VAT rows.</td></tr>
      <?php else: foreach ($vatPeriod as $r): ?>
        <tr>
          <td><?= e($r['period']) ?></td>
          <td><?= e($r['source']) ?></td>
          <td class="text-end">£<?= number_format((float)$r['vat_amount'], 2) ?></td>
          <td class="text-end">£<?= number_format((float)$r['gross_amount'], 2) ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="table-card mt-3">
  <div class="card-header"><i class="bi bi-clock-history me-2"></i>Saved Snapshots</div>
  <div class="table-responsive">
    <table class="table mb-0" style="font-size:0.83rem">
      <thead><tr><th>Date</th><th>Created</th><th>By</th></tr></thead>
      <tbody>
      <?php if (empty($snapshots)): ?>
        <tr><td colspan="3" class="text-muted text-center py-4">No snapshots saved yet.</td></tr>
      <?php else: foreach ($snapshots as $s): ?>
        <tr>
          <td><?= e($s['snapshot_date']) ?></td>
          <td><?= e($s['created_at']) ?></td>
          <td><?= e($s['created_by_name'] ?: '—') ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
