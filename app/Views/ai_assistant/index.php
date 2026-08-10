<?php use App\Models\AiAssistant; ?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><i class="bi bi-robot me-2"></i>Role-based AI Assistant</h1>
    <p class="text-muted mb-0">Local template assistant for GDP workflow guidance. No external AI/API call.</p>
  </div>
  <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/ai-assistant/create">New Thread</a>
</div>
<div class="row g-3 mb-3">
  <div class="col-md-6"><div class="stat-card"><div class="stat-value"><?= $kpis['threads'] ?></div><div class="stat-label">Threads</div></div></div>
  <div class="col-md-6"><div class="stat-card"><div class="stat-value"><?= $kpis['messages'] ?></div><div class="stat-label">Messages</div></div></div>
</div>
<div class="table-card">
  <table class="table">
    <thead><tr><th>#</th><th>Title</th><th>Role</th><th>Status</th><th>Updated</th><th>By</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($threads as $t): ?>
        <tr>
          <td><a href="<?= \App\Core\Url::base() ?>/ai-assistant/<?= (int)$t['id'] ?>"><?= e($t['thread_number']) ?></a></td>
          <td><?= e($t['title']) ?></td>
          <td><?= e(AiAssistant::ROLES[$t['assistant_role']] ?? $t['assistant_role']) ?></td>
          <td><?= e(AiAssistant::STATUSES[$t['status'] ?? 'active'] ?? ($t['status'] ?? 'active')) ?></td>
          <td><?= e($t['updated_at']) ?></td>
          <td><?= e($t['created_by_name'] ?: '—') ?></td>
          <td class="text-end">
            <?php if (($t['status'] ?? 'active') !== 'void'): ?>
              <?php $moduleSlug = 'ai_assistant'; $recordId = (int)$t['id']; $recordLabel = $t['thread_number']; require __DIR__ . '/../partials/void_button.php'; ?>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
