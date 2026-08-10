<?php
use App\Models\EvidenceAttachment;
$allowedStatuses = $allowedStatuses ?? array_keys(EvidenceAttachment::CREATE_STATUSES);
?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<?php if ($errors): ?><div class="alert alert-danger"><?= e(implode(' ', array_values($errors))) ?></div><?php endif; ?>
<div class="form-card">
<form method="POST" enctype="multipart/form-data"><?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-6"><label>Title</label><input name="title" class="form-control" value="<?= e($d['title'] ?? '') ?>"></div>
  <div class="col-md-3"><label>Record Type</label><select name="record_type" class="form-select"><?php foreach (EvidenceAttachment::RECORD_TYPES as $k => $v): ?><option value="<?= e($k) ?>" <?= ($d['record_type'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><label>Record ID</label><input name="record_id" class="form-control" value="<?= e($d['record_id'] ?? '') ?>"></div>
  <div class="col-md-4"><label>Category</label><select name="category" class="form-select"><?php foreach (EvidenceAttachment::CATEGORIES as $k => $v): ?><option value="<?= e($k) ?>" <?= ($d['category'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-4"><label>Status</label>
    <select name="status" class="form-select <?= isset($errors['status']) ? 'is-invalid' : '' ?>">
      <?php foreach ($allowedStatuses as $k): ?>
      <option value="<?= e($k) ?>" <?= ($d['status'] ?? '') === $k ? 'selected' : '' ?>><?= e(EvidenceAttachment::STATUS[$k] ?? $k) ?></option>
      <?php endforeach; ?>
    </select>
    <div class="form-text">Illegal jumps blocked — use Advance on the view. Void via SoftLifecycle.</div>
  </div>
  <?php if (empty($id)): ?>
  <div class="col-md-4"><label>File</label><?php
    $saName = 'attachment_file';
    $saId = 'evidence_attachment_file';
    $saAccept = '.pdf,.jpg,.jpeg,.png,.gif,.webp,.doc,.docx,.xls,.xlsx';
    $saRequired = false;
    $saAriaLabel = 'Evidence attachment file';
    require __DIR__ . '/../partials/smart_attachment.php';
  ?></div>
  <?php else: ?>
  <div class="col-md-4"><label>Stored File</label><input class="form-control" value="<?= e($d['file_path']) ?>" readonly></div>
  <?php endif; ?>
  <div class="col-12"><label>Notes</label><textarea name="notes" class="form-control"><?= e($d['notes'] ?? '') ?></textarea></div>
</div>
<div class="mt-4 text-end"><button class="btn btn-primary">Save</button></div>
</form>
</div>
