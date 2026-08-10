<?php
/**
 * Smart attachment control — Take photo + Upload (PDF/photo/other).
 * Not for CSV/TXT data imports. Server-side UploadHelper/Evidence validation stays authoritative.
 *
 * Expected vars:
 *   $saName (string, required) — input name attribute
 * Optional:
 *   $saId, $saAccept, $saRequired, $saClass, $saInvalidClass, $saFormText, $saAriaLabel
 */
$saName = (string)($saName ?? '');
if ($saName === '') {
    throw new InvalidArgumentException('smart_attachment partial requires $saName.');
}
$saId = (string)($saId ?? ('sa_' . preg_replace('/[^a-zA-Z0-9_\-]/', '_', $saName)));
$saAccept = (string)($saAccept ?? '.pdf,.jpg,.jpeg,.png,.gif,.webp,.doc,.docx,.xls,.xlsx');
$saRequired = !empty($saRequired);
$saClass = trim('form-control ' . (string)($saClass ?? ''));
$saInvalidClass = trim((string)($saInvalidClass ?? ''));
$saFormText = (string)($saFormText ?? '');
$saAriaLabel = (string)($saAriaLabel ?? 'Attachment file');
$inputClass = trim($saClass . ' ' . $saInvalidClass . ' smart-attachment__input');
?>
<div class="smart-attachment" data-smart-attachment>
  <div class="smart-attachment__toolbar btn-group flex-wrap" role="group" aria-label="<?= e($saAriaLabel) ?> options">
    <button type="button" class="btn btn-sm btn-outline-primary smart-attachment__btn smart-attachment__btn--photo" data-sa-action="photo">
      <i class="bi bi-camera me-1" aria-hidden="true"></i><span class="smart-attachment__btn-label">Take photo</span>
    </button>
    <button type="button" class="btn btn-sm btn-outline-secondary smart-attachment__btn smart-attachment__btn--upload" data-sa-action="upload">
      <i class="bi bi-upload me-1" aria-hidden="true"></i><span class="smart-attachment__btn-label smart-attachment__upload-label">Upload PDF / file</span>
    </button>
  </div>
  <label class="visually-hidden" for="<?= e($saId) ?>"><?= e($saAriaLabel) ?></label>
  <input
    type="file"
    name="<?= e($saName) ?>"
    id="<?= e($saId) ?>"
    class="<?= e($inputClass) ?>"
    accept="<?= e($saAccept) ?>"
    data-sa-accept="<?= e($saAccept) ?>"
    aria-label="<?= e($saAriaLabel) ?>"
    <?= $saRequired ? 'required' : '' ?>
  >
  <div class="form-text smart-attachment__hint mb-0" data-sa-hint></div>
  <?php if ($saFormText !== ''): ?>
  <div class="form-text"><?= e($saFormText) ?></div>
  <?php endif; ?>
  <div class="small text-muted smart-attachment__chosen" data-sa-chosen aria-live="polite"></div>
</div>
<?php
unset($saName, $saId, $saAccept, $saRequired, $saClass, $saInvalidClass, $saFormText, $saAriaLabel, $inputClass);
?>
