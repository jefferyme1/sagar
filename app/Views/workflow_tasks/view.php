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
function wtv(?string $d): string
{
    return (!$d || $d === '0000-00-00') ? '—' : e(date('d/m/Y', strtotime($d)));
}
$overdue = in_array($row['status'], ['open', 'in_progress'], true) && !empty($row['due_date']) && $row['due_date'] < date('Y-m-d');
$recordRoutes = [
    'deviation' => 'deviation',
    'capa' => 'capa',
    'complaint' => 'complaint',
    'recall' => 'recall',
    'audit' => 'audit',
    'change_control' => 'change-control',
    'sop' => 'sop',
    'inspection' => 'mhra-inspection',
];
/** Named Url::to routes for record types that should not use path-segment mapping. */
$recordNamedRoutes = [
    'qualification' => 'qualification_view',
];
$nextStatuses = $nextStatuses ?? [];
$canEdit = hasAccess('workflow_tasks', 'edit');
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1>
      <i class="bi bi-list-task me-2"></i><?= e($row['task_number']) ?>
      <span class="badge bg-<?= $prioBadge[$row['priority']] ?? 'secondary' ?>"><?= e(WorkflowTask::PRIORITIES[$row['priority']] ?? $row['priority']) ?></span>
      <span class="badge bg-<?= $statusBadge[$row['status']] ?? 'secondary' ?>"><?= e(WorkflowTask::STATUSES[$row['status']] ?? $row['status']) ?></span>
      <?= $overdue ? '<span class="badge bg-danger">Overdue</span>' : '' ?>
    </h1>
  </div>
  <div class="d-flex gap-2">
    <?php if ($canEdit && !in_array($row['status'], ['void', 'completed', 'cancelled'], true)): ?>      <a href="<?= \App\Core\Url::base() ?>/workflow-tasks/<?= (int)$id ?>/edit" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
    <?php endif; ?>
    <a href="<?= \App\Core\Url::base() ?>/workflow-tasks" class="btn btn-outline-secondary">Back</a>
  </div>
</div>

<div class="row g-3">
  <div class="col-md-8">
    <div class="form-card">
      <div class="section-heading">Task</div>
      <h5><?= e($row['title']) ?></h5>
      <p style="white-space:pre-wrap;"><?= e($row['description'] ?: '—') ?></p>
      <hr>
      <div class="row g-3" style="font-size:.9rem">
        <div class="col-md-4"><strong>Due:</strong> <?= wtv($row['due_date'] ?? null) ?></div>
        <div class="col-md-4"><strong>Assignee:</strong> <?= e($row['assigned_to_name'] ?: '—') ?></div>
        <div class="col-md-4"><strong>Site:</strong> <?= e($row['site_name'] ?? '—') ?></div>
        <div class="col-md-6"><strong>Created:</strong> <?= e($row['created_by_name'] ?: '—') ?> · <?= wtv($row['created_at'] ?? null) ?></div>
        <div class="col-md-6"><strong>Linked:</strong>
          <?php if (!empty($row['record_type']) && !empty($row['record_id'])): ?>
            <?= e(WorkflowTask::RECORD_TYPES[$row['record_type']] ?? $row['record_type']) ?> #<?= (int)$row['record_id'] ?>
            <?php if (isset($recordNamedRoutes[$row['record_type']])): ?>
              · <a href="<?= e(\App\Core\Url::to($recordNamedRoutes[$row['record_type']], ['id' => (int)$row['record_id']])) ?>">Open</a>
            <?php elseif (isset($recordRoutes[$row['record_type']])): ?>
              · <a href="<?= \App\Core\Url::base() ?>/<?= e($recordRoutes[$row['record_type']]) ?>/<?= (int)$row['record_id'] ?>">Open</a>
            <?php endif; ?>
          <?php else: ?>—<?php endif; ?>
        </div>
        <div class="col-12"><strong>Notes:</strong><div class="p-2 bg-light rounded mt-1" style="white-space:pre-wrap;"><?= e($row['notes'] ?: '—') ?></div></div>
      </div>
    </div>

    <?php if ($row['status'] === 'completed'): ?>
    <div class="form-card mt-3">
      <div class="section-heading">Completion</div>
      <p class="mb-1"><strong>By:</strong> <?= e($row['completed_by_name'] ?: '—') ?> · <?= e($row['completed_at'] ?: '—') ?></p>
      <div class="p-2 bg-light rounded" style="white-space:pre-wrap;"><?= e($row['completion_notes'] ?: '—') ?></div>
    </div>
    <?php endif; ?>
  </div>

  <div class="col-md-4">
    <?php if ($canEdit && !empty($nextStatuses)): ?>
    <div class="form-card mb-3">
      <div class="section-heading">Advance status</div>
      <p class="small text-muted mb-2">open→in_progress→completed; cancel branches. No e-sign on complete. Void uses SoftLifecycle.</p>
      <?php foreach ($nextStatuses as $to): ?>
        <?php if ($to === 'completed'): ?>
        <form method="POST" class="mb-2 border rounded p-2">
          <?php csrfField(); ?>
          <input type="hidden" name="advance_status" value="completed">
          <textarea name="completion_notes" class="form-control form-control-sm mb-2" rows="2" placeholder="Completion notes (optional)"></textarea>
          <button class="btn btn-sm btn-success w-100">→ Completed</button>
        </form>
        <?php else: ?>
        <form method="POST" class="mb-2">
          <?php csrfField(); ?>
          <input type="hidden" name="advance_status" value="<?= e($to) ?>">
          <button class="btn btn-sm btn-<?= $to === 'cancelled' ? 'outline-secondary' : 'outline-primary' ?> w-100">→ <?= e(WorkflowTask::STATUSES[$to] ?? $to) ?></button>
        </form>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (hasAccess('workflow_tasks', 'void') && $row['status'] !== 'void'): ?>
    <div class="form-card">
      <div class="section-heading">Void</div>
      <p class="small text-muted">Soft void with mandatory reason — record retained.</p>
      <?php
      $moduleSlug = 'workflow_tasks';
      $recordId = (int)$id;
      $recordLabel = $row['task_number'];
      $voidButtonRequiredAction = 'void';
      require __DIR__ . '/../partials/void_button.php';
      unset($voidButtonRequiredAction);
      ?>
    </div>
    <?php endif; ?>
  </div>
</div>
