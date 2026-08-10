<?php
use App\Models\Training;
function sd(?string $d){ return (!$d||$d==='0000-00-00')?'—':e(date('d/m/Y',strtotime($d))); }
$badge=['pending'=>'warning','completed'=>'success','overdue'=>'danger','void'=>'dark'];
$canEdit = hasAccess('sop_signoffs','edit');
$canVoid = hasAccess('sop_signoffs','void');
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div>
        <h1><i class="bi bi-pen me-2"></i>SOP Read &amp; Sign</h1>
        <p class="text-muted mb-0">Acknowledgements bound to SOP number, version and content hash.</p>
    </div>
    <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/sop-signoff/create">New Signoff</a>
</div>
<div class="table-card"><div class="table-responsive">
<table class="table" style="font-size:.83rem">
<thead><tr><th>Staff</th><th>SOP</th><th>Signed ver</th><th>Live ver</th><th>Hash</th><th>Matrix</th><th>Due</th><th>Read</th><th>E-Signature</th><th>Status</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach($rows as $r):
    $hashMismatch = !empty($r['sop_content_hash']) && !empty($r['live_content_hash']) && $r['sop_content_hash'] !== $r['live_content_hash'];
    $verMismatch = !empty($r['current_version']) && !empty($r['sop_version']) && $r['current_version'] !== $r['sop_version'];
?>
<tr class="<?= ($hashMismatch||$verMismatch)?'table-warning':'' ?>">
    <td><?= e($r['user_name']) ?></td>
    <td><?= e(($r['sop_number']??'').' — '.($r['sop_title']??'')) ?></td>
    <td><?= e($r['sop_version']) ?></td>
    <td><?= e($r['current_version']?:'—') ?><?php if ($verMismatch): ?> <span class="badge bg-warning text-dark">changed</span><?php endif; ?></td>
    <td>
        <?php if (!empty($r['sop_content_hash'])): ?>
        <code style="font-size:0.7rem" title="<?= e($r['sop_content_hash']) ?>"><?= e(substr($r['sop_content_hash'],0,10)) ?>…</code>
        <?php if ($hashMismatch): ?><span class="badge bg-danger">mismatch</span><?php endif; ?>
        <?php else: ?>—<?php endif; ?>
    </td>
    <td><?= e($r['matrix_title']?:'—') ?></td>
    <td><?= sd($r['due_date']) ?></td>
    <td><?= sd($r['read_date']) ?></td>
    <td><?= e($r['electronic_signature']?:'—') ?></td>
    <td><span class="badge bg-<?= $badge[$r['status']]??'secondary' ?>"><?= e(Training::SIGNOFF_STATUSES[$r['status']]??$r['status']) ?></span></td>
    <td class="text-nowrap">
        <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/sop-signoff/<?= (int)$r['id'] ?>/edit">Edit</a>
        <?php
        $next = Training::SIGNOFF_TRANSITIONS[$r['status']] ?? [];
        $next = array_values(array_filter($next, static fn ($s) => $s !== 'completed'));
        if ($canEdit && $next):
            foreach ($next as $to):
        ?>
        <form method="POST" class="d-inline"><?php csrfField(); ?>
            <input type="hidden" name="advance_id" value="<?= (int)$r['id'] ?>">
            <input type="hidden" name="advance_status" value="<?= e($to) ?>">
            <button class="btn btn-sm btn-outline-primary" type="submit">→ <?= e(Training::SIGNOFF_STATUSES[$to] ?? $to) ?></button>
        </form>
        <?php endforeach; endif; ?>
        <?php if ($canVoid && ($r['status'] ?? '') !== 'void'): ?>
        <form method="POST" class="d-inline" onsubmit="return confirm('Void this signoff?');"><?php csrfField(); ?>
            <input type="hidden" name="void_id" value="<?= (int)$r['id'] ?>">
            <input type="hidden" name="void_reason" value="Voided from SOP Read & Sign UI">
            <button class="btn btn-sm btn-outline-danger" type="submit">Void</button>
        </form>
        <?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div></div>
<p class="small text-muted mt-2">Yellow rows mean the live SOP version/hash differs from what was signed — re-issue read-and-sign for the new version.</p>
