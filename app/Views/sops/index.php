<?php
$statusBadge = [
    'draft' => '<span class="badge bg-secondary">Draft</span>',
    'under_review' => '<span class="badge bg-warning text-dark">Under Review</span>',
    'approved' => '<span class="badge bg-primary">Approved</span>',
    'effective' => '<span class="badge bg-success">Effective</span>',
    'superseded' => '<span class="badge bg-dark">Superseded</span>',
    'void' => '<span class="badge bg-danger">Void</span>',
];
function ukDateSOP(?string $d): string { if (!$d || $d==='0000-00-00') return '—'; try { return (new DateTime($d))->format('d/m/Y'); } catch(Exception $e){ return htmlspecialchars($d);} }
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-file-earmark-text me-2"></i>SOPs</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li>
        <li class="breadcrumb-item active">SOPs</li>
    </ol></nav>
    <p class="text-muted mb-0" style="font-size:0.82rem;">Central controlled SOP library with version control — updating an SOP should trigger change control, role review, and read-and-sign tasks per 07-gdp-compliance.md §7.1</p>
    </div>
    <div class="d-flex gap-2">
        <?php if (hasAccess('sops','create')): ?>
        <a href="<?= \App\Core\Url::base() ?>/sop/import" class="btn btn-outline-primary"><i class="bi bi-upload me-1"></i>Historic Import</a>
        <a href="<?= \App\Core\Url::base() ?>/sop/create" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>New SOP</a>
        <?php endif; ?>
        <a href="<?= \App\Core\Url::base() ?>/sop?<?= http_build_query(array_filter(['q'=>$q,'status'=>$status,'site_id'=>$site_id,'export'=>'csv'])) ?>" class="btn btn-outline-success"><i class="bi bi-download me-1"></i>Export CSV</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-md-2"><div class="stat-card"><div class="stat-icon bg-primary-soft"><i class="bi bi-file-earmark-text"></i></div><div><div class="stat-value"><?= (int)$kpis['total'] ?></div><div class="stat-label">Total SOPs</div></div></div></div>
    <div class="col-sm-6 col-md-2"><div class="stat-card"><div class="stat-icon bg-success-soft"><i class="bi bi-check-circle"></i></div><div><div class="stat-value"><?= (int)$kpis['effective'] ?></div><div class="stat-label">Effective</div></div></div></div>
    <div class="col-sm-6 col-md-2"><div class="stat-card"><div class="stat-icon bg-warning-soft"><i class="bi bi-hourglass-split"></i></div><div><div class="stat-value"><?= (int)$kpis['under_review'] ?></div><div class="stat-label">Under Review</div></div></div></div>
    <div class="col-sm-6 col-md-3"><div class="stat-card"><div class="stat-icon bg-danger-soft"><i class="bi bi-calendar-x"></i></div><div><div class="stat-value"><?= (int)$kpis['review_due'] ?></div><div class="stat-label">Review Due ≤30d</div></div></div></div>
    <div class="col-sm-6 col-md-3"><div class="stat-card"><div class="stat-icon bg-secondary-soft"><i class="bi bi-file-earmark"></i></div><div><div class="stat-value"><?= (int)$kpis['draft'] ?></div><div class="stat-label">Draft</div></div></div></div>
</div>

<div class="filter-bar">
    <form method="GET" action="<?= \App\Core\Url::base() ?>/sop" class="row g-2 align-items-end">
        <div class="col-sm-6 col-md-3"><label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Search</label><div class="input-group input-group-sm"><span class="input-group-text"><i class="bi bi-search"></i></span><input type="text" class="form-control" name="q" placeholder="SOP number, title..." value="<?= e($q) ?>"></div></div>
        <div class="col-sm-6 col-md-2"><label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Status</label><select class="form-select form-select-sm" name="status"><option value="">All</option><?php foreach (\App\Models\Sop::STATUSES as $val=>$label): ?><option value="<?= $val ?>" <?= $status===$val?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
        <div class="col-sm-6 col-md-2"><label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Site</label><select class="form-select form-select-sm" name="site_id"><option value="">All Sites</option><?php foreach (($sites ?? []) as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (string)$site_id === (string)$s['id'] ? 'selected' : '' ?>><?= e($s['site_name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-auto"><button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-filter me-1"></i>Filter</button><?php if ($q || $status || $site_id): ?><a href="<?= \App\Core\Url::base() ?>/sop" class="btn btn-outline-secondary btn-sm ms-1"><i class="bi bi-x-circle me-1"></i>Clear</a><?php endif; ?></div>
    </form>
</div>

<div class="table-card">
    <div class="card-header"><span><i class="bi bi-file-earmark-text me-2"></i><?= $total ?> SOP<?= $total!==1?'s':'' ?></span></div>
    <div class="table-responsive">
        <table class="table sortable-table" style="font-size:0.83rem;">
            <thead><tr><th>SOP #</th><th>Title</th><th>Version</th><th>Effective</th><th>Review Due</th><th>Site</th><th>Status</th><th style="width:120px;">Actions</th></tr></thead>
            <tbody>
            <?php if (empty($sops)): ?>
            <tr><td colspan="8" class="text-center text-muted py-5"><i class="bi bi-file-earmark-text display-6 d-block mb-2 opacity-25"></i>No SOPs found.</td></tr>
            <?php else: ?>
            <?php foreach ($sops as $sop): ?>
            <tr>
                <td><a href="<?= \App\Core\Url::base() ?>/sop/<?= $sop['id'] ?>" class="fw-semibold text-decoration-none" style="color:#1a3c5e;"><?= e($sop['sop_number']) ?></a></td>
                <td><div class="fw-semibold"><?= e($sop['title']) ?></div><div class="text-muted" style="font-size:0.72rem;">Author: <?= e($sop['author'] ?? '—') ?></div></td>
                <td><span class="badge bg-info"><?= e($sop['version']) ?></span></td>
                <td><?= ukDateSOP($sop['effective_date']) ?></td>
                <td><?= ukDateSOP($sop['review_date']) ?></td>
                <td><?= e($sop['site_name'] ?? $sop['applicable_site'] ?? '—') ?><?php if (!empty($sop['applicable_site']) && empty($sop['site_name'])): ?> <small class="text-muted">(<?= e($sop['applicable_site']) ?>)</small><?php endif; ?></td>
                <td><?= $statusBadge[$sop['status']] ?? e($sop['status']) ?></td>
                <td>
                    <div class="d-flex gap-1">
                        <a href="<?= \App\Core\Url::base() ?>/sop/<?= $sop['id'] ?>" class="btn btn-sm btn-outline-primary" title="View"><i class="bi bi-eye"></i></a>
                        <?php if (hasAccess('sops','edit') && !in_array($sop['status'],['superseded','void'])): ?>
                        <a href="<?= \App\Core\Url::base() ?>/sop/<?= $sop['id'] ?>/edit" class="btn btn-sm btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
                        <?php endif; ?>
                        <?php if (hasAccess('sops','void') && $sop['status'] !== 'void'): ?>
                        <?php $moduleSlug='sops'; $recordId=(int)$sop['id']; $recordLabel=$sop['sop_number']; $voidButtonRequiredAction='void'; require __DIR__.'/../partials/void_button.php'; unset($voidButtonRequiredAction); ?>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
