<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><i class="bi bi-boxes me-2"></i>Trade Packs</h1>
    <p class="text-muted small mb-0">Historic trade cycles: one customer invoice + supplier docs + batch/qty split. Archive only — no live stock.</p>
  </div>
  <div class="d-flex gap-2">
    <?php if (hasAccess('trade_packs','create') || hasAccess('historic_documents','create')): ?>
    <a href="<?= \App\Core\Url::to('trade_pack_add') ?>" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle me-1"></i>Add trade pack</a>
    <?php endif; ?>
    <a href="<?= \App\Core\Url::to('historic_documents') ?>" class="btn btn-outline-secondary btn-sm">Historic Documents</a>
  </div>
</div>

<?php
$q = $q ?? '';
$siteId = $siteId ?? '';
$canListAllSites = !empty($canListAllSites);
$hasFilters = ($q !== '' || ($siteId !== '' && $siteId !== (string)(\App\Helpers\Auth::primarySiteId() ?? '')));
?>
<div class="filter-bar mb-3">
  <form method="GET" action="<?= \App\Core\Url::to('trade_packs') ?>" class="row g-2 align-items-end">
    <div class="col-md-5">
      <label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Search trade packs</label>
      <input type="search" class="form-control form-control-sm" name="q" value="<?= e($q) ?>"
             placeholder="Pack number, customer, invoice #, supplier, or batch"
             autocomplete="off">
    </div>
    <div class="col-md-3">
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
      <button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-funnel me-1"></i>Search</button>
      <?php if ($hasFilters): ?>
      <a href="<?= \App\Core\Url::to('trade_packs') ?>" class="btn btn-outline-secondary btn-sm ms-1">Clear</a>
      <?php endif; ?>
    </div>
  </form>
  <div class="small text-muted mt-2">Defaults to your sidebar site. All sites only if you have multi-site access.</div>
</div>

<div class="table-card">
  <div class="card-header"><span><i class="bi bi-boxes me-2"></i><?= count($rows ?? []) ?> pack<?= count($rows ?? []) === 1 ? '' : 's' ?></span></div>
  <div class="table-responsive">
    <table class="table table-sm sortable-table" style="font-size:0.85rem;">
      <thead><tr>
        <th>Pack</th><th>Customer</th><th>Customer invoice</th><th>Date</th><th>Amount</th><th>Payment</th><th>Supplier docs</th><th>Lines</th><th></th>
      </tr></thead>
      <tbody>
      <?php if (empty($rows)): ?>
        <tr><td colspan="9" class="text-center text-muted py-4"><?= $hasFilters ? 'No packs match this search.' : 'No trade packs yet. Add one for a closed customer deal.' ?></td></tr>
      <?php else: foreach ($rows as $r): ?>
        <tr>
          <td><a href="<?= \App\Core\Url::to('trade_pack_view', ['id' => (int)$r['id']]) ?>"><?= e($r['pack_number']) ?></a></td>
          <td><?= e($r['customer_name'] ?? '—') ?></td>
          <td><?= e($r['customer_invoice_number'] ?? '—') ?></td>
          <td><?= e($r['customer_invoice_date'] ?? '—') ?></td>
          <td><?= $r['customer_invoice_amount'] !== null ? '£' . number_format((float)$r['customer_invoice_amount'], 2) : '—' ?></td>
          <td><?= e($r['payment_status'] ?? '—') ?></td>
          <td><?= (int)($r['supplier_doc_count'] ?? 0) ?></td>
          <td><?= (int)($r['line_count'] ?? 0) ?></td>
          <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::to('trade_pack_view', ['id' => (int)$r['id']]) ?>">Open</a></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
