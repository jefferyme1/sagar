<?php
function rd(?string $d){ return (!$d||$d==='0000-00-00')?'—':e(date('d/m/Y',strtotime($d))); }
$canVoid = hasAccess('training_records','void');
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div>
        <h1><i class="bi bi-mortarboard me-2"></i>Training Records</h1>
        <p class="text-muted mb-0">Evidence that training was delivered — link to a Matrix requirement when applicable.</p>
    </div>
    <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/training-record/create">New Record</a>
</div>
<div class="table-card"><div class="table-responsive">
<table class="table" style="font-size:.83rem">
<thead><tr><th>Staff</th><th>Training</th><th>Matrix link</th><th>Date</th><th>Trainer</th><th>Type</th><th>Signature</th><th>Next Review</th><th>Status</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach($rows as $r): ?>
<tr>
    <td><?= e($r['user_name']) ?></td>
    <td><?= e($r['training_title']) ?></td>
    <td><?php if (!empty($r['matrix_id'])): ?>
        <a href="<?= \App\Core\Url::base() ?>/training-matrix/<?= (int)$r['matrix_id'] ?>/edit"><?= e($r['matrix_title']?:('#'.$r['matrix_id'])) ?></a>
        <?php else: ?>—<?php endif; ?></td>
    <td><?= rd($r['training_date']) ?></td>
    <td><?= e($r['trainer_name']?:'—') ?></td>
    <td><?= e($r['training_type']) ?></td>
    <td><?= e($r['signature']?:'—') ?></td>
    <td><?= rd($r['next_review_date']) ?></td>
    <td><?= e($r['status']) ?></td>
    <td class="text-nowrap">
        <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/training-record/<?= (int)$r['id'] ?>/edit">Edit</a>
        <?php if ($canVoid): ?>
        <form method="POST" class="d-inline" onsubmit="var r=prompt('Void this training record?\nMandatory reason:'); if(!r||!r.trim()){alert('Reason required');return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;"><?php csrfField(); ?>
            <input type="hidden" name="void_id" value="<?= (int)$r['id'] ?>">
            <input type="hidden" name="void_reason" value="">
            <button class="btn btn-sm btn-outline-danger" type="submit">Void</button>
        </form>
        <?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div></div>
