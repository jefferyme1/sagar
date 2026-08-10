<?php
$appBadge = [
    'pending'   => '<span class="portal-ui-status portal-ui-status--warning">Pending</span>',
    'approved'  => '<span class="portal-ui-status portal-ui-status--success">Approved</span>',
    'suspended' => '<span class="portal-ui-status portal-ui-status--danger">Suspended</span>',
    'rejected'  => '<span class="portal-ui-status portal-ui-status--dark">Rejected</span>',
];
$riskBadge = [
    'low'      => '<span class="portal-ui-status portal-ui-status--success">Low</span>',
    'medium'   => '<span class="portal-ui-status portal-ui-status--warning">Medium</span>',
    'high'     => '<span class="portal-ui-status portal-ui-status--danger">High</span>',
    'critical' => '<span class="portal-ui-status portal-ui-status--dark">Critical</span>',
];
function ukDateSup(?string $d): string {
    if (!$d || $d === '0000-00-00') return '—';
    try { return (new DateTime($d))->format('d/m/Y'); } catch(Exception $e) { return htmlspecialchars($d); }
}
?>
<?php flash('flash_success'); flash('flash_error'); ?>

<div class="portal-ui-page">
<?php
$title = 'Suppliers';
$subtitle = 'Part of Trading Partners — open a supplier to see the Qualification Dossier banner and customer link.';
ob_start();
?>
        <?php if (hasAccess('suppliers','create')): ?>
        <a href="<?= \App\Core\Url::base() ?>/supplier/create" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i>Add Supplier
        </a>
        <?php endif; ?>
        <a href="<?= \App\Core\Url::base() ?>/supplier?<?= http_build_query(array_merge($qStrBase, ['export'=>'csv'])) ?>"
           class="btn btn-outline-success">
            <i class="bi bi-download me-1"></i>Export CSV
        </a>
<?php
$actionsHtml = ob_get_clean();
require __DIR__ . '/../partials/ui/page_header.php';
?>
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
        <li class="breadcrumb-item active">Suppliers</li>
    </ol>
</nav>

<div class="alert alert-info">
  <strong>Trading Partners:</strong> Suppliers can be linked to a Customer (same legal entity).
  Open a supplier → blue <em>Qualification Dossier</em> banner, or use sidebar <strong>Trading Partners → Qualification Dossier</strong>.
</div>

<!-- Filter Bar -->
<?php ob_start(); ?>
    <form method="GET" action="<?= \App\Core\Url::base() ?>/supplier" class="row g-2 align-items-end">
        <div class="col-sm-6 col-md-3">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Search</label>
            <div class="input-group input-group-sm">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" class="form-control" name="q"
                       placeholder="Company, contact, email, city, WDA#..."
                       aria-label="Search suppliers"
                       value="<?= e($q) ?>">
            </div>
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Category</label>
            <select class="form-select form-select-sm" name="category" aria-label="Filter by category">
                <option value="">All Categories</option>
                <?php foreach ($allCategories as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $catFilter === (int)$c['id'] ? 'selected' : '' ?>>
                    <?= e($c['name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Approval Status</label>
            <select class="form-select form-select-sm" name="approved_status" aria-label="Filter by approval status">
                <option value="">All Statuses</option>
                <option value="pending"   <?= $statusFilter === 'pending'   ? 'selected' : '' ?>>Pending</option>
                <option value="approved"  <?= $statusFilter === 'approved'  ? 'selected' : '' ?>>Approved</option>
                <option value="suspended" <?= $statusFilter === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                <option value="rejected"  <?= $statusFilter === 'rejected'  ? 'selected' : '' ?>>Rejected</option>
            </select>
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Risk Level</label>
            <select class="form-select form-select-sm" name="risk_level" aria-label="Filter by risk level">
                <option value="">All Risks</option>
                <option value="low"      <?= $riskFilter === 'low'      ? 'selected' : '' ?>>Low</option>
                <option value="medium"   <?= $riskFilter === 'medium'   ? 'selected' : '' ?>>Medium</option>
                <option value="high"     <?= $riskFilter === 'high'     ? 'selected' : '' ?>>High</option>
                <option value="critical" <?= $riskFilter === 'critical' ? 'selected' : '' ?>>Critical</option>
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="bi bi-filter me-1"></i>Filter
            </button>
            <?php if ($q || $catFilter || $statusFilter || $riskFilter): ?>
            <a href="<?= \App\Core\Url::base() ?>/supplier" class="btn btn-outline-secondary btn-sm ms-1">
                <i class="bi bi-x-circle me-1"></i>Clear
            </a>
            <?php endif; ?>
        </div>
    </form>
<?php
$contentHtml = ob_get_clean();
require __DIR__ . '/../partials/ui/filter_bar.php';
?>

<!-- Suppliers Table -->
<div class="portal-ui-section-card table-card">
    <div class="card-header">
        <span>
            <i class="bi bi-building me-2"></i>
            <?= $total ?> Supplier<?= $total !== 1 ? 's' : '' ?>
            <?= $q ? ' matching &ldquo;<strong>' . e($q) . '</strong>&rdquo;' : '' ?>
        </span>
    </div>
    <div class="portal-ui-table-wrap table-responsive">
        <table class="table sortable-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Company Name</th>
                    <th>Categories</th>
                    <th>Contact</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>WDA#</th>
                    <th>Approval</th>
                    <th>Risk</th>
                    <th>Last Audit</th>
                    <th style="width:130px;">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($suppliers)): ?>
                <tr>
                    <td colspan="11">
                        <?php
                        $message = 'No suppliers found.';
                        $iconClass = 'bi bi-building-x';
                        $actionHtml = ($q || $catFilter || $statusFilter || $riskFilter)
                            ? '<a href="' . \App\Core\Url::base() . '/supplier" class="btn btn-outline-secondary btn-sm">Clear filters</a>'
                            : '';
                        require __DIR__ . '/../partials/ui/empty_state.php';
                        ?>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($suppliers as $s): ?>
                <tr>
                    <td style="color:#9ca3af;font-size:0.76rem;"><?= $s['id'] ?></td>
                    <td>
                        <a href="<?= \App\Core\Url::base() ?>/supplier/<?= $s['id'] ?>"
                           class="fw-semibold text-decoration-none text-dark">
                            <?= e($s['company_name']) ?>
                        </a>
                        <?php if ($s['nhs_supplier']): ?>
                        <i class="bi bi-heart-pulse text-info ms-1" title="NHS Supplier"></i>
                        <?php endif; ?>
                        <?php if ($s['blacklisted']): ?>
                        <i class="bi bi-ban text-danger ms-1" title="Blacklisted"></i>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php
                        if ($s['cat_names']) {
                            $names  = explode('|||', $s['cat_names']);
                            $colors = explode('|||', $s['cat_colors'] ?? '');
                            $icons  = explode('|||', $s['cat_icons'] ?? '');
                            foreach (array_slice($names, 0, 3) as $ci => $cn) {
                                $cc = $colors[$ci] ?? '#6c757d';
                                $ic = $icons[$ci]  ?? 'tag';
                                echo '<span class="badge me-1 mb-1" style="background:'
                                     . htmlspecialchars($cc, ENT_QUOTES)
                                     . ';font-size:0.68rem;" title="' . htmlspecialchars($cn, ENT_QUOTES) . '">'
                                     . '<i class="bi bi-' . htmlspecialchars($ic, ENT_QUOTES) . ' me-1"></i>'
                                     . htmlspecialchars($cn, ENT_QUOTES) . '</span>';
                            }
                            if (count($names) > 3) {
                                echo '<span class="badge bg-secondary" style="font-size:0.68rem;">+' . (count($names)-3) . ' more</span>';
                            }
                        } else {
                            echo '<span class="text-muted">—</span>';
                        }
                        ?>
                    </td>
                    <td><?= e($s['contact_name']) ?></td>
                    <td>
                        <a href="mailto:<?= e($s['email']) ?>" class="text-decoration-none">
                            <?= e($s['email']) ?>
                        </a>
                    </td>
                    <td><?= e($s['phone'] ?? '—') ?></td>
                    <td>
                        <?php if ($s['wda_licence_number'] ?? null): ?>
                        <code style="font-size:0.76rem;"><?= e($s['wda_licence_number']) ?></code>
                        <?php else: ?>
                        <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td><?= $appBadge[$s['approved_status'] ?? 'pending'] ?? e($s['approved_status']) ?></td>
                    <td><?= $riskBadge[$s['risk_level'] ?? 'medium'] ?></td>
                    <td style="font-size:0.78rem;color:#6c757d;">
                        <?= $s['last_audit_date'] ? ukDateSup($s['last_audit_date']) : '<span class="text-muted">Never</span>' ?>
                    </td>
                    <td>
                        <div class="d-flex gap-1 flex-wrap">
                            <a aria-label="View" href="<?= \App\Core\Url::base() ?>/supplier/<?= $s['id'] ?>"
                               class="btn btn-sm btn-outline-primary" title="View">
                                <i class="bi bi-eye"></i>
                            </a>
                            <?php if (hasAccess('suppliers','edit') && ($s['status'] ?? '') !== 'void'): ?>
                            <a aria-label="Edit" href="<?= \App\Core\Url::base() ?>/supplier/<?= $s['id'] ?>/edit"
                               class="btn btn-sm btn-outline-secondary" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <?php endif; ?>
                            <?php if (($s['status'] ?? '') !== 'void'): ?>
                            <?php $moduleSlug='suppliers'; $recordId=(int)$s['id']; $recordLabel=$s['company_name']??('Supplier #'.$s['id']); require __DIR__.'/../partials/void_button.php'; ?>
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
                <?php $qStr = ($qs = http_build_query($qStrBase)) ? '&' . $qs : ''; ?>
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= \App\Core\Url::base() ?>/supplier?page=<?= $page-1 ?><?= $qStr ?>">
                        <i class="bi bi-chevron-left"></i>
                    </a>
                </li>
                <?php for ($p = max(1,$page-2); $p <= min($pag['total_pages'],$page+2); $p++): ?>
                <li class="page-item <?= $p===$page?'active':'' ?>">
                    <a class="page-link" href="<?= \App\Core\Url::base() ?>/supplier?page=<?= $p ?><?= $qStr ?>"><?= $p ?></a>
                </li>
                <?php endfor; ?>
                <li class="page-item <?= $page >= $pag['total_pages']?'disabled':'' ?>">
                    <a class="page-link" href="<?= \App\Core\Url::base() ?>/supplier?page=<?= $page+1 ?><?= $qStr ?>">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </li>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>
</div>
