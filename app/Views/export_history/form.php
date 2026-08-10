<?php
use App\Models\ExportHistory;
$id = (int)($id ?? 0);
$allowedStatuses = $allowedStatuses ?? [];
?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<div class="form-card">
<form method="POST"><?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-3"><label>Type</label><select name="export_type" class="form-select"><?php foreach(ExportHistory::TYPES as $k=>$v): ?><option value="<?= e($k) ?>" <?= ($d['export_type']??'')===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><label>Module Slug</label><input name="module_slug" class="form-control" value="<?= e($d['module_slug']??'') ?>"></div>
  <div class="col-md-2"><label>Format</label><select name="export_format" class="form-select"><?php foreach(ExportHistory::FORMATS as $k=>$v): ?><option value="<?= e($k) ?>" <?= ($d['export_format']??'')===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><label>Rows</label><input type="number" name="row_count" class="form-control" value="<?= e($d['row_count']??'0') ?>"></div>
  <div class="col-md-2">
    <label>Status</label>
    <?php if ($id): ?>
      <input type="text" class="form-control" value="<?= e(ExportHistory::STATUS[$d['status']??''] ?? ($d['status']??'')) ?>" disabled>
      <input type="hidden" name="status" value="<?= e($d['status']??'generated') ?>">
      <div class="form-text">Advance on view.</div>
    <?php else: ?>
      <select name="status" class="form-select">
        <?php foreach ($allowedStatuses ?: array_keys(ExportHistory::CREATE_STATUSES) as $k): ?>
        <option value="<?= e($k) ?>" <?= ($d['status']??'')===$k?'selected':'' ?>><?= e(ExportHistory::CREATE_STATUSES[$k] ?? $k) ?></option>
        <?php endforeach; ?>
      </select>
    <?php endif; ?>
  </div>
  <div class="col-12"><label>File Path</label><input name="file_path" class="form-control" value="<?= e($d['file_path']??'') ?>"></div>
  <div class="col-12"><label>Filters JSON</label><textarea name="filters_json" class="form-control"><?= e($d['filters_json']??'{}') ?></textarea></div>
  <div class="col-12"><label>Notes</label><textarea name="notes" class="form-control"><?= e($d['notes']??'') ?></textarea></div>
</div>
<div class="mt-4 text-end"><button class="btn btn-primary">Save</button></div>
</form>
</div>
