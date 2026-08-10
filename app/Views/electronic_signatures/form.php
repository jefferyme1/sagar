<?php use App\Models\ElectronicSignature; ?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<div class="alert alert-info">The signature phrase is hashed and cannot be recovered. Use this only after identity verification in production. Status changes use Advance / Revoke — form cannot jump status.</div>
<div class="form-card">
  <form method="POST">
    <?php csrfField(); ?>
    <div class="row g-3">
      <div class="col-md-4">
        <label>User</label>
        <select name="user_id" class="form-select <?= isset($errors['user_id']) ? 'is-invalid' : '' ?>">
          <option value="">—</option>
          <?php foreach ($users as $u): ?>
          <option value="<?= $u['id'] ?>" <?= (int)($d['user_id'] ?? 0) === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['name'] . ' ' . $u['email']) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if (!empty($errors['user_id'])): ?><div class="invalid-feedback d-block"><?= e($errors['user_id']) ?></div><?php endif; ?>
      </div>
      <div class="col-md-4">
        <label>Label</label>
        <input name="signature_label" class="form-control <?= isset($errors['signature_label']) ? 'is-invalid' : '' ?>" value="<?= e($d['signature_label'] ?? '') ?>">
        <?php if (!empty($errors['signature_label'])): ?><div class="invalid-feedback d-block"><?= e($errors['signature_label']) ?></div><?php endif; ?>
      </div>
      <div class="col-md-2">
        <label>Purpose</label>
        <select name="purpose" class="form-select">
          <?php foreach (ElectronicSignature::PURPOSES as $k => $v): ?>
          <option value="<?= e($k) ?>" <?= ($d['purpose'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label>Status</label>
        <input type="text" class="form-control" value="<?= e(ElectronicSignature::STATUS[$d['status'] ?? 'active'] ?? ($d['status'] ?? 'active')) ?>" readonly>
        <div class="form-text">Advance / Revoke on list.</div>
      </div>
      <div class="col-12">
        <label>Signature Phrase <?= empty($id) ? '*' : '(leave blank to keep existing)' ?></label>
        <input type="password" name="signature_phrase" class="form-control <?= isset($errors['signature_phrase']) ? 'is-invalid' : '' ?>" value="" autocomplete="new-password">
        <?php if (!empty($errors['signature_phrase'])): ?><div class="invalid-feedback d-block"><?= e($errors['signature_phrase']) ?></div><?php endif; ?>
      </div>
    </div>
    <div class="mt-4 text-end"><button class="btn btn-primary">Save</button></div>
  </form>
</div>
