<?php use App\Models\TaxCategory; flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><i class="bi bi-tags me-2"></i>Tax Categories</h1>
    <p class="text-muted mb-0">Shared tax categories for sales, purchases, contractors, assets, repairs and exports. active↔inactive; SoftLifecycle void. VAT amounts use line vat_rate — not this master.</p>
  </div>
  <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/tax-category/create">New Category</a>
</div>
<div class="table-card">
  <table class="table">
    <thead><tr><th>Name</th><th>Slug</th><th>Description</th><th>Status</th><th>Sort</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <?php $st = $r['status'] ?? 'active'; $next = TaxCategory::TRANSITIONS[$st] ?? []; ?>
      <tr class="<?= $st === 'void' ? 'table-secondary' : '' ?>">
        <td><a href="<?= \App\Core\Url::base() ?>/tax-category/<?= (int)$r['id'] ?>"><?= e($r['name']) ?></a></td>
        <td><code><?= e($r['slug']) ?></code></td>
        <td><?= e($r['description'] ?: '—') ?></td>
        <td><span class="badge bg-<?= $st === 'active' ? 'success' : ($st === 'inactive' ? 'secondary' : 'dark') ?>"><?= e(TaxCategory::STATUSES[$st] ?? $st) ?></span></td>
        <td><?= (int)$r['sort_order'] ?></td>
        <td class="text-nowrap">
          <?php if ($st !== 'void' && hasAccess('tax_categories', 'edit')): ?>
            <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/tax-category/<?= (int)$r['id'] ?>/edit">Edit</a>
            <?php foreach ($next as $to): ?>
            <form method="POST" class="d-inline">
              <?php csrfField(); ?>
              <input type="hidden" name="advance_id" value="<?= (int)$r['id'] ?>">
              <input type="hidden" name="advance_status" value="<?= e($to) ?>">
              <button type="submit" class="btn btn-sm btn-outline-primary">→ <?= e(TaxCategory::STATUSES[$to] ?? $to) ?></button>
            </form>
            <?php endforeach; ?>
          <?php endif; ?>
          <?php if ($st !== 'void' && hasAccess('tax_categories', 'delete')): ?>
            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#voidTax<?= (int)$r['id'] ?>">Void</button>
            <div class="modal fade" id="voidTax<?= (int)$r['id'] ?>" tabindex="-1">
              <div class="modal-dialog"><div class="modal-content">
                <form method="POST">
                  <?php csrfField(); ?>
                  <input type="hidden" name="void_id" value="<?= (int)$r['id'] ?>">
                  <div class="modal-header"><h5 class="modal-title">Void tax category</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                  <div class="modal-body">
                    <p class="small">Voids <strong><?= e($r['name']) ?></strong>. Existing invoice FKs kept; VAT calc unchanged.</p>
                    <label class="form-label">Reason <span class="text-danger">*</span></label>
                    <textarea name="void_reason" class="form-control" required rows="3"></textarea>
                  </div>
                  <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Void</button>
                  </div>
                </form>
              </div></div>
            </div>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
