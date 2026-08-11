<?php
use App\Models\PremisesEquipment;
flash('flash_success');
flash('flash_error');
?>
<div class="page-header">
  <div>
    <h1><i class="bi bi-people me-2"></i>Contractor Master</h1>
    <p class="text-muted mb-0">One record per contractor. Open a name to view the master and assign to sites.</p>
    <div class="alert alert-info mt-2 mb-0 py-2" style="font-size:0.85rem;">
      <strong>How to use:</strong> Click <em>View Master</em> on any row → then <em>Assign to Site</em>. Do not create a new contractor for each site.
    </div>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/premises-equipment">Asset Register</a>
    <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/contractor/create"><i class="bi bi-plus-lg me-1"></i>New Contractor</a>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-md-4"><div class="stat-card"><div class="stat-value"><?= (int)$kpis['contractors'] ?></div><div class="stat-label">Contractors in master</div></div></div>
</div>

<div class="filter-bar mb-3">
  <form method="GET" class="row g-2 align-items-end">
    <div class="col-md-6"><label class="form-label">Search</label><input name="q" class="form-control" value="<?= e($q) ?>" placeholder="Name, service, contact, email"></div>
    <div class="col-md-2"><button class="btn btn-outline-primary w-100">Search</button></div>
  </form>
</div>

<div class="table-card">
  <div class="card-header"><span>All contractors</span></div>
  <div class="table-responsive">
    <table class="table" style="font-size:0.9rem">
      <thead>
        <tr>
          <th>Contractor name</th>
          <th>Service</th>
          <th>Main contact</th>
          <th>Phone / Email</th>
          <th>Payment</th>
          <th style="width:200px;">Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php if (empty($contractors)): ?>
        <tr><td colspan="6" class="text-center text-muted py-5">No contractors yet. <a href="<?= \App\Core\Url::base() ?>/contractor/create">Add the first contractor</a>.</td></tr>
      <?php else: foreach ($contractors as $c): ?>
        <tr>
          <td>
            <a class="fw-semibold text-decoration-none" style="color:#1a3c5e;font-size:1rem;" href="<?= \App\Core\Url::base() ?>/contractor/<?= (int)$c['id'] ?>">
              <?= e($c['contractor_name']) ?>
            </a>
          </td>
          <td><?= e(PremisesEquipment::CONTRACTOR_TYPES[$c['service_type']] ?? $c['service_type']) ?></td>
          <td><?= e($c['main_contact'] ?: '—') ?></td>
          <td><?= e($c['phone'] ?: '—') ?><br><small class="text-muted"><?= e($c['email'] ?: '') ?></small></td>
          <td><?= e($c['payment_status'] ?: '—') ?></td>
          <td class="text-nowrap">
            <a class="btn btn-sm btn-primary" href="<?= \App\Core\Url::base() ?>/contractor/<?= (int)$c['id'] ?>"><i class="bi bi-eye me-1"></i>View Master</a>
            <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/contractor/<?= (int)$c['id'] ?>/edit">Edit</a>
            <?php if (($c['status'] ?? 'active') !== 'void'): ?>
              <?php
              $moduleSlug = 'premises_equipment';
              $recordId = (int)$c['id'];
              $recordLabel = $c['contractor_name'] ?? ('contractor #' . $c['id']);
              $voidButtonRequiredAction = 'void';
              require __DIR__ . '/../partials/void_button.php';
              unset($voidButtonRequiredAction);
              ?>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
