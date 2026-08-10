<?php
use App\Models\ProductionRelease;
$checklist = $d['checklist'] ?? array_fill_keys(array_keys(ProductionRelease::CHECKLIST_KEYS), false);
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div><h1><?= e($pageTitle) ?></h1></div>
  <a href="<?= \App\Core\Url::base() ?>/production-release" class="btn btn-outline-secondary">Back</a>
</div>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><?= e(implode(' ', array_values($errors))) ?></div><?php endif; ?>
<div class="alert alert-light border small">This is an internal release gate. It does <strong>not</strong> constitute MHRA approval or GDP certification.</div>
<div class="form-card">
  <form method="POST">
    <?php csrfField(); ?>
    <div class="row g-3">
      <div class="col-md-8"><label class="form-label">Title *</label><input name="title" class="form-control" required value="<?= e($d['title'] ?? '') ?>"></div>
      <div class="col-md-4">
        <label class="form-label">Target environment</label>
        <select name="target_environment" class="form-select">
          <?php foreach (ProductionRelease::ENVIRONMENTS as $k => $v): ?>
            <option value="<?= e($k) ?>" <?= ($d['target_environment'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6"><label class="form-label">System</label><input name="system_name" class="form-control" value="<?= e($d['system_name'] ?? '') ?>"></div>
      <div class="col-md-6"><label class="form-label">Version label</label><input name="version_label" class="form-control" value="<?= e($d['version_label'] ?? '') ?>"></div>
      <div class="col-md-4">
        <label class="form-label">Validation pack *</label>
        <select name="validation_pack_id" class="form-select">
          <option value="">— Select —</option>
          <?php foreach ($validationPacks as $vp): ?>
            <option value="<?= (int)$vp['id'] ?>" <?= (int)($d['validation_pack_id'] ?? 0) === (int)$vp['id'] ? 'selected' : '' ?>><?= e($vp['pack_number']) ?> (<?= e($vp['status']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">GDP Gap Analysis</label>
        <select name="gap_analysis_id" class="form-select">
          <option value="">— Optional —</option>
          <?php foreach ($gapAnalyses as $ga): ?>
            <option value="<?= (int)$ga['id'] ?>" <?= (int)($d['gap_analysis_id'] ?? 0) === (int)$ga['id'] ? 'selected' : '' ?>><?= e($ga['analysis_number']) ?> (<?= e($ga['status']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Change Control</label>
        <select name="change_control_id" class="form-select">
          <option value="">— Optional —</option>
          <?php foreach ($changeControls as $cc): ?>
            <option value="<?= (int)$cc['id'] ?>" <?= (int)($d['change_control_id'] ?? 0) === (int)$cc['id'] ? 'selected' : '' ?>><?= e($cc['change_number']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Site <span class="text-danger">*</span></label>
        <select name="site_id" class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>" required>
          <option value="">— Select site —</option>
          <?php foreach ($sites as $s): ?>
            <option value="<?= (int)$s['id'] ?>" <?= (int)($d['site_id'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['site_name']) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if (!empty($errors['site_id'])): ?><div class="invalid-feedback d-block"><?= e($errors['site_id']) ?></div><?php endif; ?>
      </div>
      <div class="col-md-4">
        <label class="form-label">Requested by</label>
        <select name="requested_by" class="form-select">
          <?php foreach ($users as $u): ?>
            <option value="<?= (int)$u['id'] ?>" <?= (int)($d['requested_by'] ?? 0) === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-12"><label class="form-label">Release notes</label><textarea name="release_notes" class="form-control" rows="3"><?= e($d['release_notes'] ?? '') ?></textarea></div>
      <div class="col-12"><label class="form-label">Known limitations</label><textarea name="known_limitations" class="form-control" rows="2"><?= e($d['known_limitations'] ?? '') ?></textarea></div>
      <div class="col-12">
        <div class="section-heading">Pre-submit checklist (manual confirmations)</div>
        <?php foreach (ProductionRelease::CHECKLIST_KEYS as $k => $label): ?>
          <?php if (in_array($k, ['validation_pack_approved', 'gap_analysis_final'], true)) continue; ?>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="checklist[<?= e($k) ?>]" value="1" id="ck_<?= e($k) ?>" <?= !empty($checklist[$k]) ? 'checked' : '' ?>>
            <label class="form-check-label" for="ck_<?= e($k) ?>"><?= e($label) ?></label>
          </div>
        <?php endforeach; ?>
        <p class="small text-muted mt-2 mb-0">Validation pack Approved / Gap Analysis Final are evaluated automatically from linked records.</p>
      </div>
    </div>
    <div class="mt-4 text-end"><button class="btn btn-primary">Save</button></div>
  </form>
</div>
