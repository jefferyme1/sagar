<div class="page-header">
    <div><h1><i class="bi bi-clipboard2-pulse me-2"></i>Open QMS Summary</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/report">Reports</a></li>
        <li class="breadcrumb-item active">Open QMS</li>
    </ol></nav></div>
    <a href="<?= \App\Core\Url::base() ?>/report/open-qms?export=csv" class="btn btn-outline-success"><i class="bi bi-download me-1"></i>Export CSV</a>
</div>
<div class="row g-3 mb-4">
    <div class="col-sm-3"><div class="stat-card"><div class="stat-value"><?= (int)($counts['deviations'] ?? 0) ?></div><div class="stat-label">Open deviations</div></div></div>
    <div class="col-sm-3"><div class="stat-card"><div class="stat-value"><?= (int)($counts['capas'] ?? 0) ?></div><div class="stat-label">Open CAPAs</div></div></div>
    <div class="col-sm-3"><div class="stat-card"><div class="stat-value"><?= (int)($counts['complaints'] ?? 0) ?></div><div class="stat-label">Open complaints</div></div></div>
    <div class="col-sm-3"><div class="stat-card"><div class="stat-value"><?= (int)($counts['recalls'] ?? 0) ?></div><div class="stat-label">Open recalls</div></div></div>
</div>
<div class="table-card"><div class="card-header"><span><?= count($rows) ?> open record<?= count($rows)!==1?'s':'' ?></span></div>
<div class="table-responsive"><table class="table sortable-table" style="font-size:0.83rem;">
<thead><tr><th>Kind</th><th>Ref</th><th>Title</th><th>Status</th><th>Event date</th></tr></thead>
<tbody>
<?php if (empty($rows)): ?><tr><td colspan="5" class="text-center text-muted py-4">No open QMS records.</td></tr>
<?php else: foreach ($rows as $r): ?>
<tr><td><?= e(ucfirst($r['kind'])) ?></td><td><?= e($r['ref']) ?></td><td><?= e($r['title'] ?? '—') ?></td><td><?= e($r['status']) ?></td><td><?= e($r['event_date'] ?? '—') ?></td></tr>
<?php endforeach; endif; ?>
</tbody></table></div></div>
