<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div>
        <h1><i class="bi bi-gear me-2"></i>Site Settings</h1>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
            <li class="breadcrumb-item active">Site Settings</li>
        </ol></nav>
    </div>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Please correct the errors below.</div>
<?php endif; ?>

<form method="POST" action="<?= \App\Core\Url::base() ?>/site-settings" enctype="multipart/form-data" novalidate>
<?php csrfField(); ?>

<div class="form-card mb-3">
    <div class="section-heading"><i class="bi bi-card-heading me-1"></i>Branding</div>
    <div class="row g-4">
        <div class="col-md-6">
            <label class="form-label">Site Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control <?= isset($errors['site_name']) ? 'is-invalid' : '' ?>"
                   name="site_name" value="<?= e($d['site_name']) ?>" maxlength="150" required>
            <?php if (isset($errors['site_name'])): ?><div class="invalid-feedback"><?= e($errors['site_name']) ?></div><?php endif; ?>
            <div class="form-text">Shown in the browser title bar and sidebar brand.</div>
        </div>
        <div class="col-md-6">
            <label class="form-label">Tagline</label>
            <input type="text" class="form-control" name="tagline" value="<?= e($d['tagline'] ?? '') ?>" maxlength="255"
                   placeholder="e.g. UK Pharmaceutical Wholesale Management">
            <div class="form-text">Short strapline shown under the site name.</div>
        </div>

        <div class="col-md-6">
            <label class="form-label">Site Logo</label>
            <?php if (!empty($d['logo_path'])): ?>
            <div class="d-flex align-items-center gap-3 mb-2 p-2 border rounded-3" style="max-width:320px">
                <img src="<?= \App\Core\Url::asset($d['logo_path']) ?>" alt="Current logo" style="height:40px;max-width:160px;object-fit:contain">
                <div class="form-check ms-auto mb-0">
                    <input class="form-check-input" type="checkbox" name="remove_logo" id="removeLogo" value="1">
                    <label class="form-check-label text-danger" for="removeLogo" style="font-size:0.8rem">Remove</label>
                </div>
            </div>
            <?php endif; ?>
            <input type="file" class="form-control <?= isset($errors['logo']) ? 'is-invalid' : '' ?>" name="logo" accept="image/png,image/jpeg,image/webp,image/svg+xml">
            <?php if (isset($errors['logo'])): ?><div class="invalid-feedback"><?= e($errors['logo']) ?></div><?php endif; ?>
            <div class="form-text">PNG, JPG, WEBP or SVG. Max 2MB.</div>
        </div>

        <div class="col-md-6">
            <label class="form-label">Favicon</label>
            <?php if (!empty($d['favicon_path'])): ?>
            <div class="d-flex align-items-center gap-3 mb-2 p-2 border rounded-3" style="max-width:320px">
                <img src="<?= \App\Core\Url::asset($d['favicon_path']) ?>" alt="Current favicon" style="height:28px;width:28px;object-fit:contain">
                <div class="form-check ms-auto mb-0">
                    <input class="form-check-input" type="checkbox" name="remove_favicon" id="removeFavicon" value="1">
                    <label class="form-check-label text-danger" for="removeFavicon" style="font-size:0.8rem">Remove</label>
                </div>
            </div>
            <?php endif; ?>
            <input type="file" class="form-control <?= isset($errors['favicon']) ? 'is-invalid' : '' ?>" name="favicon" accept="image/png,image/x-icon,image/svg+xml">
            <?php if (isset($errors['favicon'])): ?><div class="invalid-feedback"><?= e($errors['favicon']) ?></div><?php endif; ?>
            <div class="form-text">PNG, ICO or SVG, ideally square. Max 2MB.</div>
        </div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="section-heading"><i class="bi bi-globe me-1"></i>Website &amp; Contact Details</div>
    <div class="row g-4">
        <div class="col-md-6">
            <label class="form-label">Website URL</label>
            <input type="url" class="form-control <?= isset($errors['website_url']) ? 'is-invalid' : '' ?>"
                   name="website_url" value="<?= e($d['website_url'] ?? '') ?>" placeholder="https://www.example.co.uk" maxlength="255">
            <?php if (isset($errors['website_url'])): ?><div class="invalid-feedback"><?= e($errors['website_url']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-6">
            <label class="form-label">Contact Email</label>
            <input type="email" class="form-control <?= isset($errors['contact_email']) ? 'is-invalid' : '' ?>"
                   name="contact_email" value="<?= e($d['contact_email'] ?? '') ?>" placeholder="info@example.co.uk" maxlength="150">
            <?php if (isset($errors['contact_email'])): ?><div class="invalid-feedback"><?= e($errors['contact_email']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-6">
            <label class="form-label">Contact Phone</label>
            <input type="text" class="form-control" name="contact_phone" value="<?= e($d['contact_phone'] ?? '') ?>" placeholder="+44 20 1234 5678" maxlength="50">
        </div>
        <div class="col-md-6">
            <label class="form-label">Support Hours</label>
            <input type="text" class="form-control" name="support_hours" value="<?= e($d['support_hours'] ?? '') ?>" placeholder="Mon–Fri, 9:00–17:30 GMT" maxlength="150">
        </div>
        <div class="col-12">
            <label class="form-label">Contact Address</label>
            <textarea class="form-control" name="contact_address" rows="2" maxlength="1000"
                      placeholder="Unit 4, Wholesale House, London, EC1A 1AA, United Kingdom"><?= e($d['contact_address'] ?? '') ?></textarea>
        </div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="section-heading"><i class="bi bi-share me-1"></i>Social Links</div>
    <div class="row g-4">
        <div class="col-md-6">
            <label class="form-label"><i class="bi bi-facebook me-1"></i>Facebook URL</label>
            <input type="url" class="form-control <?= isset($errors['facebook_url']) ? 'is-invalid' : '' ?>"
                   name="facebook_url" value="<?= e($d['facebook_url'] ?? '') ?>" maxlength="255">
            <?php if (isset($errors['facebook_url'])): ?><div class="invalid-feedback"><?= e($errors['facebook_url']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-6">
            <label class="form-label"><i class="bi bi-twitter-x me-1"></i>Twitter / X URL</label>
            <input type="url" class="form-control <?= isset($errors['twitter_url']) ? 'is-invalid' : '' ?>"
                   name="twitter_url" value="<?= e($d['twitter_url'] ?? '') ?>" maxlength="255">
            <?php if (isset($errors['twitter_url'])): ?><div class="invalid-feedback"><?= e($errors['twitter_url']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-6">
            <label class="form-label"><i class="bi bi-linkedin me-1"></i>LinkedIn URL</label>
            <input type="url" class="form-control <?= isset($errors['linkedin_url']) ? 'is-invalid' : '' ?>"
                   name="linkedin_url" value="<?= e($d['linkedin_url'] ?? '') ?>" maxlength="255">
            <?php if (isset($errors['linkedin_url'])): ?><div class="invalid-feedback"><?= e($errors['linkedin_url']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-6">
            <label class="form-label"><i class="bi bi-instagram me-1"></i>Instagram URL</label>
            <input type="url" class="form-control <?= isset($errors['instagram_url']) ? 'is-invalid' : '' ?>"
                   name="instagram_url" value="<?= e($d['instagram_url'] ?? '') ?>" maxlength="255">
            <?php if (isset($errors['instagram_url'])): ?><div class="invalid-feedback"><?= e($errors['instagram_url']) ?></div><?php endif; ?>
        </div>
    </div>
</div>

<div class="form-card mb-3">
    <div class="section-heading"><i class="bi bi-layout-text-window-reverse me-1"></i>Footer</div>
    <div class="row g-4">
        <div class="col-md-6">
            <label class="form-label">Footer Text</label>
            <input type="text" class="form-control" name="footer_text" value="<?= e($d['footer_text'] ?? '') ?>" maxlength="255"
                   placeholder="e.g. GDP/MHRA Compliant Pharmaceutical Distribution">
            <div class="form-text">Short line shown in the site footer, above the copyright line.</div>
        </div>
        <div class="col-md-6">
            <label class="form-label">Copyright Text</label>
            <input type="text" class="form-control" name="copyright_text" value="<?= e($d['copyright_text'] ?? '') ?>" maxlength="255"
                   placeholder="e.g. &copy; 2026 PharmaWholesale UK. All rights reserved.">
        </div>
    </div>
</div>

<div class="d-flex justify-content-end gap-2">
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Save Settings</button>
</div>
</form>
