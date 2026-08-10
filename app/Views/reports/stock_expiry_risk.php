<div class="page-header">
    <div><h1><i class="bi bi-calendar-x me-2"></i>Stock Expiry Risk (90 days)</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/report">Reports</a></li>
        <li class="breadcrumb-item active">Stock Expiry Risk</li>
    </ol></nav></div>
    <a href="<?= \App\Core\Url::base() ?>/report/stock-expiry-risk?export=csv" class="btn btn-outline-success"><i class="bi bi-download me-1"></i>Export CSV</a>
</div>
<div class="table-card"><div class="card-header"><span><?= count($rows) ?> batch<?= count($rows)!==1?'es':'' ?></span></div>
<div class="table-responsive"><table class="table sortable-table" style="font-size:0.83rem;">
<thead><tr><th>Product</th><th>SKU</th><th>Batch</th><th>Expiry</th><th class="text-end">Qty</th><th>Status</th><th>Site</th></tr></thead>
<tbody>
<?php if (empty($rows)): ?><tr><td colspan="7" class="text-center text-muted py-4">No stock expiring within 90 days.</td></tr>
<?php else: foreach ($rows as $r): ?>
<tr><td><?= e($r['product_name'] ?? '—') ?></td><td><code><?= e($r['sku'] ?? '—') ?></code></td><td><?= e($r['batch_number']) ?></td><td><?= e($r['expiry_date']) ?></td><td class="text-end"><?= e($r['quantity_available']) ?></td><td><?= e($r['status']) ?></td><td><?= e($r['site_name'] ?? '—') ?></td></tr>
<?php endforeach; endif; ?>
</tbody></table></div></div>
