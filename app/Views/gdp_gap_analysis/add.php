<?php
$badge = ['green' => 'success', 'amber' => 'warning', 'red' => 'danger'];
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div><h1><i class="bi bi-clipboard-data me-2"></i>New GDP Gap Analysis</h1></div>
  <a href="<?= \App\Core\Url::base() ?>/gdp-gap-analysis" class="btn btn-outline-secondary">Back</a>
</div>
<?php if (!empty($errors['db'])): ?><div class="alert alert-danger"><?= e($errors['db']) ?></div><?php endif; ?>
<div class="alert alert-light border small">Saving creates an internal snapshot. It does not constitute MHRA approval or GDP certification.</div>
<div class="form-card">
  <form method="POST">
    <?php csrfField(); ?>
    <div class="row g-3">
      <div class="col-md-3">
        <label class="form-label">Assessment Date</label>
        <input type="date" name="assessment_date" class="form-control" value="<?= e($d['assessment_date']) ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">Assessed By</label>
        <select name="assessed_by" class="form-select">
          <option value="">— none —</option>
          <?php foreach ($users as $u): ?>
            <option value="<?= (int)$u['id'] ?>" <?= (int)$d['assessed_by'] === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">Site <span class="text-danger">*</span></label>
        <select name="site_id" class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>" required>
          <option value="">— Select site —</option>
          <?php foreach (($sites ?? []) as $s): ?>
            <option value="<?= (int)$s['id'] ?>" <?= (int)($d['site_id'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['site_name']) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if (!empty($errors['site_id'])): ?><div class="invalid-feedback d-block"><?= e($errors['site_id']) ?></div><?php endif; ?>
      </div>
      <div class="col-md-3">
        <label class="form-label">MHRA inspection</label>
        <select name="mhra_inspection_id" class="form-select">
          <option value="">— Optional —</option>
          <?php foreach (($inspections ?? []) as $ins): ?>
            <option value="<?= (int)$ins['id'] ?>" <?= (int)($d['mhra_inspection_id'] ?? 0) === (int)$ins['id'] ? 'selected' : '' ?>>
              <?= e($ins['inspection_number']) ?> · <?= e(substr($ins['inspection_date'] ?? '', 0, 10)) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-12">
        <label class="form-label">Summary</label>
        <textarea name="summary" class="form-control" rows="3"><?= e($d['summary']) ?></textarea>
      </div>
    </div>
    <hr>
    <div class="section-heading">Generated Checklist Preview</div>
    <table class="table" style="font-size:0.83rem;">
      <thead><tr><th>Item</th><th>Status</th><th>Evidence</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($items as $it): ?>
          <tr>
            <td><?= e($it['item_label']) ?></td>
            <td><span class="badge bg-<?= $badge[$it['status']] ?>"><?= strtoupper(e($it['status'])) ?></span></td>
            <td><?= e($it['evidence_summary']) ?></td>
            <td><?= e($it['action_required'] ?: '—') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <div class="d-flex justify-content-end gap-2">
      <a href="<?= \App\Core\Url::base() ?>/gdp-gap-analysis" class="btn btn-outline-secondary">Cancel</a>
      <button class="btn btn-primary">Save Assessment</button>
    </div>
  </form>
</div>
