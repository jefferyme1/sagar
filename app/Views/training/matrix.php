<?php
use App\Models\Training;
function td(?string $d){ return (!$d||$d==='0000-00-00')?'—':e(date('d/m/Y',strtotime($d))); }
$badge=['required'=>'secondary','scheduled'=>'info','completed'=>'success','overdue'=>'danger','not_applicable'=>'dark','void'=>'secondary'];
$canCreateRecord = hasAccess('training_records','create');
$canVoid = hasAccess('training_matrix','void');
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div>
        <h1><i class="bi bi-diagram-3 me-2"></i>Training Matrix</h1>
        <p class="text-muted mb-0">Requirements (who needs what) — separate from Training Records evidence.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/training-requirements">Requirements</a>
        <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/training-role-rules">Role×Site Rules</a>
        <?php if (hasAccess('training_matrix', 'create')): ?>
        <form method="POST" class="d-inline" onsubmit="return confirm('Expand active role×site rules into matrix rows for matching staff? Existing matches are skipped.');"><?php csrfField(); ?>
            <input type="hidden" name="apply_rules" value="1">
            <button class="btn btn-outline-primary" type="submit">Apply Rules</button>
        </form>
        <?php endif; ?>
        <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/training-matrix/create">New Requirement</a>
    </div>
</div>
<div class="row g-3 mb-3">
    <div class="col-md-3"><div class="stat-card"><div class="stat-value text-danger"><?= $kpis['matrix_overdue'] ?></div><div class="stat-label">Overdue Requirements</div></div></div>
    <div class="col-md-3"><div class="stat-card"><div class="stat-value text-warning"><?= $kpis['signoff_overdue'] ?></div><div class="stat-label">SOP Signoffs Overdue</div></div></div>
    <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= $kpis['records'] ?></div><div class="stat-label">Training Records</div></div></div>
    <div class="col-md-3"><div class="stat-card"><div class="stat-value text-warning"><?= $kpis['cert_expiring'] ?></div><div class="stat-label">Certs Expiring ≤60d</div></div></div>
</div>
<div class="table-card"><div class="table-responsive">
<table class="table" style="font-size:.83rem">
<thead><tr><th>Staff</th><th>Role/Site</th><th>Requirement</th><th>Catalog</th><th>SOP</th><th>Due</th><th>Completed</th><th>Links</th><th>Status</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach($rows as $r): ?>
<tr>
    <td><?= e($r['user_name']) ?></td>
    <td><?= e($r['role_snapshot']?:$r['user_role']) ?><br><small><?= e($r['site_name'] ?? '—') ?></small></td>
    <td><?= e($r['training_title']) ?></td>
    <td><?= e($r['requirement_code'] ?? '—') ?></td>
    <td><?= e($r['sop_number'] ? ($r['sop_number'].' v'.($r['sop_version']??'')) : '—') ?></td>
    <td><?= td($r['due_date']) ?></td>
    <td><?= td($r['completed_date']) ?></td>
    <td>
        <small>Records: <?= (int)$r['record_count'] ?></small><br>
        <small>Signoffs: <?= (int)$r['signoff_count'] ?></small>
    </td>
    <td><span class="badge bg-<?= $badge[$r['status']]??'secondary' ?>"><?= e(Training::MATRIX_STATUSES[$r['status']]??$r['status']) ?></span></td>
    <td class="text-nowrap">
        <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/training-matrix/<?= (int)$r['id'] ?>/edit">Edit</a>
        <?php if ($canCreateRecord && (int)$r['record_count'] === 0): ?>
        <form method="POST" class="d-inline"><?php csrfField(); ?>
            <input type="hidden" name="create_record_matrix_id" value="<?= (int)$r['id'] ?>">
            <button class="btn btn-sm btn-outline-primary" type="submit" title="Create Training Record from this requirement">Record</button>
        </form>
        <?php elseif ((int)$r['record_count'] > 0): ?>
        <a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::base() ?>/training-record">View records</a>
        <?php endif; ?>
        <?php if ($canVoid): ?>
        <form method="POST" class="d-inline" onsubmit="return confirm('Void this requirement? Reason required.');"><?php csrfField(); ?>
            <input type="hidden" name="void_id" value="<?= (int)$r['id'] ?>">
            <input type="hidden" name="void_reason" value="Voided from Training Matrix UI">
            <button class="btn btn-sm btn-outline-danger" type="submit">Void</button>
        </form>
        <?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div></div>
<p class="small text-muted mt-2">Matrix = requirement. Record = evidence. SOP Read &amp; Sign = version-bound acknowledgement. They stay linked by foreign key — not free-text.</p>
