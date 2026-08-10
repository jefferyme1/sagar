<?php use App\Models\TaxCategory; flash('flash_success'); flash('flash_error');
$st = $row['status'] ?? 'active';
$nextStatuses = $nextStatuses ?? (TaxCategory::TRANSITIONS[$st] ?? []);
?>
<div class="page-header">
  <div>
    <h1><?= e($row['name']) ?></h1>
    <p class="text-muted mb-0"><code><?= e($row['slug']) ?></code>
      · <span class="badge bg-<?= $st === 'active' ? 'success' : ($st === 'inactive' ? 'secondary' : 'dark') ?>"><?= e(TaxCategory::STATUSES[$st] ?? $st) ?></span>
      <?php if (!empty($row['status_changed_at'])): ?><span class="small text-muted ms-1">changed <?= e($row['status_changed_at']) ?></span><?php endif; ?>
    </p>
  </div>
  <div>
    <?php if ($st !== 'void'): ?>
      <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/tax-category/<?= (int)$id ?>/edit">Edit</a>
    <?php endif; ?>
    <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/tax-category">Back</a>
  </div>
</div>
<?php if ($st !== 'void' && !empty($nextStatuses) && hasAccess('tax_categories', 'edit')): ?>
<div class="form-card mb-3">
  <div class="d-flex flex-wrap gap-2 align-items-center">
    <span class="small text-muted me-2">Advance status:</span>
    <?php foreach ($nextStatuses as $to): ?>
    <form method="POST" class="d-inline">
      <?php csrfField(); ?>
      <input type="hidden" name="advance_status" value="<?= e($to) ?>">
      <button type="submit" class="btn btn-sm btn-outline-primary">→ <?= e(TaxCategory::STATUSES[$to] ?? $to) ?></button>
    </form>
    <?php endforeach; ?>
    <?php if (hasAccess('tax_categories', 'delete')): ?>
    <button type="button" class="btn btn-sm btn-outline-danger ms-auto" data-bs-toggle="modal" data-bs-target="#voidTaxView">Void</button>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>
<div class="form-card">
  <p><?= nl2br(e($row['description'] ?: 'No description.')) ?></p>
  <?php if (!empty($row['void_reason'])): ?><p class="small text-danger">Void reason: <?= e($row['void_reason']) ?></p><?php endif; ?>
  <div class="section-heading">Usage</div>
  <ul><?php foreach ($usage as $table => $count): ?><li><?= e($table) ?>: <?= (int)$count ?></li><?php endforeach; ?></ul>
</div>
<?php if ($st !== 'void' && hasAccess('tax_categories', 'delete')): ?>
<div class="modal fade" id="voidTaxView" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <form method="POST">
      <?php csrfField(); ?>
      <input type="hidden" name="void_id" value="<?= (int)$id ?>">
      <div class="modal-header"><h5 class="modal-title">Void tax category</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <p class="small">Voids <strong><?= e($row['name']) ?></strong>. Invoice FKs retained; VAT line calc unchanged.</p>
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
