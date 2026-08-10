<?php
$statusBadge = ['active'=>'success','expired'=>'danger','renewed'=>'info','terminated'=>'dark','draft'=>'secondary'];
$typeBadge   = ['supply_agreement'=>'primary','framework'=>'info','nda'=>'warning','quality_agreement'=>'success','distribution'=>'secondary','other'=>'dark'];
function ukDateCon(?string $d): string { if(!$d||$d==='0000-00-00') return '—'; try{return (new DateTime($d))->format('d/m/Y');}catch(Exception $e){return htmlspecialchars($d);} }
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-file-earmark-text me-2"></i>Contracts</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
        <li class="breadcrumb-item active">Contracts</li>
    </ol></nav></div>
    <?php if (hasAccess('contracts','create')): ?>
    <a href="<?= \App\Core\Url::base() ?>/contract/create" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>New Contract</a>
    <?php endif; ?>
</div>

<div class="filter-bar">
    <form method="GET" action="<?= \App\Core\Url::base() ?>/contract" class="row g-2 align-items-end">
        <div class="col-sm-6 col-md-2"><label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Status</label>
            <select class="form-select form-select-sm" name="status">
                <option value="">All</option>
                <?php foreach (['active','expired','renewed','terminated','draft'] as $st): ?><option value="<?= $st ?>" <?= $status===$st?'selected':'' ?>><?= ucfirst($st) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-md-3"><label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Supplier</label>
            <select class="form-select form-select-sm" name="supplier_id">
                <option value="">All Suppliers</option>
                <?php foreach ($suppliers as $s): ?><option value="<?= $s['id'] ?>" <?= $suppFilter==(int)$s['id']?'selected':'' ?>><?= e($s['company_name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-md-2"><label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Type</label>
            <select class="form-select form-select-sm" name="type">
                <option value="">All Types</option>
                <?php foreach (['supply_agreement','framework','nda','quality_agreement','distribution','other'] as $t): ?><option value="<?= $t ?>" <?= $typeFilter===$t?'selected':'' ?>><?= ucwords(str_replace('_',' ',$t)) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto"><button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-filter me-1"></i>Filter</button><?php if ($status||$suppFilter||$typeFilter): ?><a href="<?= \App\Core\Url::base() ?>/contract" class="btn btn-outline-secondary btn-sm ms-1"><i class="bi bi-x-circle me-1"></i>Clear</a><?php endif; ?></div>
    </form>
</div>

<div class="table-card">
    <div class="card-header"><span><i class="bi bi-file-earmark-text me-2"></i><?= $total ?> Contract<?= $total!==1?'s':'' ?></span></div>
    <div class="table-responsive">
        <table class="table sortable-table" style="font-size:0.83rem;">
            <thead><tr><th>Contract #</th><th>Title</th><th>Supplier</th><th>Type</th><th>Start</th><th>End</th><th>Value (£)</th><th>Status</th><th style="width:130px;">Actions</th></tr></thead>
            <tbody>
            <?php if (empty($contracts)): ?>
            <tr><td colspan="9" class="text-center text-muted py-5"><i class="bi bi-file-earmark display-6 d-block mb-2 opacity-25"></i>No contracts found.</td></tr>
            <?php else: foreach ($contracts as $c):
                $isExpiring = ($c['end_date'] && $c['end_date'] <= $warn60 && $c['end_date'] >= $today);
                $isExpired  = ($c['end_date'] && $c['end_date'] < $today && $c['status'] === 'active');
                $rowClass   = $isExpired ? 'table-danger' : ($isExpiring ? 'table-warning' : '');
            ?>
            <tr class="<?= $rowClass ?>">
                <td><a href="<?= \App\Core\Url::base() ?>/contract/<?= $c['id'] ?>" class="fw-semibold text-decoration-none" style="color:#1a3c5e;"><?= e($c['contract_number']) ?></a></td>
                <td><?= e($c['title']) ?><?php if ($isExpiring): ?><i class="bi bi-exclamation-triangle-fill text-warning ms-1" title="Expiring soon"></i><?php endif; ?><?php if ($isExpired): ?><i class="bi bi-exclamation-octagon-fill text-danger ms-1" title="Expired"></i><?php endif; ?></td>
                <td><a href="<?= \App\Core\Url::base() ?>/supplier/<?= $c['supplier_id'] ?>" class="text-decoration-none text-dark"><?= e($c['company_name']) ?></a></td>
                <td><span class="badge bg-<?= $typeBadge[$c['contract_type']]??'secondary' ?>" style="font-size:0.7rem;"><?= ucwords(str_replace('_',' ',$c['contract_type'])) ?></span></td>
                <td><?= ukDateCon($c['start_date']) ?></td>
                <td class="<?= $isExpired?'text-danger fw-semibold':''. ($isExpiring?'text-warning fw-semibold':'') ?>"><?= ukDateCon($c['end_date']) ?></td>
                <td><?= $c['contract_value']!==null?'£'.number_format((float)$c['contract_value'],2):'—' ?></td>
                <td><span class="badge bg-<?= $statusBadge[$c['status']]??'secondary' ?>"><?= ucfirst(e($c['status'])) ?></span></td>
                <td>
                    <div class="d-flex gap-1">
                        <a aria-label="View" href="<?= \App\Core\Url::base() ?>/contract/<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary" title="View"><i class="bi bi-eye"></i></a>
                        <?php if (hasAccess('contracts','edit') && ($c['status'] ?? '') !== 'void'): ?><a aria-label="Edit" href="<?= \App\Core\Url::base() ?>/contract/<?= $c['id'] ?>/edit" class="btn btn-sm btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a><?php endif; ?>
                        <?php if (($c['status'] ?? '') !== 'void'): ?>
                        <?php $moduleSlug='contracts'; $recordId=(int)$c['id']; $recordLabel=$c['contract_number']??('Contract #'.$c['id']); require __DIR__.'/../partials/void_button.php'; ?>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pag['total_pages'] > 1): ?>
    <div class="d-flex align-items-center justify-content-between px-3 py-3 border-top">
        <div style="font-size:0.8rem;color:#6c757d;">Showing <?= $pag['offset']+1 ?>–<?= min($pag['offset']+$perPage,$total) ?> of <?= $total ?></div>
        <nav><ul class="pagination mb-0 pagination-sm">
            <?php $qStr=http_build_query(array_filter(['status'=>$status,'supplier_id'=>$suppFilter?:'','type'=>$typeFilter])); $qStr=$qStr?'&'.$qStr:''; ?>
            <li class="page-item <?= $page<=1?'disabled':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/contract?page=<?= $page-1 ?><?= $qStr ?>"><i class="bi bi-chevron-left"></i></a></li>
            <?php for ($p2=max(1,$page-2); $p2<=min($pag['total_pages'],$page+2); $p2++): ?><li class="page-item <?= $p2===$page?'active':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/contract?page=<?= $p2 ?><?= $qStr ?>"><?= $p2 ?></a></li><?php endfor; ?>
            <li class="page-item <?= $page>=$pag['total_pages']?'disabled':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/contract?page=<?= $page+1 ?><?= $qStr ?>"><i class="bi bi-chevron-right"></i></a></li>
        </ul></nav>
    </div>
    <?php endif; ?>
</div>
