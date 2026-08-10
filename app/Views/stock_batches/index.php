<?php
$statusBadge = ['available'=>'success','quarantined'=>'warning','sold'=>'secondary','transferred'=>'info','expired'=>'danger','damaged'=>'dark','dead_stock'=>'dark','recalled'=>'danger','void'=>'secondary'];
function ukDateSB(?string $d): string { if(!$d||$d==='0000-00-00') return '—'; try{return (new DateTime($d))->format('d/m/Y');}catch(Exception $e){return htmlspecialchars($d);} }
$today = date('Y-m-d');
$warn90 = date('Y-m-d', strtotime('+90 days'));
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="portal-ui-page">
<?php
$title = 'Batch / Stock';
$subtitle = '';
ob_start();
?>
        <a href="<?= \App\Core\Url::base() ?>/batch/recall" class="btn btn-outline-danger"><i class="bi bi-arrow-counterclockwise me-1"></i>Recall Trace</a>
        <?php if (hasAccess('stock_batches','create')): ?>
        <a href="<?= \App\Core\Url::base() ?>/batch/create" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>New Batch</a>
        <?php endif; ?>
<?php
$actionsHtml = ob_get_clean();
require __DIR__ . '/../partials/ui/page_header.php';
?>
<nav aria-label="breadcrumb" class="mb-3"><ol class="breadcrumb mb-0">
    <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
    <li class="breadcrumb-item active">Batch / Stock</li>
</ol></nav>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-md-3"><div class="stat-card"><div class="stat-icon bg-primary-soft"><i class="bi bi-boxes"></i></div><div><div class="stat-value"><?= (int)$kpis['total_batches'] ?></div><div class="stat-label">Total Batches</div></div></div></div>
    <div class="col-sm-6 col-md-3"><div class="stat-card"><div class="stat-icon bg-success-soft"><i class="bi bi-check-circle"></i></div><div><div class="stat-value"><?= (int)$kpis['available_batches'] ?></div><div class="stat-label">Available</div></div></div></div>
    <div class="col-sm-6 col-md-3"><div class="stat-card"><div class="stat-icon <?= (int)$kpis['expiring_soon']>0?'bg-danger-soft':'bg-success-soft' ?>"><i class="bi bi-hourglass-split"></i></div><div><div class="stat-value" style="<?= (int)$kpis['expiring_soon']>0?'color:#c0392b;':'' ?>"><?= (int)$kpis['expiring_soon'] ?></div><div class="stat-label">Expiring ≤90 days</div></div></div></div>
    <div class="col-sm-6 col-md-3"><div class="stat-card"><div class="stat-icon <?= (int)$kpis['quarantined']>0?'bg-warning-soft':'bg-success-soft' ?>"><i class="bi bi-exclamation-diamond"></i></div><div><div class="stat-value"><?= (int)$kpis['quarantined'] ?></div><div class="stat-label">Quarantined</div></div></div></div>
</div>

<?php ob_start(); ?>
    <form method="GET" action="<?= \App\Core\Url::base() ?>/batch" class="row g-2 align-items-end">
        <div class="col-sm-6 col-md-2"><label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Search</label>
            <input type="text" class="form-control form-control-sm" name="q" value="<?= e($q) ?>" placeholder="Batch, product, SKU..." aria-label="Search batches">
        </div>
        <div class="col-sm-6 col-md-2"><label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Product</label>
            <?php
              $lookupName='product_id'; $lookupType='product';
              $lookupValue=(string)(int)($productId??0) ?: '';
              $lookupLabel=lookupLabelFromList($products??[], $productId??0, 'name', 'sku');
              $lookupRequired=false; $lookupPlaceholder='All products…';
              $lookupErrors=''; $lookupValueMode='id'; $lookupFilterSelector=''; $lookupExtraClass='';
              require __DIR__.'/../partials/lookup_picker.php';
            ?>
        </div>
        <div class="col-sm-6 col-md-2"><label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Supplier</label>
            <?php
              $lookupName='supplier_id'; $lookupType='supplier';
              $lookupValue=(string)(int)($supplierId??0) ?: '';
              $lookupLabel=lookupLabelFromList($suppliers??[], $supplierId??0, 'company_name');
              $lookupRequired=false; $lookupPlaceholder='All suppliers…';
              $lookupErrors=''; $lookupValueMode='id'; $lookupFilterSelector=''; $lookupExtraClass='';
              require __DIR__.'/../partials/lookup_picker.php';
            ?>
        </div>
        <div class="col-sm-6 col-md-2"><label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Status</label>
            <select class="form-select form-select-sm" name="status" aria-label="Filter by batch status">
                <option value="">All</option>
                <?php foreach ($statuses as $val=>$label): ?><option value="<?= $val ?>" <?= $status===$val?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-md-2"><label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Site</label>
            <select class="form-select form-select-sm" name="site_id" aria-label="Filter by site">
                <option value="">All Sites</option>
                <?php foreach ($sites as $st): ?>
                <option value="<?= (int)$st['id'] ?>" <?= (int)$siteId === (int)$st['id'] ? 'selected' : '' ?>><?= e($st['site_name']) ?><?= !empty($st['site_code']) ? ' ('.e($st['site_code']).')' : '' ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-filter me-1"></i>Filter</button>
            <?php if ($q||$productId||$supplierId||$status||$siteId): ?><a href="<?= \App\Core\Url::base() ?>/batch" class="btn btn-outline-secondary btn-sm ms-1"><i class="bi bi-x-circle me-1"></i>Clear</a><?php endif; ?>
            <a href="<?= \App\Core\Url::base() ?>/batch?<?= http_build_query(array_filter(['q'=>$q,'product_id'=>$productId?:'','supplier_id'=>$supplierId?:'','status'=>$status,'site_id'=>$siteId?:'','export'=>'csv'])) ?>" class="btn btn-outline-success btn-sm ms-1"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Export CSV</a>
        </div>
    </form>
<?php
$contentHtml = ob_get_clean();
require __DIR__ . '/../partials/ui/filter_bar.php';
?>

<div class="portal-ui-section-card table-card">
    <div class="card-header"><span><i class="bi bi-boxes me-2"></i><?= $total ?> Batch<?= $total!==1?'es':'' ?></span></div>
    <div class="portal-ui-table-wrap table-responsive">
        <table class="table sortable-table">
            <thead><tr><th>Batch #</th><th>Product</th><th>Supplier</th><th>Expiry</th><th>Site / Location</th><th>Qty Received</th><th>Qty Available</th><th>Status</th><th style="width:130px;">Actions</th></tr></thead>
            <tbody>
            <?php if (empty($batches)): ?>
            <tr><td colspan="9"><?php $message='No batches found.'; $iconClass='bi bi-boxes'; $actionHtml=''; require __DIR__.'/../partials/ui/empty_state.php'; ?></td></tr>
            <?php else: foreach ($batches as $b):
                $isExpired  = ($b['expiry_date'] < $today && $b['status'] === 'available');
                $isExpiring = (!$isExpired && $b['expiry_date'] <= $warn90 && $b['status'] === 'available');
                $rowClass   = $isExpired ? 'table-danger' : ($isExpiring ? 'table-warning' : '');
            ?>
            <tr class="<?= $rowClass ?>">
                <td><a href="<?= \App\Core\Url::base() ?>/batch/<?= $b['id'] ?>" class="fw-semibold text-decoration-none" style="color:#1a3c5e;"><?= e($b['batch_number']) ?></a></td>
                <td><?= e($b['product_name'] ?? '—') ?><div class="text-muted" style="font-size:0.75rem;"><?= e($b['sku'] ?? '') ?></div></td>
                <td><?= e($b['supplier_name'] ?? '—') ?></td>
                <td class="<?= $isExpired?'text-danger fw-semibold':($isExpiring?'text-warning fw-semibold':'') ?>"><?= ukDateSB($b['expiry_date']) ?><?php if ($isExpired): ?> <span class="badge bg-danger" style="font-size:0.65rem;">EXPIRED</span><?php elseif ($isExpiring): ?> <span class="badge bg-warning text-dark" style="font-size:0.65rem;">SOON</span><?php endif; ?></td>
                <td><?= e($b['site_name'] ?? $b['site_profile_name'] ?? '—') ?><?php if (!empty($b['site_code'])): ?> <small class="text-muted">(<?= e($b['site_code']) ?>)</small><?php endif; ?><?php if ($b['storage_location']): ?><div class="text-muted" style="font-size:0.75rem;"><?= e($b['storage_location']) ?></div><?php endif; ?></td>
                <td><?= number_format((float)$b['quantity_received'], 2) ?></td>
                <td class="fw-semibold"><?= number_format((float)$b['quantity_available'], 2) ?></td>
                <?php $label = (string)($statuses[$b['status']] ?? ucfirst((string)$b['status'])); $toneMap=['available'=>'success','quarantined'=>'warning','sold'=>'secondary','transferred'=>'info','expired'=>'danger','damaged'=>'dark','dead_stock'=>'dark','recalled'=>'danger','void'=>'secondary']; $tone=$toneMap[$b['status']]??'secondary'; ?><td><?php require __DIR__.'/../partials/ui/status_badge.php'; ?></td>
                <td>
                    <div class="d-flex gap-1">
                        <a aria-label="View" href="<?= \App\Core\Url::base() ?>/batch/<?= $b['id'] ?>" class="btn btn-sm btn-outline-primary" title="View"><i class="bi bi-eye"></i></a>
                        <?php if (hasAccess('stock_batches','edit') && ($b['status'] ?? '') !== 'void'): ?><a aria-label="Edit" href="<?= \App\Core\Url::base() ?>/batch/<?= $b['id'] ?>/edit" class="btn btn-sm btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a><?php endif; ?>
                        <?php if (($b['status'] ?? '') !== 'void'): ?>
                        <?php $moduleSlug='stock_batches'; $recordId=(int)$b['id']; $recordLabel=$b['batch_number']??('Batch #'.$b['id']); require __DIR__.'/../partials/void_button.php'; ?>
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
            <?php $qStr=http_build_query(array_filter(['q'=>$q,'product_id'=>$productId?:'','supplier_id'=>$supplierId?:'','status'=>$status,'site_id'=>$siteId?:''])); $qStr=$qStr?'&'.$qStr:''; ?>
            <li class="page-item <?= $page<=1?'disabled':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/batch?page=<?= $page-1 ?><?= $qStr ?>"><i class="bi bi-chevron-left"></i></a></li>
            <?php for ($p2=max(1,$page-2); $p2<=min($pag['total_pages'],$page+2); $p2++): ?><li class="page-item <?= $p2===$page?'active':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/batch?page=<?= $p2 ?><?= $qStr ?>"><?= $p2 ?></a></li><?php endfor; ?>
            <li class="page-item <?= $page>=$pag['total_pages']?'disabled':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/batch?page=<?= $page+1 ?><?= $qStr ?>"><i class="bi bi-chevron-right"></i></a></li>
        </ul></nav>
    </div>
    <?php endif; ?>
</div>
</div>
