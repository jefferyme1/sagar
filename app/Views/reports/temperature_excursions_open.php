<div class="page-header">
    <div><h1><i class="bi bi-thermometer-high me-2"></i>Temperature Excursions Open</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/report">Reports</a></li>
        <li class="breadcrumb-item active">TE Open</li>
    </ol></nav></div>
    <a href="<?= \App\Core\Url::base() ?>/report/temperature-excursions-open?export=csv" class="btn btn-outline-success"><i class="bi bi-download me-1"></i>Export CSV</a>
</div>
<div class="table-card"><div class="card-header"><span><?= count($rows) ?> open excursion<?= count($rows)!==1?'s':'' ?></span></div>
<div class="table-responsive"><table class="table sortable-table" style="font-size:0.83rem;">
<thead><tr><th>#</th><th>Area / equipment</th><th>Status</th><th>Detected</th><th>Min °C</th><th>Max °C</th><th>Disposition</th><th>Site</th></tr></thead>
<tbody>
<?php if (empty($rows)): ?><tr><td colspan="8" class="text-center text-muted py-4">No open temperature excursions.</td></tr>
<?php else: foreach ($rows as $r): ?>
<tr><td><a href="<?= \App\Core\Url::base() ?>/temperature-excursion/<?= (int)$r['id'] ?>"><?= e($r['excursion_number']) ?></a></td><td><?= e($r['area_equipment']) ?></td><td><?= e($r['status']) ?></td><td><?= e($r['detected_at']) ?></td><td><?= e($r['min_temp']) ?></td><td><?= e($r['max_temp']) ?></td><td><?= e($r['disposition']) ?></td><td><?= e($r['site_name'] ?? '—') ?></td></tr>
<?php endforeach; endif; ?>
</tbody></table></div></div>
