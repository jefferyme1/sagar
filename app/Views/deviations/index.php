<?php
$typeBadge = [
    'temperature_excursion' => '<span class="badge bg-info">Temp Excursion</span>',
    'dispatch_error' => '<span class="badge bg-warning text-dark">Dispatch Error</span>',
    'documentation' => '<span class="badge bg-secondary">Documentation</span>',
    'product_quality' => '<span class="badge bg-danger">Product Quality</span>',
    'equipment' => '<span class="badge bg-dark">Equipment</span>',
    'premises' => '<span class="badge bg-secondary">Premises</span>',
    'supplier' => '<span class="badge bg-primary">Supplier</span>',
    'customer_complaint' => '<span class="badge bg-info">Customer Complaint</span>',
    'other' => '<span class="badge bg-light text-dark border">Other</span>',
];
$severityBadge = [
    'minor' => '<span class="badge bg-success">Minor</span>',
    'major' => '<span class="badge bg-warning text-dark">Major</span>',
    'critical' => '<span class="badge bg-danger">Critical</span>',
];
$statusBadge = [
    'open' => '<span class="badge bg-secondary">Open</span>',
    'under_investigation' => '<span class="badge bg-info">Under Investigation</span>',
    'pending_capa' => '<span class="badge bg-warning text-dark">Pending CAPA</span>',
    'closed' => '<span class="badge bg-success">Closed</span>',
    'void' => '<span class="badge bg-dark">Void</span>',
];
function ukDateDev(?string $d): string { if (!$d || $d==='0000-00-00') return '—'; try { return (new DateTime($d))->format('d/m/Y'); } catch(Exception $e){ return htmlspecialchars($d);} }
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-exclamation-triangle me-2"></i>Deviations</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li>
        <li class="breadcrumb-item active">Deviations</li>
    </ol></nav>
    <p class="text-muted mb-0" style="font-size:0.82rem;">Anything that went wrong — links to Product, Batch, Dispatch, Temperature, and CAPA. Every deviation must have immediate action + root cause + impact assessment per GDP.</p>
    </div>
    <div class="d-flex gap-2">
        <?php if (hasAccess('deviations','create')): ?>
        <a href="<?= \App\Core\Url::base() ?>/deviation/create" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>New Deviation</a>
        <?php endif; ?>
        <a href="<?= \App\Core\Url::base() ?>/deviation?<?= http_build_query(array_filter(['q'=>$q,'type'=>$type,'severity'=>$severity,'status'=>$status,'date_from'=>$dateFrom,'date_to'=>$dateTo,'export'=>'csv'])) ?>" class="btn btn-outline-success"><i class="bi bi-download me-1"></i>Export CSV</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-md-2"><div class="stat-card"><div class="stat-icon bg-primary-soft"><i class="bi bi-exclamation-triangle"></i></div><div><div class="stat-value"><?= (int)$kpis['total'] ?></div><div class="stat-label">Total Deviations</div></div></div></div>
    <div class="col-sm-6 col-md-2"><div class="stat-card"><div class="stat-icon bg-secondary-soft"><i class="bi bi-file-earmark-text"></i></div><div><div class="stat-value"><?= (int)$kpis['open'] ?></div><div class="stat-label">Open</div></div></div></div>
    <div class="col-sm-6 col-md-2"><div class="stat-card"><div class="stat-icon bg-info-soft"><i class="bi bi-search"></i></div><div><div class="stat-value"><?= (int)$kpis['under_investigation'] ?></div><div class="stat-label">Under Investigation</div></div></div></div>
    <div class="col-sm-6 col-md-3"><div class="stat-card"><div class="stat-icon bg-warning-soft"><i class="bi bi-hourglass-split"></i></div><div><div class="stat-value"><?= (int)$kpis['pending_capa'] ?></div><div class="stat-label">Pending CAPA</div></div></div></div>
    <div class="col-sm-6 col-md-3"><div class="stat-card"><div class="stat-icon bg-danger-soft"><i class="bi bi-exclamation-octagon"></i></div><div><div class="stat-value" style="<?= (int)$kpis['critical']>0?'color:#c0392b;':'' ?>"><?= (int)$kpis['critical'] ?></div><div class="stat-label">Critical (Open)</div></div></div></div>
</div>

<div class="filter-bar">
    <form method="GET" action="<?= \App\Core\Url::base() ?>/deviation" class="row g-2 align-items-end">
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Search</label>
            <div class="input-group input-group-sm"><span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="text" class="form-control" name="q" placeholder="Number, title, batch..." value="<?= e($q) ?>"></div>
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Type</label>
            <select class="form-select form-select-sm" name="type">
                <option value="">All Types</option>
                <?php foreach (\App\Models\Deviation::TYPES as $val=>$label): ?><option value="<?= $val ?>" <?= $type===$val?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Severity</label>
            <select class="form-select form-select-sm" name="severity">
                <option value="">All</option>
                <option value="minor" <?= $severity==='minor'?'selected':'' ?>>Minor</option>
                <option value="major" <?= $severity==='major'?'selected':'' ?>>Major</option>
                <option value="critical" <?= $severity==='critical'?'selected':'' ?>>Critical</option>
            </select>
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Status</label>
            <select class="form-select form-select-sm" name="status">
                <option value="">All Statuses</option>
                <?php foreach (\App\Models\Deviation::STATUSES as $val=>$label): ?><option value="<?= $val ?>" <?= $status===$val?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-filter me-1"></i>Filter</button>
            <?php if ($q || $type || $severity || $status || $dateFrom || $dateTo): ?>
            <a href="<?= \App\Core\Url::base() ?>/deviation" class="btn btn-outline-secondary btn-sm ms-1"><i class="bi bi-x-circle me-1"></i>Clear</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="table-card">
    <div class="card-header"><span><i class="bi bi-exclamation-triangle me-2"></i><?= $total ?> Deviation<?= $total!==1?'s':'' ?></span></div>
    <div class="table-responsive">
        <table class="table sortable-table" style="font-size:0.83rem;">
            <thead><tr><th>Deviation #</th><th>Title</th><th>Date</th><th>Type</th><th>Severity</th><th>Site</th><th>Product/Batch</th><th>Status</th><th style="width:120px;">Actions</th></tr></thead>
            <tbody>
            <?php if (empty($deviations)): ?>
            <tr><td colspan="9" class="text-center text-muted py-5"><i class="bi bi-exclamation-triangle display-6 d-block mb-2 opacity-25"></i>No deviations found.</td></tr>
            <?php else: ?>
            <?php foreach ($deviations as $dev): ?>
            <tr class="<?= $dev['severity']==='critical' && $dev['status']!=='closed' ? 'table-danger' : ($dev['severity']==='major' && $dev['status']!=='closed' ? 'table-warning' : '') ?>">
                <td><a href="<?= \App\Core\Url::base() ?>/deviation/<?= $dev['id'] ?>" class="fw-semibold text-decoration-none" style="color:#1a3c5e;"><?= e($dev['deviation_number']) ?></a></td>
                <td>
                    <div class="fw-semibold"><?= e($dev['title']) ?></div>
                    <div class="text-muted" style="font-size:0.72rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:250px;"><?= e(substr($dev['description'],0,80)) ?>...</div>
                </td>
                <td><?= ukDateDev($dev['deviation_date']) ?></td>
                <td><?= $typeBadge[$dev['deviation_type']] ?? e($dev['deviation_type']) ?></td>
                <td><?= $severityBadge[$dev['severity']] ?? e($dev['severity']) ?></td>
                <td><?= e($dev['site_name'] ?? '—') ?></td>
                <td>
                    <?php if (!empty($dev['product_name'])): ?><div><?= e($dev['product_name']) ?></div><?php endif; ?>
                    <?php if (!empty($dev['batch_number'])): ?><div class="text-muted" style="font-size:0.72rem;"><?= e($dev['batch_number']) ?></div><?php endif; ?>
                    <?php if (empty($dev['product_name']) && empty($dev['batch_number'])): ?>—<?php endif; ?>
                </td>
                <td><?= $statusBadge[$dev['status']] ?? e($dev['status']) ?></td>
                <td>
                    <div class="d-flex gap-1">
                        <a href="<?= \App\Core\Url::base() ?>/deviation/<?= $dev['id'] ?>" class="btn btn-sm btn-outline-primary" title="View"><i class="bi bi-eye"></i></a>
                        <?php if (hasAccess('deviations','edit') && !in_array($dev['status'],['closed','void'])): ?>
                        <a href="<?= \App\Core\Url::base() ?>/deviation/<?= $dev['id'] ?>/edit" class="btn btn-sm btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
                        <?php endif; ?>
                        <?php if (hasAccess('deviations','void') && $dev['status'] !== 'void'): ?>
                        <?php $moduleSlug='deviations'; $recordId=(int)$dev['id']; $recordLabel=$dev['deviation_number']; $voidButtonRequiredAction='void'; require __DIR__.'/../partials/void_button.php'; unset($voidButtonRequiredAction); ?>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pag['total_pages'] > 1): ?>
    <div class="d-flex align-items-center justify-content-between px-3 py-3 border-top">
        <div style="font-size:0.8rem;color:#6c757d;">Showing <?= $pag['offset']+1 ?>–<?= min($pag['offset']+$perPage,$total) ?> of <?= $total ?></div>
        <nav><ul class="pagination mb-0 pagination-sm">
            <?php $qStr = http_build_query(array_filter(['q'=>$q,'type'=>$type,'severity'=>$severity,'status'=>$status,'date_from'=>$dateFrom,'date_to'=>$dateTo])); $qStr=$qStr?'&'.$qStr:''; ?>
            <li class="page-item <?= $page<=1?'disabled':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/deviation?page=<?= $page-1 ?><?= $qStr?('&'.$qStr):'' ?>"><i class="bi bi-chevron-left"></i></a></li>
            <?php for ($p2=max(1,$page-2); $p2<=min($pag['total_pages'],$page+2); $p2++): ?><li class="page-item <?= $p2===$page?'active':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/deviation?page=<?= $p2 ?><?= $qStr?('&'.$qStr):'' ?>"><?= $p2 ?></a></li><?php endfor; ?>
            <li class="page-item <?= $page>=$pag['total_pages']?'disabled':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/deviation?page=<?= $page+1 ?><?= $qStr?('&'.$qStr):'' ?>"><i class="bi bi-chevron-right"></i></a></li>
        </ul></nav>
    </div>
    <?php endif; ?>
</div>
