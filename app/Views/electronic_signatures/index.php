<?php use App\Models\ElectronicSignature; ?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><i class="bi bi-pen me-2"></i>Electronic Signatures</h1>
    <p class="text-muted mb-0">Staff e-signature setup and approval signature audit trail for GDP records.</p>
  </div>
  <div>
    <a class="btn btn-outline-primary" href="<?= \App\Core\Url::base() ?>/approval-signature/create">New Approval</a>
    <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/electronic-signature/create">New Signature</a>
  </div>
</div>
<div class="row g-3 mb-3">
  <div class="col-md-4"><div class="stat-card"><div class="stat-value"><?= $kpis['active'] ?></div><div class="stat-label">Active Signatures</div></div></div>
  <div class="col-md-4"><div class="stat-card"><div class="stat-value"><?= $kpis['users'] ?></div><div class="stat-label">Users With Signature</div></div></div>
  <div class="col-md-4"><div class="stat-card"><div class="stat-value"><?= $kpis['approvals'] ?></div><div class="stat-label">Approval Events</div></div></div>
</div>
<div class="table-card mb-3">
  <div class="card-header">Signature Setup</div>
  <table class="table" style="font-size:.83rem">
    <thead><tr><th>User</th><th>Label</th><th>Purpose</th><th>Status</th><th>Changed</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($signatures as $s): ?>
      <?php $st = $s['status'] ?? 'active'; $next = ElectronicSignature::TRANSITIONS[$st] ?? []; ?>
      <tr class="<?= $st === 'revoked' ? 'table-secondary' : '' ?>">
        <td><?= e($s['user_name']) ?></td>
        <td><?= e($s['signature_label']) ?></td>
        <td><?= e(ElectronicSignature::PURPOSES[$s['purpose']] ?? $s['purpose']) ?></td>
        <td><span class="badge bg-<?= $st === 'active' ? 'success' : ($st === 'expired' ? 'warning' : 'dark') ?>"><?= e(ElectronicSignature::STATUS[$st] ?? $st) ?></span></td>
        <td class="small text-muted"><?= e($s['status_changed_at'] ?? '—') ?></td>
        <td class="text-nowrap">
          <?php if ($st !== 'revoked' && hasAccess('electronic_signatures', 'edit')): ?>
            <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/electronic-signature/<?= (int)$s['id'] ?>/edit">Edit</a>
            <?php foreach ($next as $to): ?>
            <form method="POST" class="d-inline">
              <?php csrfField(); ?>
              <input type="hidden" name="advance_id" value="<?= (int)$s['id'] ?>">
              <input type="hidden" name="advance_status" value="<?= e($to) ?>">
              <button type="submit" class="btn btn-sm btn-outline-primary" title="→ <?= e(ElectronicSignature::STATUS[$to] ?? $to) ?>">→ <?= e(ElectronicSignature::STATUS[$to] ?? $to) ?></button>
            </form>
            <?php endforeach; ?>
          <?php endif; ?>
          <?php if ($st !== 'revoked' && hasAccess('electronic_signatures', 'delete')): ?>
            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#revokeSig<?= (int)$s['id'] ?>">Revoke</button>
            <div class="modal fade" id="revokeSig<?= (int)$s['id'] ?>" tabindex="-1">
              <div class="modal-dialog"><div class="modal-content">
                <form method="POST">
                  <?php csrfField(); ?>
                  <input type="hidden" name="void_id" value="<?= (int)$s['id'] ?>">
                  <div class="modal-header"><h5 class="modal-title">Revoke signature</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                  <div class="modal-body">
                    <p class="small">Revokes <strong><?= e($s['signature_label']) ?></strong>. Phrase hash is retained; profile cannot authenticate.</p>
                    <label class="form-label">Reason <span class="text-danger">*</span></label>
                    <textarea name="void_reason" class="form-control" required rows="3"></textarea>
                  </div>
                  <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Revoke</button>
                  </div>
                </form>
              </div></div>
            </div>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<div class="table-card">
  <div class="card-header">Approval Signature Audit</div>
  <table class="table" style="font-size:.82rem">
    <thead><tr><th>Date</th><th>User</th><th>Record</th><th>Context</th><th>Meaning</th><th>IP</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($approvals as $a): ?>
      <tr>
        <td><?= e($a['signed_at']) ?></td>
        <td><?= e($a['user_name'] ?: '—') ?></td>
        <td><?= e($a['record_type']) ?> #<?= e($a['record_id'] ?: '') ?></td>
        <td><?= e($a['approval_context']) ?></td>
        <td><?= e($a['meaning']) ?></td>
        <td><?= e($a['ip_address'] ?: '—') ?></td>
        <td>
          <?php if (hasAccess('electronic_signatures', 'delete')): ?>
            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#voidAppr<?= (int)$a['id'] ?>">Void</button>
            <div class="modal fade" id="voidAppr<?= (int)$a['id'] ?>" tabindex="-1">
              <div class="modal-dialog"><div class="modal-content">
                <form method="POST">
                  <?php csrfField(); ?>
                  <input type="hidden" name="void_approval_id" value="<?= (int)$a['id'] ?>">
                  <div class="modal-header"><h5 class="modal-title">Void approval signature</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                  <div class="modal-body">
                    <p class="small">Soft-voids this e-sign evidence row. Never hard-deleted.</p>
                    <label class="form-label">Reason <span class="text-danger">*</span></label>
                    <textarea name="void_reason" class="form-control" required rows="3"></textarea>
                  </div>
                  <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Void</button>
                  </div>
                </form>
              </div></div>
            </div>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
