<?php flash('flash_success'); flash('flash_error'); ?>

<div class="page-header">
    <div>
        <h1><i class="bi bi-receipt me-2"></i>Invoices</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
                <li class="breadcrumb-item active">Invoices</li>
            </ol>
        </nav>
    </div>
    <a href="<?= \App\Core\Url::base() ?>/invoice/create" class="btn btn-primary">
        <i class="bi bi-plus-circle me-1"></i>New Invoice
    </a>
</div>

<!-- Filter Bar -->
<div class="filter-bar">
    <form method="GET" action="<?= \App\Core\Url::base() ?>/invoice" class="row g-2 align-items-end">
        <div class="col-sm-6 col-md-3">
            <label class="form-label mb-1" style="font-size:0.8rem;font-weight:600;">Status</label>
            <select class="form-select form-select-sm" name="status">
                <option value="">All Statuses</option>
                <option value="draft"   <?= $status === 'draft'   ? 'selected' : '' ?>>Draft</option>
                <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="paid"    <?= $status === 'paid'    ? 'selected' : '' ?>>Paid</option>
                <option value="overdue" <?= $status === 'overdue' ? 'selected' : '' ?>>Overdue</option>
            </select>
        </div>
        <div class="col-sm-6 col-md-3">
            <label class="form-label mb-1" style="font-size:0.8rem;font-weight:600;">Supplier</label>
            <select class="form-select form-select-sm" name="supplier_id">
                <option value="">All Suppliers</option>
                <?php foreach ($suppliers as $s): ?>
                <option value="<?= $s['id'] ?>" <?= $supplierId === (int)$s['id'] ? 'selected' : '' ?>>
                    <?= e($s['company_name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.8rem;font-weight:600;">Date From</label>
            <input type="date" class="form-control form-control-sm" name="date_from" value="<?= e($dateFrom) ?>">
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.8rem;font-weight:600;">Date To</label>
            <input type="date" class="form-control form-control-sm" name="date_to" value="<?= e($dateTo) ?>">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="bi bi-filter me-1"></i>Filter
            </button>
            <?php if ($status || $dateFrom || $dateTo || $supplierId): ?>
            <a href="<?= \App\Core\Url::base() ?>/invoice" class="btn btn-outline-secondary btn-sm ms-1">
                <i class="bi bi-x-circle me-1"></i>Clear
            </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Invoices Table -->
<div class="table-card">
    <div class="card-header">
        <span>
            <i class="bi bi-receipt me-2"></i>
            <?= $total ?> Invoice<?= $total !== 1 ? 's' : '' ?>
        </span>
        <?php if ($total > 0): ?>
        <span class="text-muted" style="font-size:0.8rem;">
            Total Value: <strong>£<?= number_format($filteredTotal, 2) ?></strong>
        </span>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table sortable-table">
            <thead>
                <tr>
                    <th data-sortable>Invoice #</th>
                    <th data-sortable>Supplier</th>
                    <th data-sortable>Invoice Date</th>
                    <th data-sortable>Due Date</th>
                    <th data-sortable>Total (£)</th>
                    <th data-sortable>Status</th>
                    <th style="width:120px;">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($invoices)): ?>
                <tr>
                    <td colspan="7" class="text-center text-muted py-5">
                        <i class="bi bi-receipt display-6 d-block mb-2 opacity-25"></i>
                        No invoices found.
                        <?php if ($status || $dateFrom || $dateTo || $supplierId): ?>
                        <a href="<?= \App\Core\Url::base() ?>/invoice">Clear filters</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($invoices as $inv): ?>
                <?php
                $dueDate = new DateTime($inv['due_date']);
                $now     = new DateTime();
                $isOverdue = ($inv['status'] !== 'paid' && $inv['status'] !== 'draft' && $dueDate < $now);
                ?>
                <tr>
                    <td>
                        <a href="<?= \App\Core\Url::base() ?>/invoice/<?= $inv['id'] ?>" class="fw-semibold text-decoration-none"
                           style="color:#1a3c5e;">
                            <?= e($inv['invoice_number']) ?>
                        </a>
                    </td>
                    <td>
                        <a href="<?= \App\Core\Url::base() ?>/supplier/<?= $inv['supplier_id'] ?>" class="text-decoration-none text-dark">
                            <?= e($inv['company_name']) ?>
                        </a>
                    </td>
                    <td><?= e($inv['invoice_date']) ?></td>
                    <td class="<?= $isOverdue ? 'text-danger fw-semibold' : '' ?>">
                        <?= e($inv['due_date']) ?>
                        <?php if ($isOverdue): ?>
                        <i class="bi bi-exclamation-triangle-fill ms-1" title="Overdue"></i>
                        <?php endif; ?>
                    </td>
                    <td><strong>£<?= number_format((float)$inv['total_amount'], 2) ?></strong></td>
                    <td>
                        <span class="badge badge-status-<?= e($inv['status']) ?>">
                            <?= ucfirst(e($inv['status'])) ?>
                        </span>
                    </td>
                    <td>
                        <div class="d-flex gap-1">
                            <a aria-label="View" href="<?= \App\Core\Url::base() ?>/invoice/<?= $inv['id'] ?>"
                               class="btn btn-sm btn-outline-primary" title="View">
                                <i class="bi bi-eye"></i>
                            </a>
                            <a aria-label="Edit" href="<?= \App\Core\Url::base() ?>/invoice/<?= $inv['id'] ?>/edit"
                               class="btn btn-sm btn-outline-secondary" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <?php if (($inv['status'] ?? '') !== 'void'): ?>
                            <?php $moduleSlug='invoices'; $recordId=(int)$inv['id']; $recordLabel=$inv['invoice_number']??('Invoice #'.$inv['id']); $voidButtonRequiredAction='void'; require __DIR__.'/../partials/void_button.php'; ?>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($pag['total_pages'] > 1): ?>
    <div class="d-flex align-items-center justify-content-between px-3 py-3 border-top">
        <div style="font-size:0.8rem;color:#6c757d;">
            Showing <?= $offset + 1 ?>–<?= min($offset + $perPage, $total) ?> of <?= $total ?>
        </div>
        <nav>
            <ul class="pagination mb-0 pagination-sm">
                <?php
                $qStr = http_build_query(array_filter([
                    'status'      => $status,
                    'supplier_id' => $supplierId ?: '',
                    'date_from'   => $dateFrom,
                    'date_to'     => $dateTo,
                ]));
                $qStr = $qStr ? '&' . $qStr : '';
                ?>
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= \App\Core\Url::base() ?>/invoice?page=<?= $page - 1 ?><?= $qStr ?>">
                        <i class="bi bi-chevron-left"></i>
                    </a>
                </li>
                <?php for ($p = max(1, $page - 2); $p <= min($pag['total_pages'], $page + 2); $p++): ?>
                <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                    <a class="page-link" href="<?= \App\Core\Url::base() ?>/invoice?page=<?= $p ?><?= $qStr ?>"><?= $p ?></a>
                </li>
                <?php endfor; ?>
                <li class="page-item <?= $page >= $pag['total_pages'] ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= \App\Core\Url::base() ?>/invoice?page=<?= $page + 1 ?><?= $qStr ?>">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </li>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>
