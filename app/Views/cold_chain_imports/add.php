<?php
use App\Models\ColdChainImport;
$errors = $errors ?? [];
?>
<?php if (!empty($errors['db'])): ?><div class="alert alert-danger"><?= e($errors['db']) ?></div><?php endif; ?>
<div class="page-header"><h1>New Cold-chain Import</h1></div>
<div class="alert alert-warning py-2" style="font-size:.86rem;">
  <strong>API stub:</strong> selecting “API stub” is blocked — no live HTTP fetch is performed.
  Prefer CSV file upload from your logger portal. Credentials (<?= (int)($apiCredentialCount ?? 0) ?> cold_chain_api) stay in Secure Credentials for a future connector.
</div>
<div class="form-card">
  <form method="POST" enctype="multipart/form-data">
    <?php csrfField(); ?>
    <div class="row g-3">
      <div class="col-md-3">
        <label class="form-label">Source</label>
        <select name="source" class="form-select <?= isset($errors['source']) ? 'is-invalid' : '' ?>">
          <?php foreach (ColdChainImport::SOURCES as $k => $v): ?>
            <option value="<?= e($k) ?>" <?= ($d['source'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if (isset($errors['source'])): ?><div class="invalid-feedback d-block"><?= e($errors['source']) ?></div><?php endif; ?>
      </div>
      <div class="col-md-3">
        <label class="form-label">Portal Name</label>
        <input name="portal_name" class="form-control" value="<?= e($d['portal_name'] ?? '') ?>" placeholder="e.g. Logger portal export">
      </div>
      <div class="col-md-3">
        <label class="form-label">Logger ID</label>
        <input name="logger_id" class="form-control" value="<?= e($d['logger_id'] ?? '') ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">Import Date *</label>
        <input type="date" name="import_date" class="form-control <?= isset($errors['import_date']) ? 'is-invalid' : '' ?>" value="<?= e($d['import_date'] ?? '') ?>" required>
      </div>
      <div class="col-md-3">
        <label class="form-label">Site <span class="text-danger">*</span></label>
        <select name="site_id" class="form-select <?= isset($errors['site_id']) ? 'is-invalid' : '' ?>" required>
          <option value="">— Select site —</option>
          <?php foreach (($sites ?? []) as $st): ?>
            <option value="<?= (int)$st['id'] ?>" <?= (int)($d['site_id'] ?? 0) === (int)$st['id'] ? 'selected' : '' ?>><?= e($st['site_name']) ?><?= !empty($st['site_code']) ? ' ('.e($st['site_code']).')' : '' ?></option>
          <?php endforeach; ?>
        </select>
        <?php if (isset($errors['site_id'])): ?><div class="invalid-feedback d-block"><?= e($errors['site_id']) ?></div><?php endif; ?>
      </div>
      <div class="col-md-6">
        <label class="form-label">Linked Asset</label>
        <select name="asset_id" class="form-select">
          <option value="">— none —</option>
          <?php foreach ($assets as $a): ?>
            <option value="<?= $a['id'] ?>" <?= (int)($d['asset_id'] ?? 0) === (int)$a['id'] ? 'selected' : '' ?>>
              <?= e($a['asset_tag'] . ' — ' . $a['asset_name'] . ' / ' . ($a['logger_id'] ?: 'no logger')) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">CSV file upload</label>
        <input type="file" name="csv_file" class="form-control <?= isset($errors['csv_file']) ? 'is-invalid' : '' ?>" accept=".csv,.txt,text/csv,text/plain">
        <?php if (isset($errors['csv_file'])): ?><div class="invalid-feedback d-block"><?= e($errors['csv_file']) ?></div><?php endif; ?>
        <div class="form-text">Stored under uploads/cold_chain/. Max 5 MB. Overrides paste if provided.</div>
      </div>
      <div class="col-12">
        <label class="form-label">CSV paste <?= isset($errors['raw_payload']) ? '' : '(optional if uploading)' ?></label>
        <textarea name="raw_payload" rows="10" class="form-control <?= isset($errors['raw_payload']) ? 'is-invalid' : '' ?>"><?= e($d['raw_payload'] ?? '') ?></textarea>
        <?php if (isset($errors['raw_payload'])): ?><div class="invalid-feedback d-block"><?= e($errors['raw_payload']) ?></div><?php endif; ?>
        <div class="form-text">Columns: date,time,location,min,max,alarm,notes. Alarm yes/1 or min&lt;2 / max&gt;8 marks out-of-range for this cold-chain import path.</div>
      </div>
      <div class="col-12">
        <label class="form-label">Notes</label>
        <input name="notes" class="form-control" value="<?= e($d['notes'] ?? '') ?>" placeholder="Optional import notes">
      </div>
    </div>
    <div class="mt-4 text-end"><button class="btn btn-primary">Import Readings</button></div>
  </form>
</div>
