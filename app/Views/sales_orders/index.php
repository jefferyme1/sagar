<?php
$statusBadge = [
    'draft' => '<span class="badge bg-secondary">Draft</span>',
    'confirmed' => '<span class="badge bg-primary">Confirmed</span>',
    'reserved' => '<span class="badge bg-info">Reserved</span>',
    'partially_dispatched' => '<span class="badge bg-warning text-dark">Partial</span>',
    'dispatched' => '<span class="badge bg-success">Dispatched</span>',
    'invoiced' => '<span class="badge bg-dark">Invoiced</span>',
    'completed' => '<span class="badge bg-success">Completed</span>',
    'cancelled' => '<span class="badge bg-danger">Cancelled</span>',
];
$payBadge = [
    'pending' => '<span class="badge bg-warning text-dark">Pending</span>',
    'part_paid' => '<span class="badge bg-info">Part Paid</span>',
    'paid' => '<span class="badge bg-success">Paid</span>',
    'overdue' => '<span class="badge bg-danger">Overdue</span>',
];
function ukDateSO(?string $d): string { if (!$d || $d==='0000-00-00') return '—'; try { return (new DateTime($d))->format('d/m/Y'); } catch(Exception $e){ return htmlspecialchars($d); } }
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-cart4 me-2"></i>Sales Orders</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li>
        <li class="breadcrumb-item active">Sales Orders</li>
    </ol></nav>
    <p class="text-muted mb-0" style="font-size:0.82rem;">GDP Sales Orders — Customer PO lives here. Every order links Customer → Product → Batch → Dispatch → Invoice → Accounts.</p>
    </div>
    <div class="d-flex gap-2">
        <?php if (hasAccess('sales_orders','create')): ?>
        <a href="<?= \App\Core\Url::base() ?>/sales-order/create" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>New Sales Order</a>
        <?php endif; ?>
        <a href="<?= \App\Core\Url::base() ?>/sales-order?<?= http_build_query(array_filter(['q'=>$q,'customer_id'=>$customerFilter?:'','status'=>$status,'payment_status'=>$paymentStatus,'stock_reserved'=>$stockReserved,'date_from'=>$dateFrom,'date_to'=>$dateTo,'site_id'=>$siteFilter?:'','export'=>'csv'])) ?>" class="btn btn-outline-success"><i class="bi bi-download me-1"></i>Export CSV</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-md-2"><div class="stat-card"><div class="stat-icon bg-primary-soft"><i class="bi bi-cart4"></i></div><div><div class="stat-value"><?= (int)$kpis['total'] ?></div><div class="stat-label">Total Orders</div></div></div></div>
    <div class="col-sm-6 col-md-2"><div class="stat-card"><div class="stat-icon bg-secondary-soft"><i class="bi bi-file-earmark-text"></i></div><div><div class="stat-value"><?= (int)$kpis['draft'] ?></div><div class="stat-label">Draft</div></div></div></div>
    <div class="col-sm-6 col-md-2"><div class="stat-card"><div class="stat-icon bg-primary-soft"><i class="bi bi-check2-circle"></i></div><div><div class="stat-value"><?= (int)$kpis['confirmed'] ?></div><div class="stat-label">Confirmed</div></div></div></div>
    <div class="col-sm-6 col-md-3"><div class="stat-card"><div class="stat-icon bg-info-soft"><i class="bi bi-box-seam"></i></div><div><div class="stat-value"><?= (int)$kpis['reserved'] ?></div><div class="stat-label">Stock Reserved</div></div></div></div>
    <div class="col-sm-6 col-md-3"><div class="stat-card"><div class="stat-icon bg-warning-soft"><i class="bi bi-exclamation-circle"></i></div><div><div class="stat-value"><?= (int)$kpis['pending_payment'] ?></div><div class="stat-label">Pending Payment</div></div></div></div>
</div>

<div class="filter-bar">
    <form method="GET" action="<?= \App\Core\Url::base() ?>/sales-order" class="row g-2 align-items-end">
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Search</label>
            <div class="input-group input-group-sm"><span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="text" class="form-control" name="q" placeholder="Order #, PO #, customer..." aria-label="Search sales orders" value="<?= e($q) ?>"></div>
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Customer</label>
            <select class="form-select form-select-sm" name="customer_id" aria-label="Filter by customer">
                <option value="">All Customers</option>
                <?php foreach ($customers as $c): ?><option value="<?= $c['id'] ?>" <?= $customerFilter==(int)$c['id']?'selected':'' ?>><?= e($c['customer_name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Site</label>
            <select class="form-select form-select-sm" name="site_id" aria-label="Filter by site">
                <option value="">All Sites</option>
                <?php foreach (($sites ?? []) as $st): ?>
                <option value="<?= (int)$st['id'] ?>" <?= (int)($siteFilter ?? 0)===(int)$st['id']?'selected':'' ?>><?= e($st['site_name']) ?><?= !empty($st['site_code']) ? ' ('.e($st['site_code']).')' : '' ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Status</label>
            <select class="form-select form-select-sm" name="status" aria-label="Filter by order status">
                <option value="">All Statuses</option>
                <?php foreach (['draft','confirmed','reserved','partially_dispatched','dispatched','invoiced','completed','cancelled'] as $st): ?>
                <option value="<?= $st ?>" <?= $status===$st?'selected':'' ?>><?= ucwords(str_replace('_',' ',$st)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Payment</label>
            <select class="form-select form-select-sm" name="payment_status" aria-label="Filter by payment status">
                <option value="">All</option>
                <?php foreach (['pending','part_paid','paid','overdue'] as $ps): ?>
                <option value="<?= $ps ?>" <?= $paymentStatus===$ps?'selected':'' ?>><?= ucwords(str_replace('_',' ',$ps)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-md-1">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Reserved</label>
            <select class="form-select form-select-sm" name="stock_reserved" aria-label="Filter by stock reservation">
                <option value="">All</option>
                <option value="1" <?= $stockReserved==='1'?'selected':'' ?>>Yes</option>
                <option value="0" <?= $stockReserved==='0'?'selected':'' ?>>No</option>
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-filter me-1"></i>Filter</button>
            <?php if ($q || $customerFilter || $status || $paymentStatus || $stockReserved!=='' || $dateFrom || $dateTo): ?>
            <a href="<?= \App\Core\Url::base() ?>/sales-order" class="btn btn-outline-secondary btn-sm ms-1"><i class="bi bi-x-circle me-1"></i>Clear</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="table-card">
    <div class="card-header"><span><i class="bi bi-cart4 me-2"></i><?= $total ?> Sales Order<?= $total!==1?'s':'' ?></span></div>
    <div class="table-responsive">
        <table class="table sortable-table" style="font-size:0.83rem;">
            <thead><tr><th>Order #</th><th>Customer</th><th>Site</th><th>Customer PO</th><th>Order Date</th><th>Req. Delivery</th><th>Total (£)</th><th>Status</th><th>Payment</th><th>Reserved</th><th style="width:140px;">Actions</th></tr></thead>
            <tbody>
            <?php if (empty($orders)): ?>
            <tr><td colspan="11" class="text-center text-muted py-5"><i class="bi bi-cart4 display-6 d-block mb-2 opacity-25"></i>No sales orders found. <?php if ($q || $customerFilter): ?><a href="<?= \App\Core\Url::base() ?>/sales-order">Clear filters</a><?php endif; ?></td></tr>
            <?php else: ?>
            <?php foreach ($orders as $so): ?>
            <tr>
                <td><a href="<?= \App\Core\Url::base() ?>/sales-order/<?= $so['id'] ?>" class="fw-semibold text-decoration-none" style="color:#1a3c5e;"><?= e($so['order_number']) ?></a></td>
                <td>
                    <a href="<?= \App\Core\Url::base() ?>/customer/<?= $so['customer_id'] ?>" class="text-decoration-none text-dark fw-semibold"><?= e($so['customer_name'] ?? '—') ?></a>
                    <?php if (!empty($so['city'])): ?><div class="text-muted" style="font-size:0.72rem;"><?= e($so['city']) ?></div><?php endif; ?>
                </td>
                <td><?= e($so['site_name'] ?? '—') ?></td>
                <td><?= e($so['customer_po_number'] ?? '—') ?><?php if (!empty($so['customer_po_file'])): ?> <a aria-label="View uploaded PO" href="<?= \App\Core\Url::base() ?>/<?= e($so['customer_po_file']) ?>" target="_blank" title="View uploaded PO"><i class="bi bi-paperclip"></i></a><?php endif; ?></td>
                <td><?= ukDateSO($so['order_date']) ?></td>
                <td><?= ukDateSO($so['required_delivery_date']) ?></td>
                <td><strong>£<?= number_format((float)$so['total_amount'],2) ?></strong></td>
                <td><?= $statusBadge[$so['status']] ?? e($so['status']) ?></td>
                <td><?= $payBadge[$so['payment_status']] ?? e($so['payment_status']) ?></td>
                <td><?php if ($so['stock_reserved']): ?><span class="badge bg-success">Yes</span><?php else: ?><span class="badge bg-secondary">No</span><?php endif; ?></td>
                <td>
                    <div class="d-flex gap-1">
                        <a aria-label="View" href="<?= \App\Core\Url::base() ?>/sales-order/<?= $so['id'] ?>" class="btn btn-sm btn-outline-primary" title="View"><i class="bi bi-eye"></i></a>
                        <?php if (hasAccess('sales_orders','edit') && !in_array($so['status'],['completed','cancelled','invoiced','void'])): ?>
                        <a aria-label="Edit" href="<?= \App\Core\Url::base() ?>/sales-order/<?= $so['id'] ?>/edit" class="btn btn-sm btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
                        <?php endif; ?>
                        <?php if (!in_array($so['status'],['void'],true)): ?>
                        <?php $moduleSlug='sales_orders'; $recordId=(int)$so['id']; $recordLabel=$so['order_number']??('SO #'.$so['id']); require __DIR__.'/../partials/void_button.php'; ?>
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
            <?php $qStr = http_build_query(array_filter(['q'=>$q,'customer_id'=>$customerFilter?:'','status'=>$status,'payment_status'=>$paymentStatus,'stock_reserved'=>$stockReserved,'date_from'=>$dateFrom,'date_to'=>$dateTo])); $qStr=$qStr?'&'.$qStr:''; ?>
            <li class="page-item <?= $page<=1?'disabled':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/sales-order?page=<?= $page-1 ?><?= $qStr?('&'.$qStr):'' ?>"><i class="bi bi-chevron-left"></i></a></li>
            <?php for ($p2=max(1,$page-2); $p2<=min($pag['total_pages'],$page+2); $p2++): ?><li class="page-item <?= $p2===$page?'active':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/sales-order?page=<?= $p2 ?><?= $qStr?('&'.$qStr):'' ?>"><?= $p2 ?></a></li><?php endfor; ?>
            <li class="page-item <?= $page>=$pag['total_pages']?'disabled':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/sales-order?page=<?= $page+1 ?><?= $qStr?('&'.$qStr):'' ?>"><i class="bi bi-chevron-right"></i></a></li>
        </ul></nav>
    </div>
    <?php endif; ?>
</div>
