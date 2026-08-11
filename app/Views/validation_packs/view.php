<?php
use App\Models\ValidationPack;
$statusBadge = [
    'draft' => 'secondary',
    'in_progress' => 'info',
    'reviewed' => 'primary',
    'approved' => 'success',
    'void' => 'dark',
];
$resultBadge = [
    'pending' => 'secondary',
    'pass' => 'success',
    'fail' => 'danger',
    'na' => 'light text-dark border',
];
$next = ValidationPack::TRANSITIONS[$pack['status']] ?? [];
$pct = (int)($completeness['percent'] ?? 0);
$canEditItems = hasAccess('validation_packs', 'edit') && !in_array($pack['status'], ['approved', 'void'], true);
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><?= e($pack['pack_number']) ?> <span class="badge bg-<?= $statusBadge[$pack['status']] ?? 'secondary' ?>"><?= e(ValidationPack::STATUS[$pack['status']] ?? $pack['status']) ?></span></h1>
    <p class="text-muted mb-0"><?= e($pack['system_name']) ?> · <?= e($pack['title']) ?></p>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <a class="btn btn-outline-success" href="?export=json"><i class="bi bi-download me-1"></i>Export JSON</a>
    <?php if (hasAccess('production_releases', 'create') && $pack['status'] === 'approved'): ?>
      <a class="btn btn-outline-danger" href="<?= \App\Core\Url::base() ?>/production-release/create?validation_pack_id=<?= (int)$id ?>"><i class="bi bi-rocket-takeoff me-1"></i>Raise Production Release</a>
    <?php endif; ?>
    <?php if ($canEditItems): ?>
      <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/validation-pack/<?= (int)$id ?>/edit">Edit</a>
    <?php endif; ?>
    <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/validation-pack">Back</a>
  </div>
</div>

<div class="alert alert-light border small">Internal validation evidence pack only — not MHRA approval, GDP certification, or authorization for regulated production use.</div>

<div class="row g-3 mb-3">
  <div class="col-md-8">
    <div class="form-card">
      <div class="section-heading">Pack details</div>
      <dl class="row mb-0" style="font-size:.9rem">
        <dt class="col-sm-4">Type</dt><dd class="col-sm-8"><?= e(ValidationPack::TYPES[$pack['validation_type']] ?? $pack['validation_type']) ?></dd>
        <dt class="col-sm-4">Version</dt><dd class="col-sm-8"><?= e($pack['version_under_test'] ?: '—') ?></dd>
        <dt class="col-sm-4">Period</dt><dd class="col-sm-8"><?= e(substr($pack['period_start'] ?? '', 0, 10) ?: '—') ?> → <?= e(substr($pack['period_end'] ?? '', 0, 10) ?: '—') ?></dd>
        <dt class="col-sm-4">Site</dt><dd class="col-sm-8"><?= e($pack['site_name'] ?? '—') ?></dd>
        <dt class="col-sm-4">Change Control</dt>
        <dd class="col-sm-8">
          <?php if (!empty($pack['change_control_id'])): ?>
            <a href="<?= \App\Core\Url::base() ?>/change-control/<?= (int)$pack['change_control_id'] ?>"><?= e($pack['change_number'] ?: ('#' . $pack['change_control_id'])) ?></a>
          <?php else: ?>—<?php endif; ?>
        </dd>
        <dt class="col-sm-4">Prepared / Approved</dt>
        <dd class="col-sm-8"><?= e($pack['prepared_by_name'] ?: '—') ?> / <?= e($pack['approved_by_name'] ?: '—') ?><?= !empty($pack['approved_at']) ? ' · ' . e($pack['approved_at']) : '' ?></dd>
        <dt class="col-sm-4">Scope</dt><dd class="col-sm-8"><?= nl2br(e($pack['scope'] ?: '—')) ?></dd>
        <dt class="col-sm-4">Notes</dt><dd class="col-sm-8"><?= nl2br(e($pack['notes'] ?: '—')) ?></dd>
      </dl>
    </div>
  </div>
  <div class="col-md-4">
    <div class="form-card mb-3">
      <div class="section-heading">Section readiness</div>
      <div class="stat-value mb-1"><?= $pct ?>%</div>
      <div class="progress mb-2" style="height:8px"><div class="progress-bar bg-success" style="width:<?= $pct ?>%"></div></div>
      <p class="small text-muted mb-0">
        Pass/N/A <?= (int)$completeness['passed'] ?> · Pending <?= (int)$completeness['pending'] ?> · Fail <?= (int)$completeness['failed'] ?>
        (of <?= (int)$completeness['included'] ?> included)
      </p>
    </div>
    <?php if (hasAccess('validation_packs', 'edit') && $next): ?>
    <div class="form-card mb-3">
      <div class="section-heading">Advance status</div>
      <?php foreach ($next as $to): ?>
        <?php if ($to === 'approved'): ?>
        <form method="POST" class="mb-2 border rounded p-2">
          <?php csrfField(); ?>
          <input type="hidden" name="advance_status" value="approved">
          <p class="small mb-2">Approve (RP/Admin) — electronic signature required.</p>
          <?php $esignSignatures = $esignSignatures ?? []; require __DIR__ . '/../partials/esign_fields.php'; ?>
          <button class="btn btn-sm btn-success w-100">→ Approved (RP/Admin)</button>
        </form>
        <?php else: ?>
        <form method="POST" class="mb-2">
          <?php csrfField(); ?>
          <input type="hidden" name="advance_status" value="<?= e($to) ?>">
          <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(ValidationPack::STATUS[$to] ?? $to) ?></button>
        </form>
        <?php endif; ?>
      <?php endforeach; ?>
      <?php if (in_array('approved', $next, true)): ?>
        <p class="small text-muted mb-0">Approval requires all included sections Pass or N/A (no Pending/Fail), plus profile + phrase + password.</p>
      <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php if (hasAccess('validation_packs', 'void') && $pack['status'] !== 'void'): ?>
    <div class="form-card">
      <div class="section-heading">Void</div>
      <?php
      $moduleSlug = 'validation_packs';
      $recordId = (int)$id;
      $recordLabel = $pack['pack_number'];
      $voidButtonRequiredAction = 'void';
      require __DIR__ . '/../partials/void_button.php';
      unset($voidButtonRequiredAction);
      ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<div class="table-card">
  <div class="card-header">Validation Sections</div>
  <table class="table" style="font-size:.83rem">
    <thead><tr><th>Section</th><th>Incl.</th><th>Result</th><th>Evidence</th><th>Route</th><th>Edit</th></tr></thead>
    <tbody>
      <?php foreach ($items as $it): ?>
        <tr>
          <td><strong><?= e($it['section_title']) ?></strong><br><small><?= e($it['section_key']) ?></small></td>
          <td><?= $it['included'] ? 'Yes' : 'No' ?></td>
          <td><span class="badge bg-<?= $resultBadge[$it['result']] ?? 'secondary' ?>"><?= e(ValidationPack::RESULTS[$it['result']] ?? $it['result']) ?></span></td>
          <td><?= e($it['evidence_summary']) ?></td>
          <td><?php if (!empty($it['source_route'])): ?><a href="<?= \App\Core\Url::base() ?><?= e($it['source_route']) ?>"><?= e($it['source_route']) ?></a><?php else: ?>—<?php endif; ?></td>
          <td>
            <?php if ($canEditItems): ?>
              <form method="POST" class="row g-1">
                <?php csrfField(); ?>
                <input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>">
                <div class="col-2"><input type="checkbox" name="included" value="1" <?= $it['included'] ? 'checked' : '' ?> title="Included"></div>
                <div class="col-3">
                  <select name="result" class="form-select form-select-sm">
                    <?php foreach (ValidationPack::RESULTS as $k => $v): ?>
                      <option value="<?= e($k) ?>" <?= $it['result'] === $k ? 'selected' : '' ?>><?= e($v) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-5"><input name="evidence_summary" class="form-control form-control-sm" value="<?= e($it['evidence_summary']) ?>"></div>
                <div class="col-2"><button class="btn btn-sm btn-outline-primary w-100">Save</button></div>
                <div class="col-12"><input name="source_route" class="form-control form-control-sm" value="<?= e($it['source_route']) ?>" placeholder="Source route"></div>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
