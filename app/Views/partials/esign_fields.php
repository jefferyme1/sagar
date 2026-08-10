<?php
/**
 * Reusable GDP e-sign fields: signature profile + phrase + account password.
 * Expects: $esignSignatures (list), optional $errors, optional field name prefixes via $esignPrefix (default '').
 */
$esignSignatures = $esignSignatures ?? $signatures ?? [];
$errors = $errors ?? [];
$pfx = $esignPrefix ?? '';
$esignRequired = $esignRequired ?? true;
$reqAttr = $esignRequired ? 'required' : '';
$sigName = $pfx !== '' ? $pfx . 'signature_id' : 'signature_id';
$phraseName = $pfx !== '' ? $pfx . 'signature_phrase' : 'signature_phrase';
$passName = $pfx !== '' ? $pfx . 'esign_password' : 'esign_password';
?>
<div class="border rounded p-3 bg-light mb-3 esign-fields">
  <div class="fw-semibold mb-1" style="font-size:.9rem;"><i class="bi bi-pen me-1"></i>Electronic signature<?= $esignRequired ? ' (required)' : ' (required when approving/closing)' ?></div>
  <p class="small text-muted mb-3">Active signature profile + phrase + your account password. Password alone is not sufficient.</p>
  <div class="row g-3">
    <div class="col-md-6">
      <label class="form-label">Signature profile<?= $esignRequired ? ' *' : '' ?></label>
      <select name="<?= e($sigName) ?>" class="form-select <?= isset($errors['signature_id']) ? 'is-invalid' : '' ?>" <?= $reqAttr ?>>
        <option value="">— Select your profile —</option>
        <?php foreach ($esignSignatures as $sg): ?>
        <option value="<?= (int)$sg['id'] ?>"><?= e(($sg['signature_label'] ?? '') . (!empty($sg['purpose']) ? ' (' . $sg['purpose'] . ')' : '')) ?></option>
        <?php endforeach; ?>
      </select>
      <?php if (isset($errors['signature_id'])): ?><div class="invalid-feedback d-block"><?= e($errors['signature_id']) ?></div><?php endif; ?>
      <?php if (!$esignSignatures): ?><div class="form-text text-danger">No active signature profile — create one under Electronic Signatures.</div><?php endif; ?>
    </div>
    <div class="col-md-6">
      <label class="form-label">Signature phrase<?= $esignRequired ? ' *' : '' ?></label>
      <input type="password" name="<?= e($phraseName) ?>" class="form-control <?= isset($errors['signature_phrase']) ? 'is-invalid' : '' ?>" <?= $reqAttr ?> autocomplete="off">
      <?php if (isset($errors['signature_phrase'])): ?><div class="invalid-feedback"><?= e($errors['signature_phrase']) ?></div><?php endif; ?>
    </div>
    <div class="col-md-6">
      <label class="form-label">Account password<?= $esignRequired ? ' *' : '' ?></label>
      <input type="password" name="<?= e($passName) ?>" class="form-control <?= isset($errors['password']) || isset($errors['esign_password']) ? 'is-invalid' : '' ?>" <?= $reqAttr ?> autocomplete="current-password">
      <?php if (isset($errors['password'])): ?><div class="invalid-feedback d-block"><?= e($errors['password']) ?></div>
      <?php elseif (isset($errors['esign_password'])): ?><div class="invalid-feedback d-block"><?= e($errors['esign_password']) ?></div><?php endif; ?>
    </div>
    <div class="col-md-6">
      <label class="form-label">MFA code <span class="text-muted">(if enrolled)</span></label>
      <input type="text" name="mfa_code" class="form-control <?= isset($errors['mfa_code']) ? 'is-invalid' : '' ?>" inputmode="numeric" autocomplete="one-time-code" placeholder="6 digits">
      <?php if (isset($errors['mfa_code'])): ?><div class="invalid-feedback d-block"><?= e($errors['mfa_code']) ?></div><?php endif; ?>
    </div>
  </div>
</div>
