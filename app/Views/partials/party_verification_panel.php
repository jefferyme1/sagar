<?php
use App\Models\PartyVerificationDocument;

$partyType = $partyType ?? 'customer';
$partyId = (int)($partyId ?? 0);
$verificationStatus = $verificationStatus ?? ($party['verification_status'] ?? $cust['verification_status'] ?? $supplier['verification_status'] ?? 'draft');
$verificationDocs = $verificationDocs ?? [];
$moduleSlug = $partyType === 'supplier' ? 'suppliers' : 'customers';
$canEdit = hasAccess($moduleSlug, 'edit');
$canVoid = hasAccess($moduleSlug, 'void');
$isRp = in_array((\App\Core\Session::get('user_role') ?? ''), ['rp', 'admin'], true);
$statusLabel = PartyVerificationDocument::VERIFICATION_STATUSES[$verificationStatus] ?? $verificationStatus;
$statusBadge = [
    'draft' => 'secondary',
    'sent_for_verification' => 'info',
    'signed_received' => 'warning',
    'approved' => 'success',
];
$viewPath = $partyType === 'supplier' ? 'supplier' : 'customer';
$packRoute = \App\Core\Url::base() . '/' . $viewPath . '/' . $partyId . '/verification-pack';
?>
<div class="form-card mb-3">
  <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
    <div>
      <div class="section-heading mb-1">Verification pack</div>
      <p class="small text-muted mb-0">Print this pack, ask counterparty to verify and return signed copy.</p>
    </div>
    <span class="badge bg-<?= e($statusBadge[$verificationStatus] ?? 'secondary') ?>">
      <?= e($statusLabel) ?>
    </span>
  </div>

  <div class="d-flex flex-wrap gap-2 mb-3">
    <a href="<?= e($packRoute) ?>" class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener">
      <i class="bi bi-printer me-1"></i>Generate verification pack
    </a>
    <?php if ($canEdit && $verificationStatus === 'signed_received' && $isRp): ?>
    <form method="POST" class="d-inline">
      <?php csrfField(); ?>
      <input type="hidden" name="advance_verification_status" value="approved">
      <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check2-circle me-1"></i>Mark verification approved</button>
    </form>
    <?php endif; ?>
  </div>

  <?php if ($canEdit): ?>
  <form method="POST" enctype="multipart/form-data" class="border rounded p-2 mb-3 bg-light">
    <?php csrfField(); ?>
    <input type="hidden" name="upload_verification_doc" value="1">
    <div class="row g-2 align-items-end">
      <div class="col-md-3">
        <label class="form-label small mb-0">Title</label>
        <input name="verification_title" class="form-control form-control-sm" value="Signed verification pack">
      </div>
      <div class="col-md-4">
        <label class="form-label small mb-0">Signed copy *</label>
        <?php
          $saName = 'verification_file';
          $saId = 'party_verification_file';
          $saAccept = '.pdf,.jpg,.jpeg,.png,.gif,.webp,.doc,.docx';
          $saRequired = true;
          $saClass = 'form-control-sm';
          $saAriaLabel = 'Signed verification pack file';
          require __DIR__ . '/smart_attachment.php';
        ?>
      </div>
      <div class="col-md-3">
        <label class="form-label small mb-0">Notes</label>
        <input name="verification_notes" class="form-control form-control-sm">
      </div>
      <div class="col-md-2">
        <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-upload me-1"></i>Upload signed copy</button>
      </div>
    </div>
  </form>
  <?php endif; ?>

  <table class="table table-sm mb-0" style="font-size:0.85rem">
    <thead><tr><th>Document</th><th>Uploaded</th><th></th></tr></thead>
    <tbody>
    <?php if (empty($verificationDocs)): ?>
      <tr><td colspan="3" class="text-muted">No signed copies uploaded yet.</td></tr>
    <?php else: foreach ($verificationDocs as $doc): ?>
      <tr>
        <td>
          <?php if (!empty($doc['file_path'])): ?>
          <a href="<?= e(fileUrl($doc['file_path'])) ?>" target="_blank" rel="noopener"><?= e($doc['title'] ?: ($doc['original_filename'] ?: 'Document')) ?></a>
          <?php else: ?><?= e($doc['title'] ?? '—') ?><?php endif; ?>
          <?php if (!empty($doc['notes'])): ?><div class="small text-muted"><?= e($doc['notes']) ?></div><?php endif; ?>
        </td>
        <td><?= e($doc['uploaded_by_name'] ?: '—') ?><br><small class="text-muted"><?= e($doc['created_at'] ?? '') ?></small></td>
        <td>
          <?php if ($canVoid): ?>
          <form method="POST" class="d-inline" onsubmit="var r=prompt('Void this signed copy?\nMandatory reason:'); if(!r||!r.trim()){alert('Reason required');return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;">
            <?php csrfField(); ?>
            <input type="hidden" name="void_verification_doc_id" value="<?= (int)$doc['id'] ?>">
            <input type="hidden" name="void_reason" value="">
            <button type="submit" class="btn btn-sm btn-outline-warning">Void</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
