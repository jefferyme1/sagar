<?php use App\Models\AccountsFinance; ?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<?php if (!empty($errors)): ?><div class="alert alert-danger">Please complete required fields.</div><?php endif; ?>
<div class="form-card">
  <form method="POST"><?php csrfField(); ?>
    <div class="row g-3">
      <div class="col-md-3"><label>Date</label><input type="date" name="communication_date" class="form-control" value="<?= e($d['communication_date']) ?>"></div>
      <div class="col-md-3">
        <label>Party Type</label>
        <select name="party_type" class="form-select">
          <?php foreach (['customer','supplier','contractor','accountant','other'] as $t): ?>
            <option value="<?= $t ?>" <?= ($d['party_type'] ?? '') === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3"><label>Party Name</label><input name="party_name" class="form-control" value="<?= e($d['party_name']) ?>"></div>
      <div class="col-md-3">
        <label>Status</label>
        <select name="status" class="form-select">
          <?php foreach (AccountsFinance::COMM_CREATE_STATUSES as $k => $label): ?>
            <option value="<?= e($k) ?>" <?= ($d['status'] ?? 'open') === $k ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="form-text">Create as Open; advance on the list.</div>
      </div>
      <div class="col-12"><label>Subject</label><input name="subject" class="form-control" value="<?= e($d['subject']) ?>"></div>
      <div class="col-12"><label>Notes</label><textarea name="notes" class="form-control" rows="5"><?= e($d['notes']) ?></textarea></div>
    </div>
    <div class="mt-4 text-end"><button class="btn btn-primary">Save</button></div>
  </form>
</div>
