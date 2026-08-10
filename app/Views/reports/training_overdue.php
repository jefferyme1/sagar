<div class="page-header">
    <div><h1><i class="bi bi-mortarboard me-2"></i>Training Overdue</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/report">Reports</a></li>
        <li class="breadcrumb-item active">Training Overdue</li>
    </ol></nav></div>
    <a href="<?= \App\Core\Url::base() ?>/report/training-overdue?export=csv" class="btn btn-outline-success"><i class="bi bi-download me-1"></i>Export CSV</a>
</div>
<div class="table-card"><div class="card-header"><span><?= count($rows) ?> overdue row<?= count($rows)!==1?'s':'' ?></span></div>
<div class="table-responsive"><table class="table sortable-table" style="font-size:0.83rem;">
<thead><tr><th>User</th><th>Training</th><th>Due</th><th>Status</th><th>Role</th><th>Site</th></tr></thead>
<tbody>
<?php if (empty($rows)): ?><tr><td colspan="6" class="text-center text-muted py-4">No overdue training.</td></tr>
<?php else: foreach ($rows as $r): ?>
<tr><td><?= e($r['user_name'] ?? '—') ?></td><td><?= e($r['training_title']) ?></td><td><?= e($r['due_date'] ?? '—') ?></td><td><?= e($r['status']) ?></td><td><?= e($r['role_snapshot'] ?? '—') ?></td><td><?= e($r['site_name'] ?? '—') ?></td></tr>
<?php endforeach; endif; ?>
</tbody></table></div></div>
