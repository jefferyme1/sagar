<?php
use App\Models\PremisesEquipment;
function ped(?string $d){return (!$d||$d==='0000-00-00')?'—':e(date('d/m/Y',strtotime($d)));}
flash('flash_success');
flash('flash_error');
?>
<div class="page-header">
  <div>
    <h1><i class="bi bi-building-gear me-2"></i>Asset Register</h1>
    <p class="text-muted mb-0">Equipment assets and calibrations. Contractors have their own Master list.</p>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <a class="btn btn-outline-primary" href="<?= \App\Core\Url::base() ?>/contractors"><i class="bi bi-people me-1"></i>Contractor Master</a>
    <a class="btn btn-outline-primary" href="<?= \App\Core\Url::base() ?>/contractor/create">New Contractor</a>
    <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/premises-equipment/create">New Asset</a>
  </div>
</div>

<div class="alert alert-info py-2" style="font-size:0.9rem;">
  <strong>Looking for contractors?</strong>
  Open <a href="<?= \App\Core\Url::base() ?>/contractors" class="fw-semibold">Contractor Master</a>
  (also in the left menu under Premises &amp; Equipment). Click a contractor name → <em>View Master</em> → Assign to Site.
</div>

<div class="row g-3 mb-3">
  <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= $kpis['assets'] ?></div><div class="stat-label">Assets</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= $kpis['fridges'] ?></div><div class="stat-label">Fridges</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value text-warning"><?= $kpis['cal_due'] ?></div><div class="stat-label">Calibration Due ≤60d</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= $kpis['contractors'] ?></div><div class="stat-label"><a href="<?= \App\Core\Url::base() ?>/contractors" class="text-decoration-none">Contractors →</a></div></div></div>
</div>

<div class="filter-bar mb-3">
  <form method="GET" class="row g-2 align-items-end">
    <div class="col-md-3"><label class="form-label">Search</label><input name="q" class="form-control" value="<?= e($q) ?>"></div>
    <div class="col-md-2"><label>Type</label><select name="type" class="form-select"><option value="">All</option><?php foreach(PremisesEquipment::ASSET_TYPES as $k=>$v): ?><option value="<?= e($k) ?>" <?= $type===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><label>Status</label><select name="status" class="form-select"><option value="">All</option><?php foreach(PremisesEquipment::STATUSES as $k=>$v): ?><option value="<?= e($k) ?>" <?= $status===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3"><label>Site</label><select name="site_id" class="form-select"><option value="">All Sites</option><?php foreach(($sites??[]) as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (string)($site_id??'')===(string)$s['id']?'selected':'' ?>><?= e($s['site_name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><button class="btn btn-outline-primary w-100">Filter</button></div>
  </form>
</div>

<div class="table-card mb-3">
  <div class="card-header"><span>Equipment / Asset Register</span></div>
  <div class="table-responsive">
    <table class="table" style="font-size:.83rem">
      <thead><tr><th>Asset</th><th>Type</th><th>Site/Location</th><th>Serial/Logger</th><th>Qualification/Mapping</th><th>Linked contractor</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
      <?php if (empty($assets)): ?>
        <tr><td colspan="8" class="text-muted text-center py-4">No assets yet.</td></tr>
      <?php else: foreach ($assets as $a): ?>
        <tr>
          <td><a href="<?= \App\Core\Url::base() ?>/premises-equipment/<?= (int)$a['id'] ?>"><?= e($a['asset_tag']) ?></a><br><strong><?= e($a['asset_name']) ?></strong></td>
          <td><?= e(PremisesEquipment::ASSET_TYPES[$a['asset_type']]??$a['asset_type']) ?></td>
          <td><?= e($a['site_name'] ?? '—') ?><br><small><?= e($a['location']) ?></small></td>
          <td><?= e($a['serial_number']?:'—') ?><br><small><?= e($a['logger_id']?:'') ?></small></td>
          <td><?= e($a['qualification_status']?:'—') ?> / <?= e($a['mapping_status']?:'—') ?></td>
          <td>
            <?php if (!empty($a['contractor_id']) && !empty($a['contractor_name'])): ?>
              <a href="<?= \App\Core\Url::base() ?>/contractor/<?= (int)$a['contractor_id'] ?>"><?= e($a['contractor_name']) ?></a>
            <?php else: ?>—<?php endif; ?>
          </td>
          <td><?= e(PremisesEquipment::STATUSES[$a['status']]??$a['status']) ?></td>
          <td><a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::base() ?>/premises-equipment/<?= (int)$a['id'] ?>">View</a> <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/premises-equipment/<?= (int)$a['id'] ?>/edit">Edit</a></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="table-card mb-3">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span>Contractor Master (quick list)</span>
    <a class="btn btn-sm btn-primary" href="<?= \App\Core\Url::base() ?>/contractors">Open full Contractor Master</a>
  </div>
  <div class="table-responsive">
    <table class="table" style="font-size:0.9rem">
      <thead><tr><th>Name</th><th>Service</th><th>Contact</th><th></th></tr></thead>
      <tbody>
      <?php if (empty($contractors)): ?>
        <tr><td colspan="4" class="text-muted">No contractors. <a href="<?= \App\Core\Url::base() ?>/contractor/create">Add one</a>.</td></tr>
      <?php else: foreach ($contractors as $c): ?>
        <tr>
          <td><a class="fw-semibold" href="<?= \App\Core\Url::base() ?>/contractor/<?= (int)$c['id'] ?>"><?= e($c['contractor_name']) ?></a></td>
          <td><?= e(PremisesEquipment::CONTRACTOR_TYPES[$c['service_type']] ?? $c['service_type']) ?></td>
          <td><?= e($c['main_contact']?:'—') ?><br><small><?= e($c['phone']?:$c['email']) ?></small></td>
          <td class="text-nowrap">
            <a class="btn btn-sm btn-primary" href="<?= \App\Core\Url::base() ?>/contractor/<?= (int)$c['id'] ?>">View Master</a>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="table-card">
  <div class="card-header">Calibration Certificates</div>
  <table class="table" style="font-size:.82rem">
    <thead><tr><th>Asset</th><th>Date</th><th>Next Due</th><th>Result</th></tr></thead>
    <tbody>
    <?php foreach (array_slice($calibrations,0,8) as $c): ?>
      <tr><td><?= e($c['asset_name']??'—') ?></td><td><?= ped($c['calibration_date']) ?></td><td><?= ped($c['next_due_date']) ?></td><td><?= e($c['result']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
