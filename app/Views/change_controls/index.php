<?php
$typeBadge = [
    'equipment' => '<span class="badge bg-primary">Equipment</span>',
    'premises' => '<span class="badge bg-info">Premises</span>',
    'process' => '<span class="badge bg-warning text-dark">Process</span>',
    'document' => '<span class="badge bg-secondary">Document</span>',
    'system' => '<span class="badge bg-dark">System</span>',
    'supplier' => '<span class="badge bg-info">Supplier</span>',
    'other' => '<span class="badge bg-light text-dark border">Other</span>',
];
$statusBadge = [
    'draft' => '<span class="badge bg-secondary">Draft</span>',
    'pending_approval' => '<span class="badge bg-warning text-dark">Pending Approval</span>',
    'approved' => '<span class="badge bg-primary">Approved</span>',
    'in_progress' => '<span class="badge bg-info">In Progress</span>',
    'completed' => '<span class="badge bg-success">Completed</span>',
    'closed' => '<span class="badge bg-success">Closed</span>',
    'void' => '<span class="badge bg-dark">Void</span>',
    'rejected' => '<span class="badge bg-danger">Rejected</span>',
];
function ukDateCC(?string $d): string { if (!$d || $d==='0000-00-00') return '—'; try { return (new DateTime($d))->format('d/m/Y'); } catch(Exception $e){ return htmlspecialchars($d);} }
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-arrow-repeat me-2"></i>Change Control</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li>
        <li class="breadcrumb-item active">Change Control</li>
    </ol></nav>
    <p class="text-muted mb-0" style="font-size:0.82rem;">Planned changes — new fridge workflow: Change Control → Site Profile → Fridge Asset → Contractor → Temp Mapping → Logger Calibration → Cold Chain SOP → Training → RP Approval → Fridge Active</p>
    </div>
    <div class="d-flex gap-2">
        <?php if (hasAccess('change_controls','create')): ?>
        <a href="<?= \App\Core\Url::base() ?>/change-control/create" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>New Change</a>
        <?php endif; ?>
        <a href="<?= \App\Core\Url::base() ?>/change-control?<?= http_build_query(array_filter(['q'=>$q,'type'=>$type,'status'=>$status,'export'=>'csv'])) ?>" class="btn btn-outline-success"><i class="bi bi-download me-1"></i>Export CSV</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-md-2"><div class="stat-card"><div class="stat-icon bg-primary-soft"><i class="bi bi-arrow-repeat"></i></div><div><div class="stat-value"><?= (int)$kpis['total'] ?></div><div class="stat-label">Total Changes</div></div></div></div>
    <div class="col-sm-6 col-md-2"><div class="stat-card"><div class="stat-icon bg-secondary-soft"><i class="bi bi-file-earmark-text"></i></div><div><div class="stat-value"><?= (int)$kpis['draft'] ?></div><div class="stat-label">Draft</div></div></div></div>
    <div class="col-sm-6 col-md-2"><div class="stat-card"><div class="stat-icon bg-warning-soft"><i class="bi bi-hourglass-split"></i></div><div><div class="stat-value"><?= (int)$kpis['pending_approval'] ?></div><div class="stat-label">Pending Approval</div></div></div></div>
    <div class="col-sm-6 col-md-3"><div class="stat-card"><div class="stat-icon bg-primary-soft"><i class="bi bi-check-circle"></i></div><div><div class="stat-value"><?= (int)$kpis['approved'] ?></div><div class="stat-label">Approved</div></div></div></div>
    <div class="col-sm-6 col-md-3"><div class="stat-card"><div class="stat-icon bg-success-soft"><i class="bi bi-check2-circle"></i></div><div><div class="stat-value"><?= (int)$kpis['completed'] ?></div><div class="stat-label">Completed</div></div></div></div>
</div>

<div class="filter-bar">
    <form method="GET" action="<?= \App\Core\Url::base() ?>/change-control" class="row g-2 align-items-end">
        <div class="col-sm-6 col-md-3"><label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Search</label><div class="input-group input-group-sm"><span class="input-group-text"><i class="bi bi-search"></i></span><input type="text" class="form-control" name="q" placeholder="Number, title..." value="<?= e($q) ?>"></div></div>
        <div class="col-sm-6 col-md-2"><label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Type</label><select class="form-select form-select-sm" name="type"><option value="">All Types</option><?php foreach (\App\Models\ChangeControl::TYPES as $val=>$label): ?><option value="<?= $val ?>" <?= $type===$val?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
        <div class="col-sm-6 col-md-2"><label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Status</label><select class="form-select form-select-sm" name="status"><option value="">All Statuses</option><?php foreach (\App\Models\ChangeControl::STATUSES as $val=>$label): ?><option value="<?= $val ?>" <?= $status===$val?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
        <div class="col-auto"><button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-filter me-1"></i>Filter</button><?php if ($q || $type || $status): ?><a href="<?= \App\Core\Url::base() ?>/change-control" class="btn btn-outline-secondary btn-sm ms-1"><i class="bi bi-x-circle me-1"></i>Clear</a><?php endif; ?></div>
    </form>
</div>

<div class="table-card">
    <div class="card-header"><span><i class="bi bi-arrow-repeat me-2"></i><?= $total ?> Change Control<?= $total!==1?'s':'' ?></span></div>
    <div class="table-responsive">
        <table class="table sortable-table" style="font-size:0.83rem;">
            <thead><tr><th>Change #</th><th>Title</th><th>Type</th><th>Risk</th><th>Site</th><th>Site Impact</th><th>Status</th><th style="width:120px;">Actions</th></tr></thead>
            <tbody>
            <?php if (empty($changeControls)): ?>
            <tr><td colspan="8" class="text-center text-muted py-5"><i class="bi bi-arrow-repeat display-6 d-block mb-2 opacity-25"></i>No change controls found.</td></tr>
            <?php else: ?>
            <?php foreach ($changeControls as $cc): ?>
            <tr>
                <td><a href="<?= \App\Core\Url::base() ?>/change-control/<?= $cc['id'] ?>" class="fw-semibold text-decoration-none" style="color:#1a3c5e;"><?= e($cc['change_number']) ?></a></td>
                <td><div class="fw-semibold"><?= e($cc['title']) ?></div><div class="text-muted" style="font-size:0.72rem;max-width:250px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= e(substr($cc['description'],0,80)) ?>...</div></td>
                <td><?= $typeBadge[$cc['change_type']] ?? e($cc['change_type']) ?></td>
                <td><span class="badge bg-<?= $cc['risk_rating']==='critical'?'danger':($cc['risk_rating']==='high'?'warning text-dark':'secondary') ?>"><?= ucfirst(e($cc['risk_rating'])) ?></span></td>
                <td><?= e($cc['site_name'] ?? '—') ?></td>
                <td><?= e($cc['site_impact'] ?? '—') ?></td>
                <td><?= $statusBadge[$cc['status']] ?? e($cc['status']) ?></td>
                <td>
                    <div class="d-flex gap-1">
                        <a href="<?= \App\Core\Url::base() ?>/change-control/<?= $cc['id'] ?>" class="btn btn-sm btn-outline-primary" title="View"><i class="bi bi-eye"></i></a>
                        <?php if (hasAccess('change_controls','edit') && !in_array($cc['status'],['closed','void'])): ?>
                        <a href="<?= \App\Core\Url::base() ?>/change-control/<?= $cc['id'] ?>/edit" class="btn btn-sm btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
                        <?php endif; ?>
                        <?php if (hasAccess('change_controls','void') && $cc['status'] !== 'void'): ?>
                        <?php $moduleSlug='change_controls'; $recordId=(int)$cc['id']; $recordLabel=$cc['change_number']; $voidButtonRequiredAction='void'; require __DIR__.'/../partials/void_button.php'; unset($voidButtonRequiredAction); ?>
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
