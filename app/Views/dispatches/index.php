<?php
$statusBadge = [
    'draft' => '<span class="badge bg-secondary">Draft</span>',
    'ready' => '<span class="badge bg-info">Ready</span>',
    'dispatched' => '<span class="badge bg-primary">Dispatched</span>',
    'collected' => '<span class="badge bg-success">Collected</span>',
    'delivered' => '<span class="badge bg-success">Delivered</span>',
    'cancelled' => '<span class="badge bg-danger">Cancelled</span>',
];
function ukDateD(?string $d): string { if (!$d || $d==='0000-00-00') return '—'; try { return (new DateTime($d))->format('d/m/Y'); } catch(Exception $e){ return htmlspecialchars($d); } }
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-truck me-2"></i>Dispatch</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li>
        <li class="breadcrumb-item active">Dispatch</li>
    </ol></nav>
    <p class="text-muted mb-0" style="font-size:0.82rem;">GDP outbound handover-evidence: every dispatch links Sales Order → Customer → Batch → Transport/3PL → Recall-ready. Collection evidence mandatory for buyer-arranged transport.</p>
    </div>
    <div class="d-flex gap-2">
        <?php if (hasAccess('dispatches','create')): ?>
        <a href="<?= \App\Core\Url::base() ?>/dispatch/create" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>New Dispatch</a>
        <?php endif; ?>
        <a href="<?= \App\Core\Url::base() ?>/dispatch?<?= http_build_query(array_filter(['q'=>$q,'customer_id'=>$customerFilter?:'','sales_order_id'=>$soFilter?:'','status'=>$status,'site_id'=>$siteFilter?:'','date_from'=>$dateFrom,'date_to'=>$dateTo,'export'=>'csv'])) ?>" class="btn btn-outline-success"><i class="bi bi-download me-1"></i>Export CSV</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-md-2"><div class="stat-card"><div class="stat-icon bg-primary-soft"><i class="bi bi-truck"></i></div><div><div class="stat-value"><?= (int)$kpis['total'] ?></div><div class="stat-label">Total Dispatches</div></div></div></div>
    <div class="col-sm-6 col-md-2"><div class="stat-card"><div class="stat-icon bg-secondary-soft"><i class="bi bi-file-earmark-text"></i></div><div><div class="stat-value"><?= (int)$kpis['draft'] ?></div><div class="stat-label">Draft</div></div></div></div>
    <div class="col-sm-6 col-md-2"><div class="stat-card"><div class="stat-icon bg-info-soft"><i class="bi bi-box-seam"></i></div><div><div class="stat-value"><?= (int)$kpis['ready'] ?></div><div class="stat-label">Ready</div></div></div></div>
    <div class="col-sm-6 col-md-3"><div class="stat-card"><div class="stat-icon bg-primary-soft"><i class="bi bi-truck-flatbed"></i></div><div><div class="stat-value"><?= (int)$kpis['dispatched'] ?></div><div class="stat-label">Dispatched</div></div></div></div>
    <div class="col-sm-6 col-md-3"><div class="stat-card"><div class="stat-icon bg-success-soft"><i class="bi bi-check2-circle"></i></div><div><div class="stat-value"><?= (int)$kpis['collected'] ?></div><div class="stat-label">Collected</div></div></div></div>
</div>

<div class="filter-bar">
    <form method="GET" action="<?= \App\Core\Url::base() ?>/dispatch" class="row g-2 align-items-end">
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Search</label>
            <div class="input-group input-group-sm"><span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="text" class="form-control" name="q" placeholder="Dispatch #, PO, customer..." value="<?= e($q) ?>"></div>
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Customer</label>
            <select class="form-select form-select-sm" name="customer_id">
                <option value="">All Customers</option>
                <?php foreach ($customers as $c): ?><option value="<?= $c['id'] ?>" <?= $customerFilter==(int)$c['id']?'selected':'' ?>><?= e($c['customer_name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Sales Order</label>
            <select class="form-select form-select-sm" name="sales_order_id">
                <option value="">All SO</option>
                <?php foreach ($salesOrders as $so): ?><option value="<?= $so['id'] ?>" <?= $soFilter==(int)$so['id']?'selected':'' ?>><?= e($so['order_number']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Status</label>
            <select class="form-select form-select-sm" name="status">
                <option value="">All Statuses</option>
                <?php foreach (['draft','ready','dispatched','collected','delivered','cancelled'] as $st): ?>
                <option value="<?= $st ?>" <?= $status===$st?'selected':'' ?>><?= ucwords($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Site</label>
            <select class="form-select form-select-sm" name="site_id">
                <option value="">All Sites</option>
                <?php foreach (($sites ?? []) as $st): ?>
                <option value="<?= (int)$st['id'] ?>" <?= (int)($siteFilter ?? 0)===(int)$st['id']?'selected':'' ?>><?= e($st['site_name']) ?><?= !empty($st['site_code']) ? ' ('.e($st['site_code']).')' : '' ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-filter me-1"></i>Filter</button>
            <?php if ($q || $customerFilter || $soFilter || $status || $dateFrom || $dateTo || !empty($siteFilter)): ?>
            <a href="<?= \App\Core\Url::base() ?>/dispatch" class="btn btn-outline-secondary btn-sm ms-1"><i class="bi bi-x-circle me-1"></i>Clear</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="table-card">
    <div class="card-header"><span><i class="bi bi-truck me-2"></i><?= $total ?> Dispatch<?= $total!==1?'es':'' ?></span></div>
    <div class="table-responsive">
        <table class="table sortable-table" style="font-size:0.83rem;">
            <thead><tr><th>Dispatch #</th><th>Sales Order</th><th>Customer</th><th>Site</th><th>Dispatch Date</th><th>Transport</th><th>Driver</th><th>Consignment</th><th>Status</th><th style="width:140px;">Actions</th></tr></thead>
            <tbody>
            <?php if (empty($dispatches)): ?>
            <tr><td colspan="10" class="text-center text-muted py-5"><i class="bi bi-truck display-6 d-block mb-2 opacity-25"></i>No dispatches found.</td></tr>
            <?php else: ?>
            <?php foreach ($dispatches as $d): ?>
            <tr>
                <td><a href="<?= \App\Core\Url::base() ?>/dispatch/<?= $d['id'] ?>" class="fw-semibold text-decoration-none" style="color:#1a3c5e;"><?= e($d['dispatch_number']) ?></a></td>
                <td><?php if (!empty($d['sales_order_number'])): ?><a href="<?= \App\Core\Url::base() ?>/sales-order/<?= $d['sales_order_id'] ?>" class="text-decoration-none"><?= e($d['sales_order_number']) ?></a><?php else: ?>—<?php endif; ?></td>
                <td>
                    <a href="<?= \App\Core\Url::base() ?>/customer/<?= $d['customer_id'] ?>" class="text-decoration-none text-dark fw-semibold"><?= e($d['customer_name'] ?? '—') ?></a>
                    <?php if (!empty($d['city'])): ?><div class="text-muted" style="font-size:0.72rem;"><?= e($d['city']) ?></div><?php endif; ?>
                </td>
                <td><?= e($d['site_name'] ?? '—') ?></td>
                <td><?= ukDateD($d['dispatch_date']) ?></td>
                <td><?= e($d['transport_company'] ?? '—') ?></td>
                <td><?= e($d['driver_name'] ?? '—') ?><?php if (!empty($d['driver_company'])): ?><div class="text-muted" style="font-size:0.72rem;"><?= e($d['driver_company']) ?></div><?php endif; ?></td>
                <td><?= e($d['consignment_note'] ?? '—') ?></td>
                <td><?= $statusBadge[$d['status']] ?? e($d['status']) ?></td>
                <td>
                    <div class="d-flex gap-1">
                        <a aria-label="View" href="<?= \App\Core\Url::base() ?>/dispatch/<?= $d['id'] ?>" class="btn btn-sm btn-outline-primary" title="View"><i class="bi bi-eye"></i></a>
                        <?php if (hasAccess('dispatches','edit') && !in_array($d['status'],['delivered','cancelled','void'])): ?>
                        <a aria-label="Edit" href="<?= \App\Core\Url::base() ?>/dispatch/<?= $d['id'] ?>/edit" class="btn btn-sm btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
                        <?php endif; ?>
                        <?php if (!in_array($d['status'],['void'],true)): ?>
                        <?php $moduleSlug='dispatches'; $recordId=(int)$d['id']; $recordLabel=$d['dispatch_number']??('Dispatch #'.$d['id']); require __DIR__.'/../partials/void_button.php'; ?>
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
            <?php $qStr = http_build_query(array_filter(['q'=>$q,'customer_id'=>$customerFilter?:'','sales_order_id'=>$soFilter?:'','status'=>$status,'date_from'=>$dateFrom,'date_to'=>$dateTo])); $qStr=$qStr?'&'.$qStr:''; ?>
            <li class="page-item <?= $page<=1?'disabled':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/dispatch?page=<?= $page-1 ?><?= $qStr?('&'.$qStr):'' ?>"><i class="bi bi-chevron-left"></i></a></li>
            <?php for ($p2=max(1,$page-2); $p2<=min($pag['total_pages'],$page+2); $p2++): ?><li class="page-item <?= $p2===$page?'active':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/dispatch?page=<?= $p2 ?><?= $qStr?('&'.$qStr):'' ?>"><?= $p2 ?></a></li><?php endfor; ?>
            <li class="page-item <?= $page>=$pag['total_pages']?'disabled':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/dispatch?page=<?= $page+1 ?><?= $qStr?('&'.$qStr):'' ?>"><i class="bi bi-chevron-right"></i></a></li>
        </ul></nav>
    </div>
    <?php endif; ?>
</div>
