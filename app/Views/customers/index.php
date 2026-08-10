<?php flash('flash_success'); flash('flash_error'); ?>

<?php
$approvalBadge = ['pending' => 'warning', 'approved' => 'success', 'suspended' => 'danger', 'rejected' => 'dark'];
$accountBadge  = ['active' => 'success', 'inactive' => 'secondary', 'suspended' => 'danger', 'reopened' => 'info', 'closed' => 'secondary', 'void' => 'dark'];
$riskBadge     = ['low' => 'success', 'medium' => 'warning', 'high' => 'danger', 'critical' => 'dark'];
?>

<div class="page-header">
    <div>
        <h1><i class="bi bi-people me-2"></i>Customers</h1>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
            <li class="breadcrumb-item active">Customers</li>
        </ol></nav>
        <p class="text-muted mb-0 mt-1" style="font-size:.85rem">Part of <strong>Trading Partners</strong> — open a customer to see the Qualification Dossier banner and supplier link.</p>
    </div>
    <div class="d-flex gap-2">
        <?php if (hasAccess('customers', 'create')): ?>
        <a href="<?= \App\Core\Url::base() ?>/customer/create" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>Add Customer</a>
        <?php endif; ?>
        <a href="<?= \App\Core\Url::base() ?>/customer?<?= http_build_query(array_filter(['q' => $q, 'approval_status' => $approvalFilter, 'account_status' => $accountFilter, 'risk_rating' => $riskFilter, 'export' => 'csv'])) ?>" class="btn btn-outline-success"><i class="bi bi-download me-1"></i>Export CSV</a>
    </div>
</div>

<div class="alert alert-info">
  <strong>Trading Partners:</strong> Customers and Suppliers stay as roles of the same organisation.
  Open a customer → blue <em>Qualification Dossier</em> banner, or use sidebar <strong>Trading Partners → Qualification Dossier</strong>.
</div>

<div class="filter-bar">
    <form method="GET" action="<?= \App\Core\Url::base() ?>/customer" class="row g-2 align-items-end">
        <div class="col-sm-6 col-md-3">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Search</label>
            <div class="input-group input-group-sm"><span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="text" class="form-control" name="q" placeholder="Name, licence, contact, city..." aria-label="Search customers" value="<?= e($q) ?>"></div>
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Approval</label>
            <select class="form-select form-select-sm" name="approval_status" aria-label="Filter by approval status">
                <option value="">All</option>
                <?php foreach (['pending', 'approved', 'suspended', 'rejected'] as $s): ?>
                <option value="<?= $s ?>" <?= $approvalFilter === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Account Status</label>
            <select class="form-select form-select-sm" name="account_status" aria-label="Filter by account status">
                <option value="">All</option>
                <?php foreach (['active', 'inactive', 'suspended', 'reopened', 'closed', 'void'] as $s): ?>
                <option value="<?= $s ?>" <?= $accountFilter === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Risk Rating</label>
            <select class="form-select form-select-sm" name="risk_rating" aria-label="Filter by risk rating">
                <option value="">All</option>
                <?php foreach (['low', 'medium', 'high', 'critical'] as $r): ?>
                <option value="<?= $r ?>" <?= $riskFilter === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-filter me-1"></i>Filter</button>
            <?php if ($q || $approvalFilter || $accountFilter || $riskFilter): ?>
            <a href="<?= \App\Core\Url::base() ?>/customer" class="btn btn-outline-secondary btn-sm ms-1"><i class="bi bi-x-circle me-1"></i>Clear</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="table-card">
    <div class="card-header">
        <span><i class="bi bi-people me-2"></i><?= $total ?> Customer<?= $total !== 1 ? 's' : '' ?></span>
    </div>
    <div class="table-responsive">
        <table class="table sortable-table" style="font-size:0.83rem;">
            <thead><tr>
                <th>#</th><th>Customer</th><th>Type</th><th>Licence</th><th>Approval</th>
                <th>Risk</th><th>Main Contact</th><th>Account Status</th><th>Next Review</th><th style="width:120px;">Actions</th>
            </tr></thead>
            <tbody>
            <?php if (empty($customers)): ?>
                <tr><td colspan="10" class="text-center text-muted py-5">
                    <i class="bi bi-people display-6 d-block mb-2 opacity-25"></i>No customers found.
                    <?php if ($q || $approvalFilter || $accountFilter || $riskFilter): ?><a href="<?= \App\Core\Url::base() ?>/customer">Clear filters</a><?php endif; ?>
                </td></tr>
            <?php else: ?>
            <?php foreach ($customers as $c): ?>
            <?php
                $licenceExpired = !empty($c['licence_expiry_date']) && strtotime($c['licence_expiry_date']) < time();
                $licenceSoon    = !empty($c['licence_expiry_date']) && !$licenceExpired && (strtotime($c['licence_expiry_date']) - time()) / 86400 <= 60;
            ?>
            <tr class="<?= $licenceExpired ? 'table-danger' : ($licenceSoon ? 'table-warning' : '') ?>">
                <td style="color:#9ca3af;font-size:0.76rem;"><?= $c['id'] ?></td>
                <td>
                    <a href="<?= \App\Core\Url::base() ?>/customer/<?= $c['id'] ?>" class="fw-semibold text-decoration-none text-dark"><?= e($c['customer_name']) ?></a>
                    <?php if ($c['city']): ?><div class="text-muted" style="font-size:0.72rem;"><?= e($c['city']) ?></div><?php endif; ?>
                    <?php if (!empty($c['cat_names'])): ?>
                    <div class="mt-1">
                      <?php
                        $names = explode('|||', $c['cat_names']);
                        $colors = explode('|||', $c['cat_colors'] ?? '');
                        foreach ($names as $i => $n):
                      ?>
                        <span class="badge me-1" style="background:<?= e($colors[$i] ?? '#0d6efd') ?>;font-size:.65rem"><?= e($n) ?></span>
                      <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </td>
                <td><?= $c['customer_type'] ? ucfirst(e($c['customer_type'])) : '—' ?></td>
                <td>
                    <code style="font-size:0.76rem;"><?= e($c['licence_number'] ?? '—') ?></code>
                    <?php if ($licenceExpired): ?><span class="badge bg-danger" style="font-size:0.65rem;">EXPIRED</span>
                    <?php elseif ($licenceSoon): ?><span class="badge bg-warning text-dark" style="font-size:0.65rem;">EXPIRING SOON</span><?php endif; ?>
                </td>
                <td><span class="badge bg-<?= $approvalBadge[$c['approval_status']] ?? 'secondary' ?>"><?= ucfirst(e($c['approval_status'])) ?></span></td>
                <td><span class="badge bg-<?= $riskBadge[$c['risk_rating']] ?? 'secondary' ?>"><?= ucfirst(e($c['risk_rating'])) ?></span></td>
                <td>
                    <?= e($c['main_contact_name'] ?? '—') ?>
                    <?php if ($c['main_contact_phone']): ?><div class="text-muted" style="font-size:0.72rem;"><?= e($c['main_contact_phone']) ?></div><?php endif; ?>
                </td>
                <td><span class="badge bg-<?= $accountBadge[$c['account_status']] ?? 'secondary' ?>"><?= ucfirst(e($c['account_status'])) ?></span></td>
                <td><?= $c['next_review_date'] ? date('d M Y', strtotime($c['next_review_date'])) : '—' ?></td>
                <td>
                    <div class="d-flex gap-1 flex-wrap">
                        <a aria-label="View" href="<?= \App\Core\Url::base() ?>/customer/<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary" title="View"><i class="bi bi-eye"></i></a>
                        <?php if (hasAccess('customers', 'edit') && ($c['account_status'] ?? '') !== 'void'): ?>
                        <a aria-label="Edit" href="<?= \App\Core\Url::base() ?>/customer/<?= $c['id'] ?>/edit" class="btn btn-sm btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
                        <?php endif; ?>
                        <?php if (($c['account_status'] ?? '') !== 'void'): ?>
                        <?php $moduleSlug='customers'; $recordId=(int)$c['id']; $recordLabel=$c['customer_name']??('Customer #'.$c['id']); require __DIR__.'/../partials/void_button.php'; ?>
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
            <?php $qStr = http_build_query(array_filter(['q' => $q, 'approval_status' => $approvalFilter, 'account_status' => $accountFilter, 'risk_rating' => $riskFilter])); $qStr = $qStr ? '&' . $qStr : ''; ?>
            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/customer?page=<?= $page - 1 ?><?= $qStr ?>"><i class="bi bi-chevron-left"></i></a></li>
            <?php for ($p2 = max(1, $page - 2); $p2 <= min($pag['total_pages'], $page + 2); $p2++): ?>
            <li class="page-item <?= $p2 === $page ? 'active' : '' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/customer?page=<?= $p2 ?><?= $qStr ?>"><?= $p2 ?></a></li>
            <?php endfor; ?>
            <li class="page-item <?= $page >= $pag['total_pages'] ? 'disabled' : '' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/customer?page=<?= $page + 1 ?><?= $qStr ?>"><i class="bi bi-chevron-right"></i></a></li>
        </ul></nav>
    </div>
    <?php endif; ?>
</div>
