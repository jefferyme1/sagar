<div class="page-header">
    <div><h1><i class="bi bi-briefcase me-2"></i>Inspection Readiness Snapshot</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/report">Reports</a></li>
        <li class="breadcrumb-item active">Inspection Readiness</li>
    </ol></nav></div>
    <a href="<?= \App\Core\Url::base() ?>/report/inspection-readiness?export=csv" class="btn btn-outline-success"><i class="bi bi-download me-1"></i>Export CSV</a>
</div>
<div class="row g-3 mb-4">
    <div class="col-sm-3"><div class="stat-card"><div class="stat-value"><?= (int)($gapCounts['total'] ?? 0) ?></div><div class="stat-label">Gap analyses</div></div></div>
    <div class="col-sm-3"><div class="stat-card"><div class="stat-value"><?= (int)($gapCounts['ready'] ?? 0) ?></div><div class="stat-label">Inspection ready</div></div></div>
    <div class="col-sm-3"><div class="stat-card"><div class="stat-value"><?= (int)($packCounts['total'] ?? 0) ?></div><div class="stat-label">Inspection packs</div></div></div>
    <div class="col-sm-3"><div class="stat-card"><div class="stat-value"><?= (int)($packCounts['issued'] ?? 0) ?></div><div class="stat-label">Packs issued</div></div></div>
</div>
<div class="row g-3">
<div class="col-lg-6"><div class="table-card"><div class="card-header"><span>GDP gap analyses</span></div>
<div class="table-responsive"><table class="table" style="font-size:0.83rem;"><thead><tr><th>#</th><th>Date</th><th>Overall</th><th>G/A/R</th><th>Status</th></tr></thead><tbody>
<?php if (empty($gapRows)): ?><tr><td colspan="5" class="text-muted text-center py-3">None</td></tr>
<?php else: foreach ($gapRows as $r): ?>
<tr><td><?= e($r['analysis_number']) ?></td><td><?= e($r['assessment_date']) ?></td><td><?= e($r['overall_status']) ?></td><td><?= (int)$r['green_count'] ?>/<?= (int)$r['amber_count'] ?>/<?= (int)$r['red_count'] ?></td><td><?= e($r['status']) ?></td></tr>
<?php endforeach; endif; ?>
</tbody></table></div></div></div>
<div class="col-lg-6"><div class="table-card"><div class="card-header"><span>Inspection report packs</span></div>
<div class="table-responsive"><table class="table" style="font-size:0.83rem;"><thead><tr><th>#</th><th>Title</th><th>Status</th><th>Context</th></tr></thead><tbody>
<?php if (empty($packRows)): ?><tr><td colspan="4" class="text-muted text-center py-3">None</td></tr>
<?php else: foreach ($packRows as $r): ?>
<tr><td><?= e($r['pack_number']) ?></td><td><?= e($r['title']) ?></td><td><?= e($r['status']) ?></td><td><?= e($r['inspection_context'] ?? '—') ?></td></tr>
<?php endforeach; endif; ?>
</tbody></table></div></div></div>
</div>
