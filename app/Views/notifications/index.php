<?php
$priorityBadge = ['low'=>'secondary','medium'=>'info','high'=>'warning','critical'=>'danger'];
$typeIcon = [
    'licence_expiry'=>'bi-patch-exclamation','capa_overdue'=>'bi-wrench','stock_low'=>'bi-exclamation-triangle',
    'stock_out'=>'bi-x-circle','po_overdue'=>'bi-cart-x','delivery_overdue'=>'bi-truck',
    'contract_expiry'=>'bi-file-earmark-x','audit_due'=>'bi-clipboard-x',
];
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div>
        <h1><i class="bi bi-bell me-2"></i>Notifications <?php if ($unreadCount>0): ?><span class="badge bg-danger" style="font-size:0.7rem;"><?= $unreadCount ?></span><?php endif; ?></h1>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
            <li class="breadcrumb-item active">Notifications</li>
        </ol></nav>
    </div>
    <div class="d-flex gap-2">
        <?php if ($unreadCount > 0): ?>
        <form method="POST"><?php csrfField(); ?><button type="submit" name="mark_all_read" value="1" class="btn btn-outline-primary"><i class="bi bi-check2-all me-1"></i>Mark All Read</button></form>
        <?php endif; ?>
        <?php if (hasAccess('notifications','edit')): ?>
        <a href="<?= \App\Core\Url::base() ?>/notification/settings" class="btn btn-outline-secondary"><i class="bi bi-gear me-1"></i>Settings</a>
        <?php endif; ?>
    </div>
</div>

<div class="filter-bar">
    <form method="GET" action="<?= \App\Core\Url::base() ?>/notification" class="row g-2 align-items-end">
        <div class="col-sm-6 col-md-3"><label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Type</label>
            <select class="form-select form-select-sm" name="type">
                <option value="">All Types</option>
                <?php foreach ($validTypes as $t): ?><option value="<?= $t ?>" <?= $typeFilter===$t?'selected':'' ?>><?= ucwords(str_replace('_',' ',$t)) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-md-2"><label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Priority</label>
            <select class="form-select form-select-sm" name="priority">
                <option value="">All</option>
                <?php foreach (['low','medium','high','critical'] as $p): ?><option value="<?= $p ?>" <?= $priorityFilter===$p?'selected':'' ?>><?= ucfirst($p) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-md-2"><label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Status</label>
            <select class="form-select form-select-sm" name="status">
                <option value="unread" <?= $statusFilter==='unread'?'selected':'' ?>>Unread</option>
                <option value="read"   <?= $statusFilter==='read'?'selected':'' ?>>Read</option>
                <option value=""       <?= $statusFilter===''?'selected':'' ?>>All</option>
            </select>
        </div>
        <div class="col-auto"><button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-filter me-1"></i>Filter</button><a href="<?= \App\Core\Url::base() ?>/notification" class="btn btn-outline-secondary btn-sm ms-1"><i class="bi bi-x-circle me-1"></i>Clear</a></div>
    </form>
</div>

<div class="table-card">
    <div class="card-header"><span><i class="bi bi-bell me-2"></i><?= $total ?> Notification<?= $total!==1?'s':'' ?></span></div>
    <div class="table-responsive">
        <table class="table" style="font-size:0.83rem;">
            <thead><tr><th>Type</th><th>Title</th><th>Priority</th><th>Date</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (empty($notifs)): ?>
            <tr><td colspan="5" class="text-center text-muted py-5"><i class="bi bi-bell-slash display-6 d-block mb-2 opacity-25"></i>No notifications found.</td></tr>
            <?php else: foreach ($notifs as $n):
                $rowClass = !$n['is_read'] ? 'fw-semibold' : 'text-muted';
            ?>
            <tr class="<?= !$n['is_read']?'table-light':'' ?>">
                <td>
                    <i class="bi <?= $typeIcon[$n['alert_type']] ?? 'bi-bell' ?> me-1"></i>
                    <span style="font-size:0.75rem;"><?= ucwords(str_replace('_',' ',$n['alert_type'])) ?></span>
                </td>
                <td class="<?= $rowClass ?>">
                    <?php if ($n['link_url']): ?><a href="<?= e($n['link_url']) ?>" class="text-decoration-none text-dark"><?= e($n['title']) ?></a>
                    <?php else: ?><?= e($n['title']) ?><?php endif; ?>
                    <div class="text-muted fw-normal" style="font-size:0.78rem;"><?= e(mb_substr($n['message'], 0, 120)) ?><?= mb_strlen($n['message'])>120?'…':'' ?></div>
                </td>
                <td><span class="badge bg-<?= $priorityBadge[$n['priority']]??'secondary' ?>"><?= ucfirst(e($n['priority'])) ?></span></td>
                <td style="white-space:nowrap;font-size:0.78rem;">
                    <?php try { $dt=new DateTime($n['created_at']); echo $dt->format('d/m/Y H:i'); } catch(Exception $e){echo e($n['created_at']);} ?>
                    <?php if ($n['is_read']): ?><div class="text-muted" style="font-size:0.7rem;">Read <?= $n['read_at']?date('d/m/Y',strtotime($n['read_at'])):'—' ?></div><?php endif; ?>
                </td>
                <td>
                    <div class="d-flex gap-1">
                        <?php if (!$n['is_read']): ?>
                        <form method="POST"><?php csrfField(); ?><input type="hidden" name="mark_read" value="<?= $n['id'] ?>"><button aria-label="Mark as read" type="submit" class="btn btn-sm btn-outline-success" title="Mark as read"><i class="bi bi-check2"></i></button></form>
                        <?php endif; ?>
                        <form method="POST" class="d-inline-flex gap-1 align-items-center"><?php csrfField(); ?>
                            <input type="hidden" name="dismiss" value="<?= $n['id'] ?>">
                            <input type="text" name="dismiss_reason" class="form-control form-control-sm" placeholder="Reason (optional)" style="width:9rem;font-size:0.75rem;" maxlength="255">
                            <button aria-label="Dismiss (soft)" type="submit" class="btn btn-sm btn-outline-secondary" title="Dismiss (soft)" onclick="return confirm('Dismiss this notification? It will be retained for audit.')"><i class="bi bi-x"></i></button>
                        </form>
                        <?php if ($n['link_url']): ?><a aria-label="View" href="<?= e($n['link_url']) ?>" class="btn btn-sm btn-outline-primary" title="View"><i class="bi bi-arrow-right"></i></a><?php endif; ?>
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
            <?php $qStr=http_build_query(array_filter(['type'=>$typeFilter,'priority'=>$priorityFilter,'status'=>$statusFilter])); $qStr=$qStr?'&'.$qStr:''; ?>
            <li class="page-item <?= $page<=1?'disabled':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/notification?page=<?= $page-1 ?><?= $qStr ?>"><i class="bi bi-chevron-left"></i></a></li>
            <?php for ($p2=max(1,$page-2); $p2<=min($pag['total_pages'],$page+2); $p2++): ?><li class="page-item <?= $p2===$page?'active':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/notification?page=<?= $p2 ?><?= $qStr ?>"><?= $p2 ?></a></li><?php endfor; ?>
            <li class="page-item <?= $page>=$pag['total_pages']?'disabled':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/notification?page=<?= $page+1 ?><?= $qStr ?>"><i class="bi bi-chevron-right"></i></a></li>
        </ul></nav>
    </div>
    <?php endif; ?>
</div>
