<?php use App\Models\DataImport; ?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<?php if (!empty($errors['db'])): ?><div class="alert alert-danger"><?= e($errors['db']) ?></div><?php endif; ?>
<?php if (!empty($errors['csv_file'])): ?><div class="alert alert-danger"><?= e($errors['csv_file']) ?></div><?php endif; ?>
<div class="form-card">
  <form method="POST" enctype="multipart/form-data">
    <?php csrfField(); ?>
    <div class="row g-3">
      <div class="col-md-4">
        <label>Target Entity</label>
        <select name="target_entity" class="form-select" onchange="location='?target='+this.value">
          <?php foreach (DataImport::TARGETS as $k => $v): ?>
          <option value="<?= e($k) ?>" <?= $d['target_entity'] === $k ? 'selected' : '' ?>><?= e($v) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label>Source filename/reference</label>
        <input name="source_filename" class="form-control" value="<?= e($d['source_filename']) ?>">
      </div>
      <div class="col-md-4">
        <label>Template</label>
        <div><a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/data-import/template?target=<?= e($d['target_entity']) ?>">Download Template</a></div>
      </div>
      <div class="col-12">
        <label class="form-label">Upload CSV / ZIP (recommended for large product lists)</label>
        <input type="file" name="csv_file" class="form-control <?= !empty($errors['csv_file']) ? 'is-invalid' : '' ?>" accept=".csv,.zip,text/csv,application/zip">
        <div class="form-text">
          Prefer Desktop file <code>dmd_products_WITH_BARCODE_ONLY.csv.zip</code> (≈2.5MB, barcode-only packs).
          Large Product uploads import in small auto-batches (avoids server timeout). Leave the progress tab open until finished.
        </div>
      </div>
      <div class="col-12">
        <label>Or paste CSV payload</label>
        <textarea name="raw_payload" rows="10" class="form-control"><?= e($d['raw_payload']) ?></textarea>
        <div class="form-text">
          Prefer <strong>Upload</strong> for big files. Paste is fine for small lists.
          Products / Batch → after validate, advance to <strong>Imported</strong> (upload of large Product files may import live in one step).
        </div>
      </div>
    </div>
    <div class="mt-4 text-end"><button class="btn btn-primary">Validate / Import</button></div>
  </form>
</div>
