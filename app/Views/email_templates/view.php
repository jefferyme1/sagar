<?php
use App\Models\EmailTemplate;
flash('flash_success'); flash('flash_error');
$st = (string)($tpl['status'] ?? 'draft');
$canEdit = hasAccess('email_templates', 'edit');
$nextStatuses = $nextStatuses ?? [];
?>
<div class="page-header">
  <div>
    <h1><?= e($tpl['template_name']) ?></h1>
    <p class="text-muted mb-0"><?= e(EmailTemplate::TYPES[$tpl['template_type']]??$tpl['template_type']) ?> · <?= e(EmailTemplate::STATUS[$st] ?? $st) ?></p>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/email-template">Back</a>
    <?php if ($canEdit && $st !== 'superseded'): ?>
    <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/email-template/<?= (int)$id ?>/edit">Edit</a>
    <?php endif; ?>
  </div>
</div>
<?php if ($st === 'superseded'): ?>
<div class="alert alert-secondary">Superseded — retained for reference. No further status changes.</div>
<?php endif; ?>
<div class="row g-3">
  <div class="col-lg-6">
    <div class="form-card">
      <div class="section-heading">Template</div>
      <p><strong>Subject:</strong> <?= e($tpl['subject_template']) ?></p>
      <pre style="white-space:pre-wrap;font-family:inherit"><?= e($tpl['body_template']) ?></pre>
      <p><strong>Tokens:</strong> <?= e($tpl['available_tokens']?:'—') ?></p>
      <p class="small text-muted mb-0">Status: <?= e(EmailTemplate::STATUS[$st] ?? $st) ?><?php if (!empty($tpl['status_changed_at'])): ?> (changed <?= e($tpl['status_changed_at']) ?>)<?php endif; ?></p>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="form-card">
      <div class="section-heading">Preview</div>
      <p><strong><?= e($preview['subject']) ?></strong></p>
      <pre style="white-space:pre-wrap;font-family:inherit"><?= e($preview['body']) ?></pre>
    </div>
    <?php if ($canEdit && !empty($nextStatuses)): ?>
    <div class="form-card mt-3">
      <div class="section-heading">Advance status</div>
      <p class="small text-muted mb-2">draft→active↔inactive→superseded. No void (not in status enum).</p>
      <?php foreach ($nextStatuses as $to): ?>
      <form method="POST" class="mb-2 border rounded p-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="<?= e($to) ?>">
        <p class="small mb-1">→ <?= e(EmailTemplate::STATUS[$to] ?? $to) ?></p>
        <button class="btn btn-sm btn-outline-primary w-100">Advance</button>
      </form>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
