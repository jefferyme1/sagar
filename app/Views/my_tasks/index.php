<?php
function mtd(?string $d): string
{
    return (!$d || $d === '0000-00-00') ? '—' : e(date('d/m/Y', strtotime($d)));
}
$prioBadge = ['high' => 'danger', 'medium' => 'warning', 'low' => 'secondary'];
$typeLabel = [
    'sop_signoff' => 'SOP Signoff',
    'training_matrix' => 'Training',
    'capa' => 'CAPA',
    'workflow_task' => 'Workflow Task',
];
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><i class="bi bi-check2-square me-2"></i>My Tasks</h1>
    <p class="text-muted mb-0">Personal inbox: workflow tasks assigned to you, SOP signoffs, training due, and open CAPAs.</p>
  </div>
  <?php if (hasAccess('workflow_tasks')): ?>
    <a href="<?= \App\Core\Url::base() ?>/workflow-tasks" class="btn btn-outline-primary btn-sm">All workflow tasks</a>
  <?php endif; ?>
</div>
<div class="row g-3 mb-3">
  <div class="col-md-4"><div class="stat-card"><div class="stat-value"><?= (int)$counts['total'] ?></div><div class="stat-label">Open items</div></div></div>
  <div class="col-md-4"><div class="stat-card"><div class="stat-value text-danger"><?= (int)$counts['high'] ?></div><div class="stat-label">High / overdue</div></div></div>
</div>
<div class="table-card">
  <table class="table" style="font-size:.84rem">
    <thead><tr><th>Priority</th><th>Type</th><th>Task</th><th>Due</th><th></th></tr></thead>
    <tbody>
      <?php if (empty($tasks)): ?>
        <tr><td colspan="5" class="text-muted text-center py-4">No open personal tasks. You’re clear for now.</td></tr>
      <?php else: foreach ($tasks as $t): ?>
        <tr>
          <td><span class="badge bg-<?= $prioBadge[$t['priority']] ?? 'secondary' ?>"><?= e(ucfirst($t['priority'])) ?></span></td>
          <td><?= e($typeLabel[$t['type']] ?? $t['type']) ?></td>
          <td>
            <strong><?= e($t['title']) ?></strong>
            <?php if (!empty($t['detail'])): ?><div class="text-muted small"><?= e($t['detail']) ?></div><?php endif; ?>
          </td>
          <td><?= mtd($t['due_date'] ?? null) ?></td>
          <td><a class="btn btn-sm btn-outline-primary" href="<?= e($t['url']) ?>">Open</a></td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<p class="text-muted small mt-2">Aggregate inbox. Create/assign/complete workflow tasks under <a href="<?= \App\Core\Url::base() ?>/workflow-tasks">Workflow Tasks</a>.</p>
