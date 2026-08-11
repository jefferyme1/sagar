<?php
$created = (int)($progress['created'] ?? 0);
$skipped = (int)($progress['skipped'] ?? 0);
$invalid = (int)($progress['invalid'] ?? 0);
$offset = (int)($progress['offset'] ?? 0);
$msg = (string)($progress['message'] ?? 'Importing…');
$jobNo = (string)($job['job_number'] ?? ('#' . (int)$id));
?>
<meta http-equiv="refresh" content="1;url=<?= e($continueUrl) ?>">
<div class="page-header">
  <div>
    <h1>Importing products…</h1>
    <p class="text-muted mb-0"><?= e($jobNo) ?> · leave this tab open</p>
  </div>
</div>
<div class="form-card">
  <div class="alert alert-info mb-3">
    <?= e($msg) ?>
  </div>
  <p class="mb-1"><strong>Processed rows:</strong> <?= $offset ?></p>
  <p class="mb-1"><strong>Created:</strong> <?= $created ?></p>
  <p class="mb-1"><strong>Skipped (duplicates):</strong> <?= $skipped ?></p>
  <p class="mb-3"><strong>Invalid:</strong> <?= $invalid ?></p>
  <p class="small text-muted mb-0">
    The page refreshes automatically every second and imports about 120 products each time
    (this avoids the shared-host “Request Timeout”). Do not close this tab until it finishes.
  </p>
  <p class="mt-3 mb-0">
    <a class="btn btn-outline-primary" href="<?= e($continueUrl) ?>">Continue now</a>
  </p>
</div>
