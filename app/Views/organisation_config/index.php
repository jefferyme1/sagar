<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div>
        <h1><i class="bi bi-building me-2"></i>Organisation Settings</h1>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
            <li class="breadcrumb-item active">Organisation Settings</li>
        </ol></nav>
        <p class="text-muted mt-2 mb-0" style="font-size:0.8rem;">Single-tenant identity for this GDP Portal installation — legal entity, portal branding, and locale defaults.</p>
    </div>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Please correct the errors below.</div>
<?php endif; ?>

<form method="POST" action="<?= \App\Core\Url::base() ?>/organisation-config" novalidate>
<?php csrfField(); ?>

<div class="form-card mb-3">
    <div class="section-heading"><i class="bi bi-shield-check me-1"></i>Installation Identity (read-only)</div>
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label">Installation ID</label>
            <input type="text" class="form-control font-monospace" readonly value="<?= e($identity['installation_id'] ?? '—') ?>">
            <div class="form-text">Unique identifier for this deployment; used in evidence metadata and support.</div>
        </div>
        <div class="col-md-3">
            <label class="form-label">Product Version</label>
            <input type="text" class="form-control" readonly value="<?= e($identity['product_version'] ?? '—') ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label">Release Status</label>
            <input type="text" class="form-control" readonly value="<?= e($identity['release_status'] ?? '—') ?>">
        </div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="section-heading"><i class="bi bi-building me-1"></i>Legal Entity</div>
    <div class="row g-4">
        <div class="col-md-6">
            <label class="form-label">Legal Name</label>
            <input type="text" class="form-control" name="legal_name" value="<?= e($d['legal_name'] ?? '') ?>" maxlength="255"
                   placeholder="e.g. Example Pharma Wholesale Ltd">
        </div>
        <div class="col-md-6">
            <label class="form-label">Trading Name</label>
            <input type="text" class="form-control" name="trading_name" value="<?= e($d['trading_name'] ?? '') ?>" maxlength="255"
                   placeholder="e.g. Example Pharma">
        </div>
        <div class="col-md-4">
            <label class="form-label">WDA Number</label>
            <input type="text" class="form-control" name="wda_number" value="<?= e($d['wda_number'] ?? '') ?>" maxlength="64"
                   placeholder="e.g. WDA(H)12345">
        </div>
        <div class="col-md-4">
            <label class="form-label">Support Email</label>
            <input type="email" class="form-control <?= isset($errors['support_email']) ? 'is-invalid' : '' ?>"
                   name="support_email" value="<?= e($d['support_email'] ?? '') ?>" maxlength="255">
            <?php if (isset($errors['support_email'])): ?><div class="invalid-feedback"><?= e($errors['support_email']) ?></div><?php endif; ?>
        </div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="section-heading"><i class="bi bi-display me-1"></i>Portal &amp; Locale</div>
    <div class="row g-4">
        <div class="col-md-6">
            <label class="form-label">Portal Title <span class="text-danger">*</span></label>
            <input type="text" class="form-control <?= isset($errors['portal_title']) ? 'is-invalid' : '' ?>"
                   name="portal_title" value="<?= e($d['portal_title'] ?? '') ?>" maxlength="255" required>
            <?php if (isset($errors['portal_title'])): ?><div class="invalid-feedback"><?= e($errors['portal_title']) ?></div><?php endif; ?>
            <div class="form-text">Shown in the browser title bar, sidebar brand, and MFA authenticator issuer.</div>
        </div>
        <div class="col-md-3">
            <label class="form-label">Timezone</label>
            <input type="text" class="form-control" name="timezone" value="<?= e($d['timezone'] ?? 'Europe/London') ?>" maxlength="64"
                   placeholder="Europe/London">
        </div>
        <div class="col-md-3">
            <label class="form-label">Currency</label>
            <input type="text" class="form-control <?= isset($errors['currency']) ? 'is-invalid' : '' ?>"
                   name="currency" value="<?= e($d['currency'] ?? 'GBP') ?>" maxlength="8">
            <?php if (isset($errors['currency'])): ?><div class="invalid-feedback"><?= e($errors['currency']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-4">
            <label class="form-label">Date Format</label>
            <select class="form-select" name="date_format">
                <?php foreach (['d/m/Y' => 'DD/MM/YYYY (UK)', 'Y-m-d' => 'YYYY-MM-DD (ISO)', 'm/d/Y' => 'MM/DD/YYYY (US)'] as $fmt => $label): ?>
                <option value="<?= e($fmt) ?>" <?= ($d['date_format'] ?? '') === $fmt ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
</div>

<div class="d-flex justify-content-end gap-2">
    <a href="<?= \App\Core\Url::base() ?>/site-settings" class="btn btn-outline-secondary">Site Settings</a>
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Save Organisation Settings</button>
</div>
</form>
