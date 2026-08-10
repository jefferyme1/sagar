<?php
use App\Models\ColdChainImport;
function cdt2($d)
{
    return (!$d || $d === '0000-00-00') ? '—' : e(date('d/m/Y', strtotime($d)));
}
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><?= e($import['import_number']) ?></h1>
    <p class="text-muted mb-0">
      <?= e(ColdChainImport::SOURCES[$import['source']] ?? $import['source']) ?>
      · <?= e(ColdChainImport::STATUSES[$import['status']] ?? $import['status']) ?>
      · <?= cdt2($import['import_date']) ?>
    </p>
  </div>
  <a href="<?= \App\Core\Url::base() ?>/cold-chain-import" class="btn btn-outline-secondary">Back</a>
</div>
<?php if (($import['status'] ?? '') === 'void'): ?>
  <div class="alert alert-secondary">Voided<?= !empty($import['void_reason']) ? ': ' . e($import['void_reason']) : '' ?>.</div>
<?php endif; ?>
<div class="form-card mb-3">
  <dl class="row mb-0">
    <dt class="col-sm-3">Portal</dt><dd class="col-sm-9"><?= e($import['portal_name'] ?: '—') ?></dd>
    <dt class="col-sm-3">Logger</dt><dd class="col-sm-9"><?= e($import['logger_id'] ?: '—') ?></dd>
    <dt class="col-sm-3">Asset</dt><dd class="col-sm-9"><?= e(($import['asset_tag'] ?? '') ? ($import['asset_tag'] . ' — ' . ($import['asset_name'] ?? '')) : '—') ?></dd>
    <dt class="col-sm-3">Source file</dt><dd class="col-sm-9"><?= e($import['source_file_path'] ?: '—') ?></dd>
    <dt class="col-sm-3">Counts</dt><dd class="col-sm-9"><?= (int)$import['imported_count'] ?> imported · <?= (int)$import['failed_count'] ?> failed · <?= (int)$import['row_count'] ?> total</dd>
    <?php if (!empty($import['notes'])): ?>
      <dt class="col-sm-3">Notes</dt><dd class="col-sm-9"><?= e($import['notes']) ?></dd>
    <?php endif; ?>
  </dl>
</div>

<?php $nextStatuses = $nextStatuses ?? []; ?>
<?php if (hasAccess('cold_chain_imports', 'edit') && !empty($nextStatuses)): ?>
<div class="form-card mb-3">
  <div class="section-heading">Advance status</div>
  <p class="small text-muted mb-2">draft→processed runs CSV into temperature logs; draft→failed abandons. Void uses SoftLifecycle. Live API remains blocked.</p>
  <?php foreach ($nextStatuses as $to): ?>
  <form method="POST" class="mb-2">
    <?php csrfField(); ?>
    <input type="hidden" name="advance_status" value="<?= e($to) ?>">
    <button class="btn btn-sm <?= $to === 'processed' ? 'btn-success' : 'btn-outline-danger' ?> w-100">→ <?= e(ColdChainImport::STATUSES[$to] ?? $to) ?></button>
  </form>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="table-card">
  <table class="table" style="font-size:.83rem">
    <thead>
      <tr><th>Date</th><th>Time</th><th>Location</th><th>Min</th><th>Max</th><th>Alarm</th><th>Status</th><th>Notes / Error</th></tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <tr class="<?= !empty($r['alarm']) ? 'table-danger' : '' ?>">
          <td><?= cdt2($r['reading_date']) ?></td>
          <td><?= e(substr((string)$r['reading_time'], 0, 5)) ?></td>
          <td><?= e($r['location_label']) ?></td>
          <td><?= number_format((float)$r['min_temp'], 1) ?>°C</td>
          <td><?= number_format((float)$r['max_temp'], 1) ?>°C</td>
          <td><?= !empty($r['alarm']) ? 'Yes' : 'No' ?></td>
          <td><?= e($r['import_status']) ?></td>
          <td><?= e($r['error_message'] ?: $r['notes']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
