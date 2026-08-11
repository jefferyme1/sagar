<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><i class="bi bi-thermometer-half me-2"></i>Storage Profiles</h1>
    <p class="text-muted mb-0">Controlled temperature / storage bands for Product Master — not free-text on products.</p>
  </div>
  <?php if (hasAccess('storage_profiles', 'create')): ?>
  <a href="<?= \App\Core\Url::base() ?>/storage-profile/create" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>New Profile</a>
  <?php endif; ?>
</div>
<div class="table-card">
  <div class="card-header"><span><?= count($rows) ?> profile<?= count($rows) !== 1 ? 's' : '' ?></span></div>
  <div class="table-responsive">
    <table class="table sortable-table" style="font-size:0.85rem;">
      <thead>
        <tr>
          <th>Code</th>
          <th>Label</th>
          <th>Temp band (°C)</th>
          <th>Alarms</th>
          <th>Status</th>
          <th>Products</th>
          <th style="width:130px;">Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php if (empty($rows)): ?>
        <tr><td colspan="7" class="text-center text-muted py-4">No storage profiles.</td></tr>
      <?php else: foreach ($rows as $r): ?>
        <tr class="<?= ($r['status'] ?? '') === 'void' ? 'table-secondary' : '' ?>">
          <td><code><?= e($r['code']) ?></code></td>
          <td>
            <a href="<?= \App\Core\Url::base() ?>/storage-profile/<?= (int)$r['id'] ?>" class="fw-semibold text-decoration-none">
              <i class="bi bi-<?= e($r['icon'] ?: 'thermometer-half') ?> me-1" style="color:<?= e($r['colour'] ?: '#0d6efd') ?>"></i><?= e($r['label']) ?>
            </a>
          </td>
          <td>
            <?php if ($r['min_temp_celsius'] !== null || $r['max_temp_celsius'] !== null): ?>
              <?= e($r['min_temp_celsius'] ?? '—') ?> → <?= e($r['max_temp_celsius'] ?? '—') ?>
            <?php else: ?><span class="text-muted">—</span><?php endif; ?>
          </td>
          <td class="text-muted">
            <?php if ($r['alarm_low_celsius'] !== null || $r['alarm_high_celsius'] !== null): ?>
              <?= e($r['alarm_low_celsius'] ?? '—') ?> / <?= e($r['alarm_high_celsius'] ?? '—') ?>
            <?php else: ?>—<?php endif; ?>
          </td>
          <td><span class="badge bg-<?= ($r['status'] ?? '') === 'active' ? 'success' : (($r['status'] ?? '') === 'void' ? 'dark' : 'secondary') ?>"><?= e(ucfirst($r['status'] ?? '')) ?></span></td>
          <td><?= (int)($r['usage_count'] ?? 0) ?></td>
          <td class="text-nowrap">
            <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/storage-profile/<?= (int)$r['id'] ?>" title="View"><i class="bi bi-eye"></i></a>
            <?php if (hasAccess('storage_profiles', 'edit') && ($r['status'] ?? '') !== 'void'): ?>
            <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/storage-profile/<?= (int)$r['id'] ?>/edit" title="Edit"><i class="bi bi-pencil"></i></a>
            <?php endif; ?>
            <?php if (hasAccess('storage_profiles', 'delete') && ($r['status'] ?? '') !== 'void'): ?>
            <form method="POST" class="d-inline" onsubmit="var r=prompt('Void profile \'<?= e(addslashes($r['label'])) ?>\'?\nMandatory reason:'); if(!r||!r.trim()){alert('Reason required');return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;">
              <?php csrfField(); ?>
              <input type="hidden" name="void_id" value="<?= (int)$r['id'] ?>">
              <input type="hidden" name="void_reason" value="">
              <button type="submit" class="btn btn-sm btn-outline-warning" title="Void"><i class="bi bi-slash-circle"></i></button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
