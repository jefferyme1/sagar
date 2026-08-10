<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><i class="bi bi-qr-code-scan me-2"></i>QR Trace Logs</h1>
    <p class="text-muted mb-0">Audit of QR landing-page scans for batches, assets and recalls. Void retains the row for GDP audit.</p>
  </div>
  <a class="btn btn-outline-primary" href="<?= \App\Core\Url::base() ?>/advanced/qr-labels">Print Labels</a>
</div>
<div class="table-card">
  <table class="table" style="font-size:.83rem">
    <thead>
      <tr>
        <th>Date</th>
        <th>Type</th>
        <th>ID</th>
        <th>User</th>
        <th>IP</th>
        <th>User Agent</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($logs as $l): ?>
        <tr>
          <td><?= e($l['created_at']) ?></td>
          <td><?= e($l['target_type']) ?></td>
          <td><?= (int)$l['target_id'] ?></td>
          <td><?= e($l['user_name'] ?: '—') ?></td>
          <td><?= e($l['ip_address'] ?: '—') ?></td>
          <td><?= e(substr($l['user_agent'] ?: '', 0, 120)) ?></td>
          <td class="text-end">
            <?php if (($l['status'] ?? 'active') !== 'void'): ?>
              <?php
              $moduleSlug = 'qr_trace';
              $recordId = (int)$l['id'];
              $recordLabel = ($l['target_type'] ?? 'scan') . '#' . (int)$l['target_id'];
              require __DIR__ . '/../partials/void_button.php';
              ?>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
