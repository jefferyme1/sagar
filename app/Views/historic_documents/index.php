<?php
/** @var list<array> $rows */
/** @var array $types */
/** @var list<array> $sites */
$types = $types ?? [];
?>
<?php flash('flash_success'); flash('flash_error'); ?>

<div class="page-header">
  <div>
    <h1><i class="bi bi-archive me-2"></i>Historic Documents</h1>
    <p class="text-muted mb-0 small">Load past invoices, POs, TAs, SOPs, temps, etc. with PDF + optional batch/expiry lines for traceability.</p>
  </div>
  <div class="d-flex gap-2">
    <?php if (hasAccess('historic_documents','view')): ?>
    <a href="<?= \App\Core\Url::to('historic_document_batch') ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-search me-1"></i>Batch lookup</a>
    <?php endif; ?>
    <?php if (hasAccess('historic_documents','create')): ?>
    <a href="<?= \App\Core\Url::to('historic_document_add') ?>" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle me-1"></i>Add historic document</a>
    <?php endif; ?>
  </div>
</div>

<div class="alert alert-light border small">
  <strong>GDP note:</strong> <em>Document date</em> = when it happened in real life.
  <em>Created</em> = when it was loaded into the portal. Both are kept for inspection honesty.
  Retention class is a QMS guide — confirm against your RP retention matrix.
</div>

<form method="get" class="row g-2 mb-3">
  <div class="col-md-3"><input type="search" name="q" class="form-control" placeholder="Search title / ref / party / batch" value="<?= e($q ?? '') ?>"></div>
  <div class="col-md-2"><input type="text" name="batch" class="form-control" placeholder="Batch =" value="<?= e($batch ?? '') ?>"></div>
  <div class="col-md-3">
    <select name="document_type" class="form-select">
      <option value="">All types</option>
      <?php foreach ($types as $k => $lab): ?>
      <option value="<?= e($k) ?>" <?= ($documentType ?? '') === $k ? 'selected' : '' ?>><?= e($lab) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-2"><button class="btn btn-outline-primary w-100" type="submit">Filter</button></div>
</form>

<div class="table-card">
  <div class="table-responsive">
    <table class="table table-sm" style="font-size:0.85rem;">
      <thead>
        <tr>
          <th>Number</th><th>Type</th><th>Title</th><th>Doc date</th><th>Party</th><th>Lines</th><th>Retain until</th><th></th>
        </tr>
      </thead>
      <tbody>
      <?php if (empty($rows)): ?>
        <tr><td colspan="8" class="text-center text-muted py-4">No historic documents yet.</td></tr>
      <?php else: ?>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td><code><?= e($r['document_number']) ?></code></td>
          <td><?= e($types[$r['document_type']] ?? $r['document_type']) ?></td>
          <td><?= e($r['title']) ?></td>
          <td><?= e($r['document_date']) ?></td>
          <td><?= e($r['party_name'] ?: '—') ?></td>
          <td><?= (int)($r['line_count'] ?? 0) ?></td>
          <td><?= e($r['retain_until'] ?: ($r['retention_class'] === 'lifetime' ? 'Lifetime' : '—')) ?></td>
          <td><a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::to('historic_document_view', ['id' => $r['id']]) ?>">View</a></td>
        </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
