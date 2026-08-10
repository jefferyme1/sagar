<?php
$statusBadge = [
    'pending'=>'secondary','in_transit'=>'info','arrived'=>'primary','checked'=>'warning',
    'accepted'=>'success','rejected'=>'danger','partial'=>'warning',
];
function ukDateDel(?string $d): string { if(!$d||$d==='0000-00-00') return '—'; try{return (new DateTime($d))->format('d/m/Y');}catch(Exception $e){return htmlspecialchars($d);} }
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-truck me-2"></i>Deliveries</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
        <li class="breadcrumb-item active">Deliveries</li>
    </ol></nav></div>
    <?php if (hasAccess('deliveries','create')): ?>
    <a href="<?= \App\Core\Url::base() ?>/delivery/create" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>New Delivery</a>
    <?php endif; ?>
</div>

<div class="filter-bar">
    <form method="GET" action="<?= \App\Core\Url::base() ?>/delivery" class="row g-2 align-items-end">
        <div class="col-sm-6 col-md-2"><label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Status</label>
            <select class="form-select form-select-sm" name="status">
                <option value="">All</option>
                <?php foreach ($validStatuses as $st): ?><option value="<?= $st ?>" <?= $status===$st?'selected':'' ?>><?= ucfirst($st) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-md-3"><label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Supplier</label>
            <select class="form-select form-select-sm" name="supplier_id">
                <option value="">All Suppliers</option>
                <?php foreach ($suppliers as $s): ?><option value="<?= $s['id'] ?>" <?= $suppFilter==(int)$s['id']?'selected':'' ?>><?= e($s['company_name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-md-2"><label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Date From</label><input type="date" class="form-control form-control-sm" name="date_from" value="<?= e($dateFrom) ?>"></div>
        <div class="col-sm-6 col-md-2"><label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Date To</label><input type="date" class="form-control form-control-sm" name="date_to" value="<?= e($dateTo) ?>"></div>
        <div class="col-auto"><button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-filter me-1"></i>Filter</button><?php if ($status||$suppFilter||$dateFrom||$dateTo): ?><a href="<?= \App\Core\Url::base() ?>/delivery" class="btn btn-outline-secondary btn-sm ms-1"><i class="bi bi-x-circle me-1"></i>Clear</a><?php endif; ?></div>
    </form>
</div>

<div class="table-card">
    <div class="card-header"><span><i class="bi bi-truck me-2"></i><?= $total ?> Deliver<?= $total!==1?'ies':'y' ?></span></div>
    <div class="table-responsive">
        <table class="table sortable-table" style="font-size:0.83rem;">
            <thead><tr><th>Reference</th><th>Supplier</th><th>Delivery Date</th><th>Carrier</th><th>Received By</th><th>Cold Chain</th><th>Status</th><th style="width:130px;">Actions</th></tr></thead>
            <tbody>
            <?php if (empty($deliveries)): ?>
            <tr><td colspan="8" class="text-center text-muted py-5"><i class="bi bi-truck display-6 d-block mb-2 opacity-25"></i>No deliveries found.</td></tr>
            <?php else: ?>
            <?php foreach ($deliveries as $d): ?>
            <tr>
                <td><a href="<?= \App\Core\Url::base() ?>/delivery/<?= $d['id'] ?>" class="fw-semibold text-decoration-none" style="color:#1a3c5e;"><?= e($d['delivery_reference']) ?></a></td>
                <td><a href="<?= \App\Core\Url::base() ?>/supplier/<?= $d['supplier_id'] ?>" class="text-decoration-none text-dark"><?= e($d['company_name']) ?></a></td>
                <td><?= ukDateDel($d['delivery_date']) ?></td>
                <td><?= e($d['carrier'] ?? '—') ?></td>
                <td><?= e($d['received_by_name'] ?? '—') ?></td>
                <td>
                    <?php if ($d['was_cold_chain_maintained'] === null): ?><span class="text-muted">N/A</span>
                    <?php elseif ($d['was_cold_chain_maintained']): ?><span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Yes</span>
                    <?php else: ?><span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>NO</span><?php endif; ?>
                </td>
                <td><span class="badge bg-<?= $statusBadge[$d['status']] ?? 'secondary' ?>"><?= ucfirst(e($d['status'])) ?></span></td>
                <td>
                    <div class="d-flex gap-1">
                        <a aria-label="View" href="<?= \App\Core\Url::base() ?>/delivery/<?= $d['id'] ?>" class="btn btn-sm btn-outline-primary" title="View"><i class="bi bi-eye"></i></a>
                        <?php if (hasAccess('deliveries','edit') && !in_array($d['status'],['accepted','rejected','void'])): ?>
                        <a aria-label="Edit" href="<?= \App\Core\Url::base() ?>/delivery/<?= $d['id'] ?>/edit" class="btn btn-sm btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
                        <?php endif; ?>
                        <?php if (($d['status'] ?? '') !== 'void'): ?>
                        <?php $moduleSlug='deliveries'; $recordId=(int)$d['id']; $recordLabel=$d['delivery_reference']??('Delivery #'.$d['id']); require __DIR__.'/../partials/void_button.php'; ?>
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
            <?php $qStr = http_build_query(array_filter(['status'=>$status,'supplier_id'=>$suppFilter?:'','date_from'=>$dateFrom,'date_to'=>$dateTo])); $qStr=$qStr?'&'.$qStr:''; ?>
            <li class="page-item <?= $page<=1?'disabled':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/delivery?page=<?= $page-1 ?><?= $qStr ?>"><i class="bi bi-chevron-left"></i></a></li>
            <?php for ($p2=max(1,$page-2); $p2<=min($pag['total_pages'],$page+2); $p2++): ?><li class="page-item <?= $p2===$page?'active':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/delivery?page=<?= $p2 ?><?= $qStr ?>"><?= $p2 ?></a></li><?php endfor; ?>
            <li class="page-item <?= $page>=$pag['total_pages']?'disabled':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/delivery?page=<?= $page+1 ?><?= $qStr ?>"><i class="bi bi-chevron-right"></i></a></li>
        </ul></nav>
    </div>
    <?php endif; ?>
</div>
