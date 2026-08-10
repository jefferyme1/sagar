<?php
/**
 * Embedded evidence panel for a GDP record.
 * Expects: $evidenceRecordType, $evidenceRecordId, $evidenceItems (array)
 * Optional: $evidenceCanUpload (bool)
 */
use App\Models\EvidenceAttachment;
$evidenceItems = $evidenceItems ?? [];
$evidenceCanUpload = $evidenceCanUpload ?? (hasAccess('evidence_attachments', 'create'));
$evidenceRecordType = $evidenceRecordType ?? 'other';
$evidenceRecordId = (int)($evidenceRecordId ?? 0);
?>
<div class="form-card mt-3" id="evidence-panel">
  <div class="section-heading d-flex justify-content-between align-items-center">
    <span><i class="bi bi-paperclip me-1"></i>Evidence Attachments</span>
    <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/evidence-attachment?record_type=<?= urlencode($evidenceRecordType) ?>">Register</a>
  </div>
  <?php if (empty($evidenceItems)): ?>
    <p class="text-muted small mb-2">No evidence linked to this record yet.</p>
  <?php else: ?>
  <table class="table table-sm" style="font-size:.82rem">
    <thead><tr><th>#</th><th>Title</th><th>Category</th><th>File</th><th>By</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($evidenceItems as $ev): ?>
        <tr>
          <td><a href="<?= \App\Core\Url::base() ?>/evidence-attachment/<?= (int)$ev['id'] ?>"><?= e($ev['attachment_number']) ?></a></td>
          <td><?= e($ev['title']) ?></td>
          <td><?= e(EvidenceAttachment::CATEGORIES[$ev['category']] ?? $ev['category']) ?></td>
          <td><?php if (!empty($ev['file_path'])): ?><a href="<?= \App\Core\Url::base() ?>/<?= e(ltrim($ev['file_path'], '/')) ?>" target="_blank" rel="noopener"><?= e($ev['original_filename'] ?: basename($ev['file_path'])) ?></a><?php else: ?>—<?php endif; ?></td>
          <td><?= e($ev['uploaded_by_name'] ?: '—') ?></td>
          <td><a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::base() ?>/evidence-attachment/<?= (int)$ev['id'] ?>">View</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>

  <?php if ($evidenceCanUpload && $evidenceRecordId > 0): ?>
  <hr>
  <form method="POST" enctype="multipart/form-data" class="row g-2 align-items-end">
    <?php csrfField(); ?>
    <input type="hidden" name="evidence_action" value="attach">
    <div class="col-md-4">
      <label class="form-label small mb-0">Title *</label>
      <input name="evidence_title" class="form-control form-control-sm" required placeholder="e.g. Investigation report">
    </div>
    <div class="col-md-3">
      <label class="form-label small mb-0">Category</label>
      <select name="evidence_category" class="form-select form-select-sm">
        <?php foreach (EvidenceAttachment::CATEGORIES as $k => $v): ?>
          <option value="<?= e($k) ?>" <?= $k === 'evidence' ? 'selected' : '' ?>><?= e($v) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label small mb-0">File *</label>
      <?php
        $saName = 'evidence_file';
        $saId = 'evidence_panel_file';
        $saAccept = '.pdf,.jpg,.jpeg,.png,.gif,.webp,.doc,.docx,.xls,.xlsx';
        $saRequired = true;
        $saClass = 'form-control-sm';
        $saAriaLabel = 'Evidence attachment file';
        require __DIR__ . '/smart_attachment.php';
      ?>
    </div>
    <div class="col-md-2">
      <button class="btn btn-sm btn-primary w-100">Attach</button>
    </div>
    <div class="col-12">
      <input name="evidence_notes" class="form-control form-control-sm" placeholder="Optional notes">
    </div>
  </form>
  <?php endif; ?>
</div>
