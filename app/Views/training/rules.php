<?php
use App\Models\Training;
$canEdit = hasAccess('training_matrix', 'edit');
$canVoid = hasAccess('training_matrix', 'void');
$canCreate = hasAccess('training_matrix', 'create');
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div>
        <h1><i class="bi bi-people me-2"></i>Role × Site Training Rules</h1>
        <p class="text-muted mb-0">Who needs which catalog requirement — by system role and optional site.</p>
    </div>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/training-requirements">Requirements</a>
        <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/training-matrix">Training Matrix</a>
        <?php if ($canCreate): ?>
        <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/training-role-rules/create">New Rule</a>
        <?php endif; ?>
    </div>
</div>
<div class="table-card"><div class="table-responsive">
<table class="table" style="font-size:.83rem">
<thead><tr><th>Role</th><th>Site</th><th>Requirement</th><th>Type</th><th>Status</th><th>Actions</th></tr></thead>
<tbody>
<?php if (!$rows): ?>
<tr><td colspan="6" class="text-muted">No rules yet. Create a rule, then Apply Rules on the Training Matrix.</td></tr>
<?php endif; ?>
<?php foreach ($rows as $r): ?>
<tr>
    <td><?= e(Training::ROLE_KEYS[$r['role_key']] ?? $r['role_key']) ?></td>
    <td><?= e($r['site_name'] ?: 'All sites (user assignments)') ?></td>
    <td><code><?= e($r['requirement_code']) ?></code> — <?= e($r['requirement_title']) ?></td>
    <td><?= e(Training::REQUIREMENT_TYPES[$r['requirement_type']] ?? $r['requirement_type']) ?></td>
    <td><span class="badge bg-<?= $r['status'] === 'active' ? 'success' : 'secondary' ?>"><?= e(Training::RULE_STATUSES[$r['status']] ?? ucfirst($r['status'])) ?></span></td>
    <td class="text-nowrap">
        <?php if ($canEdit): ?>
        <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/training-role-rules/<?= (int)$r['id'] ?>/edit">Edit</a>
        <?php foreach (Training::RULE_TRANSITIONS[$r['status']] ?? [] as $to): ?>
        <form method="POST" class="d-inline"><?php csrfField(); ?>
            <input type="hidden" name="advance_id" value="<?= (int)$r['id'] ?>">
            <input type="hidden" name="advance_status" value="<?= e($to) ?>">
            <button class="btn btn-sm btn-outline-primary" type="submit">→ <?= e(Training::RULE_STATUSES[$to] ?? $to) ?></button>
        </form>
        <?php endforeach; ?>
        <?php endif; ?>
        <?php if ($canVoid && ($r['status'] ?? '') !== 'void'): ?>
        <form method="POST" class="d-inline" onsubmit="return confirm('Void this rule?');"><?php csrfField(); ?>
            <input type="hidden" name="void_id" value="<?= (int)$r['id'] ?>">
            <input type="hidden" name="void_reason" value="Voided from Training Role×Site Rules UI">
            <button class="btn btn-sm btn-outline-danger" type="submit">Void</button>
        </form>
        <?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div></div>
<p class="small text-muted mt-2">Site blank = expand for each active site assignment of matching-role users. Specific site = only users assigned to that site.</p>
