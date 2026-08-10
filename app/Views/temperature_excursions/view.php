<?php
use App\Models\TemperatureExcursion;
function tev($d) {
    if (!$d || $d === '0000-00-00' || $d === '0000-00-00 00:00:00') return '—';
    return e(date('d/m/Y H:i', strtotime($d)));
}
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><?= e($row['excursion_number']) ?></h1>
    <p class="text-muted mb-0"><?= e($row['site_name'] ?? $row['site_profile_name'] ?? '—') ?> · <?= e($row['area_equipment']) ?> · <?= e(TemperatureExcursion::STATUSES[$row['status']] ?? $row['status']) ?></p>
  </div>
  <div class="d-flex gap-2">
    <?php if (hasAccess('temperature_excursions', 'edit') && $row['status'] !== 'closed'): ?>
    <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/temperature-excursion/<?= (int)$id ?>/edit">Edit</a>
    <?php endif; ?>
    <a class="btn btn-outline-primary" href="<?= \App\Core\Url::base() ?>/temperature-excursion">List</a>
  </div>
</div>

<div class="alert alert-warning">
  <strong>GDP rule:</strong> Temperature returning to range does <em>not</em> make stock saleable. Quarantine, investigate, then RP disposition with rationale.
</div>

<?php $nextStatuses = $nextStatuses ?? []; ?>
<?php if (hasAccess('temperature_excursions', 'edit') && !empty($nextStatuses)): ?>
<div class="form-card mb-3">
  <div class="section-heading">Advance status</div>
  <p class="small text-muted mb-2">Forward path: Open → Investigating → Pending RP. Close via RP disposition (e-sign). Void uses SoftLifecycle.</p>
  <?php foreach ($nextStatuses as $to): ?>
  <form method="POST" class="mb-2">
    <?php csrfField(); ?>
    <input type="hidden" name="advance_status" value="<?= e($to) ?>">
    <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(TemperatureExcursion::STATUSES[$to] ?? $to) ?></button>
  </form>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="form-card">
      <dl class="row mb-0">
        <dt class="col-sm-4">Detected</dt><dd class="col-sm-8"><?= tev($row['detected_at']) ?> (<?= e(TemperatureExcursion::DETECTION[$row['detection_method']] ?? $row['detection_method']) ?>)</dd>
        <dt class="col-sm-4">Excursion window</dt><dd class="col-sm-8"><?= tev($row['excursion_start']) ?> → <?= tev($row['excursion_end']) ?><?php if ($row['duration_minutes']): ?> <small>(<?= (int)$row['duration_minutes'] ?> min)</small><?php endif; ?></dd>
        <dt class="col-sm-4">Min / Max</dt><dd class="col-sm-8"><?= number_format((float)$row['min_temp'], 1) ?> / <?= number_format((float)$row['max_temp'], 1) ?>°C · Req <?= e($row['storage_requirement']) ?></dd>
        <dt class="col-sm-4">Logger</dt><dd class="col-sm-8"><?= e($row['logger_id'] ?: '—') ?> <?= $row['logger_calibrated'] ? '(calibrated)' : '' ?></dd>
        <dt class="col-sm-4">Asset</dt><dd class="col-sm-8"><?= e(trim(($row['asset_tag'] ?? '') . ' ' . ($row['asset_name'] ?? '')) ?: '—') ?></dd>
        <dt class="col-sm-4">Recorded by</dt><dd class="col-sm-8"><?= e($row['recorded_by_name'] ?: '—') ?></dd>
        <dt class="col-sm-4">Immediate action</dt><dd class="col-sm-8"><?= nl2br(e($row['immediate_action'] ?: '—')) ?></dd>
        <dt class="col-sm-4">Root cause</dt><dd class="col-sm-8"><?= nl2br(e($row['root_cause'] ?: '—')) ?></dd>
        <dt class="col-sm-4">Deviation</dt>
        <dd class="col-sm-8">
          <?php if (!empty($row['deviation_id'])): ?>
            <a href="<?= \App\Core\Url::base() ?>/deviation/<?= (int)$row['deviation_id'] ?>"><?= e($row['deviation_number'] ?: ('#' . $row['deviation_id'])) ?></a>
          <?php else: ?>—
          <?php endif; ?>
        </dd>
        <dt class="col-sm-4">CAPA</dt>
        <dd class="col-sm-8">
          <?php if (!empty($row['capa_id'])): ?>
            <a href="<?= \App\Core\Url::base() ?>/capa/<?= (int)$row['capa_id'] ?>"><?= e($row['capa_number'] ?: ('#' . $row['capa_id'])) ?></a>
          <?php else: ?>—
          <?php endif; ?>
        </dd>
        <dt class="col-sm-4">Disposition</dt>
        <dd class="col-sm-8">
          <?= e(TemperatureExcursion::DISPOSITIONS[$row['disposition']] ?? $row['disposition']) ?>
          <?php if ($row['disposition_by_name']): ?><br><small>by <?= e($row['disposition_by_name']) ?> at <?= tev($row['disposition_at']) ?></small><?php endif; ?>
          <?php if ($row['disposition_rationale']): ?><br><?= nl2br(e($row['disposition_rationale'])) ?><?php endif; ?>
        </dd>
      </dl>
    </div>

    <div class="form-card mt-3">
      <h5>Linked batches</h5>
      <table class="table table-sm" style="font-size:.83rem">
        <thead><tr><th>Product</th><th>Batch</th><th>Qty</th><th>Quarantine</th><th>Stock status</th></tr></thead>
        <tbody>
        <?php foreach ($batches as $b): ?>
          <tr>
            <td><?= e($b['product_name'] ?: '—') ?></td>
            <td><a href="<?= \App\Core\Url::base() ?>/stock-batch/<?= (int)$b['batch_id'] ?>"><?= e($b['batch_number']) ?></a></td>
            <td><?= e($b['quantity_affected']) ?></td>
            <td><?= e($b['quarantine_status']) ?><?php if ($b['quarantine_location']): ?> <small>(<?= e($b['quarantine_location']) ?>)</small><?php endif; ?></td>
            <td><?= e($b['batch_status']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($batches)): ?><tr><td colspan="5" class="text-muted">No batches linked.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="col-lg-5">
    <?php if ($row['status'] !== 'closed' && hasAccess('temperature_excursions', 'edit')): ?>
    <div class="form-card mb-3">
      <h5>1. Apply quarantine</h5>
      <p class="small text-muted">Marks linked batches quarantined. Quantity is unchanged; stock is not saleable.</p>
      <?php if ((int)$row['quarantine_applied']): ?>
        <div class="alert alert-success mb-0">Quarantine already applied.</div>
      <?php else: ?>
      <form method="POST">
        <?php csrfField(); ?>
        <input type="hidden" name="te_action" value="quarantine">
        <div class="mb-2"><label class="form-label">Quarantine location</label><input name="quarantine_location" class="form-control" value="Quarantine"></div>
        <button class="btn btn-warning">Apply Quarantine</button>
      </form>
      <?php endif; ?>
    </div>

    <div class="form-card mb-3">
      <h5>2. Create deviation</h5>
      <?php if (!empty($row['deviation_id'])): ?>
        <div class="alert alert-info mb-2">Deviation already linked.</div>
        <?php if (empty($row['capa_id']) && hasAccess('capas', 'create') && $row['status'] !== 'void'): ?>
          <a class="btn btn-outline-warning" href="<?= \App\Core\Url::base() ?>/capa/create?source_type=deviation&amp;deviation_id=<?= (int)$row['deviation_id'] ?>">
            <i class="bi bi-wrench me-1"></i>Raise CAPA from linked Deviation
          </a>
          <div class="form-text mt-1">GDP path: Excursion → Deviation → CAPA. Creating the CAPA also stamps it back onto this excursion.</div>
        <?php endif; ?>
      <?php elseif (hasAccess('deviations', 'create')): ?>
      <form method="POST" onsubmit="return confirm('Create a major temperature-excursion deviation and link it?');">
        <?php csrfField(); ?>
        <input type="hidden" name="te_action" value="create_deviation">
        <button class="btn btn-outline-danger">Create &amp; Link Deviation</button>
      </form>
      <p class="form-text mb-0 mt-2">Raise CAPA after the deviation exists (next step).</p>
      <?php else: ?>
        <p class="text-muted small mb-0">You need deviations create permission.</p>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($row['status'] !== 'closed' && !empty($canDispose)): ?>
    <div class="form-card">
      <h5>3. RP disposition</h5>
      <p class="small text-muted">Only RP/Admin. Rationale required. Saleable release needs evidence-based justification.</p>
      <form method="POST">
        <?php csrfField(); ?>
        <input type="hidden" name="te_action" value="dispose">
        <div class="mb-2">
          <label class="form-label">Disposition *</label>
          <select name="disposition" class="form-select" required>
            <option value="">— Select —</option>
            <?php foreach ($dispositions as $k => $v): if ($k === 'pending') continue; ?>
            <option value="<?= e($k) ?>"><?= e($v) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-2"><label class="form-label">Rationale *</label><textarea name="disposition_rationale" class="form-control" rows="3" required></textarea></div>
        <div class="mb-2"><label class="form-label">Stability evidence</label><textarea name="stability_evidence" class="form-control" rows="2"><?= e($row['stability_evidence'] ?? '') ?></textarea></div>
        <div class="mb-2"><label class="form-label">Quality impact</label><textarea name="quality_impact" class="form-control" rows="2"><?= e($row['quality_impact'] ?? '') ?></textarea></div>
        <div class="mb-2"><label class="form-label">Patient safety impact</label><textarea name="patient_safety_impact" class="form-control" rows="2"><?= e($row['patient_safety_impact'] ?? '') ?></textarea></div>
        <div class="mb-2"><label class="form-label">CAPA (optional)</label>
          <select name="capa_id" class="form-select">
            <option value="">— None —</option>
            <?php foreach (($capas ?? []) as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= (int)($row['capa_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['capa_number'] . ' — ' . ($c['title'] ?? '')) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php require __DIR__ . '/../partials/esign_fields.php'; ?>
        <button class="btn btn-danger" onclick="return confirm('Record RP disposition and close this excursion?');">Record Disposition &amp; Close</button>
      </form>
    </div>
    <?php elseif ($row['status'] !== 'closed'): ?>
    <div class="form-card"><p class="text-muted mb-0">RP disposition requires RP or Admin role.</p></div>
    <?php endif; ?>
  </div>
</div>
