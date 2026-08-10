<?php flash('flash_success'); flash('flash_error'); ?>

<div class="page-header">
    <div>
        <h1><i class="bi bi-people me-2"></i>User Management</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
                <li class="breadcrumb-item active">Users</li>
            </ol>
        </nav>
    </div>
    <a href="<?= \App\Core\Url::base() ?>/user/create" class="btn btn-primary">
        <i class="bi bi-person-plus me-1"></i>Add User
    </a>
</div>

<div class="table-card">
    <div class="card-header">
        <span><i class="bi bi-people me-2"></i><?= $total ?> User<?= $total !== 1 ? 's' : '' ?></span>
    </div>
    <div class="table-responsive">
        <table class="table sortable-table">
            <thead>
                <tr>
                    <th data-sortable>#</th>
                    <th data-sortable>Name</th>
                    <th data-sortable>Email</th>
                    <th data-sortable>Role</th>
                    <th data-sortable>Primary site</th>
                    <th data-sortable>Status</th>
                    <th data-sortable>Created</th>
                    <th style="width:110px;">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($users)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No users found.</td></tr>
            <?php else: ?>
                <?php foreach ($users as $u): ?>
                <?php $isSelf = ((int)$u['id'] === (int)\App\Core\Session::get('user_id')); ?>
                <tr <?= $isSelf ? 'style="background:#f0f8ff;"' : '' ?>>
                    <td style="color:#9ca3af;font-size:0.8rem;"><?= $u['id'] ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div style="width:30px;height:30px;border-radius:50%;background:<?= $u['role'] === 'admin' ? '#1a3c5e' : ($u['role'] === 'manager' ? '#2ecc71' : '#6c757d') ?>;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:0.78rem;flex-shrink:0;">
                                <?= strtoupper(substr($u['name'], 0, 1)) ?>
                            </div>
                            <span class="fw-semibold"><?= e($u['name']) ?></span>
                            <?php if ($isSelf): ?>
                            <span class="badge bg-info text-dark" style="font-size:0.65rem;">You</span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td><?= e($u['email']) ?></td>
                    <td>
                        <?php
                        $roleColors = [
                            'admin' => 'primary', 'rp' => 'danger', 'deputy_rp' => 'danger',
                            'qa' => 'info', 'warehouse' => 'warning', 'accounts' => 'success',
                            'viewer' => 'secondary', 'inspector' => 'dark',
                            'manager' => 'success', 'staff' => 'secondary',
                        ];
                        $rc = $roleColors[$u['role']] ?? 'secondary';
                        ?>
                        <span class="badge bg-<?= $rc ?>"><?= e(\App\Models\User::ROLES[$u['role']] ?? ucfirst($u['role'])) ?></span>
                    </td>
                    <td style="font-size:0.82rem;">
                      <?= e($u['primary_site_name'] ?? '—') ?>
                      <?php if ((int)($u['site_count'] ?? 0) > 1): ?>
                        <span class="text-muted">+<?= (int)$u['site_count'] - 1 ?></span>
                      <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge badge-status-<?= e($u['status']) ?>">
                            <?= ucfirst(e($u['status'])) ?>
                        </span>
                    </td>
                    <td style="font-size:0.82rem;color:#6c757d;"><?= e($u['created_at']) ?></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a aria-label="Edit" href="<?= \App\Core\Url::base() ?>/user/<?= $u['id'] ?>/edit"
                               class="btn btn-sm btn-outline-secondary" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <?php if (!$isSelf && ($u['status'] ?? '') !== 'void'): ?>
                            <form method="POST" class="d-inline" onsubmit="var r=prompt('Void user \'<?= e(addslashes($u['name'])) ?>\'?\nMandatory reason (account retained for audit):'); if(!r||!r.trim()){alert('Reason is required.'); return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;">
                                <?php csrfField(); ?>
                                <input type="hidden" name="void_id" value="<?= (int)$u['id'] ?>">
                                <input type="hidden" name="void_reason" value="">
                                <button aria-label="Void (retain account)" type="submit" class="btn btn-sm btn-outline-warning" title="Void (retain account)">
                                    <i class="bi bi-slash-circle"></i>
                                </button>
                            </form>
                            <?php elseif ($isSelf): ?>
                            <button aria-label="Cannot void own account" class="btn btn-sm btn-outline-warning" disabled title="Cannot void own account">
                                <i class="bi bi-slash-circle"></i>
                            </button>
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
            Showing <?= $pag['offset'] + 1 ?>–<?= min($pag['offset'] + $perPage, $total) ?> of <?= $total ?>
        </div>
        <nav>
            <ul class="pagination mb-0 pagination-sm">
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= \App\Core\Url::base() ?>/user?page=<?= $page - 1 ?>"><i class="bi bi-chevron-left"></i></a>
                </li>
                <?php for ($p = max(1, $page - 2); $p <= min($pag['total_pages'], $page + 2); $p++): ?>
                <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                    <a class="page-link" href="<?= \App\Core\Url::base() ?>/user?page=<?= $p ?>"><?= $p ?></a>
                </li>
                <?php endfor; ?>
                <li class="page-item <?= $page >= $pag['total_pages'] ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= \App\Core\Url::base() ?>/user?page=<?= $page + 1 ?>"><i class="bi bi-chevron-right"></i></a>
                </li>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>
