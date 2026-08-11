<?php use App\Models\PremisesEquipment; flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><?= e($c['contractor_name']) ?></h1>
    <p class="text-muted mb-0">Contractor Master · <?= e(PremisesEquipment::CONTRACTOR_TYPES[$c['service_type']] ?? $c['service_type']) ?></p>
  </div>
  <div class="d-flex gap-2">
    <?php if (($c['status'] ?? 'active') !== 'void'): ?>
      <a class="btn btn-outline-primary" href="<?= \App\Core\Url::base() ?>/site-contractor/create?contractor_id=<?= (int)$id ?>">Assign to Site</a>
      <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/contractor/<?= (int)$id ?>/edit">Edit</a>
      <?php
      $moduleSlug = 'premises_equipment';
      $recordId = (int)$id;
      $recordLabel = $c['contractor_name'] ?? ('contractor #' . $id);
      $voidButtonRequiredAction = 'void';
      require __DIR__ . '/../partials/void_button.php';
      unset($voidButtonRequiredAction);
      ?>
    <?php else: ?>
      <span class="badge bg-secondary align-self-center">Void</span>
    <?php endif; ?>
  </div>
</div>
<?php if (($c['status'] ?? 'active') === 'void'): ?>
<div class="alert alert-warning py-2">This contractor is void. Site assignments and payment_status are retained for audit; new assignments should use an active contractor.</div>
<?php endif; ?>
<div class="alert alert-info py-2" style="font-size:0.85rem;"><strong>Phase 1:</strong> This is the single contractor record. Sites below are assignments — not copies. Void uses SoftLifecycle (no hard delete).</div>
<div class="form-card"><dl class="row mb-0">
  <dt class="col-sm-3">Contact</dt><dd class="col-sm-9"><?= e($c['main_contact']?:'—') ?> · <?= e($c['email']?:'—') ?> · <?= e($c['phone']?:'—') ?></dd>
  <dt class="col-sm-3">Emergency</dt><dd class="col-sm-9"><?= e($c['emergency_phone']?:'—') ?></dd>
  <dt class="col-sm-3">Accounts</dt><dd class="col-sm-9"><?= e($c['accounts_email']?:'—') ?></dd>
  <dt class="col-sm-3">Website / Portal</dt><dd class="col-sm-9"><?= e($c['website']?:'—') ?> · <?= e($c['portal_link']?:'—') ?></dd>
  <dt class="col-sm-3">Notes</dt><dd class="col-sm-9"><?= nl2br(e($c['notes']?:'—')) ?></dd>
</dl></div>
<?php
$partyType = 'contractor';
$partyId = (int)$id;
$partyContacts = $partyContacts ?? [];
require __DIR__ . '/../partials/party_contacts_panel.php';
?>
<div class="table-card mt-3">
  <div class="card-header d-flex justify-content-between"><span>Site assignments</span>
    <a class="btn btn-sm btn-primary" href="<?= \App\Core\Url::base() ?>/site-contractor/create?contractor_id=<?= (int)$id ?>">Assign</a>
  </div>
  <table class="table" style="font-size:0.85rem">
    <thead><tr><th>Site</th><th>Service</th><th>Status</th><th>Next due</th><th></th></tr></thead>
    <tbody>
    <?php if (empty($assignments)): ?>
      <tr><td colspan="5" class="text-muted">Not assigned to any site yet.</td></tr>
    <?php else: foreach ($assignments as $a): ?>
      <tr>
        <td><a href="<?= \App\Core\Url::base() ?>/company-site/<?= (int)$a['site_id'] ?>"><?= e(($a['site_code']?$a['site_code'].' — ':'').$a['site_name']) ?></a></td>
        <td><?= e($a['service_type']) ?></td>
        <td><?= e($a['approval_status']) ?> / <?= e($a['status']) ?></td>
        <td><?= e($a['next_due_date']?:'—') ?></td>
        <td><a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/site-contractor/<?= (int)$a['id'] ?>/edit">Edit</a></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
