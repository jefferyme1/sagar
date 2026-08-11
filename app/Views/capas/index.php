<?php
$sourceBadge = [
    'deviation' => '<span class="badge bg-warning text-dark">Deviation</span>',
    'supplier_audit' => '<span class="badge bg-info">Supplier Audit</span>',
    'complaint' => '<span class="badge bg-danger">Complaint</span>',
    'inspection' => '<span class="badge bg-primary">Inspection</span>',
    'recall' => '<span class="badge bg-dark">Recall</span>',
    'other' => '<span class="badge bg-light text-dark border">Other</span>',
];
$statusBadge = [
    'open' => '<span class="badge bg-secondary">Open</span>',
    'in_progress' => '<span class="badge bg-primary">In Progress</span>',
    'effectiveness_check' => '<span class="badge bg-info">Effectiveness Check</span>',
    'completed' => '<span class="badge bg-success">Completed</span>',
    'overdue' => '<span class="badge bg-danger">Overdue</span>',
    'closed' => '<span class="badge bg-success">Closed</span>',
    'void' => '<span class="badge bg-dark">Void</span>',
];
$priorityBadge = [
    'low' => '<span class="badge bg-success">Low</span>',
    'medium' => '<span class="badge bg-warning text-dark">Medium</span>',
    'high' => '<span class="badge bg-danger">High</span>',
    'critical' => '<span class="badge bg-dark">Critical</span>',
];
function ukDateCAPA(?string $d): string { if (!$d || $d==='0000-00-00') return '—'; try { return (new DateTime($d))->format('d/m/Y'); } catch(Exception $e){ return htmlspecialchars($d);} }
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-wrench me-2"></i>CAPA</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li>
        <li class="breadcrumb-item active">CAPA</li>
    </ol></nav>
    <p class="text-muted mb-0" style="font-size:0.82rem;">Corrective and Preventive Actions hub — links to Deviations, Audits, Complaints, Inspections, Recalls. Every CAPA must have root cause, corrective & preventive actions, owner, due date, effectiveness check.</p>
    </div>
    <div class="d-flex gap-2">
        <?php if (hasAccess('capas','create')): ?>
        <a href="<?= \App\Core\Url::base() ?>/capa/create" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>New CAPA</a>
        <?php endif; ?>
        <a href="<?= \App\Core\Url::base() ?>/capa?<?= http_build_query(array_filter(['q'=>$q,'source_type'=>$sourceType,'status'=>$status,'priority'=>$priority,'date_from'=>$dateFrom,'date_to'=>$dateTo,'export'=>'csv'])) ?>" class="btn btn-outline-success"><i class="bi bi-download me-1"></i>Export CSV</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-md-2"><div class="stat-card"><div class="stat-icon bg-primary-soft"><i class="bi bi-wrench"></i></div><div><div class="stat-value"><?= (int)$kpis['total'] ?></div><div class="stat-label">Total CAPAs</div></div></div></div>
    <div class="col-sm-6 col-md-2"><div class="stat-card"><div class="stat-icon bg-secondary-soft"><i class="bi bi-file-earmark-text"></i></div><div><div class="stat-value"><?= (int)$kpis['open'] ?></div><div class="stat-label">Open</div></div></div></div>
    <div class="col-sm-6 col-md-2"><div class="stat-card"><div class="stat-icon bg-primary-soft"><i class="bi bi-gear"></i></div><div><div class="stat-value"><?= (int)$kpis['in_progress'] ?></div><div class="stat-label">In Progress</div></div></div></div>
    <div class="col-sm-6 col-md-3"><div class="stat-card"><div class="stat-icon bg-danger-soft"><i class="bi bi-exclamation-octagon"></i></div><div><div class="stat-value" style="<?= (int)$kpis['overdue']>0?'color:#c0392b;':'' ?>"><?= (int)$kpis['overdue'] ?></div><div class="stat-label">Overdue</div></div></div></div>
    <div class="col-sm-6 col-md-3"><div class="stat-card"><div class="stat-icon bg-success-soft"><i class="bi bi-check2-circle"></i></div><div><div class="stat-value"><?= (int)$kpis['closed'] ?></div><div class="stat-label">Closed</div></div></div></div>
</div>

<div class="filter-bar">
    <form method="GET" action="<?= \App\Core\Url::base() ?>/capa" class="row g-2 align-items-end">
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Search</label>
            <div class="input-group input-group-sm"><span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="text" class="form-control" name="q" placeholder="Number, title..." value="<?= e($q) ?>"></div>
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Source</label>
            <select class="form-select form-select-sm" name="source_type">
                <option value="">All Sources</option>
                <?php foreach (\App\Models\Capa::SOURCE_TYPES as $val=>$label): ?><option value="<?= $val ?>" <?= $sourceType===$val?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Status</label>
            <select class="form-select form-select-sm" name="status">
                <option value="">All Statuses</option>
                <?php foreach (\App\Models\Capa::STATUSES as $val=>$label): ?><option value="<?= $val ?>" <?= $status===$val?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Priority</label>
            <select class="form-select form-select-sm" name="priority">
                <option value="">All</option>
                <option value="low" <?= $priority==='low'?'selected':'' ?>>Low</option>
                <option value="medium" <?= $priority==='medium'?'selected':'' ?>>Medium</option>
                <option value="high" <?= $priority==='high'?'selected':'' ?>>High</option>
                <option value="critical" <?= $priority==='critical'?'selected':'' ?>>Critical</option>
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-filter me-1"></i>Filter</button>
            <?php if ($q || $sourceType || $status || $priority || $dateFrom || $dateTo): ?>
            <a href="<?= \App\Core\Url::base() ?>/capa" class="btn btn-outline-secondary btn-sm ms-1"><i class="bi bi-x-circle me-1"></i>Clear</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="table-card">
    <div class="card-header"><span><i class="bi bi-wrench me-2"></i><?= $total ?> CAPA<?= $total!==1?'s':'' ?></span></div>
    <div class="table-responsive">
        <table class="table sortable-table" style="font-size:0.83rem;">
            <thead><tr><th>CAPA #</th><th>Title</th><th>Source</th><th>Site</th><th>Linked Deviation/Audit</th><th>Due Date</th><th>Priority</th><th>Status</th><th style="width:120px;">Actions</th></tr></thead>
            <tbody>
            <?php if (empty($capas)): ?>
            <tr><td colspan="9" class="text-center text-muted py-5"><i class="bi bi-wrench display-6 d-block mb-2 opacity-25"></i>No CAPAs found.</td></tr>
            <?php else: ?>
            <?php foreach ($capas as $c): ?>
            <tr class="<?= $c['priority']==='critical' && $c['status']!=='closed' ? 'table-danger' : ($c['status']==='overdue' ? 'table-danger' : '') ?>">
                <td><a href="<?= \App\Core\Url::base() ?>/capa/<?= $c['id'] ?>" class="fw-semibold text-decoration-none" style="color:#1a3c5e;"><?= e($c['capa_number']) ?></a></td>
                <td>
                    <div class="fw-semibold"><?= e($c['title']) ?></div>
                    <div class="text-muted" style="font-size:0.72rem;max-width:250px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= e(substr($c['description']??'',0,80)) ?>...</div>
                </td>
                <td><?= $sourceBadge[$c['source_type']] ?? e($c['source_type']) ?></td>
                <td><?= e($c['site_name'] ?? '—') ?></td>
                <td>
                    <?php if (!empty($c['deviation_number'])): ?><a href="<?= \App\Core\Url::base() ?>/deviation/<?= $c['deviation_id'] ?>" class="text-decoration-none"><code><?= e($c['deviation_number']) ?></code></a><?php endif; ?>
                    <?php if (!empty($c['audit_report_reference'])): ?><div><a href="<?= \App\Core\Url::base() ?>/supplier-audit/<?= $c['supplier_audit_id'] ?>" class="text-decoration-none"><code><?= e($c['audit_report_reference']) ?></code></a> <?= e($c['audit_supplier_name']??'') ?></div><?php endif; ?>
                    <?php if (empty($c['deviation_number']) && empty($c['audit_report_reference'])): ?>—<?php endif; ?>
                </td>
                <td><?= ukDateCAPA($c['due_date']) ?></td>
                <td><?= $priorityBadge[$c['priority']] ?? e($c['priority']) ?></td>
                <td><?= $statusBadge[$c['status']] ?? e($c['status']) ?></td>
                <td>
                    <div class="d-flex gap-1">
                        <a href="<?= \App\Core\Url::base() ?>/capa/<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary" title="View"><i class="bi bi-eye"></i></a>
                        <?php if (hasAccess('capas','edit') && !in_array($c['status'],['closed','void'])): ?>
                        <a href="<?= \App\Core\Url::base() ?>/capa/<?= $c['id'] ?>/edit" class="btn btn-sm btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
                        <?php endif; ?>
                        <?php if (hasAccess('capas','void') && $c['status'] !== 'void'): ?>
                        <?php $moduleSlug='capas'; $recordId=(int)$c['id']; $recordLabel=$c['capa_number']; $voidButtonRequiredAction='void'; require __DIR__.'/../partials/void_button.php'; unset($voidButtonRequiredAction); ?>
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
            <?php $qStr = http_build_query(array_filter(['q'=>$q,'source_type'=>$sourceType,'status'=>$status,'priority'=>$priority,'date_from'=>$dateFrom,'date_to'=>$dateTo])); $qStr=$qStr?'&'.$qStr:''; ?>
            <li class="page-item <?= $page<=1?'disabled':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/capa?page=<?= $page-1 ?><?= $qStr?('&'.$qStr):'' ?>"><i class="bi bi-chevron-left"></i></a></li>
            <?php for ($p2=max(1,$page-2); $p2<=min($pag['total_pages'],$page+2); $p2++): ?><li class="page-item <?= $p2===$page?'active':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/capa?page=<?= $p2 ?><?= $qStr?('&'.$qStr):'' ?>"><?= $p2 ?></a></li><?php endfor; ?>
            <li class="page-item <?= $page>=$pag['total_pages']?'disabled':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/capa?page=<?= $page+1 ?><?= $qStr?('&'.$qStr):'' ?>"><i class="bi bi-chevron-right"></i></a></li>
        </ul></nav>
    </div>
    <?php endif; ?>
</div>
