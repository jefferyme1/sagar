<?php
/** @var list<array> $rows */
/** @var array $types */
/** @var list<array> $sites */
$types = $types ?? [];
$q = $q ?? '';
$batch = $batch ?? '';
$documentType = $documentType ?? '';
$siteId = $siteId ?? '';
$canListAllSites = !empty($canListAllSites);
$hasFilters = ($q !== '' || $batch !== '' || $documentType !== '' || ($siteId !== '' && $siteId !== (string)(\App\Helpers\Auth::primarySiteId() ?? '')));
?>
<?php flash('flash_success'); flash('flash_error'); ?>

<div class="page-header">
  <div>
    <h1><i class="bi bi-archive me-2"></i>Historic Documents</h1>
    <p class="text-muted mb-0 small">Single PDF archive with optional batch lines. For a full customer + supplier deal, use Trade Packs.</p>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <?php if (hasAccess('trade_packs','create') || hasAccess('historic_documents','create')): ?>
    <a href="<?= \App\Core\Url::to('trade_pack_add') ?>" class="btn btn-success btn-sm"><i class="bi bi-boxes me-1"></i>Add trade pack (full cycle)</a>
    <?php endif; ?>
    <?php if (hasAccess('historic_documents','view')): ?>
    <a href="<?= \App\Core\Url::to('historic_document_batch') ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-search me-1"></i>Batch lookup</a>
    <?php endif; ?>
    <?php if (hasAccess('historic_documents','create')): ?>
    <a href="<?= \App\Core\Url::to('historic_document_add') ?>" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle me-1"></i>Add single document</a>
    <?php endif; ?>
  </div>
</div>

<div class="alert alert-info small">
  <strong>Full trade cycle?</strong>
  Use <a href="<?= \App\Core\Url::to('trade_packs') ?>"><strong>Trade Packs</strong></a> (customer invoice + all supplier invoices together).
  This page is for one PDF at a time.
</div>

<div class="filter-bar mb-3">
  <form method="get" action="<?= \App\Core\Url::to('historic_documents') ?>" class="row g-2 align-items-end">
    <div class="col-sm-6 col-md-3">
      <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Keywords</label>
      <input type="search" name="q" class="form-control form-control-sm" value="<?= e($q) ?>"
             placeholder="Number, title, invoice #, or party"
             autocomplete="off">
    </div>
    <div class="col-sm-6 col-md-2">
      <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Batch number</label>
      <input type="text" name="batch" class="form-control form-control-sm" value="<?= e($batch) ?>"
             placeholder="e.g. LOT12345"
             autocomplete="off">
    </div>
    <div class="col-sm-6 col-md-2">
      <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Document type</label>
      <select name="document_type" class="form-select form-select-sm">
        <option value="">All types</option>
        <?php foreach ($types as $k => $lab): ?>
        <option value="<?= e($k) ?>" <?= $documentType === $k ? 'selected' : '' ?>><?= e($lab) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-sm-6 col-md-2">
      <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Site</label>
      <select name="site_id" class="form-select form-select-sm">
        <?php if ($canListAllSites): ?>
        <option value="all" <?= $siteId === 'all' ? 'selected' : '' ?>>All sites</option>
        <?php endif; ?>
        <?php foreach (($sites ?? []) as $s): ?>
        <option value="<?= (int)$s['id'] ?>" <?= (string)$siteId === (string)$s['id'] ? 'selected' : '' ?>><?= e($s['site_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-auto">
      <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i>Search</button>
      <?php if ($hasFilters): ?>
      <a href="<?= \App\Core\Url::to('historic_documents') ?>" class="btn btn-outline-secondary btn-sm ms-1">Clear</a>
      <?php endif; ?>
    </div>
  </form>
  <div class="small text-muted mt-2">
    Defaults to your <strong>sidebar site</strong>. Choose <strong>All sites</strong> only if you have multi-site access.
    Keywords search portal number, title, invoice/ref, party.
  </div>
</div>

<div class="table-card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span><i class="bi bi-archive me-2"></i><?= count($rows) ?> document<?= count($rows) === 1 ? '' : 's' ?></span>
  </div>
  <div class="table-responsive">
    <table class="table table-sm" style="font-size:0.85rem;">
      <thead>
        <tr>
          <th>Portal #</th><th>Invoice / ref</th><th>Type</th><th>Title</th><th>Doc date</th><th>Supplier / Customer</th><th class="text-end">Amount</th><th>Lines</th><th>Retain until</th><th></th>
        </tr>
      </thead>
      <tbody>
      <?php if (empty($rows)): ?>
        <tr><td colspan="10" class="text-center text-muted py-4"><?= $hasFilters ? 'No documents match these filters.' : 'No historic documents for this site yet.' ?></td></tr>
      <?php else: ?>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td><code><?= e($r['document_number']) ?></code></td>
          <td><?= e($r['reference_number'] ?: '—') ?></td>
          <td><?= e($types[$r['document_type']] ?? $r['document_type']) ?></td>
          <td><?= e($r['title']) ?></td>
          <td><?= e($r['document_date']) ?></td>
          <td><?= e($r['party_name'] ?: '—') ?><?php if (!empty($r['party_type']) && $r['party_type'] !== 'none' && !empty($r['party_name'])): ?><div class="small text-muted"><?= e(ucfirst((string)$r['party_type'])) ?></div><?php endif; ?></td>
          <td class="text-end"><?= isset($r['gross_amount']) && $r['gross_amount'] !== null && $r['gross_amount'] !== '' ? '£' . number_format((float)$r['gross_amount'], 2) : '—' ?></td>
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
