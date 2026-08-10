<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><i class="bi bi-upload me-2"></i>Historic SOP Import</h1>
    <p class="text-muted mb-0">Bulk-load superseded SOP history. Does not call Issue New Version — no re-sign queue. Default status is <strong>superseded</strong>.</p>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/sop/import?template=1">Download template</a>
    <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/sop">Back to SOPs</a>
  </div>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger">
  <ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e(is_string($err) ? $err : (string)$err) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<div class="alert alert-info py-2" style="font-size:.86rem;">
  Required columns: <code>sop_number</code>, <code>title</code>, <code>version</code>.
  Optional: <code>effective_date</code>, <code>review_date</code>, <code>author</code>, <code>status</code>,
  <code>supersedes_version</code>, <code>change_history</code>, <code>site_id</code>, <code>applicable_site</code>, <code>applicable_roles</code>.
  Existing number+version pairs are skipped. Content hash is computed on create.
</div>

<div class="form-card" style="max-width:820px;">
  <form method="POST" enctype="multipart/form-data"><?php csrfField(); ?>
    <div class="mb-3">
      <label class="form-label">CSV file</label>
      <input type="file" name="csv_file" class="form-control" accept=".csv,text/csv">
    </div>
    <div class="mb-3">
      <label class="form-label">Or paste CSV</label>
      <textarea name="csv_paste" class="form-control font-monospace" rows="8" placeholder="sop_number,title,version,..."></textarea>
    </div>
    <div class="form-check mb-2">
      <input class="form-check-input" type="checkbox" name="dry_run" value="1" id="dry_run" checked>
      <label class="form-check-label" for="dry_run">Dry-run first (validate + preview, no writes)</label>
    </div>
    <div class="form-check mb-3">
      <input class="form-check-input" type="checkbox" name="allow_live_current" value="1" id="allow_live">
      <label class="form-check-label" for="allow_live">Allow live current — only if CSV status is <code>approved</code>/<code>effective</code> (max one per SOP number). Leave unchecked for history-only.</label>
    </div>
    <button type="submit" class="btn btn-primary">Run import</button>
  </form>
</div>

<?php if (!empty($preview)): ?>
<div class="table-card mt-4">
  <div class="card-header">Dry-run preview</div>
  <div class="table-responsive">
    <table class="table" style="font-size:.83rem;">
      <thead><tr><th>Line</th><th>SOP #</th><th>Version</th><th>Title</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
      <?php foreach ($preview as $p): ?>
        <tr>
          <td><?= (int)$p['line'] ?></td>
          <td><code><?= e($p['sop_number']) ?></code></td>
          <td><?= e($p['version']) ?></td>
          <td><?= e($p['title']) ?></td>
          <td><?= e($p['status']) ?></td>
          <td><?= e($p['action']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="small text-muted p-3 mb-0">Uncheck Dry-run and submit again to write rows.</p>
</div>
<?php endif; ?>
