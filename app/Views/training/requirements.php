<?php
use App\Models\Training;
$canEdit = hasAccess('training_matrix', 'edit');
$canVoid = hasAccess('training_matrix', 'void');
$canCreate = hasAccess('training_matrix', 'create');
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div>
        <h1><i class="bi bi-list-check me-2"></i>Training Requirements Catalog</h1>
        <p class="text-muted mb-0">Reusable GDP training/SOP/certificate requirements — assigned via role×site rules.</p>
    </div>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/training-role-rules">Role×Site Rules</a>
        <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/training-matrix">Training Matrix</a>
        <?php if ($canCreate): ?>
        <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/training-requirements/create">New Requirement</a>
        <?php endif; ?>
    </div>
</div>
<div class="table-card"><div class="table-responsive">
<table class="table" style="font-size:.83rem">
<thead><tr><th>Code</th><th>Title</th><th>Type</th><th>SOP</th><th>Due days</th><th>Refresher</th><th>Status</th><th>Actions</th></tr></thead>
<tbody>
<?php if (!$rows): ?>
<tr><td colspan="8" class="text-muted">No catalog items yet.</td></tr>
<?php endif; ?>
<?php foreach ($rows as $r): ?>
<tr>
    <td><code><?= e($r['code']) ?></code></td>
    <td><?= e($r['title']) ?></td>
    <td><?= e(Training::REQUIREMENT_TYPES[$r['requirement_type']] ?? $r['requirement_type']) ?></td>
    <td><?= e($r['sop_number'] ? ($r['sop_number'] . ' — ' . ($r['sop_title'] ?? '')) : '—') ?></td>
    <td><?= (int)$r['default_due_days'] ?></td>
    <td><?= $r['refresher_days'] !== null ? (int)$r['refresher_days'] . 'd' : '—' ?></td>
    <td><span class="badge bg-<?= $r['status'] === 'active' ? 'success' : ($r['status'] === 'inactive' ? 'secondary' : 'dark') ?>"><?= e(Training::REQUIREMENT_STATUSES[$r['status']] ?? ucfirst($r['status'])) ?></span><?php if (!empty($r['status_changed_at'])): ?> <span class="text-muted small"><?= e($r['status_changed_at']) ?></span><?php endif; ?></td>
    <td class="text-nowrap">
        <?php if ($canEdit): ?>
        <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/training-requirements/<?= (int)$r['id'] ?>/edit">Edit</a>
        <?php foreach (Training::REQUIREMENT_TRANSITIONS[$r['status']] ?? [] as $to): ?>
        <form method="POST" class="d-inline"><?php csrfField(); ?>
            <input type="hidden" name="advance_id" value="<?= (int)$r['id'] ?>">
            <input type="hidden" name="advance_status" value="<?= e($to) ?>">
            <button class="btn btn-sm btn-outline-primary" type="submit">→ <?= e(Training::REQUIREMENT_STATUSES[$to] ?? $to) ?></button>
        </form>
        <?php endforeach; ?>
        <?php endif; ?>
        <?php if ($canVoid && ($r['status'] ?? '') !== 'void'): ?>
        <form method="POST" class="d-inline" onsubmit="return confirm('Void this catalog requirement?');"><?php csrfField(); ?>
            <input type="hidden" name="void_id" value="<?= (int)$r['id'] ?>">
            <input type="hidden" name="void_reason" value="Voided from Training Requirements catalog UI">
            <button class="btn btn-sm btn-outline-danger" type="submit">Void</button>
        </form>
        <?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div></div>
<p class="small text-muted mt-2">Catalog ≠ Matrix ≠ Record ≠ Signoff. Define requirements here, bind via Rules, then Apply Rules on the matrix. Status: active↔inactive; void via SoftLifecycle.</p>
