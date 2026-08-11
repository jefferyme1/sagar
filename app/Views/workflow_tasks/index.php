<?php
use App\Models\WorkflowTask;
$prioBadge = ['low' => 'success', 'medium' => 'warning', 'high' => 'danger', 'critical' => 'dark'];
$statusBadge = [
    'open' => 'secondary',
    'in_progress' => 'primary',
    'completed' => 'success',
    'cancelled' => 'light text-dark border',
    'void' => 'dark',
];
function wtd(?string $d): string
{
    return (!$d || $d === '0000-00-00') ? '—' : e(date('d/m/Y', strtotime($d)));
}
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><i class="bi bi-list-task me-2"></i>Workflow Tasks</h1>
    <p class="text-muted mb-0">Create, assign and complete GDP follow-up tasks. Soft-void only — no hard delete.</p>
  </div>
  <div class="d-flex gap-2">
    <?php if (hasAccess('workflow_tasks', 'create')): ?>
      <a href="<?= \App\Core\Url::base() ?>/workflow-tasks/create" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>New Task</a>
    <?php endif; ?>
    <a href="<?= \App\Core\Url::base() ?>/my-tasks" class="btn btn-outline-secondary">My Tasks</a>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= (int)$kpis['open'] ?></div><div class="stat-label">Open / in progress</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value text-danger"><?= (int)$kpis['overdue'] ?></div><div class="stat-label">Overdue</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= (int)$kpis['critical'] ?></div><div class="stat-label">Critical open</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value text-success"><?= (int)$kpis['completed'] ?></div><div class="stat-label">Completed</div></div></div>
</div>

<form class="row g-2 mb-3" method="GET">
  <div class="col-md-3"><input name="q" class="form-control form-control-sm" placeholder="Search…" value="<?= e($f['q']) ?>"></div>
  <div class="col-md-2">
    <select name="status" class="form-select form-select-sm">
      <option value="">All statuses</option>
      <?php foreach (WorkflowTask::STATUSES as $k => $v): if ($k === 'void') continue; ?>
        <option value="<?= e($k) ?>" <?= ($f['status'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-2">
    <select name="priority" class="form-select form-select-sm">
      <option value="">All priorities</option>
      <?php foreach (WorkflowTask::PRIORITIES as $k => $v): ?>
        <option value="<?= e($k) ?>" <?= ($f['priority'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-3">
    <select name="assigned_to" class="form-select form-select-sm">
      <option value="">All assignees</option>
      <?php foreach ($users as $u): ?>
        <option value="<?= (int)$u['id'] ?>" <?= (int)($f['assigned_to'] ?? 0) === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-2"><button class="btn btn-sm btn-outline-primary w-100">Filter</button></div>
</form>

<div class="table-card">
  <table class="table" style="font-size:.84rem">
    <thead><tr><th>#</th><th>Title</th><th>Priority</th><th>Status</th><th>Assignee</th><th>Due</th><th></th></tr></thead>
    <tbody>
      <?php if (empty($rows)): ?>
        <tr><td colspan="7" class="text-muted text-center py-4">No workflow tasks match.</td></tr>
      <?php else: foreach ($rows as $r):
        $overdue = in_array($r['status'], ['open', 'in_progress'], true) && !empty($r['due_date']) && $r['due_date'] < date('Y-m-d');
      ?>
        <tr class="<?= $overdue ? 'table-warning' : '' ?>">
          <td><a href="<?= \App\Core\Url::base() ?>/workflow-tasks/<?= (int)$r['id'] ?>" class="fw-semibold text-decoration-none"><?= e($r['task_number']) ?></a></td>
          <td><?= e($r['title']) ?></td>
          <td><span class="badge bg-<?= $prioBadge[$r['priority']] ?? 'secondary' ?>"><?= e(WorkflowTask::PRIORITIES[$r['priority']] ?? $r['priority']) ?></span></td>
          <td><span class="badge bg-<?= $statusBadge[$r['status']] ?? 'secondary' ?>"><?= e(WorkflowTask::STATUSES[$r['status']] ?? $r['status']) ?></span><?= $overdue ? ' <span class="badge bg-danger">Overdue</span>' : '' ?></td>
          <td><?= e($r['assigned_to_name'] ?: '—') ?></td>
          <td><?= wtd($r['due_date'] ?? null) ?></td>
          <td class="d-flex gap-1">
            <a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::base() ?>/workflow-tasks/<?= (int)$r['id'] ?>"><i class="bi bi-eye"></i></a>
            <?php if (hasAccess('workflow_tasks', 'edit') && !in_array($r['status'], ['void', 'completed'], true)): ?>
              <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/workflow-tasks/<?= (int)$r['id'] ?>/edit"><i class="bi bi-pencil"></i></a>
            <?php endif; ?>
            <?php if (hasAccess('workflow_tasks', 'void') && $r['status'] !== 'void'): ?>
              <?php
              $moduleSlug = 'workflow_tasks';
              $recordId = (int)$r['id'];
              $recordLabel = $r['task_number'];
              $voidButtonRequiredAction = 'void';
              require __DIR__ . '/../partials/void_button.php';
              unset($voidButtonRequiredAction);
              ?>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
