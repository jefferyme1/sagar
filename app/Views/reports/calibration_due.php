<div class="page-header">
    <div><h1><i class="bi bi-speedometer2 me-2"></i>Calibration Due (60 days)</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/report">Reports</a></li>
        <li class="breadcrumb-item active">Calibration Due</li>
    </ol></nav></div>
    <a href="<?= \App\Core\Url::base() ?>/report/calibration-due?export=csv" class="btn btn-outline-success"><i class="bi bi-download me-1"></i>Export CSV</a>
</div>
<div class="table-card"><div class="card-header"><span><?= count($rows) ?> certificate<?= count($rows)!==1?'s':'' ?></span></div>
<div class="table-responsive"><table class="table sortable-table" style="font-size:0.83rem;">
<thead><tr><th>Asset</th><th>Next due</th><th>Last cal</th><th>Result</th><th>Site</th><th>Contractor</th></tr></thead>
<tbody>
<?php if (empty($rows)): ?><tr><td colspan="6" class="text-center text-muted py-4">No calibrations due within 60 days.</td></tr>
<?php else: foreach ($rows as $r): ?>
<tr><td><strong><?= e($r['asset_tag'] ?? '—') ?></strong> <?= e($r['asset_name'] ?? '') ?></td><td><?= e($r['next_due_date']) ?></td><td><?= e($r['calibration_date']) ?></td><td><?= e($r['result']) ?></td><td><?= e($r['site_name'] ?? '—') ?></td><td><?= e($r['contractor_name'] ?? '—') ?></td></tr>
<?php endforeach; endif; ?>
</tbody></table></div></div>
