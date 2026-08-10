<?php use App\Models\Search; ?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header"><div><h1><i class="bi bi-search me-2"></i>Global Search</h1><p class="text-muted mb-0">Search across customers, suppliers, products, batches, invoices, QMS, documents and communications. Results are permission-filtered.</p></div><?php if (($_SESSION['user_role']??'')==='admin'): ?><a href="<?= \App\Core\Url::base() ?>/search/rebuild-index" class="btn btn-outline-primary">Rebuild Index</a><?php endif; ?></div>
<div class="filter-bar mb-3">
<form class="row g-2 align-items-end global-search-page-form" method="GET">
  <div class="col-md-4"><label>Search</label><div class="position-relative"><input name="q" id="searchPageInput" class="form-control global-search-input" value="<?= e($f['q']) ?>" placeholder="Customer, supplier, batch, invoice, SOP, CAPA, recall..." autocomplete="off"><div class="global-search-dropdown" id="searchPageDropdown" role="listbox" hidden></div></div></div>
  <div class="col-md-2"><label>Module</label><select name="module" class="form-select"><option value="">All modules</option><?php foreach($modules as $k=>$v): ?><option value="<?= e($k) ?>" <?= $f['module']===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><label>Status</label><input name="status" class="form-control" value="<?= e($f['status']) ?>" placeholder="open/paid/active"></div>
  <div class="col-md-2"><label>Site</label>
    <select name="site_id" class="form-select">
      <option value="">All sites</option>
      <?php foreach (($sites ?? []) as $s): ?>
      <option value="<?= (int)$s['id'] ?>" <?= (int)($f['site_id'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>><?= e(($s['site_code'] ? $s['site_code'] . ' · ' : '') . $s['site_name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-1"><label>From</label><input type="date" name="date_from" class="form-control" value="<?= e($f['date_from']) ?>"></div>
  <div class="col-md-1"><label>To</label><input type="date" name="date_to" class="form-control" value="<?= e($f['date_to']) ?>"></div>
  <div class="col-md-12"><button class="btn btn-primary">Search</button></div>
</form>
</div>
<?php if(empty($groups) && (strlen($f['q'])>=2 || !empty($f['site_id']) || !empty($f['module']))): ?><div class="alert alert-warning">No permitted results found. Try broader terms or check permissions.</div><?php endif; ?>
<?php foreach($groups as $module=>$rows): ?><div class="table-card mb-3"><div class="card-header"><span><?= e(Search::MODULES[$module]??ucwords(str_replace('_',' ',$module))) ?> <span class="badge bg-secondary"><?= count($rows) ?></span></span></div><div class="table-responsive"><table class="table" style="font-size:.83rem"><thead><tr><th>Record</th><th>Summary</th><th>Reference</th><th>Status</th><th>Site</th><th>Date</th><th>Actions</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><strong><?= e($r['title']) ?></strong><br><small><?= e($module) ?> #<?= (int)$r['record_id'] ?></small></td><td><?= e($r['summary']) ?></td><td><?= e($r['reference']?:'—') ?></td><td><?= e($r['status']?:'—') ?></td><td><?= e($r['site']?:'—') ?></td><td><?= e($r['date_ref']?:'—') ?></td><td><a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::base() ?><?= e($r['url']) ?>">View</a><?php if(in_array($module,['customers','suppliers','contractors','communication_logs'],true)): ?> <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/communication-log/create?party_name=<?= urlencode($r['title']) ?>">Log</a><?php endif; ?><?php if($module==='stock_batches'): ?> <a class="btn btn-sm btn-outline-danger" href="<?= \App\Core\Url::base() ?>/recall-finder?batch_number=<?= urlencode($r['reference']) ?>">Recall</a><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></div><?php endforeach; ?>
