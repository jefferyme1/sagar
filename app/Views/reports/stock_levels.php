<div class="page-header">
    <div><h1><i class="bi bi-boxes me-2"></i>Stock Levels Report</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/report">Reports</a></li>
        <li class="breadcrumb-item active">Stock Levels</li>
    </ol></nav></div>
    <a href="<?= \App\Core\Url::base() ?>/report/stock-levels?filter=<?= e($filter) ?>&export=csv" class="btn btn-outline-success"><i class="bi bi-download me-1"></i>Export CSV</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-4"><div class="stat-card"><div class="stat-icon bg-info-soft"><i class="bi bi-capsule"></i></div><div><div class="stat-value"><?= $kpi['total'] ?></div><div class="stat-label">Active Products</div></div></div></div>
    <div class="col-sm-4"><div class="stat-card"><div class="stat-icon bg-warning-soft"><i class="bi bi-exclamation-triangle"></i></div><div><div class="stat-value" style="color:#d68910;"><?= $kpi['low_stock'] ?></div><div class="stat-label">Low Stock</div></div></div></div>
    <div class="col-sm-4"><div class="stat-card"><div class="stat-icon bg-danger-soft"><i class="bi bi-x-circle"></i></div><div><div class="stat-value" style="color:#c0392b;"><?= $kpi['out_of_stock'] ?></div><div class="stat-label">Out of Stock</div></div></div></div>
</div>

<div class="filter-bar mb-3">
    <form method="GET" action="<?= \App\Core\Url::base() ?>/report/stock-levels" class="d-flex gap-2 align-items-center flex-wrap">
        <div class="btn-group btn-group-sm" role="group">
            <a href="<?= \App\Core\Url::base() ?>/report/stock-levels" class="btn btn-<?= $filter===''?'primary':'outline-secondary' ?>">All</a>
            <a href="<?= \App\Core\Url::base() ?>/report/stock-levels?filter=out" class="btn btn-<?= $filter==='out'?'danger':'outline-danger' ?>">Out of Stock</a>
            <a href="<?= \App\Core\Url::base() ?>/report/stock-levels?filter=low" class="btn btn-<?= $filter==='low'?'warning':'outline-warning' ?>">Low Stock</a>
            <a href="<?= \App\Core\Url::base() ?>/report/stock-levels?filter=reorder" class="btn btn-<?= $filter==='reorder'?'info':'outline-info' ?>">Needs Reorder</a>
        </div>
    </form>
</div>

<div class="table-card">
    <div class="card-header"><span><i class="bi bi-boxes me-2"></i><?= count($products) ?> Product<?= count($products)!==1?'s':'' ?></span></div>
    <div class="table-responsive">
        <table class="table sortable-table" style="font-size:0.83rem;">
            <thead><tr><th>Name</th><th>Category</th><th>SKU</th><th>Supplier</th><th class="text-end">Current Stock</th><th class="text-end">Reorder Level</th><th class="text-end">Reorder Qty</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (empty($products)): ?><tr><td colspan="9" class="text-center text-muted py-5">No products found.</td></tr>
            <?php else: foreach ($products as $p):
                $isOut = $p['current_stock'] == 0;
                $isLow = $p['current_stock'] > 0 && $p['current_stock'] <= $p['reorder_level'];
                $rowClass = $isOut ? 'table-danger' : ($isLow ? 'table-warning' : '');
            ?>
            <tr class="<?= $rowClass ?>">
                <td><a href="<?= \App\Core\Url::base() ?>/product/<?= $p['id'] ?>" class="fw-semibold text-decoration-none text-dark"><?= e($p['name']) ?></a></td>
                <td><span class="badge bg-secondary" style="font-size:0.7rem;"><?= ucfirst(e($p['category'])) ?></span></td>
                <td><code style="font-size:0.76rem;"><?= e($p['sku']??'—') ?></code></td>
                <td><?= e($p['supplier_name']??'—') ?></td>
                <td class="text-end fw-bold <?= $isOut?'text-danger':($isLow?'text-warning':'') ?>">
                    <?= number_format((float)$p['current_stock'],2) ?>
                    <?php if ($isOut): ?><span class="badge bg-danger ms-1" style="font-size:0.65rem;">OUT</span>
                    <?php elseif ($isLow): ?><span class="badge bg-warning text-dark ms-1" style="font-size:0.65rem;">LOW</span><?php endif; ?>
                </td>
                <td class="text-end"><?= number_format((float)$p['reorder_level'],2) ?></td>
                <td class="text-end"><?= number_format((float)$p['reorder_quantity'],2) ?></td>
                <td><span class="badge bg-<?= $p['status']==='active'?'success':'secondary' ?>"><?= ucfirst(e($p['status'])) ?></span></td>
                <td><a href="<?= \App\Core\Url::base() ?>/product/<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
