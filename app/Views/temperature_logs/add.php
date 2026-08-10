<?php flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-plus-circle me-2"></i>Log Temperature Reading</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/temperature-log">Temperature Logs</a></li>
        <li class="breadcrumb-item active">New Reading</li>
    </ol></nav></div>
    <a href="<?= \App\Core\Url::base() ?>/temperature-log" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<div class="alert alert-info py-2 mb-3" style="font-size:0.85rem;">
    <i class="bi bi-info-circle me-2"></i>
    <strong>UK GDP ranges:</strong> Standard storage: 15–25°C | Cold chain: 2–8°C | Frozen: -25 to -15°C.
    Out-of-range readings are automatically flagged.
</div>

<?php if (!empty($errors)): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Please correct the errors below.</div><?php endif; ?>

<form method="POST" action="<?= \App\Core\Url::base() ?>/temperature-log/create" novalidate>
<?php csrfField(); ?>
<div class="form-card mb-3">
    <div class="section-heading">Reading Details</div>
    <div class="row g-3">
        <div class="col-md-2">
            <label class="form-label">Date <span class="text-danger">*</span></label>
            <input type="date" class="form-control <?= isset($errors['log_date'])?'is-invalid':'' ?>" name="log_date" value="<?= e($d['log_date']) ?>">
            <?php if (isset($errors['log_date'])): ?><div class="invalid-feedback"><?= e($errors['log_date']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-2">
            <label class="form-label">Time <span class="text-danger">*</span></label>
            <input type="time" class="form-control <?= isset($errors['log_time'])?'is-invalid':'' ?>" name="log_time" value="<?= e($d['log_time']) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">Location <span class="text-danger">*</span></label>
            <select class="form-select <?= isset($errors['location'])?'is-invalid':'' ?>" name="location" id="locationSel">
                <?php foreach (['warehouse','cold_room','fridge_1','fridge_2','vehicle','other'] as $l): ?>
                <option value="<?= $l ?>" <?= $d['location']===$l?'selected':'' ?>><?= ucwords(str_replace('_',' ',$l)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Location Label</label>
            <input type="text" class="form-control" name="location_label" value="<?= e($d['location_label']) ?>" placeholder="e.g. Warehouse A, Cold Room 1">
        </div>
        <div class="col-md-3">
            <label class="form-label">Site <span class="text-danger">*</span></label>
            <select class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>" name="site_id" required>
                <option value="">— Select site —</option>
                <?php foreach (($sites ?? []) as $st): ?>
                <option value="<?= (int)$st['id'] ?>" <?= (int)($d['site_id'] ?? 0)===(int)$st['id']?'selected':'' ?>><?= e($st['site_name']) ?><?= !empty($st['site_code']) ? ' ('.e($st['site_code']).')' : '' ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['site_id'])): ?><div class="invalid-feedback"><?= e($errors['site_id']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-3">
            <label class="form-label">Equipment ID / Sensor</label>
            <input type="text" class="form-control" name="equipment_id" value="<?= e($d['equipment_id']) ?>" placeholder="e.g. SN-12345">
        </div>
        <div class="col-md-2">
            <label class="form-label">Temperature (°C) <span class="text-danger">*</span></label>
            <input type="number" step="0.01" class="form-control <?= isset($errors['temp_celsius'])?'is-invalid':'' ?>" name="temp_celsius" id="tempInput" value="<?= e($d['temp_celsius']) ?>">
            <?php if (isset($errors['temp_celsius'])): ?><div class="invalid-feedback"><?= e($errors['temp_celsius']) ?></div><?php endif; ?>
            <div id="tempRangeHint" class="form-text"></div>
        </div>
        <div class="col-md-2">
            <label class="form-label">Humidity (%)</label>
            <input type="number" step="0.1" min="0" max="100" class="form-control" name="humidity_percent" value="<?= e($d['humidity_percent']) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label">Recorded By</label>
            <select class="form-select" name="recorded_by">
                <option value="">—</option>
                <?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= $d['recorded_by']==$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-5">
            <label class="form-label">Deviation Notes</label>
            <input type="text" class="form-control" name="deviation_notes" value="<?= e($d['deviation_notes']) ?>" placeholder="Required if out of range">
        </div>
    </div>
</div>

<div class="d-flex justify-content-end gap-2">
    <a href="<?= \App\Core\Url::base() ?>/temperature-log" class="btn btn-outline-secondary">Cancel</a>
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Save Reading</button>
</div>
</form>

<script>
(function(){
    var ranges = {
        'cold_room':{'min':2,'max':8,'label':'Cold Chain: 2–8°C'},
        'fridge_1': {'min':2,'max':8,'label':'Cold Chain: 2–8°C'},
        'fridge_2': {'min':2,'max':8,'label':'Cold Chain: 2–8°C'},
        'warehouse':{'min':15,'max':25,'label':'Standard: 15–25°C'},
        'vehicle':  {'min':15,'max':25,'label':'Standard: 15–25°C'},
        'other':    {'min':15,'max':25,'label':'Standard: 15–25°C'},
    };
    var locSel = document.getElementById('locationSel');
    var tempIn = document.getElementById('tempInput');
    var hint   = document.getElementById('tempRangeHint');

    function updateHint(){
        var r = ranges[locSel.value] || ranges['other'];
        hint.textContent = 'Acceptable: ' + r.label;
        hint.className = 'form-text text-primary';
        var t = parseFloat(tempIn.value);
        if (!isNaN(t)) {
            if (t < r.min || t > r.max) {
                hint.textContent = '⚠️ OUT OF RANGE — ' + r.label;
                hint.className = 'form-text text-danger fw-bold';
                tempIn.classList.add('is-invalid');
                tempIn.style.borderColor = '#dc3545';
            } else {
                tempIn.classList.remove('is-invalid');
                tempIn.style.borderColor = '';
            }
        }
    }
    locSel.addEventListener('change', updateHint);
    tempIn.addEventListener('input', updateHint);
    updateHint();
})();
</script>
