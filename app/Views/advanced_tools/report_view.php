<?php
use App\Models\AdvancedTool;
flash('flash_success');
flash('flash_error');
$st = (string)($draft['status'] ?? 'draft');
$canEdit = hasAccess('advanced_tools', 'edit');
$nextStatuses = $nextStatuses ?? [];
?>
<div class="page-header">
  <div>
    <h1><?= e($draft['draft_number']) ?></h1>
    <p class="text-muted mb-0"><?= e(AdvancedTool::REPORT_TYPES[$draft['report_type']] ?? $draft['report_type']) ?> · <?= e($draft['title']) ?> · <?= e(AdvancedTool::STATUS[$st] ?? $st) ?></p>
  </div>
  <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/advanced/reports">Back</a>
</div>
<?php if ($st === 'void'): ?>
<div class="alert alert-secondary">Void — retained for audit. No further status changes.</div>
<?php endif; ?>
<div class="row g-3">
  <div class="col-lg-8">
    <div class="form-card"><div class="section-heading">Draft Text</div><textarea class="form-control" rows="28" readonly><?= e($draft['draft_text']) ?></textarea></div>
    <?php if ($draft['prompt_notes']): ?><div class="form-card mt-3"><div class="section-heading">Prompt Notes</div><p><?= nl2br(e($draft['prompt_notes'])) ?></p></div><?php endif; ?>
  </div>
  <div class="col-lg-4">
    <div class="form-card">
      <div class="section-heading">Status</div>
      <p class="mb-1"><strong><?= e(AdvancedTool::STATUS[$st] ?? $st) ?></strong></p>
      <?php if (!empty($draft['status_changed_at'])): ?>
      <p class="small text-muted mb-2">Changed <?= e($draft['status_changed_at']) ?></p>
      <?php endif; ?>
      <p class="small text-muted mb-0">draft→reviewed→approved. Void via SoftLifecycle.</p>
    </div>
    <?php if ($canEdit && !empty($nextStatuses)): ?>
    <div class="form-card mt-3">
      <div class="section-heading">Advance status</div>
      <?php foreach ($nextStatuses as $to): ?>
      <form method="POST" class="mb-2 border rounded p-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="<?= e($to) ?>">
        <p class="small mb-1">→ <?= e(AdvancedTool::STATUS[$to] ?? $to) ?></p>
        <button class="btn btn-sm btn-outline-primary w-100">Advance</button>
      </form>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if ($canEdit && $st !== 'void'): ?>
    <div class="form-card mt-3">
      <div class="section-heading">Void</div>
      <form method="POST">
        <?php csrfField(); ?>
        <input type="hidden" name="void_record" value="1">
        <label class="small">Reason (mandatory)</label>
        <textarea name="void_reason" class="form-control form-control-sm mb-2" rows="2" required></textarea>
        <button class="btn btn-sm btn-outline-danger w-100">Void draft</button>
      </form>
    </div>
    <?php endif; ?>
  </div>
</div>
