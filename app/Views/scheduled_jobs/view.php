<?php
use App\Models\ScheduledJob;
function sjvdt($d){return (!$d)?'—':e(date('d/m/Y H:i',strtotime($d)));}
flash('flash_success'); flash('flash_error');
$st = (string)($job['status'] ?? 'active');
$canEdit = hasAccess('scheduled_jobs', 'edit');
$nextStatuses = $nextStatuses ?? [];
?>
<div class="page-header">
  <div>
    <h1><?= e($job['job_number']) ?></h1>
    <p class="text-muted mb-0"><?= e($job['job_name']) ?> · <?= e(ScheduledJob::STATUS[$st] ?? $st) ?></p>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/scheduled-job">Back</a>
    <a class="btn btn-outline-primary" href="<?= \App\Core\Url::base() ?>/scheduled-job/<?= (int)$id ?>/dry-run">Dry Run</a>
    <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/scheduled-job/<?= (int)$id ?>/edit">Edit</a>
  </div>
</div>
<div class="row g-3">
  <div class="col-lg-8">
    <div class="form-card">
      <dl class="row mb-0">
        <dt class="col-sm-3">Type / Status</dt><dd class="col-sm-9"><?= e(ScheduledJob::TYPES[$job['job_type']] ?? $job['job_type']) ?> / <?= e(ScheduledJob::STATUS[$st] ?? $st) ?><?php if (!empty($job['status_changed_at'])): ?> <span class="text-muted small">(changed <?= e($job['status_changed_at']) ?>)</span><?php endif; ?></dd>
        <dt class="col-sm-3">Cron / Next</dt><dd class="col-sm-9"><code><?= e($job['frequency_cron']) ?></code> / <?= sjvdt($job['next_run_at']) ?></dd>
        <dt class="col-sm-3">Handler</dt><dd class="col-sm-9"><?= e($job['handler']?:'—') ?></dd>
        <dt class="col-sm-3">Config</dt><dd class="col-sm-9"><code><?= e($job['config_json']?:'{}') ?></code></dd>
        <dt class="col-sm-3">Notes</dt><dd class="col-sm-9"><?= nl2br(e($job['notes']?:'—')) ?></dd>
      </dl>
    </div>
    <div class="table-card mt-3">
      <div class="card-header">Runs</div>
      <table class="table">
        <thead><tr><th>Status</th><th>Started</th><th>Finished</th><th>Records</th><th>Message</th></tr></thead>
        <tbody>
        <?php foreach($runs as $r): ?>
        <tr>
          <td><?= e(ScheduledJob::RUN_STATUS[$r['status']] ?? $r['status']) ?></td>
          <td><?= sjvdt($r['started_at']) ?></td>
          <td><?= sjvdt($r['finished_at']) ?></td>
          <td><?= (int)$r['records_processed'] ?></td>
          <td><?= e($r['message']?:'—') ?></td>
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
      <p class="small text-muted mb-2">active↔paused; →disabled; disabled→active.</p>
      <?php foreach ($nextStatuses as $to): ?>
      <form method="POST" class="mb-2 border rounded p-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="<?= e($to) ?>">
        <p class="small mb-1">→ <?= e(ScheduledJob::STATUS[$to] ?? $to) ?></p>
        <button class="btn btn-sm btn-outline-primary w-100">Advance</button>
      </form>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
