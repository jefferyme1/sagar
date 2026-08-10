<?php
function rfd($d)
{
    return (!$d || $d === '0000-00-00') ? '—' : e(date('d/m/Y', strtotime($d)));
}
$runId = (int)($runId ?? 0);
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><i class="bi bi-search-heart me-2"></i>Automated Recall Finder</h1>
    <p class="text-muted mb-0">Search product/batch/expiry and show purchase source plus customers supplied (same dispatch set used when seeding a recall case).</p>
  </div>
</div>
<div class="filter-bar mb-3">
  <form class="row g-2 align-items-end" method="GET" id="recallFinderForm">
    <div class="col-md-4">
      <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Product</label>
      <?php
      $lookupName = 'product_id';
      $lookupType = 'product';
      $lookupValue = !empty($f['product_id']) ? (string)$f['product_id'] : '';
      $lookupLabel = $productLabel ?? '';
      $lookupRequired = false;
      $lookupPlaceholder = 'Start typing product name or SKU…';
      $lookupValueMode = 'id';
      $lookupFilterSelector = '';
      $lookupErrors = '';
      require __DIR__ . '/../partials/lookup_picker.php';
      ?>
    </div>
    <div class="col-md-3">
      <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Batch Number</label>
      <?php
      $lookupName = 'batch_number';
      $lookupType = 'batch';
      $lookupValue = $f['batch_number'] ?? '';
      $lookupLabel = $f['batch_number'] ?? '';
      $lookupRequired = false;
      $lookupPlaceholder = 'Start typing batch number…';
      $lookupValueMode = 'label';
      $lookupFilterSelector = '#recallFinderForm input[name="product_id"]';
      $lookupErrors = '';
      require __DIR__ . '/../partials/lookup_picker.php';
      ?>
    </div>
    <div class="col-md-2"><label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Expiry from</label><input type="date" name="expiry_from" class="form-control" value="<?= e($f['expiry_from']) ?>"></div>
    <div class="col-md-2"><label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Expiry to</label><input type="date" name="expiry_to" class="form-control" value="<?= e($f['expiry_to']) ?>"></div>
    <div class="col-md-1"><button class="btn btn-primary w-100">Find</button></div>
  </form>
</div>
<?php if ($results): ?>
  <div class="mb-3">
    <a class="btn btn-outline-success" href="<?= \App\Core\Url::base() ?>/recall-finder?<?= http_build_query($f + ['save' => '1']) ?>">Save This Run</a>
    <?php if ($runId): ?><span class="text-muted ms-2">Active run #<?= $runId ?> — Open Recall will link this run.</span><?php endif; ?>
  </div>
<?php endif; ?>
<div class="row g-3">
<?php foreach ($results as $b): ?>
  <div class="col-12">
    <div class="table-card">
      <div class="card-header">
        <span><?= e($b['product_name']) ?> — <?= e($b['batch_number']) ?> exp <?= rfd($b['expiry_date']) ?></span>
        <span class="badge bg-secondary">Stock <?= number_format((float)$b['quantity_available'], 2) ?></span>
      </div>
      <div class="p-3">
        <p><strong>Supplier/source:</strong> <?= e($b['supplier_name'] ?: '—') ?> · Purchase date <?= rfd($b['purchase_date']) ?></p>
        <h6>Receipts</h6>
        <ul>
          <?php foreach ($b['receipts'] as $r): ?>
            <li><?= e($r['receiving_number']) ?> on <?= rfd($r['received_date']) ?> from <?= e($r['company_name'] ?: '—') ?> invoice <?= e($r['supplier_invoice_reference'] ?: '—') ?></li>
          <?php endforeach; ?>
          <?php if (empty($b['receipts'])): ?><li>No GRN receipt source found.</li><?php endif; ?>
        </ul>
        <h6>Customers supplied</h6>
        <table class="table table-sm">
          <thead><tr><th>Dispatch</th><th>Date</th><th>Customer</th><th>Recall email</th><th>Qty</th></tr></thead>
          <tbody>
            <?php foreach ($b['dispatches'] as $d): ?>
              <tr>
                <td><?= e($d['dispatch_number']) ?></td>
                <td><?= rfd($d['dispatch_date']) ?></td>
                <td><?= e($d['customer_name'] ?: '—') ?></td>
                <td><?= e($d['quality_recall_email'] ?: '—') ?></td>
                <td><?= number_format((float)$d['quantity_supplied'], 2) ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($b['dispatches'])): ?><tr><td colspan="5">No customer dispatches found.</td></tr><?php endif; ?>
          </tbody>
        </table>
        <?php if (!empty($b['open_recall'])): ?>
          <a class="btn btn-sm btn-outline-danger" href="<?= \App\Core\Url::base() ?>/recall/<?= (int)$b['open_recall']['id'] ?>">
            Open existing <?= e($b['open_recall']['recall_number']) ?>
          </a>
        <?php else: ?>
          <a class="btn btn-sm btn-danger" href="<?= \App\Core\Url::base() ?>/recall/create?product_id=<?= (int)$b['product_id'] ?>&amp;batch_id=<?= (int)$b['id'] ?><?= $runId ? '&amp;finder_run_id=' . $runId : '' ?>">
            Open Recall Workflow
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php endforeach; ?>
</div>
<div class="table-card mt-3">
  <div class="card-header">Saved Finder Runs</div>
  <table class="table" style="font-size:.83rem">
    <thead><tr><th>Run</th><th>Batches</th><th>Customers</th><th>Linked recall</th><th>Search</th><th>By</th><th>Date</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($runs as $r): ?>
        <tr>
          <td><?= e($r['run_number']) ?></td>
          <td><?= (int)$r['batch_count'] ?></td>
          <td><?= (int)$r['customer_count'] ?></td>
          <td><?php if (!empty($r['recall_id'])): ?><a href="<?= \App\Core\Url::base() ?>/recall/<?= (int)$r['recall_id'] ?>"><?= e($r['recall_number'] ?: ('#' . $r['recall_id'])) ?></a><?php else: ?>—<?php endif; ?></td>
          <td><code><?= e($r['search_json']) ?></code></td>
          <td><?= e($r['created_by_name'] ?: '—') ?></td>
          <td><?= e($r['created_at']) ?></td>
          <td class="text-end">
            <?php if (($r['status'] ?? 'active') !== 'void'): ?>
              <?php $moduleSlug = 'recall_finder'; $recordId = (int)$r['id']; $recordLabel = $r['run_number']; require __DIR__ . '/../partials/void_button.php'; ?>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
