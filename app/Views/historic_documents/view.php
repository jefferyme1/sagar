<?php
/** @var array $row */
/** @var list<array> $lines */
/** @var array $types */
/** @var array $retention */
$fileUrl = !empty($row['file_path']) ? fileUrl($row['file_path']) : '';
?>
<?php flash('flash_success'); flash('flash_error'); ?>

<div class="page-header">
  <div>
    <h1><i class="bi bi-archive me-2"></i><?= e($row['document_number']) ?></h1>
    <p class="text-muted small mb-0"><?= e($types[$row['document_type']] ?? $row['document_type']) ?> · <?= e($row['title']) ?></p>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <?php if ($fileUrl && $fileUrl !== '#'): ?>
    <a class="btn btn-primary btn-sm" href="<?= e($fileUrl) ?>" target="_blank"><i class="bi bi-file-earmark-pdf me-1"></i>Open PDF/scan</a>
    <?php endif; ?>
    <?php if (($row['status'] ?? '') === 'active' && hasAccess('historic_documents', 'edit')): ?>
    <a class="btn btn-outline-primary btn-sm" href="<?= \App\Core\Url::to('historic_document_edit', ['id' => $row['id']]) ?>"><i class="bi bi-pencil me-1"></i>Edit</a>
    <?php endif; ?>
    <a class="btn btn-outline-secondary btn-sm" href="<?= \App\Core\Url::to('historic_documents') ?>">Back</a>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-md-3"><div class="stat-card"><div class="stat-label">Document date</div><div class="stat-value" style="font-size:1.25rem;"><?= e($row['document_date']) ?></div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-label">Loaded into portal</div><div class="stat-value" style="font-size:1.1rem;"><?= e(substr((string)$row['created_at'], 0, 16)) ?></div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-label">Retention</div><div class="stat-value" style="font-size:1.1rem;"><?= e($retention[$row['retention_class']] ?? $row['retention_class']) ?></div><div class="small text-muted">Until: <?= e($row['retain_until'] ?: 'Lifetime') ?></div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-label">Status</div><div class="stat-value" style="font-size:1.1rem;"><?= e($row['status']) ?></div></div></div>
</div>

<div class="form-card mb-3">
  <div class="row g-2" style="font-size:0.9rem;">
    <div class="col-md-3"><strong>Reference:</strong> <?= e($row['reference_number'] ?: '—') ?></div>
    <div class="col-md-3"><strong>Amount:</strong> <?= isset($row['gross_amount']) && $row['gross_amount'] !== null && $row['gross_amount'] !== '' ? '£' . number_format((float)$row['gross_amount'], 2) : '—' ?></div>
    <div class="col-md-3"><strong>Party:</strong> <?= e($row['party_name'] ?: '—') ?> <span class="text-muted">(<?= e($row['party_type']) ?>)</span></div>
    <div class="col-md-3"><strong>Site:</strong> <?= e($row['site_name'] ?? '—') ?></div>
    <div class="col-md-6"><strong>Source note:</strong> <?= e($row['source_note'] ?: '—') ?></div>
    <div class="col-md-6"><strong>Loaded by:</strong> <?= e($row['created_by_name'] ?? '—') ?></div>
    <?php if (!empty($row['sha256'])): ?>
    <div class="col-12"><strong>SHA-256:</strong> <code class="small"><?= e($row['sha256']) ?></code></div>
    <?php endif; ?>
    <?php if (!empty($row['summary'])): ?>
    <div class="col-12"><strong>Summary:</strong> <?= nl2br(e($row['summary'])) ?></div>
    <?php endif; ?>
  </div>
</div>

<div class="table-card mb-3">
  <div class="card-header"><span><i class="bi bi-list-ol me-2"></i>Batch / product lines</span></div>
  <div class="table-responsive">
    <table class="table table-sm" style="font-size:0.85rem;">
      <thead><tr><th>#</th><th>Product</th><th>Batch</th><th>Expiry</th><th>Qty</th><th>Unit</th><th>Notes</th></tr></thead>
      <tbody>
      <?php if (empty($lines)): ?>
        <tr><td colspan="7" class="text-muted text-center py-3">No batch lines (meta + PDF only).</td></tr>
      <?php else: ?>
        <?php foreach ($lines as $ln): ?>
        <tr>
          <td><?= (int)$ln['line_no'] ?></td>
          <td><?= e($ln['product_name'] ?: ('#' . ($ln['product_id'] ?? ''))) ?></td>
          <td>
            <?php if (!empty($ln['batch_number'])): ?>
            <a href="<?= \App\Core\Url::to('historic_document_batch', ['batch' => $ln['batch_number']]) ?>"><code><?= e($ln['batch_number']) ?></code></a>
            <?php else: ?>—<?php endif; ?>
          </td>
          <td><?= e($ln['expiry_date'] ?: '—') ?></td>
          <td><?= $ln['quantity'] !== null && $ln['quantity'] !== '' ? e((string)$ln['quantity']) : '—' ?></td>
          <td><?= e($ln['unit'] ?: '—') ?></td>
          <td><?= e($ln['notes'] ?: '') ?></td>
        </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if (($row['status'] ?? '') === 'active' && hasAccess('historic_documents', 'void')): ?>
<div class="form-card">
  <div class="section-heading text-danger">Void (retain record)</div>
  <form method="post" class="row g-2">
    <?php csrfField(); ?>
    <input type="hidden" name="void_id" value="<?= (int)$row['id'] ?>">
    <div class="col-md-8"><input type="text" name="void_reason" class="form-control" placeholder="Reason (required)" required minlength="5"></div>
    <div class="col-md-4"><button class="btn btn-outline-danger w-100" type="submit">Void document</button></div>
  </form>
</div>
<?php endif; ?>
