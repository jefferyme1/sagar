<?php
use App\Models\WorkflowTask;
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><i class="bi bi-list-task me-2"></i><?= e($pageTitle) ?></h1>
  </div>
  <a href="<?= \App\Core\Url::base() ?>/workflow-tasks" class="btn btn-outline-secondary">Back</a>
</div>
<?php if ($errors): ?><div class="alert alert-danger"><?= e(implode(' ', array_values($errors))) ?></div><?php endif; ?>
<div class="form-card">
  <form method="POST" class="row g-3">
    <?php csrfField(); ?>
    <div class="col-md-8">
      <label class="form-label">Title *</label>
      <input name="title" class="form-control" required value="<?= e($d['title'] ?? '') ?>">
    </div>
    <div class="col-md-4">
      <label class="form-label">Priority</label>
      <select name="priority" class="form-select">
        <?php foreach (WorkflowTask::PRIORITIES as $k => $v): ?>
          <option value="<?= e($k) ?>" <?= ($d['priority'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-12">
      <label class="form-label">Description</label>
      <textarea name="description" class="form-control" rows="3"><?= e($d['description'] ?? '') ?></textarea>
    </div>
    <div class="col-md-4">
      <label class="form-label">Assign to</label>
      <select name="assigned_to" class="form-select">
        <option value="">— Unassigned —</option>
        <?php foreach ($users as $u): ?>
          <option value="<?= (int)$u['id'] ?>" <?= (int)($d['assigned_to'] ?? 0) === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?> (<?= e($u['role'] ?? '') ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label">Due date</label>
      <input type="date" name="due_date" class="form-control" value="<?= e($d['due_date'] ?? '') ?>">
    </div>
    <div class="col-md-4">
      <label class="form-label">Status</label>
      <select name="status" class="form-select">
        <?php
          $allowedStatuses = $allowedStatuses ?? array_keys(WorkflowTask::CREATE_STATUSES);
          foreach ($allowedStatuses as $k):
            $v = WorkflowTask::STATUSES[$k] ?? $k;
            if ($k === 'void') continue;
        ?>
          <option value="<?= e($k) ?>" <?= ($d['status'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
        <?php endforeach; ?>
      </select>
      <div class="form-text">Use Advance on the view for complete/cancel.</div>
    </div>
    <div class="col-md-4">
      <label class="form-label">Linked record type</label>
      <select name="record_type" class="form-select">
        <option value="">— None —</option>
        <?php foreach (WorkflowTask::RECORD_TYPES as $k => $v): ?>
          <option value="<?= e($k) ?>" <?= ($d['record_type'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label">Linked record ID</label>
      <input name="record_id" class="form-control" value="<?= e($d['record_id'] ?? '') ?>" placeholder="Numeric ID">
    </div>
    <div class="col-md-4">
      <label class="form-label">Site <span class="text-danger">*</span></label>
      <select name="site_id" class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>" required>
        <option value="">— Select site —</option>
        <?php foreach ($sites as $s): ?>
          <option value="<?= (int)$s['id'] ?>" <?= (int)($d['site_id'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['site_name']) ?></option>
        <?php endforeach; ?>
      </select>
      <?php if (!empty($errors['site_id'])): ?><div class="invalid-feedback d-block"><?= e($errors['site_id']) ?></div><?php endif; ?>
    </div>
    <div class="col-12">
      <label class="form-label">Notes</label>
      <textarea name="notes" class="form-control" rows="2"><?= e($d['notes'] ?? '') ?></textarea>
    </div>
    <div class="col-12">
      <button class="btn btn-primary"><?= $id ? 'Save changes' : 'Create task' ?></button>
    </div>
  </form>
</div>
