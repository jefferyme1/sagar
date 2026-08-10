<?php use App\Models\AiAssistant;
$st = (string)($thread['status'] ?? 'active');
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><?= e($thread['thread_number']) ?></h1>
    <p class="text-muted mb-0"><?= e($thread['title']) ?> · <?= e(AiAssistant::ROLES[$thread['assistant_role']] ?? $thread['assistant_role']) ?> · <?= e(AiAssistant::STATUSES[$st] ?? $st) ?></p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= \App\Core\Url::base() ?>/ai-assistant" class="btn btn-outline-secondary">Back</a>
    <?php if ($st !== 'void'): ?>
      <?php $moduleSlug = 'ai_assistant'; $recordId = (int)$id; $recordLabel = $thread['thread_number']; require __DIR__ . '/../partials/void_button.php'; ?>
    <?php endif; ?>
  </div>
</div>
<?php if ($st === 'void'): ?>
<div class="alert alert-secondary">Voided<?= !empty($thread['void_reason']) ? ': ' . e($thread['void_reason']) : '' ?>. Retained for audit. Follow-up messages disabled.</div>
<?php endif; ?>
<div class="form-card mb-3">
  <?php foreach ($messages as $m): ?>
    <div class="mb-3 p-3 rounded <?= $m['sender'] === 'assistant' ? 'bg-light' : 'border' ?>">
      <strong><?= e(ucfirst($m['sender'])) ?></strong>
      <pre style="white-space:pre-wrap;margin:8px 0 0;font-family:inherit"><?= e($m['message']) ?></pre>
    </div>
  <?php endforeach; ?>
</div>
<?php if ($st !== 'void'): ?>
<div class="form-card">
  <form method="POST">
    <?php csrfField(); ?>
    <label>Ask follow-up</label>
    <textarea name="message" class="form-control" rows="4"></textarea>
    <div class="mt-3 text-end"><button class="btn btn-primary">Send</button></div>
  </form>
</div>
<?php endif; ?>
