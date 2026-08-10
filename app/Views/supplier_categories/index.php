<?php flash('flash_success'); flash('flash_error'); ?>

<div class="page-header">
    <div>
        <h1><i class="bi bi-tags me-2"></i>Partner Categories</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
                <li class="breadcrumb-item active">Partner Categories</li>
            </ol>
        </nav>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
        <i class="bi bi-plus-circle me-1"></i>Add Category
    </button>
</div>

<!-- Categories Table -->
<div class="table-card">
    <div class="card-header">
        <span><i class="bi bi-tags me-2"></i><?= count($categories) ?> Categor<?= count($categories) !== 1 ? 'ies' : 'y' ?></span>
    </div>
    <div class="table-responsive">
        <table class="table sortable-table">
            <thead>
                <tr>
                    <th style="width:50px;">#</th>
                    <th style="width:40px;">Colour</th>
                    <th style="width:50px;">Icon</th>
                    <th>Name</th>
                    <th>Description</th>
                    <th style="width:120px;">Req. Licence</th>
                    <th>Licence Type</th>
                    <th style="width:80px;">Status</th>
                    <th style="width:80px;">Partners</th>
                    <th style="width:60px;">Order</th>
                    <th style="width:120px;">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($categories)): ?>
                <tr>
                    <td colspan="11" class="text-center text-muted py-5">
                        <i class="bi bi-tags display-6 d-block mb-2 opacity-25"></i>
                        No categories yet. Add one using the button above.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($categories as $cat): ?>
                <tr class="<?= ($cat['status'] ?? '') === 'void' ? 'table-secondary' : '' ?>">
                    <td style="color:#9ca3af;font-size:0.8rem;"><?= $cat['id'] ?></td>
                    <td>
                        <span style="display:inline-block;width:24px;height:24px;border-radius:6px;background:<?= e($cat['color']) ?>;
                                     border:1px solid rgba(0,0,0,0.1);"></span>
                    </td>
                    <td>
                        <i class="bi bi-<?= e($cat['icon']) ?>" style="font-size:1.1rem;color:<?= e($cat['color']) ?>;"></i>
                    </td>
                    <td>
                        <strong><?= e($cat['name']) ?></strong>
                        <div style="font-size:0.72rem;color:#9ca3af;"><?= e($cat['slug']) ?></div>
                    </td>
                    <td style="font-size:0.83rem;color:#6c757d;max-width:250px;">
                        <?= e($cat['description']) ?>
                        <?php if (($cat['status'] ?? '') === 'void' && !empty($cat['void_reason'])): ?>
                        <div class="small text-muted mt-1">Void: <?= e($cat['void_reason']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="text-center">
                        <?php if ($cat['requires_licence']): ?>
                        <span class="badge bg-warning text-dark"><i class="bi bi-check-circle me-1"></i>Yes</span>
                        <?php else: ?>
                        <span class="badge bg-light text-secondary border">No</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($cat['licence_type']): ?>
                        <code style="font-size:0.78rem;"><?= e($cat['licence_type']) ?></code>
                        <?php else: ?>
                        <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center">
                        <?php
                        $st = $cat['status'] ?? 'active';
                        $stBadge = $st === 'void' ? 'dark' : ($st === 'inactive' ? 'secondary' : 'success');
                        ?>
                        <span class="badge bg-<?= $stBadge ?>"><?= e(ucfirst($st)) ?></span>
                    </td>
                    <td class="text-center">
                        <?php if ($cat['supplier_count'] > 0): ?>
                        <a href="<?= \App\Core\Url::base() ?>/supplier?category=<?= $cat['id'] ?>" class="badge bg-primary text-decoration-none">
                            <?= $cat['supplier_count'] ?>
                        </a>
                        <?php else: ?>
                        <span class="text-muted">0</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center" style="font-size:0.85rem;color:#6c757d;"><?= $cat['sort_order'] ?></td>
                    <td>
                        <div class="d-flex gap-1 flex-wrap">
                            <?php if (($cat['status'] ?? '') !== 'void'): ?>
                            <a aria-label="Edit" href="<?= \App\Core\Url::base() ?>/supplier-category?edit=<?= $cat['id'] ?>"
                               class="btn btn-sm btn-outline-secondary" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <?php
                            $next = \App\Models\PartyCategory::TRANSITIONS[$cat['status'] ?? ''] ?? [];
                            foreach ($next as $to):
                            ?>
                            <form method="POST" class="d-inline">
                                <?php csrfField(); ?>
                                <input type="hidden" name="_action" value="advance">
                                <input type="hidden" name="advance_id" value="<?= (int)$cat['id'] ?>">
                                <input type="hidden" name="advance_status" value="<?= e($to) ?>">
                                <button type="submit" class="btn btn-sm btn-outline-primary" title="→ <?= e(\App\Models\PartyCategory::STATUSES[$to] ?? $to) ?>">
                                    → <?= e(ucfirst($to)) ?>
                                </button>
                            </form>
                            <?php endforeach; ?>
                            <form method="POST" class="d-inline" onsubmit="var r=prompt('Void category \'<?= e(addslashes($cat['name'])) ?>\'?\nMandatory reason (maps retained for audit):'); if(!r||!r.trim()){alert('Reason is required.'); return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;">
                                <?php csrfField(); ?>
                                <input type="hidden" name="_action" value="void">
                                <input type="hidden" name="void_id" value="<?= (int)$cat['id'] ?>">
                                <input type="hidden" name="void_reason" value="">
                                <button aria-label="Void (retain category)" type="submit" class="btn btn-sm btn-outline-warning" title="Void (retain category)">
                                    <i class="bi bi-slash-circle"></i>
                                </button>
                            </form>
                            <?php else: ?>
                            <span class="text-muted small">Voided</span>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ── ADD CATEGORY MODAL ─────────────────────────────────────────────────── -->
<div class="modal fade" id="addCategoryModal" tabindex="-1" aria-labelledby="addCategoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addCategoryModalLabel">
                    <i class="bi bi-plus-circle me-2"></i>Add Partner Category
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="<?= \App\Core\Url::base() ?>/supplier-category" novalidate>
                <?php csrfField(); ?>
                <input type="hidden" name="_action" value="add">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Category Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?= isset($errors['add_name']) ? 'is-invalid' : '' ?>"
                                   name="name" id="addName" placeholder="e.g. Licensed Wholesaler" maxlength="100"
                                   value="<?= e($_POST['name'] ?? '') ?>">
                            <?php if (isset($errors['add_name'])): ?>
                            <div class="invalid-feedback"><?= e($errors['add_name']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Slug <span class="text-danger">*</span>
                                <small class="text-muted">(auto-generated, lowercase, hyphens)</small>
                            </label>
                            <input type="text" class="form-control <?= isset($errors['add_slug']) ? 'is-invalid' : '' ?>"
                                   name="slug" id="addSlug" placeholder="licensed_wholesaler" maxlength="100"
                                   value="<?= e($_POST['slug'] ?? '') ?>">
                            <?php if (isset($errors['add_slug'])): ?>
                            <div class="invalid-feedback"><?= e($errors['add_slug']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="2"
                                      placeholder="Brief description of this category"><?= e($_POST['description'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Colour</label>
                            <div class="input-group">
                                <input type="color" class="form-control form-control-color" name="color"
                                       id="addColor" value="<?= e($_POST['color'] ?? '#0d6efd') ?>" style="width:50px;">
                                <input type="text" class="form-control" id="addColorText"
                                       value="<?= e($_POST['color'] ?? '#0d6efd') ?>" readonly style="font-family:monospace;">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Bootstrap Icon Name</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi" id="addIconPreview"></i></span>
                                <input type="text" class="form-control" name="icon" id="addIcon"
                                       placeholder="building" maxlength="50"
                                       value="<?= e($_POST['icon'] ?? 'tag') ?>">
                            </div>
                            <small class="text-muted">e.g. building, gear, flask, truck</small>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Sort Order</label>
                            <input type="number" class="form-control" name="sort_order" min="0" max="999"
                                   value="<?= e($_POST['sort_order'] ?? '0') ?>">
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" name="requires_licence"
                                       id="addReqLic" value="1" <?= !empty($_POST['requires_licence']) ? 'checked' : '' ?>
                                       onchange="document.getElementById('addLicTypeWrap').style.display=this.checked?'block':'none'">
                                <label class="form-check-label" for="addReqLic">Requires Licence</label>
                            </div>
                        </div>
                        <div class="col-md-6" id="addLicTypeWrap" style="display:<?= !empty($_POST['requires_licence']) ? 'block' : 'none' ?>;">
                            <label class="form-label">Licence Type Required</label>
                            <input type="text" class="form-control" name="licence_type"
                                   placeholder="e.g. WDA(H), GMP, Specials" maxlength="100"
                                   value="<?= e($_POST['licence_type'] ?? '') ?>">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle me-1"></i>Add Category
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ── EDIT CATEGORY MODAL ────────────────────────────────────────────────── -->
<?php if ($editCat): ?>
<div class="modal fade" id="editCategoryModal" tabindex="-1" aria-labelledby="editCategoryModalLabel">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editCategoryModalLabel">
                    <i class="bi bi-pencil me-2"></i>Edit Category: <?= e($editCat['name']) ?>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="<?= \App\Core\Url::base() ?>/supplier-category" novalidate>
                <?php csrfField(); ?>
                <input type="hidden" name="_action" value="edit">
                <input type="hidden" name="edit_id" value="<?= (int)$editCat['id'] ?>">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Category Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?= isset($errors['edit_name']) ? 'is-invalid' : '' ?>"
                                   name="name" value="<?= e($editCat['name']) ?>" maxlength="100">
                            <?php if (isset($errors['edit_name'])): ?>
                            <div class="invalid-feedback"><?= e($errors['edit_name']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Slug <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?= isset($errors['edit_slug']) ? 'is-invalid' : '' ?>"
                                   name="slug" value="<?= e($editCat['slug']) ?>" maxlength="100">
                            <?php if (isset($errors['edit_slug'])): ?>
                            <div class="invalid-feedback"><?= e($errors['edit_slug']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="2"><?= e($editCat['description']) ?></textarea>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Colour</label>
                            <div class="input-group">
                                <input type="color" class="form-control form-control-color" name="color"
                                       id="editColor" value="<?= e($editCat['color']) ?>" style="width:50px;">
                                <input type="text" class="form-control" id="editColorText"
                                       value="<?= e($editCat['color']) ?>" readonly style="font-family:monospace;">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Bootstrap Icon Name</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-<?= e($editCat['icon']) ?>" id="editIconPreview"></i></span>
                                <input type="text" class="form-control" name="icon" id="editIcon"
                                       value="<?= e($editCat['icon']) ?>" maxlength="50">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Sort Order</label>
                            <input type="number" class="form-control" name="sort_order" min="0" max="999"
                                   value="<?= (int)$editCat['sort_order'] ?>">
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" name="requires_licence"
                                       id="editReqLic" value="1"
                                       <?= $editCat['requires_licence'] ? 'checked' : '' ?>
                                       onchange="document.getElementById('editLicTypeWrap').style.display=this.checked?'block':'none'">
                                <label class="form-check-label" for="editReqLic">Requires Licence</label>
                            </div>
                        </div>
                        <div class="col-md-6" id="editLicTypeWrap"
                             style="display:<?= $editCat['requires_licence'] ? 'block' : 'none' ?>;">
                            <label class="form-label">Licence Type Required</label>
                            <input type="text" class="form-control" name="licence_type"
                                   value="<?= e($editCat['licence_type']) ?>" maxlength="100">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <a href="<?= \App\Core\Url::base() ?>/supplier-category" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle me-1"></i>Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
// Auto-open edit modal if editing
<?php if ($editCat): ?>
document.addEventListener('DOMContentLoaded', function() {
    var modal = new bootstrap.Modal(document.getElementById('editCategoryModal'));
    modal.show();
});
<?php endif; ?>

// Auto-generate slug from name
(function() {
    var nameInput = document.getElementById('addName');
    var slugInput = document.getElementById('addSlug');
    if (nameInput && slugInput) {
        nameInput.addEventListener('input', function() {
            slugInput.value = this.value
                .toLowerCase()
                .replace(/[^a-z0-9\s_]/g, '')
                .replace(/\s+/g, '_')
                .replace(/_+/g, '_')
                .substring(0, 100);
        });
    }
})();

// Live colour hex preview
function syncColor(colorId, textId) {
    var c = document.getElementById(colorId);
    var t = document.getElementById(textId);
    if (c && t) {
        c.addEventListener('input', function() { t.value = this.value; });
    }
}
syncColor('addColor',  'addColorText');
syncColor('editColor', 'editColorText');

// Live icon preview
function syncIcon(inputId, previewId) {
    var inp = document.getElementById(inputId);
    var prv = document.getElementById(previewId);
    if (inp && prv) {
        inp.addEventListener('input', function() {
            prv.className = 'bi bi-' + this.value;
        });
        // init
        if (inp.value) prv.className = 'bi bi-' + inp.value;
    }
}
syncIcon('addIcon',  'addIconPreview');
syncIcon('editIcon', 'editIconPreview');
</script>
