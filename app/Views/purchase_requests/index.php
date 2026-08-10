<?php
$statusBadge = [
    'draft' => '<span class="badge bg-secondary">Draft</span>',
    'ordered' => '<span class="badge bg-primary">Ordered</span>',
    'part_received' => '<span class="badge bg-warning text-dark">Part Received</span>',
    'fully_received' => '<span class="badge bg-success">Fully Received</span>',
    'cancelled' => '<span class="badge bg-danger">Cancelled</span>',
];
$methodBadge = [
    'phone' => '<span class="badge bg-info">Phone</span>',
    'email' => '<span class="badge bg-primary">Email</span>',
    'text' => '<span class="badge bg-secondary">Text</span>',
    'web_portal' => '<span class="badge bg-success">Web Portal</span>',
    'sales_rep' => '<span class="badge bg-warning text-dark">Sales Rep</span>',
    'other' => '<span class="badge bg-dark">Other</span>',
];
function ukDatePR(?string $d): string { if (!$d || $d==='0000-00-00') return '—'; try { return (new DateTime($d))->format('d/m/Y'); } catch(Exception $e){ return htmlspecialchars($d); } }
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-cart-plus me-2"></i>Purchase Requests</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li>
        <li class="breadcrumb-item active">Purchase Requests</li>
    </ol></nav>
    <p class="text-muted mb-0" style="font-size:0.82rem;">GDP internal purchase traceability — even when real order placed by phone/email/text/web portal, this record proves internal control, supplier confirmation and invoice linkage.</p>
    </div>
    <div class="d-flex gap-2">
        <?php if (hasAccess('purchase_requests','create')): ?>
        <a href="<?= \App\Core\Url::base() ?>/purchase-request/create" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>New Purchase Request</a>
        <?php endif; ?>
        <a href="<?= \App\Core\Url::base() ?>/purchase-request?<?= http_build_query(array_filter(['q'=>$q,'supplier_id'=>$supplierFilter?:'','status'=>$status,'order_method'=>$orderMethod,'date_from'=>$dateFrom,'date_to'=>$dateTo,'export'=>'csv'])) ?>" class="btn btn-outline-success"><i class="bi bi-download me-1"></i>Export CSV</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-md-2"><div class="stat-card"><div class="stat-icon bg-primary-soft"><i class="bi bi-cart-plus"></i></div><div><div class="stat-value"><?= (int)$kpis['total'] ?></div><div class="stat-label">Total Requests</div></div></div></div>
    <div class="col-sm-6 col-md-2"><div class="stat-card"><div class="stat-icon bg-secondary-soft"><i class="bi bi-file-earmark-text"></i></div><div><div class="stat-value"><?= (int)$kpis['draft'] ?></div><div class="stat-label">Draft</div></div></div></div>
    <div class="col-sm-6 col-md-2"><div class="stat-card"><div class="stat-icon bg-primary-soft"><i class="bi bi-send"></i></div><div><div class="stat-value"><?= (int)$kpis['ordered'] ?></div><div class="stat-label">Ordered</div></div></div></div>
    <div class="col-sm-6 col-md-3"><div class="stat-card"><div class="stat-icon bg-warning-soft"><i class="bi bi-hourglass-split"></i></div><div><div class="stat-value"><?= (int)$kpis['part_received'] ?></div><div class="stat-label">Part Received</div></div></div></div>
    <div class="col-sm-6 col-md-3"><div class="stat-card"><div class="stat-icon bg-success-soft"><i class="bi bi-check2-circle"></i></div><div><div class="stat-value"><?= (int)$kpis['fully_received'] ?></div><div class="stat-label">Fully Received</div></div></div></div>
</div>

<div class="filter-bar">
    <form method="GET" action="<?= \App\Core\Url::base() ?>/purchase-request" class="row g-2 align-items-end">
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Search</label>
            <div class="input-group input-group-sm"><span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="text" class="form-control" name="q" placeholder="Request #, supplier..." value="<?= e($q) ?>"></div>
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Supplier</label>
            <select class="form-select form-select-sm" name="supplier_id">
                <option value="">All Suppliers</option>
                <?php foreach ($suppliers as $s): ?><option value="<?= $s['id'] ?>" <?= $supplierFilter==(int)$s['id']?'selected':'' ?>><?= e($s['company_name']) ?></option><?php endforeach; ?>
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
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Status</label>
            <select class="form-select form-select-sm" name="status">
                <option value="">All Statuses</option>
                <?php foreach (['draft','ordered','part_received','fully_received','cancelled'] as $st): ?>
                <option value="<?= $st ?>" <?= $status===$st?'selected':'' ?>><?= ucwords(str_replace('_',' ',$st)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Order Method</label>
            <select class="form-select form-select-sm" name="order_method">
                <option value="">All Methods</option>
                <?php foreach (['phone','email','text','web_portal','sales_rep','other'] as $m): ?>
                <option value="<?= $m ?>" <?= $orderMethod===$m?'selected':'' ?>><?= ucwords(str_replace('_',' ',$m)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-filter me-1"></i>Filter</button>
            <?php if ($q || $supplierFilter || $status || $orderMethod || $dateFrom || $dateTo): ?>
            <a href="<?= \App\Core\Url::base() ?>/purchase-request" class="btn btn-outline-secondary btn-sm ms-1"><i class="bi bi-x-circle me-1"></i>Clear</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="table-card">
    <div class="card-header"><span><i class="bi bi-cart-plus me-2"></i><?= $total ?> Purchase Request<?= $total!==1?'s':'' ?></span></div>
    <div class="table-responsive">
        <table class="table sortable-table" style="font-size:0.83rem;">
            <thead><tr><th>Request #</th><th>Supplier</th><th>Site</th><th>Method</th><th>Order Date</th><th>Expected Delivery</th><th>Total (£)</th><th>Status</th><th style="width:140px;">Actions</th></tr></thead>
            <tbody>
            <?php if (empty($requests)): ?>
            <tr><td colspan="8" class="text-center text-muted py-5"><i class="bi bi-cart-plus display-6 d-block mb-2 opacity-25"></i>No purchase requests found.</td></tr>
            <?php else: ?>
            <?php foreach ($requests as $pr): ?>
            <tr>
                <td><a href="<?= \App\Core\Url::base() ?>/purchase-request/<?= $pr['id'] ?>" class="fw-semibold text-decoration-none" style="color:#1a3c5e;"><?= e($pr['request_number']) ?></a></td>
                <td>
                    <a href="<?= \App\Core\Url::base() ?>/supplier/<?= $pr['supplier_id'] ?>" class="text-decoration-none text-dark fw-semibold"><?= e($pr['supplier_name'] ?? '—') ?></a>
                    <?php if (!empty($pr['supplier_city'])): ?><div class="text-muted" style="font-size:0.72rem;"><?= e($pr['supplier_city']) ?></div><?php endif; ?>
                </td>
                <td><?= e($pr['site_name'] ?? '—') ?></td>
                <td><?= $methodBadge[$pr['order_method']] ?? e($pr['order_method']) ?></td>
                <td><?= ukDatePR($pr['order_date']) ?></td>
                <td><?= ukDatePR($pr['expected_delivery_date']) ?></td>
                <td><strong>£<?= number_format((float)$pr['total_amount'],2) ?></strong></td>
                <td><?= $statusBadge[$pr['status']] ?? e($pr['status']) ?></td>
                <td>
                    <div class="d-flex gap-1">
                        <a aria-label="View" href="<?= \App\Core\Url::base() ?>/purchase-request/<?= $pr['id'] ?>" class="btn btn-sm btn-outline-primary" title="View"><i class="bi bi-eye"></i></a>
                        <?php if (hasAccess('purchase_requests','edit') && !in_array($pr['status'],['fully_received','cancelled','void'])): ?>
                        <a aria-label="Edit" href="<?= \App\Core\Url::base() ?>/purchase-request/<?= $pr['id'] ?>/edit" class="btn btn-sm btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
                        <?php endif; ?>
                        <?php if (($pr['status'] ?? '') !== 'void'): ?>
                        <?php $moduleSlug='purchase_requests'; $recordId=(int)$pr['id']; $recordLabel=$pr['request_number']??('PR #'.$pr['id']); require __DIR__.'/../partials/void_button.php'; ?>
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
            <?php $qStr = http_build_query(array_filter(['q'=>$q,'supplier_id'=>$supplierFilter?:'','status'=>$status,'order_method'=>$orderMethod,'date_from'=>$dateFrom,'date_to'=>$dateTo])); $qStr=$qStr?'&'.$qStr:''; ?>
            <li class="page-item <?= $page<=1?'disabled':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/purchase-request?page=<?= $page-1 ?><?= $qStr?('&'.$qStr):'' ?>"><i class="bi bi-chevron-left"></i></a></li>
            <?php for ($p2=max(1,$page-2); $p2<=min($pag['total_pages'],$page+2); $p2++): ?><li class="page-item <?= $p2===$page?'active':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/purchase-request?page=<?= $p2 ?><?= $qStr?('&'.$qStr):'' ?>"><?= $p2 ?></a></li><?php endfor; ?>
            <li class="page-item <?= $page>=$pag['total_pages']?'disabled':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/purchase-request?page=<?= $page+1 ?><?= $qStr?('&'.$qStr):'' ?>"><i class="bi bi-chevron-right"></i></a></li>
        </ul></nav>
    </div>
    <?php endif; ?>
</div>
