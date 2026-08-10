<div class="page-header">
    <div><h1><i class="bi bi-graph-up me-2"></i>Temperature Compliance (30 days)</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/report">Reports</a></li>
        <li class="breadcrumb-item active">Temperature Compliance</li>
    </ol></nav></div>
    <a href="<?= \App\Core\Url::base() ?>/report/temperature-compliance?export=csv" class="btn btn-outline-success"><i class="bi bi-download me-1"></i>Export CSV</a>
</div>
<div class="row g-3 mb-4">
    <div class="col-sm-3"><div class="stat-card"><div class="stat-value"><?= (int)($summary['total_logs'] ?? 0) ?></div><div class="stat-label">Logs (30d)</div></div></div>
    <div class="col-sm-3"><div class="stat-card"><div class="stat-value"><?= (int)($summary['oor_logs'] ?? 0) ?></div><div class="stat-label">Out of range</div></div></div>
    <div class="col-sm-3"><div class="stat-card"><div class="stat-value"><?= (int)($summary['in_range'] ?? 0) ?></div><div class="stat-label">In range</div></div></div>
    <div class="col-sm-3"><div class="stat-card"><div class="stat-value"><?= $summary['compliance_pct'] !== null ? e($summary['compliance_pct']).'%' : '—' ?></div><div class="stat-label">Compliance %</div></div></div>
</div>
<div class="table-card"><div class="card-header"><span><?= count($rows) ?> out-of-range log<?= count($rows)!==1?'s':'' ?></span></div>
<div class="table-responsive"><table class="table sortable-table" style="font-size:0.83rem;">
<thead><tr><th>Date</th><th>Time</th><th>Location</th><th>Temp °C</th><th>Notes</th><th>Site</th><th>By</th></tr></thead>
<tbody>
<?php if (empty($rows)): ?><tr><td colspan="7" class="text-center text-muted py-4">No out-of-range logs in the last 30 days.</td></tr>
<?php else: foreach ($rows as $r): ?>
<tr class="table-warning"><td><?= e($r['log_date']) ?></td><td><?= e($r['log_time']) ?></td><td><?= e($r['location_label'] ?: $r['location']) ?></td><td><?= e($r['temp_celsius']) ?></td><td><?= e($r['deviation_notes'] ?? '—') ?></td><td><?= e($r['site_name'] ?? '—') ?></td><td><?= e($r['recorded_by_name'] ?? '—') ?></td></tr>
<?php endforeach; endif; ?>
</tbody></table></div></div>
