<?php
/**
 * Linked workflow tasks panel for a GDP record.
 * Expects: $workflowTaskItems, $workflowTaskRecordType, $workflowTaskRecordId
 * Optional: $workflowTaskCanCreate
 */
use App\Models\WorkflowTask;
$workflowTaskItems = $workflowTaskItems ?? [];
$workflowTaskRecordType = $workflowTaskRecordType ?? 'other';
$workflowTaskRecordId = (int)($workflowTaskRecordId ?? 0);
$workflowTaskCanCreate = $workflowTaskCanCreate ?? (hasAccess('workflow_tasks', 'create'));
$statusBadge = ['open'=>'primary','in_progress'=>'info','completed'=>'success','cancelled'=>'secondary','void'=>'dark'];
?>
<div class="form-card mt-3" id="workflow-tasks-panel">
  <div class="section-heading d-flex justify-content-between align-items-center flex-wrap gap-2">
    <span><i class="bi bi-list-task me-1"></i>Workflow Tasks</span>
    <div class="d-flex gap-1">
      <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/workflow-task">All tasks</a>
      <?php if ($workflowTaskCanCreate && $workflowTaskRecordId > 0): ?>
      <a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::base() ?>/workflow-task/create?record_type=<?= urlencode($workflowTaskRecordType) ?>&record_id=<?= $workflowTaskRecordId ?>">+ Task</a>
      <?php endif; ?>
    </div>
  </div>
  <?php if (empty($workflowTaskItems)): ?>
    <p class="text-muted small mb-0">No linked workflow tasks yet. Creating/updating this record may auto-emit a follow-up task.</p>
  <?php else: ?>
  <table class="table table-sm mb-0" style="font-size:.82rem">
    <thead><tr><th>#</th><th>Title</th><th>Assignee</th><th>Due</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($workflowTaskItems as $t): ?>
      <tr>
        <td>
          <a href="<?= \App\Core\Url::base() ?>/workflow-task/<?= (int)$t['id'] ?>"><?= e($t['task_number']) ?></a>
          <?php if (!empty($t['auto_emitted'])): ?><span class="badge bg-light text-dark border ms-1" title="Auto-emitted">auto</span><?php endif; ?>
        </td>
        <td><?= e($t['title']) ?></td>
        <td><?= e($t['assigned_to_name'] ?? '—') ?></td>
        <td><?= !empty($t['due_date']) && $t['due_date'] !== '0000-00-00' ? e(date('d/m/Y', strtotime($t['due_date']))) : '—' ?></td>
        <td><span class="badge bg-<?= $statusBadge[$t['status']] ?? 'secondary' ?>"><?= e(WorkflowTask::STATUSES[$t['status']] ?? $t['status']) ?></span></td>
        <td><a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::base() ?>/workflow-task/<?= (int)$t['id'] ?>">View</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>
