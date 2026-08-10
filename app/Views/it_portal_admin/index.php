<?php
use App\Models\ItPortalAdmin;
function ipd($d){return (!$d||$d==='0000-00-00')?'—':e(date('d/m/Y',strtotime($d)));}
flash('flash_success'); flash('flash_error');
$canEdit = hasAccess('it_portal_admin', 'edit');
?>
<div class="page-header">
  <div>
    <h1><i class="bi bi-hdd-network me-2"></i>IT / Portal Admin</h1>
    <p class="text-muted mb-0">Hosting, backup, developer access and system change log evidence.</p>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/it-admin/change/create">New Change</a>
    <a class="btn btn-outline-primary" href="<?= \App\Core\Url::base() ?>/it-admin/developer-access/create">Developer Access</a>
    <a class="btn btn-outline-success" href="<?= \App\Core\Url::base() ?>/it-admin/backup/create">Backup Record</a>
  </div>
</div>
<div class="row g-3 mb-3">
  <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= $kpis['changes'] ?></div><div class="stat-label">Changes</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value text-warning"><?= $kpis['active_developer_access'] ?></div><div class="stat-label">Active Dev Access</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value text-danger"><?= $kpis['backup_failures'] ?></div><div class="stat-label">Backup Failures</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= $kpis['restore_tested'] ?></div><div class="stat-label">Restore Tested</div></div></div>
</div>
<div class="form-card mb-3">
  <div class="section-heading">Portal Settings</div>
  <p><strong>Hosting:</strong> <?= e($settings['hosting_provider']??'—') ?> · <strong>Backup schedule:</strong> <?= e($settings['backup_schedule']??'—') ?> · <strong>Password policy:</strong> <?= e($settings['password_policy']??'—') ?></p>
  <p class="mb-0"><strong>Version:</strong> <?= e($settings['system_version']??'—') ?> · <strong>Notes:</strong> <?= e($settings['notes']??'—') ?></p>
</div>
<div class="row g-3">
  <div class="col-lg-6">
    <div class="table-card">
      <div class="card-header">System Change Log</div>
      <table class="table" style="font-size:.82rem">
        <thead><tr><th>#</th><th>Date</th><th>Type</th><th>Title</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach($changes as $c): ?>
        <tr><td><?= e($c['change_number']) ?></td><td><?= ipd($c['change_date']) ?></td><td><?= e($c['change_type']) ?></td><td><?= e($c['title']) ?></td><td><?= e($c['status']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="table-card">
      <div class="card-header">Developer Access <span class="small text-muted fw-normal">pending→active→expired; revoke needs reason</span></div>
      <table class="table" style="font-size:.82rem">
        <thead><tr><th>Developer</th><th>Reason</th><th>Start</th><th>Status</th><th>Advance</th></tr></thead>
        <tbody>
        <?php foreach($developerAccess as $d):
          $ast = (string)($d['status'] ?? 'pending');
          $anext = array_values(array_filter(ItPortalAdmin::ACCESS_TRANSITIONS[$ast] ?? [], static fn($s) => $s !== 'revoked'));
        ?>
        <tr>
          <td><?= e($d['developer_name']) ?></td>
          <td><?= e($d['access_reason']) ?></td>
          <td><?= e($d['access_start']) ?></td>
          <td>
            <?= e(ItPortalAdmin::ACCESS_STATUS[$ast] ?? $ast) ?>
            <?php if (!empty($d['status_changed_at'])): ?><div class="text-muted" style="font-size:.7rem"><?= e($d['status_changed_at']) ?></div><?php endif; ?>
          </td>
          <td>
            <?php if ($canEdit && !empty($anext)): ?>
            <div class="d-flex flex-wrap gap-1">
              <?php foreach ($anext as $to): ?>
              <form method="POST" class="d-inline">
                <?php csrfField(); ?>
                <input type="hidden" name="access_id" value="<?= (int)$d['id'] ?>">
                <input type="hidden" name="advance_access_status" value="<?= e($to) ?>">
                <button class="btn btn-sm btn-outline-primary">→ <?= e(ItPortalAdmin::ACCESS_STATUS[$to] ?? $to) ?></button>
              </form>
              <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <?php if ($canEdit && in_array($ast, ['pending', 'active'], true)): ?>
            <form method="POST" class="mt-1">
              <?php csrfField(); ?>
              <input type="hidden" name="revoke_access" value="1">
              <input type="hidden" name="access_id" value="<?= (int)$d['id'] ?>">
              <input name="void_reason" class="form-control form-control-sm mb-1" placeholder="Revoke reason" required>
              <button class="btn btn-sm btn-outline-danger">Revoke</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<div class="table-card mt-3">
  <div class="card-header">Backup Register <span class="small text-muted fw-normal">scheduled→completed|failed→verified</span></div>
  <table class="table" style="font-size:.83rem">
    <thead><tr><th>#</th><th>Date</th><th>Type</th><th>Location</th><th>Status</th><th>Restore Tested</th><th>Verified</th><th>Advance</th></tr></thead>
    <tbody>
    <?php foreach($backups as $b):
      $bst = (string)($b['status'] ?? 'scheduled');
      $bnext = ItPortalAdmin::BACKUP_TRANSITIONS[$bst] ?? [];
    ?>
    <tr>
      <td><?= e($b['backup_number']) ?></td>
      <td><?= ipd($b['backup_date']) ?></td>
      <td><?= e($b['backup_type']) ?></td>
      <td><?= e($b['storage_location']) ?></td>
      <td>
        <?= e(ItPortalAdmin::BACKUP_STATUS[$bst] ?? $bst) ?>
        <?php if (!empty($b['status_changed_at'])): ?><div class="text-muted" style="font-size:.7rem"><?= e($b['status_changed_at']) ?></div><?php endif; ?>
      </td>
      <td><?= $b['restore_tested']?'Yes':'No' ?></td>
      <td><?= e($b['verified_by_name']?:'—') ?></td>
      <td>
        <?php if ($canEdit && !empty($bnext)): ?>
        <div class="d-flex flex-wrap gap-1">
          <?php foreach ($bnext as $to): ?>
          <form method="POST" class="d-inline">
            <?php csrfField(); ?>
            <input type="hidden" name="backup_id" value="<?= (int)$b['id'] ?>">
            <input type="hidden" name="advance_backup_status" value="<?= e($to) ?>">
            <button class="btn btn-sm btn-outline-primary">→ <?= e(ItPortalAdmin::BACKUP_STATUS[$to] ?? $to) ?></button>
          </form>
          <?php endforeach; ?>
        </div>
        <?php else: ?>—<?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
