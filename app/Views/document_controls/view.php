<?php
function ukDateDoc(?string $d): string { if (!$d || $d==='0000-00-00') return '—'; try { return (new DateTime($d))->format('d/m/Y'); } catch(Exception $e){ return htmlspecialchars($d);} }
$statusBadge = ['draft'=>'<span class="badge bg-secondary">Draft</span>','under_review'=>'<span class="badge bg-warning text-dark">Under Review</span>','approved'=>'<span class="badge bg-primary">Approved</span>','effective'=>'<span class="badge bg-success">Effective</span>','superseded'=>'<span class="badge bg-dark">Superseded</span>','void'=>'<span class="badge bg-danger">Void</span>'];
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header"><div><h1><i class="bi bi-file-earmark me-2"></i><?= e($doc['document_number']) ?> v<?= e($doc['version']) ?> <?= $statusBadge[$doc['status']] ?? '' ?></h1><nav aria-label="breadcrumb"><ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li><li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/document-control">Document Control</a></li><li class="breadcrumb-item active"><?= e($doc['document_number']) ?></li></ol></nav></div><div class="d-flex gap-2"><?php if (hasAccess('document_controls','edit') && !in_array($doc['status'], ['superseded','void'], true)): ?><a href="<?= \App\Core\Url::base() ?>/document-control/<?= $id ?>/edit" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit</a><?php endif; ?><a href="<?= \App\Core\Url::base() ?>/document-control" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a></div></div>
<div class="row g-3 mb-4"><div class="col-md-8"><div class="form-card"><div class="section-heading">Document Details</div><div style="font-size:0.9rem;"><h5><?= e($doc['title']) ?></h5><div class="row g-3 mt-2"><div class="col-md-4"><strong>Type:</strong> <?= e($doc['document_type']) ?></div><div class="col-md-4"><strong>Version:</strong> <?= e($doc['version']) ?></div><div class="col-md-4"><strong>Status:</strong> <?= $statusBadge[$doc['status']] ?? e($doc['status']) ?></div><div class="col-md-4"><strong>Effective:</strong> <?= ukDateDoc($doc['effective_date']) ?></div><div class="col-md-4"><strong>Review:</strong> <?= ukDateDoc($doc['review_date']) ?></div><div class="col-md-4"><strong>Owner:</strong> <?= e($doc['owner'] ?? '—') ?></div><div class="col-12"><strong>Change History:</strong><div class="p-2 bg-light rounded mt-1" style="white-space:pre-wrap;"><?= e($doc['change_history'] ?: '—') ?></div></div><?php if (!empty($doc['file_path'])): ?><div class="col-12"><a href="<?= e(fileUrl($doc['file_path'])) ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-paperclip me-1"></i>View File</a></div><?php endif; ?></div></div></div></div><div class="col-md-4"><div class="form-card"><div class="section-heading">Meta</div><div style="font-size:0.85rem;"><div class="mb-2"><strong>Created:</strong> <?= ukDateDoc($doc['created_at']) ?> by <?= e($doc['created_by_name'] ?? 'System') ?></div><div class="mb-2"><strong>Updated:</strong> <?= ukDateDoc($doc['updated_at']) ?></div><?php if (!empty($doc['superseded_by_number'])): ?><div class="mb-2"><strong>Superseded By:</strong> <a href="<?= \App\Core\Url::base() ?>/document-control/<?= $doc['superseded_by_id'] ?>"><?= e($doc['superseded_by_number']) ?></a></div><?php endif; ?></div></div></div></div>

<?php $nextStatuses = $nextStatuses ?? []; $allDocs = $allDocs ?? []; ?>
<?php if (hasAccess('document_controls', 'edit') && !empty($nextStatuses)): ?>
<div class="form-card mt-3">
    <div class="section-heading">Advance status</div>
    <p class="small text-muted mb-2">Forward path only. Approve/Effective require e-sign. Void uses SoftLifecycle.</p>
    <?php foreach ($nextStatuses as $to): ?>
      <?php if (in_array($to, ['approved', 'effective'], true)): ?>
      <form method="POST" class="mb-2 border rounded p-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="<?= e($to) ?>">
        <p class="small mb-2">→ <strong><?= e(\App\Models\DocumentControl::STATUSES[$to] ?? $to) ?></strong> — electronic signature required.</p>
        <?php if ($to === 'effective'): ?>
        <label class="form-label small mb-0">Effective date</label>
        <input type="date" name="effective_date" class="form-control form-control-sm mb-2" value="<?= e(substr((string)($doc['effective_date'] ?? date('Y-m-d')), 0, 10)) ?>">
        <?php endif; ?>
        <?php $esignSignatures = $esignSignatures ?? []; require __DIR__ . '/../partials/esign_fields.php'; ?>
        <button class="btn btn-sm btn-success w-100">→ <?= e(\App\Models\DocumentControl::STATUSES[$to] ?? $to) ?></button>
      </form>
      <?php elseif ($to === 'superseded'): ?>
      <form method="POST" class="mb-2 border rounded p-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="superseded">
        <p class="small mb-2">→ <strong>Superseded</strong></p>
        <label class="form-label small mb-0">Superseded by</label>
        <select name="superseded_by_id" class="form-select form-select-sm mb-2" required>
          <option value="">— Select —</option>
          <?php foreach ($allDocs as $ad): ?>
          <option value="<?= (int)$ad['id'] ?>"><?= e($ad['document_number']) ?> v<?= e($ad['version']) ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn btn-sm btn-outline-dark w-100">→ Superseded</button>
      </form>
      <?php else: ?>
      <form method="POST" class="mb-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="<?= e($to) ?>">
        <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(\App\Models\DocumentControl::STATUSES[$to] ?? $to) ?></button>
      </form>
      <?php endif; ?>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<div class="d-flex justify-content-end gap-2 mt-3"><a href="<?= \App\Core\Url::base() ?>/document-control" class="btn btn-outline-secondary">Back to List</a></div>
