<?php flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-pencil me-2"></i>Edit Temperature Reading</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/temperature-log">Temperature Logs</a></li>
        <li class="breadcrumb-item active">Edit</li>
    </ol></nav></div>
    <a href="<?= \App\Core\Url::base() ?>/temperature-log" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Please correct the errors.</div><?php endif; ?>

<form method="POST" action="<?= \App\Core\Url::base() ?>/temperature-log/<?= $id ?>/edit" novalidate>
<?php csrfField(); ?>
<div class="form-card mb-3">
    <div class="section-heading">Reading Details</div>
    <div class="row g-3">
        <div class="col-md-2"><label class="form-label">Date <span class="text-danger">*</span></label><input type="date" class="form-control <?= isset($errors['log_date'])?'is-invalid':'' ?>" name="log_date" value="<?= e($d['log_date']) ?>"><div class="invalid-feedback"><?= e($errors['log_date']??'') ?></div></div>
        <div class="col-md-2"><label class="form-label">Time <span class="text-danger">*</span></label><input type="time" class="form-control <?= isset($errors['log_time'])?'is-invalid':'' ?>" name="log_time" value="<?= e($d['log_time']) ?>"></div>
        <div class="col-md-2"><label class="form-label">Location <span class="text-danger">*</span></label>
            <select class="form-select" name="location">
                <?php foreach (['warehouse','cold_room','fridge_1','fridge_2','vehicle','other'] as $l): ?><option value="<?= $l ?>" <?= $d['location']===$l?'selected':'' ?>><?= ucwords(str_replace('_',' ',$l)) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3"><label class="form-label">Location Label</label><input type="text" class="form-control" name="location_label" value="<?= e($d['location_label']??'') ?>"></div>
        <div class="col-md-3"><label class="form-label">Site <span class="text-danger">*</span></label>
            <select class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>" name="site_id" required>
                <option value="">— Select site —</option>
                <?php foreach (($sites ?? []) as $st): ?>
                <option value="<?= (int)$st['id'] ?>" <?= (int)($d['site_id'] ?? 0)===(int)$st['id']?'selected':'' ?>><?= e($st['site_name']) ?><?= !empty($st['site_code']) ? ' ('.e($st['site_code']).')' : '' ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['site_id'])): ?><div class="invalid-feedback"><?= e($errors['site_id']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-3"><label class="form-label">Equipment ID</label><input type="text" class="form-control" name="equipment_id" value="<?= e($d['equipment_id']??'') ?>"></div>
        <div class="col-md-2"><label class="form-label">Temperature (°C) <span class="text-danger">*</span></label><input type="number" step="0.01" class="form-control <?= isset($errors['temp_celsius'])?'is-invalid':'' ?>" name="temp_celsius" value="<?= e($d['temp_celsius']) ?>"><div class="invalid-feedback"><?= e($errors['temp_celsius']??'') ?></div></div>
        <div class="col-md-2"><label class="form-label">Humidity (%)</label><input type="number" step="0.1" min="0" max="100" class="form-control" name="humidity_percent" value="<?= e($d['humidity_percent']??'') ?>"></div>
        <div class="col-md-3"><label class="form-label">Recorded By</label><select class="form-select" name="recorded_by"><option value="">—</option><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= $d['recorded_by']==$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-5"><label class="form-label">Deviation Notes</label><input type="text" class="form-control" name="deviation_notes" value="<?= e($d['deviation_notes']??'') ?>"></div>
    </div>
    <?php if ($log['out_of_range']): ?>
    <div class="alert alert-danger mt-3 py-2 mb-0"><i class="bi bi-exclamation-triangle me-2"></i><strong>OUT OF RANGE</strong> — Original reading was flagged out of range. Updating this record will recalculate.</div>
    <?php endif; ?>
</div>
<div class="d-flex justify-content-end gap-2">
    <a href="<?= \App\Core\Url::base() ?>/temperature-log" class="btn btn-outline-secondary">Cancel</a>
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Save Changes</button>
</div>
</form>
