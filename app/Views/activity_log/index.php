<?php flash('flash_success'); flash('flash_error'); ?>

<div class="page-header">
    <div>
        <h1><i class="bi bi-clock-history me-2"></i>Activity Log</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
                <li class="breadcrumb-item active">Activity Log</li>
            </ol>
        </nav>
    </div>
    <?php
    $csvParams = array_merge($qStrParts, ['export' => 'csv']);
    ?>
    <a href="<?= \App\Core\Url::base() ?>/activity-log?<?= http_build_query($csvParams) ?>" class="btn btn-outline-success">
        <i class="bi bi-download me-1"></i>Export CSV
    </a>
</div>

<!-- UK Compliance Notice -->
<div class="alert alert-info py-2 mb-3" style="font-size:0.83rem;">
    <i class="bi bi-shield-check me-2"></i>
    <strong>This audit log is maintained in compliance with UK GDP Guidelines and UK GDPR.</strong>
    Retention-flagged records (🔒) must be retained for a minimum of <strong>5 years</strong> and must not be amended or deleted.
</div>

<!-- Filter Bar -->
<div class="filter-bar">
    <form method="GET" action="<?= \App\Core\Url::base() ?>/activity-log" class="row g-2 align-items-end">
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">User</label>
            <select class="form-select form-select-sm" name="user_id">
                <option value="">All Users</option>
                <?php foreach ($allUsers as $u): ?>
                <option value="<?= $u['id'] ?>" <?= $userId === (int)$u['id'] ? 'selected' : '' ?>>
                    <?= e($u['name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Module</label>
            <select class="form-select form-select-sm" name="module">
                <option value="">All Modules</option>
                <?php foreach ($allModules as $mod): ?>
                <option value="<?= e($mod) ?>" <?= $module === $mod ? 'selected' : '' ?>>
                    <?= e($mod) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-4 col-md-1">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Severity</label>
            <select class="form-select form-select-sm" name="severity">
                <option value="">All</option>
                <option value="info"     <?= $severity === 'info'     ? 'selected' : '' ?>>Info</option>
                <option value="warning"  <?= $severity === 'warning'  ? 'selected' : '' ?>>Warning</option>
                <option value="critical" <?= $severity === 'critical' ? 'selected' : '' ?>>Critical</option>
            </select>
        </div>
        <div class="col-sm-4 col-md-1">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Record Type</label>
            <select class="form-select form-select-sm" name="record_type">
                <option value="">All</option>
                <?php foreach ($allRecordTypes as $rt): ?>
                <option value="<?= e($rt) ?>" <?= $recordType === $rt ? 'selected' : '' ?>><?= e($rt) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-4 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Action contains</label>
            <input type="text" class="form-control form-control-sm" name="action_q"
                   value="<?= e($action) ?>" placeholder="LOGIN, CREATE...">
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Date From</label>
            <input type="date" class="form-control form-control-sm" name="date_from" value="<?= e($dateFrom) ?>">
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Date To</label>
            <input type="date" class="form-control form-control-sm" name="date_to" value="<?= e($dateTo) ?>">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="bi bi-filter me-1"></i>Filter
            </button>
            <?php if ($qStrParts): ?>
            <a href="<?= \App\Core\Url::base() ?>/activity-log" class="btn btn-outline-secondary btn-sm ms-1">
                <i class="bi bi-x-circle me-1"></i>Clear
            </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Log Table -->
<div class="table-card">
    <div class="card-header">
        <span>
            <i class="bi bi-clock-history me-2"></i>
            <?= number_format($total) ?> Log Entr<?= $total !== 1 ? 'ies' : 'y' ?>
        </span>
        <span style="font-size:0.78rem;color:#9ca3af;">
            Page <?= $page ?> of <?= $pag['total_pages'] ?>
        </span>
    </div>
    <div class="table-responsive">
        <table class="table sortable-table" style="font-size:0.83rem;">
            <thead>
                <tr>
                    <th style="width:155px;">Date/Time (UK)</th>
                    <th style="width:130px;">User</th>
                    <th style="width:90px;">Action</th>
                    <th style="width:110px;">Module</th>
                    <th style="width:110px;">Record</th>
                    <th>Description</th>
                    <th style="width:90px;">Severity</th>
                    <th style="width:120px;">IP Address</th>
                    <th style="width:60px;">Changes</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($logs)): ?>
                <tr>
                    <td colspan="9" class="text-center text-muted py-5">
                        <i class="bi bi-clock-history display-6 d-block mb-2 opacity-25"></i>
                        No activity records found.
                    </td>
                </tr>
            <?php else: ?>
                <?php
                $actionColors = [
                    'LOGIN'=>'success','LOGOUT'=>'secondary','CREATE'=>'primary',
                    'UPDATE'=>'info','DELETE'=>'danger','VIEW'=>'light','EXPORT'=>'warning',
                ];
                $sevInfo = [
                    'info'     => ['cls'=>'primary',  'icon'=>'info-circle'],
                    'warning'  => ['cls'=>'warning',  'icon'=>'exclamation-triangle'],
                    'critical' => ['cls'=>'danger',   'icon'=>'exclamation-octagon'],
                ];
                foreach ($logs as $i => $log):
                    $hasChanges = !empty($log['old_values']) || !empty($log['new_values']);
                    $collapseId = 'log-collapse-' . $i;
                    $si = $sevInfo[$log['severity'] ?? 'info'] ?? $sevInfo['info'];
                ?>
                <tr>
                    <td style="white-space:nowrap;color:#6c757d;font-size:0.78rem;">
                        <?php
                        try {
                            $dt = new DateTime($log['created_at']);
                            $dt->setTimezone(new DateTimeZone('Europe/London'));
                            echo $dt->format('d/m/Y H:i:s');
                        } catch (Exception $e) {
                            echo e($log['created_at']);
                        }
                        ?>
                    </td>
                    <td>
                        <?php if ($log['user_name']): ?>
                        <div class="d-flex align-items-center gap-1">
                            <div style="width:20px;height:20px;border-radius:50%;background:var(--primary);
                                        display:flex;align-items:center;justify-content:center;
                                        color:#fff;font-size:0.6rem;font-weight:700;flex-shrink:0;">
                                <?= strtoupper(substr($log['user_name'],0,1)) ?>
                            </div>
                            <span style="font-size:0.8rem;"><?= e($log['user_name']) ?></span>
                        </div>
                        <?php else: ?>
                        <span class="text-muted" style="font-size:0.8rem;">System</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php $ac = $actionColors[$log['action']] ?? 'dark'; ?>
                        <span class="badge bg-<?= $ac ?> <?= $ac==='light' ? 'text-dark border' : '' ?>">
                            <?= e($log['action']) ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge bg-light text-dark border" style="font-size:0.7rem;">
                            <?= e($log['module']) ?>
                        </span>
                    </td>
                    <td style="font-size:0.78rem;color:#6c757d;">
                        <?php if ($log['record_type'] && $log['record_id']): ?>
                        <span><?= e($log['record_type']) ?> #<?= (int)$log['record_id'] ?></span>
                        <?php else: ?>
                        <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td style="font-size:0.83rem;"><?= e($log['description']) ?></td>
                    <td>
                        <span class="badge bg-<?= $si['cls'] ?>">
                            <i class="bi bi-<?= $si['icon'] ?> me-1"></i>
                            <?= ucfirst($log['severity'] ?? 'info') ?>
                        </span>
                        <?php if ($log['retention_flag']): ?>
                        <span title="Must be retained per UK law" style="cursor:help;">🔒</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <code style="font-size:0.75rem;color:#6c757d;">
                            <?= e($log['ip_address'] ?? '—') ?>
                        </code>
                    </td>
                    <td class="text-center">
                        <?php if ($hasChanges): ?>
                        <button aria-label="Show changes" class="btn btn-sm btn-outline-secondary py-0 px-1"
                                data-bs-toggle="collapse"
                                data-bs-target="#<?= $collapseId ?>"
                                title="Show changes">
                            <i class="bi bi-code-slash"></i>
                        </button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php if ($hasChanges): ?>
                <tr>
                    <td colspan="9" class="p-0">
                        <div class="collapse" id="<?= $collapseId ?>">
                            <div class="p-3" style="background:#f8f9fa;font-size:0.78rem;">
                                <div class="row g-2">
                                    <?php if ($log['old_values']): ?>
                                    <div class="col-md-6">
                                        <div class="fw-bold text-danger mb-1">
                                            <i class="bi bi-arrow-left me-1"></i>Before (Old Values):
                                        </div>
                                        <pre style="font-size:0.72rem;background:#fff5f5;padding:8px;border-radius:4px;border:1px solid #f5c6cb;overflow:auto;max-height:200px;"><?= e(json_encode(json_decode($log['old_values'], true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
                                    </div>
                                    <?php endif; ?>
                                    <?php if ($log['new_values']): ?>
                                    <div class="col-md-6">
                                        <div class="fw-bold text-success mb-1">
                                            <i class="bi bi-arrow-right me-1"></i>After (New Values):
                                        </div>
                                        <pre style="font-size:0.72rem;background:#f0fff4;padding:8px;border-radius:4px;border:1px solid #c3e6cb;overflow:auto;max-height:200px;"><?= e(json_encode(json_decode($log['new_values'], true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <?php if ($log['session_id']): ?>
                                <div class="mt-2 text-muted" style="font-size:0.72rem;">
                                    Session: <code><?= e($log['session_id']) ?></code>
                                    <?php if ($log['user_agent']): ?>
                                    &nbsp;|&nbsp; Agent: <?= e(substr($log['user_agent'], 0, 100)) ?>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                </tr>
                <?php endif; ?>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($pag['total_pages'] > 1): ?>
    <div class="d-flex align-items-center justify-content-between px-3 py-3 border-top">
        <div style="font-size:0.8rem;color:#6c757d;">
            Showing <?= number_format($offset + 1) ?>–<?= number_format(min($offset + $perPage, $total)) ?> of <?= number_format($total) ?>
        </div>
        <nav>
            <ul class="pagination mb-0 pagination-sm">
                <?php
                $qStr = http_build_query($qStrParts);
                $qStr = $qStr ? '&' . $qStr : '';
                ?>
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= \App\Core\Url::base() ?>/activity-log?page=<?= $page-1 ?><?= $qStr ?>">
                        <i class="bi bi-chevron-left"></i>
                    </a>
                </li>
                <?php
                $sp = max(1, $page - 3);
                $ep = min($pag['total_pages'], $page + 3);
                if ($sp > 1): ?>
                    <li class="page-item"><a class="page-link" href="<?= \App\Core\Url::base() ?>/activity-log?page=1<?= $qStr ?>">1</a></li>
                    <?php if ($sp > 2): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
                <?php endif; ?>
                <?php for ($p = $sp; $p <= $ep; $p++): ?>
                <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                    <a class="page-link" href="<?= \App\Core\Url::base() ?>/activity-log?page=<?= $p ?><?= $qStr ?>"><?= $p ?></a>
                </li>
                <?php endfor; ?>
                <?php if ($ep < $pag['total_pages']): ?>
                    <?php if ($ep < $pag['total_pages'] - 1): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
                    <li class="page-item"><a class="page-link" href="<?= \App\Core\Url::base() ?>/activity-log?page=<?= $pag['total_pages'] ?><?= $qStr ?>"><?= $pag['total_pages'] ?></a></li>
                <?php endif; ?>
                <li class="page-item <?= $page >= $pag['total_pages'] ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= \App\Core\Url::base() ?>/activity-log?page=<?= $page+1 ?><?= $qStr ?>">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </li>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>
