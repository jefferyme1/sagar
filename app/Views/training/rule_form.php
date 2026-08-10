<?php
use App\Models\Training;
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div>
        <h1><?= $id ? 'Edit Role×Site Rule' : 'New Role×Site Rule' ?></h1>
        <p class="text-muted mb-0">Binds a catalog requirement to a system role (and optional site).</p>
    </div>
    <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/training-role-rules">Back</a>
</div>
<form method="POST" class="form-card" style="max-width:720px"><?php csrfField(); ?>
    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label">Role *</label>
            <select class="form-select <?= isset($errors['role_key']) ? 'is-invalid' : '' ?>" name="role_key" required>
                <?php foreach (Training::ROLE_KEYS as $k => $l): ?>
                <option value="<?= e($k) ?>" <?= ($d['role_key'] ?? '') === $k ? 'selected' : '' ?>><?= e($l) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (!empty($errors['role_key'])): ?><div class="invalid-feedback"><?= e($errors['role_key']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-8">
            <label class="form-label">Site</label>
            <select class="form-select <?= isset($errors['site_id']) ? 'is-invalid' : '' ?>" name="site_id">
                <option value="">All sites (per user assignments)</option>
                <?php foreach ($sites as $s): ?>
                <option value="<?= (int)$s['id'] ?>" <?= (string)($d['site_id'] ?? '') === (string)$s['id'] ? 'selected' : '' ?>><?= e($s['site_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (!empty($errors['site_id'])): ?><div class="invalid-feedback d-block"><?= e($errors['site_id']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-8">
            <label class="form-label">Requirement *</label>
            <select class="form-select <?= isset($errors['requirement_id']) ? 'is-invalid' : '' ?>" name="requirement_id" required>
                <option value="">— Select —</option>
                <?php foreach ($requirements as $req): ?>
                <option value="<?= (int)$req['id'] ?>" <?= (string)($d['requirement_id'] ?? '') === (string)$req['id'] ? 'selected' : '' ?>>
                    <?= e($req['code'] . ' — ' . $req['title']) ?>
                </option>
                <?php endforeach; ?>
            </select>
            <?php if (!empty($errors['requirement_id'])): ?><div class="invalid-feedback d-block"><?= e($errors['requirement_id']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-4">
            <label class="form-label">Status</label>
            <select class="form-select" name="status">
                <?php foreach (['active' => 'Active', 'inactive' => 'Inactive'] as $k => $l): ?>
                <option value="<?= e($k) ?>" <?= ($d['status'] ?? '') === $k ? 'selected' : '' ?>><?= e($l) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="mt-3">
        <button type="submit" class="btn btn-primary">Save</button>
    </div>
</form>
