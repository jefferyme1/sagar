<?php
/** @var string $batch */
/** @var list<array> $hits */
?>
<div class="page-header">
  <div>
    <h1><i class="bi bi-search me-2"></i>Historic batch lookup</h1>
    <p class="text-muted small mb-0">Find past documents that mention a batch number (invoices, GRNs, consignments…).</p>
  </div>
  <a href="<?= \App\Core\Url::to('historic_documents') ?>" class="btn btn-outline-secondary btn-sm">Back</a>
</div>

<form method="get" class="row g-2 mb-3">
  <div class="col-md-4">
    <input type="text" name="batch" class="form-control" placeholder="Exact batch number" value="<?= e($batch ?? '') ?>" required>
  </div>
  <div class="col-md-2"><button class="btn btn-primary w-100" type="submit">Search</button></div>
</form>

<?php if ($batch !== ''): ?>
<div class="table-card">
  <div class="card-header"><span>Results for <code><?= e($batch) ?></code> — <?= count($hits) ?> hit(s)</span></div>
  <div class="table-responsive">
    <table class="table table-sm" style="font-size:0.85rem;">
      <thead><tr><th>Document</th><th>Type</th><th>Doc date</th><th>Product</th><th>Expiry</th><th>Qty</th><th>Party</th><th></th></tr></thead>
      <tbody>
      <?php if (!$hits): ?>
        <tr><td colspan="8" class="text-center text-muted py-4">No historic lines for this batch.</td></tr>
      <?php else: ?>
        <?php foreach ($hits as $h): ?>
        <tr>
          <td><?= e($h['document_number']) ?><div class="small text-muted"><?= e($h['title']) ?></div></td>
          <td><?= e($h['document_type']) ?></td>
          <td><?= e($h['document_date']) ?></td>
          <td><?= e($h['product_name'] ?: '—') ?></td>
          <td><?= e($h['expiry_date'] ?: '—') ?></td>
          <td><?= e((string)($h['quantity'] ?? '—')) ?></td>
          <td><?= e($h['party_name'] ?: '—') ?></td>
          <td><a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::to('historic_document_view', ['id' => $h['id']]) ?>">Open</a></td>
        </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
