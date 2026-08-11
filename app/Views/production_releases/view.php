<?php
use App\Models\ProductionRelease;
$statusBadge = [
    'draft' => 'secondary',
    'pending_rp' => 'warning',
    'approved' => 'primary',
    'rejected' => 'danger',
    'released' => 'success',
    'void' => 'dark',
];
$gates = $gates ?? ['checklist' => $row['checklist'] ?? [], 'ready' => false, 'missing' => [], 'validation_ok' => false, 'gap_ok' => false];
$isRp = in_array(\App\Core\Session::get('user_role'), ['rp', 'admin'], true);
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><?= e($row['release_number']) ?> <span class="badge bg-<?= $statusBadge[$row['status']] ?? 'secondary' ?>"><?= e(ProductionRelease::STATUS[$row['status']] ?? $row['status']) ?></span></h1>
    <p class="text-muted mb-0"><?= e($row['title']) ?></p>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <a class="btn btn-outline-success" href="?export=json">Export JSON</a>
    <?php if (hasAccess('production_releases', 'edit') && in_array($row['status'], ['draft', 'rejected'], true)): ?>
      <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/production-release/<?= (int)$id ?>/edit">Edit</a>
    <?php endif; ?>
    <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/production-release">Back</a>
  </div>
</div>

<div class="alert alert-warning small"><strong>Non-claim:</strong> This gate is an internal AARJAY control. It does not mean MHRA has approved the system, and it is not a GDP certification.</div>

<div class="row g-3">
  <div class="col-md-8">
    <div class="form-card mb-3">
      <div class="section-heading">Release details</div>
      <dl class="row mb-0" style="font-size:.9rem">
        <dt class="col-sm-4">System / Version</dt><dd class="col-sm-8"><?= e($row['system_name']) ?> · <?= e($row['version_label'] ?: '—') ?></dd>
        <dt class="col-sm-4">Environment</dt><dd class="col-sm-8"><?= e(ProductionRelease::ENVIRONMENTS[$row['target_environment']] ?? $row['target_environment']) ?></dd>
        <dt class="col-sm-4">Validation pack</dt>
        <dd class="col-sm-8">
          <?php if (!empty($row['validation_pack_id'])): ?>
            <a href="<?= \App\Core\Url::base() ?>/validation-pack/<?= (int)$row['validation_pack_id'] ?>"><?= e($row['validation_pack_number']) ?></a>
            <span class="badge bg-<?= ($row['validation_pack_status'] ?? '') === 'approved' ? 'success' : 'warning' ?>"><?= e($row['validation_pack_status'] ?? '') ?></span>
          <?php else: ?>—<?php endif; ?>
        </dd>
        <dt class="col-sm-4">Gap analysis</dt>
        <dd class="col-sm-8">
          <?php if (!empty($row['gap_analysis_id'])): ?>
            <a href="<?= \App\Core\Url::base() ?>/gdp-gap-analysis/<?= (int)$row['gap_analysis_id'] ?>"><?= e($row['gap_analysis_number']) ?></a>
            <span class="badge bg-light text-dark border"><?= e($row['gap_analysis_status'] ?? '') ?></span>
          <?php else: ?>—<?php endif; ?>
        </dd>
        <dt class="col-sm-4">Change Control</dt>
        <dd class="col-sm-8"><?php if (!empty($row['change_control_id'])): ?><a href="<?= \App\Core\Url::base() ?>/change-control/<?= (int)$row['change_control_id'] ?>"><?= e($row['change_number'] ?: '#' . $row['change_control_id']) ?></a><?php else: ?>—<?php endif; ?></dd>
        <dt class="col-sm-4">Site</dt><dd class="col-sm-8"><?= e($row['site_name'] ?? '—') ?></dd>
        <dt class="col-sm-4">Requested by</dt><dd class="col-sm-8"><?= e($row['requested_by_name'] ?: '—') ?></dd>
        <dt class="col-sm-4">Release notes</dt><dd class="col-sm-8"><?= nl2br(e($row['release_notes'] ?: '—')) ?></dd>
        <dt class="col-sm-4">Known limitations</dt><dd class="col-sm-8"><?= nl2br(e($row['known_limitations'] ?: '—')) ?></dd>
        <?php if (!empty($row['rp_user_name'])): ?>
          <dt class="col-sm-4">RP decision</dt>
          <dd class="col-sm-8"><?= e($row['rp_decision']) ?> by <?= e($row['rp_user_name']) ?> · <?= e($row['rp_decision_at'] ?: '') ?><br><?= nl2br(e($row['rp_comments'] ?: '')) ?></dd>
        <?php endif; ?>
        <?php if (!empty($row['released_at'])): ?>
          <dt class="col-sm-4">Released at</dt><dd class="col-sm-8"><?= e($row['released_at']) ?></dd>
        <?php endif; ?>
      </dl>
    </div>

    <div class="form-card">
      <div class="section-heading">Gate checklist</div>
      <ul class="list-unstyled mb-0" style="font-size:.9rem">
        <?php foreach (ProductionRelease::CHECKLIST_KEYS as $k => $label): ?>
          <?php
            $ok = !empty($gates['checklist'][$k]);
            if ($k === 'validation_pack_approved') {
                $ok = !empty($gates['validation_ok']);
            }
            if ($k === 'gap_analysis_final' && empty($row['gap_analysis_id'])) {
                $ok = true;
                $label .= ' (not linked — N/A)';
            }
          ?>
          <li class="mb-1">
            <i class="bi bi-<?= $ok ? 'check-circle-fill text-success' : 'x-circle-fill text-danger' ?> me-1"></i>
            <?= e($label) ?>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>

  <div class="col-md-4">
    <?php if (hasAccess('production_releases', 'edit') && in_array($row['status'], ['draft', 'rejected'], true)): ?>
    <div class="form-card mb-3">
      <div class="section-heading">Advance status</div>
      <p class="small text-muted mb-2">draft→pending_rp→approved|rejected→released. E-sign on RP approve/reject and released. Void uses SoftLifecycle.</p>
      <form method="POST">
        <?php csrfField(); ?>
        <input type="hidden" name="release_action" value="submit_rp">
        <button class="btn btn-warning w-100">→ Pending RP</button>
      </form>
    </div>
    <?php endif; ?>

    <?php if ($isRp && hasAccess('production_releases', 'edit') && $row['status'] === 'pending_rp'): ?>
    <div class="form-card mb-3">
      <div class="section-heading">RP decision</div>
      <p class="small text-muted mb-2">→ Approved / Rejected — electronic signature required.</p>
      <form method="POST">
        <?php csrfField(); ?>
        <input type="hidden" name="release_action" value="rp_decide">
        <div class="mb-2">
          <label class="form-label">Decision *</label>
          <select name="rp_decision" class="form-select form-select-sm" required>
            <option value="">— Select —</option>
            <option value="approve">Approve</option>
            <option value="reject">Reject</option>
          </select>
        </div>
        <textarea name="rp_comments" class="form-control form-control-sm mb-2" rows="2" placeholder="Comments / rejection reason"></textarea>
        <?php $esignSignatures = $esignSignatures ?? []; require __DIR__ . '/../partials/esign_fields.php'; ?>
        <button class="btn btn-success w-100">Record RP decision</button>
      </form>
    </div>
    <?php endif; ?>

    <?php if ($isRp && hasAccess('production_releases', 'edit') && $row['status'] === 'approved'): ?>
    <div class="form-card mb-3">
      <div class="section-heading">Mark released</div>
      <p class="small text-muted mb-2">→ Released — electronic signature required.</p>
      <form method="POST">
        <?php csrfField(); ?>
        <input type="hidden" name="release_action" value="mark_released">
        <?php require __DIR__ . '/../partials/esign_fields.php'; ?>
        <button class="btn btn-primary w-100">Confirm released</button>
      </form>
    </div>
    <?php endif; ?>

    <?php if (hasAccess('production_releases', 'void') && $row['status'] !== 'void'): ?>
    <div class="form-card">
      <div class="section-heading">Void</div>
      <?php
      $moduleSlug = 'production_releases';
      $recordId = (int)$id;
      $recordLabel = $row['release_number'];
      $voidButtonRequiredAction = 'void';
      require __DIR__ . '/../partials/void_button.php';
      unset($voidButtonRequiredAction);
      ?>
    </div>
    <?php endif; ?>
  </div>
</div>
