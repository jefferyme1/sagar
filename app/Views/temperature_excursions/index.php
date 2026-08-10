<?php
function te_dt($d) {
    return (!$d || $d === '0000-00-00 00:00:00') ? '—' : e(date('d/m/Y H:i', strtotime($d)));
}
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><i class="bi bi-thermometer-sun me-2"></i>Temperature Excursions</h1>
    <p class="text-muted mb-0">Investigate excursions, quarantine affected stock, and record RP disposition. Returning to range does not make stock saleable.</p>
  </div>
  <?php if (hasAccess('temperature_excursions', 'create')): ?>
  <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/temperature-excursion/create">New Excursion</a>
  <?php endif; ?>
</div>

<div class="row g-3 mb-3">
  <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= (int)$kpis['open'] ?></div><div class="stat-label">Open / Investigating</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value text-warning"><?= (int)$kpis['pending_rp'] ?></div><div class="stat-label">Pending RP</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value text-danger"><?= (int)$kpis['quarantined_batches'] ?></div><div class="stat-label">Quarantined Batches</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value text-success"><?= (int)$kpis['closed'] ?></div><div class="stat-label">Closed</div></div></div>
</div>

<div class="table-card mb-3">
  <form method="GET" class="row g-2 align-items-end p-2">
    <div class="col-md-4"><label class="form-label">Search</label><input name="q" class="form-control" value="<?= e($filters['q'] ?? '') ?>" placeholder="Number, site, equipment…"></div>
    <div class="col-md-3"><label class="form-label">Status</label>
      <select name="status" class="form-select">
        <option value="">All</option>
        <?php foreach ($statuses as $k => $v): ?>
        <option value="<?= e($k) ?>" <?= ($filters['status'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2"><button class="btn btn-outline-primary w-100">Filter</button></div>
  </form>
</div>

<div class="table-card">
  <table class="table" style="font-size:.83rem">
    <thead>
      <tr>
        <th>#</th><th>Site / Area</th><th>Start</th><th>Min/Max</th><th>Batches</th><th>Status</th><th>Actions</th>
      </tr>
    </thead>
    <tbody>
    <?php if (empty($rows)): ?>
      <tr><td colspan="7" class="text-muted text-center">No temperature excursions recorded.</td></tr>
    <?php endif; ?>
    <?php foreach ($rows as $r): ?>
      <tr class="<?= in_array($r['status'], ['open','investigating','pending_rp'], true) ? 'table-warning' : '' ?>">
        <td><a href="<?= \App\Core\Url::base() ?>/temperature-excursion/<?= (int)$r['id'] ?>"><?= e($r['excursion_number']) ?></a></td>
        <td><?= e($r['site_name'] ?? $r['site_profile_name'] ?? '—') ?><br><small><?= e($r['area_equipment']) ?></small></td>
        <td><?= te_dt($r['excursion_start']) ?></td>
        <td><?= number_format((float)$r['min_temp'], 1) ?> / <?= number_format((float)$r['max_temp'], 1) ?>°C</td>
        <td><?= (int)$r['batch_count'] ?></td>
        <td><?= e($statuses[$r['status']] ?? $r['status']) ?></td>
        <td>
          <a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::base() ?>/temperature-excursion/<?= (int)$r['id'] ?>">View</a>
          <?php if (hasAccess('temperature_excursions', 'edit') && $r['status'] !== 'closed'): ?>
          <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/temperature-excursion/<?= (int)$r['id'] ?>/edit">Edit</a>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
