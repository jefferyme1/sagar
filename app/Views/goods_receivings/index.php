<?php
$statusBadge = [
    'draft' => '<span class="badge bg-secondary">Draft</span>',
    'inspected' => '<span class="badge bg-info">Inspected</span>',
    'accepted' => '<span class="badge bg-success">Accepted</span>',
    'rejected' => '<span class="badge bg-danger">Rejected</span>',
    'quarantined' => '<span class="badge bg-warning text-dark">Quarantined</span>',
];
function ukDateGR(?string $d): string { if (!$d || $d==='0000-00-00') return '—'; try { return (new DateTime($d))->format('d/m/Y'); } catch(Exception $e){ return htmlspecialchars($d); } }
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-box-arrow-in-down me-2"></i>Goods Receiving</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li>
        <li class="breadcrumb-item active">Goods Receiving</li>
    </ol></nav>
    <p class="text-muted mb-0" style="font-size:0.82rem;">Turns Purchase Request into Batch/Stock — capture actual batch/expiry/qty received, storage location, discrepancy notes, then auto-creates stock_batches with receipt movement.</p>
    </div>
    <div class="d-flex gap-2">
        <?php if (hasAccess('goods_receivings','create')): ?>
        <a href="<?= \App\Core\Url::base() ?>/goods-receiving/create" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>New GRN</a>
        <?php endif; ?>
        <a href="<?= \App\Core\Url::base() ?>/goods-receiving?<?= http_build_query(array_filter(['q'=>$q,'supplier_id'=>$supplierFilter?:'','purchase_request_id'=>$prFilter?:'','status'=>$status,'site_id'=>$siteFilter?:'','date_from'=>$dateFrom,'date_to'=>$dateTo,'export'=>'csv'])) ?>" class="btn btn-outline-success"><i class="bi bi-download me-1"></i>Export CSV</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-md-2"><div class="stat-card"><div class="stat-icon bg-primary-soft"><i class="bi bi-box-arrow-in-down"></i></div><div><div class="stat-value"><?= (int)$kpis['total'] ?></div><div class="stat-label">Total GRNs</div></div></div></div>
    <div class="col-sm-6 col-md-2"><div class="stat-card"><div class="stat-icon bg-secondary-soft"><i class="bi bi-file-earmark-text"></i></div><div><div class="stat-value"><?= (int)$kpis['draft'] ?></div><div class="stat-label">Draft</div></div></div></div>
    <div class="col-sm-6 col-md-2"><div class="stat-card"><div class="stat-icon bg-info-soft"><i class="bi bi-eye"></i></div><div><div class="stat-value"><?= (int)$kpis['inspected'] ?></div><div class="stat-label">Inspected</div></div></div></div>
    <div class="col-sm-6 col-md-3"><div class="stat-card"><div class="stat-icon bg-success-soft"><i class="bi bi-check2-circle"></i></div><div><div class="stat-value"><?= (int)$kpis['accepted'] ?></div><div class="stat-label">Accepted</div></div></div></div>
    <div class="col-sm-6 col-md-3"><div class="stat-card"><div class="stat-icon bg-warning-soft"><i class="bi bi-exclamation-diamond"></i></div><div><div class="stat-value"><?= (int)$kpis['quarantined'] ?></div><div class="stat-label">Quarantined</div></div></div></div>
</div>

<div class="filter-bar">
    <form method="GET" action="<?= \App\Core\Url::base() ?>/goods-receiving" class="row g-2 align-items-end">
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Search</label>
            <div class="input-group input-group-sm"><span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="text" class="form-control" name="q" placeholder="GRN #, PR, supplier..." value="<?= e($q) ?>"></div>
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Supplier</label>
            <select class="form-select form-select-sm" name="supplier_id">
                <option value="">All Suppliers</option>
                <?php foreach ($suppliers as $s): ?><option value="<?= $s['id'] ?>" <?= $supplierFilter==(int)$s['id']?'selected':'' ?>><?= e($s['company_name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Purchase Request</label>
            <select class="form-select form-select-sm" name="purchase_request_id">
                <option value="">All PRs</option>
                <?php foreach ($purchaseRequests as $pr): ?><option value="<?= $pr['id'] ?>" <?= $prFilter==(int)$pr['id']?'selected':'' ?>><?= e($pr['request_number']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Status</label>
            <select class="form-select form-select-sm" name="status">
                <option value="">All Statuses</option>
                <?php foreach (['draft','inspected','accepted','rejected','quarantined'] as $st): ?>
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
            <?php if ($q || $supplierFilter || $prFilter || $status || $dateFrom || $dateTo || !empty($siteFilter)): ?>
            <a href="<?= \App\Core\Url::base() ?>/goods-receiving" class="btn btn-outline-secondary btn-sm ms-1"><i class="bi bi-x-circle me-1"></i>Clear</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="table-card">
    <div class="card-header"><span><i class="bi bi-box-arrow-in-down me-2"></i><?= $total ?> GRN<?= $total!==1?'s':'' ?></span></div>
    <div class="table-responsive">
        <table class="table sortable-table" style="font-size:0.83rem;">
            <thead><tr><th>GRN #</th><th>Purchase Request</th><th>Supplier</th><th>Site</th><th>Received Date</th><th>Invoice Ref</th><th>Status</th><th style="width:140px;">Actions</th></tr></thead>
            <tbody>
            <?php if (empty($receivings)): ?>
            <tr><td colspan="8" class="text-center text-muted py-5"><i class="bi bi-box-arrow-in-down display-6 d-block mb-2 opacity-25"></i>No goods receivings found.</td></tr>
            <?php else: ?>
            <?php foreach ($receivings as $gr): ?>
            <tr>
                <td><a href="<?= \App\Core\Url::base() ?>/goods-receiving/<?= $gr['id'] ?>" class="fw-semibold text-decoration-none" style="color:#1a3c5e;"><?= e($gr['receiving_number']) ?></a></td>
                <td><?php if (!empty($gr['purchase_request_number'])): ?><a href="<?= \App\Core\Url::base() ?>/purchase-request/<?= $gr['purchase_request_id'] ?>" class="text-decoration-none"><?= e($gr['purchase_request_number']) ?></a><?php else: ?>—<?php endif; ?></td>
                <td>
                    <a href="<?= \App\Core\Url::base() ?>/supplier/<?= $gr['supplier_id'] ?>" class="text-decoration-none text-dark fw-semibold"><?= e($gr['supplier_name'] ?? '—') ?></a>
                    <?php if (!empty($gr['supplier_city'])): ?><div class="text-muted" style="font-size:0.72rem;"><?= e($gr['supplier_city']) ?></div><?php endif; ?>
                </td>
                <td><?= e($gr['site_name'] ?? '—') ?></td>
                <td><?= ukDateGR($gr['received_date']) ?></td>
                <td><?= e($gr['supplier_invoice_reference'] ?? '—') ?></td>
                <td><?= $statusBadge[$gr['status']] ?? e($gr['status']) ?></td>
                <td>
                    <div class="d-flex gap-1">
                        <a aria-label="View" href="<?= \App\Core\Url::base() ?>/goods-receiving/<?= $gr['id'] ?>" class="btn btn-sm btn-outline-primary" title="View"><i class="bi bi-eye"></i></a>
                        <?php if (hasAccess('goods_receivings','edit') && !in_array($gr['status'],['accepted','rejected','void'])): ?>
                        <a aria-label="Edit" href="<?= \App\Core\Url::base() ?>/goods-receiving/<?= $gr['id'] ?>/edit" class="btn btn-sm btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
                        <?php endif; ?>
                        <?php if (($gr['status'] ?? '') !== 'void'): ?>
                        <?php $moduleSlug='goods_receivings'; $recordId=(int)$gr['id']; $recordLabel=$gr['receiving_number']??('GRN #'.$gr['id']); require __DIR__.'/../partials/void_button.php'; ?>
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
            <?php $qStr = http_build_query(array_filter(['q'=>$q,'supplier_id'=>$supplierFilter?:'','purchase_request_id'=>$prFilter?:'','status'=>$status,'date_from'=>$dateFrom,'date_to'=>$dateTo])); $qStr=$qStr?'&'.$qStr:''; ?>
            <li class="page-item <?= $page<=1?'disabled':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/goods-receiving?page=<?= $page-1 ?><?= $qStr?('&'.$qStr):'' ?>"><i class="bi bi-chevron-left"></i></a></li>
            <?php for ($p2=max(1,$page-2); $p2<=min($pag['total_pages'],$page+2); $p2++): ?><li class="page-item <?= $p2===$page?'active':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/goods-receiving?page=<?= $p2 ?><?= $qStr?('&'.$qStr):'' ?>"><?= $p2 ?></a></li><?php endfor; ?>
            <li class="page-item <?= $page>=$pag['total_pages']?'disabled':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/goods-receiving?page=<?= $page+1 ?><?= $qStr?('&'.$qStr):'' ?>"><i class="bi bi-chevron-right"></i></a></li>
        </ul></nav>
    </div>
    <?php endif; ?>
</div>
