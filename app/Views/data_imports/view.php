<?php
use App\Models\DataImport;
flash('flash_success'); flash('flash_error');
$st = (string)($job['status'] ?? 'draft');
$canEdit = hasAccess('data_imports', 'edit');
$canVoid = hasAccess('data_imports', 'delete');
$nextStatuses = $nextStatuses ?? [];
$id = (int)($id ?? $job['id'] ?? 0);
?>
<div class="page-header">
  <div>
    <h1><?= e($job['job_number']) ?></h1>
    <p class="text-muted mb-0"><?= e($job['target_entity']) ?> · <?= e(DataImport::STATUS[$st] ?? $st) ?><?php if (!empty($job['status_changed_at'])): ?> <span class="small">(changed <?= e($job['status_changed_at']) ?>)</span><?php endif; ?></p>
  </div>
  <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/data-import">Back</a>
</div>
<?php if ($st === 'void'): ?>
<div class="alert alert-secondary">Voided<?= !empty($job['void_reason']) ? ': ' . e($job['void_reason']) : '' ?>. Retained for audit. Import pipeline rows preserved.</div>
<?php endif; ?>
<div class="row g-3 mb-3">
  <div class="col-lg-8">
    <div class="table-card">
      <table class="table" style="font-size:.82rem">
        <thead><tr><th>#</th><th>Status</th><th>Message</th><th>Row JSON</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr class="<?= $r['validation_status'] === 'invalid' ? 'table-danger' : '' ?>">
            <td><?= (int)$r['row_number'] ?></td>
            <td><?= e($r['validation_status']) ?></td>
            <td><?= e($r['validation_message']) ?></td>
            <td><code style="white-space:normal"><?= e($r['row_json']) ?></code></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <div class="col-lg-4">
    <?php if ($canEdit && !empty($nextStatuses)): ?>
    <div class="form-card">
      <div class="section-heading">Advance status</div>
      <p class="small text-muted mb-2">draft→validated|failed; validated→imported|failed. Create validates automatically. Void via SoftLifecycle. Products and Batch/Stock write live rows on Imported (via Product Master / stock receipt ledger).</p>
      <?php foreach ($nextStatuses as $to): ?>
      <form method="POST" class="mb-2 border rounded p-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="<?= e($to) ?>">
        <p class="small mb-1">→ <?= e(DataImport::STATUS[$to] ?? $to) ?></p>
        <button class="btn btn-sm btn-outline-primary w-100">Advance</button>
      </form>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if ($canVoid && $st !== 'void'): ?>
    <div class="form-card mt-2">
      <form method="POST" onsubmit="var r=prompt('Void import job?\nMandatory reason:'); if(!r||!r.trim()){alert('Reason required');return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;">
        <?php csrfField(); ?>
        <input type="hidden" name="void_id" value="<?= $id ?>">
        <input type="hidden" name="void_reason" value="">
        <button type="submit" class="btn btn-sm btn-outline-warning w-100">Void</button>
      </form>
    </div>
    <?php endif; ?>
  </div>
</div>
