<?php flash('flash_success'); flash('flash_error'); ?>

<?php
$catBadge    = ['tablet' => 'primary', 'capsule' => 'info', 'liquid' => 'success', 'injection' => 'danger', 'topical' => 'warning', 'inhaler' => 'secondary', 'other' => 'dark'];
$statusBadge = ['active' => 'success', 'inactive' => 'secondary', 'discontinued' => 'dark', 'void' => 'secondary'];
?>

<div class="page-header">
    <div>
        <h1><i class="bi bi-capsule me-2"></i>Products</h1>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
            <li class="breadcrumb-item active">Products</li>
        </ol></nav>
    </div>
    <div class="d-flex gap-2">
        <?php if (hasAccess('products', 'create')): ?>
        <a href="<?= \App\Core\Url::base() ?>/product/create" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>Add Product</a>
        <?php endif; ?>
        <a href="<?= \App\Core\Url::base() ?>/product?<?= http_build_query(array_filter(['q' => $q, 'category' => $catFilter, 'supplier_id' => $supFilter ?: '', 'status' => $statusFilter, 'export' => 'csv'])) ?>" class="btn btn-outline-success"><i class="bi bi-download me-1"></i>Export CSV</a>
    </div>
</div>

<div class="filter-bar">
    <form method="GET" action="<?= \App\Core\Url::base() ?>/product" class="row g-2 align-items-end">
        <div class="col-md-3 col-sm-6">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Search</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" class="form-control filter-control" name="q" placeholder="Name, SKU, generic..." aria-label="Search products" value="<?= e($q) ?>">
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Category</label>
            <select class="form-select filter-control" name="category" aria-label="Filter by category">
                <option value="">All Categories</option>
                <?php foreach (['tablet', 'capsule', 'liquid', 'injection', 'topical', 'inhaler', 'other'] as $c): ?>
                <option value="<?= $c ?>" <?= $catFilter === $c ? 'selected' : '' ?>><?= ucfirst($c) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 col-sm-6">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Supplier</label>
            <select class="form-select filter-control" name="supplier_id" aria-label="Filter by supplier">
                <option value="">All Suppliers</option>
                <?php foreach ($suppliers as $s): ?>
                <option value="<?= $s['id'] ?>" <?= $supFilter === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['company_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 col-sm-6">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Status</label>
            <select class="form-select filter-control" name="status" aria-label="Filter by product status">
                <option value="">All</option>
                <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                <option value="discontinued" <?= $statusFilter === 'discontinued' ? 'selected' : '' ?>>Discontinued</option>
            </select>
        </div>
        <div class="col-12 d-flex gap-2 mt-1">
            <button type="submit" class="btn btn-primary"><i class="bi bi-filter me-1"></i>Filter</button>
            <?php if ($q || $catFilter || $supFilter || $statusFilter): ?>
            <a href="<?= \App\Core\Url::base() ?>/product" class="btn btn-outline-secondary"><i class="bi bi-x-circle me-1"></i>Clear</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="table-card">
    <div class="card-header">
        <span><i class="bi bi-capsule me-2"></i><?= $total ?> Product<?= $total !== 1 ? 's' : '' ?></span>
    </div>
    <div class="table-responsive">
        <table class="table sortable-table" style="font-size:0.83rem;">
            <thead><tr>
                <th>#</th><th>Name</th><th>Category</th><th>SKU</th><th>Supplier</th>
                <th>Available</th><th>Reorder</th><th>Cost £</th><th>Sell £</th><th>Status</th><th style="width:120px;">Actions</th>
            </tr></thead>
            <tbody>
            <?php if (empty($products)): ?>
                <tr><td colspan="11" class="text-center text-muted py-5">
                    <i class="bi bi-capsule display-6 d-block mb-2 opacity-25"></i>No products found.
                    <?php if ($q || $catFilter || $supFilter): ?><a href="<?= \App\Core\Url::base() ?>/product">Clear filters</a><?php endif; ?>
                </td></tr>
            <?php else: ?>
            <?php foreach ($products as $p): ?>
            <?php
                $avail    = (float)($p['available_qty'] ?? 0);
                $isLow    = ($avail > 0 && $avail <= $p['reorder_level']);
                $isOut    = ($avail == 0);
                $rowClass = $isOut ? 'table-danger' : ($isLow ? 'table-warning' : '');
            ?>
            <tr class="<?= $rowClass ?>">
                <td style="color:#9ca3af;font-size:0.76rem;"><?= $p['id'] ?></td>
                <td>
                    <a href="<?= \App\Core\Url::base() ?>/product/<?= $p['id'] ?>" class="fw-semibold text-decoration-none text-dark"><?= e($p['name']) ?><?php if (trim((string)($p['pack_size'] ?? '')) !== ''): ?> (<?= e($p['pack_size']) ?>)<?php endif; ?></a>
                    <?php if ($p['generic_name']): ?><div class="text-muted" style="font-size:0.72rem;"><?= e($p['generic_name']) ?></div><?php endif; ?>
                    <?php if ($isOut): ?><span class="badge bg-danger" style="font-size:0.65rem;">OUT OF STOCK</span><?php elseif ($isLow): ?><span class="badge bg-warning text-dark" style="font-size:0.65rem;">LOW STOCK</span><?php endif; ?>
                    <?php if ($p['controlled_drug_schedule'] !== 'none'): ?><span class="badge bg-danger" style="font-size:0.65rem;" title="Controlled Drug">CD Sch.<?= e($p['controlled_drug_schedule']) ?></span><?php endif; ?>
                    <?php if ($p['cold_chain_required']): ?><i class="bi bi-snow text-info ms-1" title="Cold Chain Required"></i><?php endif; ?>
                </td>
                <td><span class="badge bg-<?= $catBadge[$p['category']] ?? 'secondary' ?>"><?= ucfirst(e($p['category'])) ?></span></td>
                <td><code style="font-size:0.76rem;"><?= e($p['sku'] ?? '—') ?></code></td>
                <td><?= e($p['supplier_name'] ?? '—') ?></td>
                <td class="fw-semibold <?= $isOut ? 'text-danger' : ($isLow ? 'text-warning' : '') ?>" title="Sellable qty from available stock batches"><?= number_format($avail, 2) ?></td>
                <td class="text-muted"><?= number_format((float)$p['reorder_level'], 2) ?></td>
                <td>£<?= number_format((float)$p['cost_price'], 2) ?></td>
                <td>£<?= number_format((float)$p['selling_price'], 2) ?></td>
                <td><span class="badge bg-<?= $statusBadge[$p['status']] ?? 'secondary' ?>"><?= ucfirst(e($p['status'])) ?></span></td>
                <td>
                    <div class="d-flex gap-1 flex-wrap">
                        <a aria-label="View" href="<?= \App\Core\Url::base() ?>/product/<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary" title="View"><i class="bi bi-eye"></i></a>
                        <?php if (hasAccess('products', 'edit') && ($p['status'] ?? '') !== 'void'): ?>
                        <a aria-label="Edit" href="<?= \App\Core\Url::base() ?>/product/<?= $p['id'] ?>/edit" class="btn btn-sm btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
                        <?php endif; ?>
                        <?php if (($p['status'] ?? '') !== 'void'): ?>
                        <?php $moduleSlug='products'; $recordId=(int)$p['id']; $recordLabel=$p['name']??('Product #'.$p['id']); require __DIR__.'/../partials/void_button.php'; ?>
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
        <div style="font-size:0.8rem;color:#6c757d;">Showing <?= $offset + 1 ?>–<?= min($offset + $perPage, $total) ?> of <?= $total ?></div>
        <nav><ul class="pagination mb-0 pagination-sm">
            <?php $qStr = http_build_query(array_filter(['q' => $q, 'category' => $catFilter, 'supplier_id' => $supFilter ?: '', 'status' => $statusFilter])); $qStr = $qStr ? '&' . $qStr : ''; ?>
            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/product?page=<?= $page - 1 ?><?= $qStr ?>"><i class="bi bi-chevron-left"></i></a></li>
            <?php for ($p2 = max(1, $page - 2); $p2 <= min($pag['total_pages'], $page + 2); $p2++): ?>
            <li class="page-item <?= $p2 === $page ? 'active' : '' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/product?page=<?= $p2 ?><?= $qStr ?>"><?= $p2 ?></a></li>
            <?php endfor; ?>
            <li class="page-item <?= $page >= $pag['total_pages'] ? 'disabled' : '' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/product?page=<?= $page + 1 ?><?= $qStr ?>"><i class="bi bi-chevron-right"></i></a></li>
        </ul></nav>
    </div>
    <?php endif; ?>
</div>
