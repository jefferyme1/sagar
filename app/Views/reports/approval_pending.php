<div class="page-header">
    <div><h1><i class="bi bi-person-check me-2"></i>Supplier / Customer Approval Pending</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/report">Reports</a></li>
        <li class="breadcrumb-item active">Approval Pending</li>
    </ol></nav></div>
    <a href="<?= \App\Core\Url::base() ?>/report/approval-pending?export=csv" class="btn btn-outline-success"><i class="bi bi-download me-1"></i>Export CSV</a>
</div>
<div class="table-card"><div class="card-header"><span><?= count($rows) ?> pending part<?= count($rows)!==1?'ies':'y' ?></span></div>
<div class="table-responsive"><table class="table sortable-table" style="font-size:0.83rem;">
<thead><tr><th>Type</th><th>Name</th><th>Approval</th><th>Risk</th><th>Status</th></tr></thead>
<tbody>
<?php if (empty($rows)): ?><tr><td colspan="5" class="text-center text-muted py-4">No pending approvals.</td></tr>
<?php else: foreach ($rows as $r): ?>
<tr><td><?= e(ucfirst($r['party_type'])) ?></td><td><?= e($r['name']) ?></td><td><?= e($r['approval_status']) ?></td><td><?= e($r['risk_level'] ?? '—') ?></td><td><?= e($r['status'] ?? '—') ?></td></tr>
<?php endforeach; endif; ?>
</tbody></table></div></div>
