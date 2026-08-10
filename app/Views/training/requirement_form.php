<?php
use App\Models\Training;
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div>
        <h1><?= $id ? 'Edit Requirement' : 'New Requirement' ?></h1>
        <p class="text-muted mb-0">Catalog item used by role×site rules.</p>
    </div>
    <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/training-requirements">Back</a>
</div>
<form method="POST" class="form-card" style="max-width:720px"><?php csrfField(); ?>
    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label">Code *</label>
            <input class="form-control <?= isset($errors['code']) ? 'is-invalid' : '' ?>" name="code" value="<?= e($d['code'] ?? '') ?>" required>
            <?php if (!empty($errors['code'])): ?><div class="invalid-feedback"><?= e($errors['code']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-8">
            <label class="form-label">Title *</label>
            <input class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>" name="title" value="<?= e($d['title'] ?? '') ?>" required>
            <?php if (!empty($errors['title'])): ?><div class="invalid-feedback"><?= e($errors['title']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-4">
            <label class="form-label">Type</label>
            <select class="form-select" name="requirement_type">
                <?php foreach (Training::REQUIREMENT_TYPES as $k => $l): ?>
                <option value="<?= e($k) ?>" <?= ($d['requirement_type'] ?? '') === $k ? 'selected' : '' ?>><?= e($l) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-8">
            <label class="form-label">Linked SOP</label>
            <select class="form-select <?= isset($errors['sop_id']) ? 'is-invalid' : '' ?>" name="sop_id">
                <option value="">— None —</option>
                <?php foreach ($sops as $s): ?>
                <option value="<?= (int)$s['id'] ?>" <?= (string)($d['sop_id'] ?? '') === (string)$s['id'] ? 'selected' : '' ?>>
                    <?= e($s['sop_number'] . ' v' . $s['version'] . ' — ' . $s['title']) ?>
                </option>
                <?php endforeach; ?>
            </select>
            <?php if (!empty($errors['sop_id'])): ?><div class="invalid-feedback d-block"><?= e($errors['sop_id']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-4">
            <label class="form-label">Default due (days)</label>
            <input type="number" min="1" class="form-control" name="default_due_days" value="<?= e((string)($d['default_due_days'] ?? '30')) ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label">Refresher (days)</label>
            <input type="number" min="1" class="form-control" name="refresher_days" value="<?= e((string)($d['refresher_days'] ?? '')) ?>" placeholder="Optional">
        </div>
        <div class="col-md-4">
            <label class="form-label">Status</label>
            <select class="form-select <?= isset($errors['status']) ? 'is-invalid' : '' ?>" name="status">
                <?php
                $allowedStatuses = $allowedStatuses ?? array_keys(Training::REQUIREMENT_CREATE_STATUSES);
                foreach ($allowedStatuses as $k):
                    $l = Training::REQUIREMENT_STATUSES[$k] ?? $k;
                ?>
                <option value="<?= e($k) ?>" <?= ($d['status'] ?? '') === $k ? 'selected' : '' ?>><?= e($l) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (!empty($errors['status'])): ?><div class="invalid-feedback d-block"><?= e($errors['status']) ?></div><?php endif; ?>
            <div class="form-text">Illegal jumps blocked — use Advance on the catalog. Void via SoftLifecycle. Catalog ≠ Matrix ≠ Record.</div>
        </div>
        <div class="col-12">
            <label class="form-label">Notes</label>
            <textarea class="form-control" name="notes" rows="3"><?= e($d['notes'] ?? '') ?></textarea>
        </div>
    </div>
    <div class="mt-3">
        <button type="submit" class="btn btn-primary">Save</button>
    </div>
</form>
