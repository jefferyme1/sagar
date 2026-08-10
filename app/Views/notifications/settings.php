<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-gear me-2"></i>Notification Settings</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/notification">Notifications</a></li>
        <li class="breadcrumb-item active">Settings</li>
    </ol></nav></div>
    <a href="<?= \App\Core\Url::base() ?>/notification" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<?php if (!empty($errors)): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Please correct the errors below.</div><?php endif; ?>

<form method="POST" action="<?= \App\Core\Url::base() ?>/notification/settings" novalidate>
<?php csrfField(); ?>
<div class="form-card mb-3">
    <div class="section-heading">Alert Thresholds</div>
    <div class="row g-4">
        <div class="col-md-4">
            <label class="form-label">Days before Licence Expiry to Alert</label>
            <div class="input-group">
                <input type="number" class="form-control <?= isset($errors['licence_expiry_days'])?'is-invalid':'' ?>" name="licence_expiry_days" value="<?= (int)$d['licence_expiry_days'] ?>" min="1" max="365">
                <span class="input-group-text">days</span>
                <?php if (isset($errors['licence_expiry_days'])): ?><div class="invalid-feedback"><?= e($errors['licence_expiry_days']) ?></div><?php endif; ?>
            </div>
            <div class="form-text">Default: 30 days</div>
        </div>
        <div class="col-md-4">
            <label class="form-label">Days before Contract Expiry to Alert</label>
            <div class="input-group">
                <input type="number" class="form-control <?= isset($errors['contract_expiry_days'])?'is-invalid':'' ?>" name="contract_expiry_days" value="<?= (int)$d['contract_expiry_days'] ?>" min="1" max="365">
                <span class="input-group-text">days</span>
                <?php if (isset($errors['contract_expiry_days'])): ?><div class="invalid-feedback"><?= e($errors['contract_expiry_days']) ?></div><?php endif; ?>
            </div>
            <div class="form-text">Default: 60 days</div>
        </div>
        <div class="col-md-4">
            <label class="form-label">Days before Audit Due to Alert</label>
            <div class="input-group">
                <input type="number" class="form-control <?= isset($errors['audit_due_days'])?'is-invalid':'' ?>" name="audit_due_days" value="<?= (int)$d['audit_due_days'] ?>" min="1" max="365">
                <span class="input-group-text">days</span>
                <?php if (isset($errors['audit_due_days'])): ?><div class="invalid-feedback"><?= e($errors['audit_due_days']) ?></div><?php endif; ?>
            </div>
            <div class="form-text">Default: 14 days</div>
        </div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="section-heading">Alert Toggles</div>
    <div class="row g-3">
        <div class="col-md-6">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="low_stock_alerts_enabled" id="lowStock" value="1" <?= $d['low_stock_alerts_enabled']?'checked':'' ?>>
                <label class="form-check-label fw-semibold" for="lowStock">Enable Low Stock Alerts</label>
                <div class="form-text">Generate notifications when product stock falls to or below reorder level.</div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="email_notifications_enabled" id="emailNotif" value="1" <?= $d['email_notifications_enabled']?'checked':'' ?>>
                <label class="form-check-label fw-semibold" for="emailNotif">Enable Email Notifications</label>
                <div class="form-text text-muted">
                    <i class="bi bi-info-circle me-1"></i>
                    Email delivery requires SMTP configuration in <code>config.php</code>. Currently stored as a setting only.
                </div>
            </div>
        </div>
    </div>
</div>

<div class="d-flex justify-content-end gap-2">
    <a href="<?= \App\Core\Url::base() ?>/notification" class="btn btn-outline-secondary">Cancel</a>
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Save Settings</button>
</div>
</form>
