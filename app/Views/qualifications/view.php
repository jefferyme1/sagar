<?php
use App\Models\Qualification;
function qvd($d) {
    return (!$d || $d === '0000-00-00') ? '—' : e(date('d/m/Y', strtotime($d)));
}
$statusBadge = [
    'not_started' => 'secondary',
    'received' => 'info',
    'verified' => 'success',
    'overdue' => 'danger',
    'na' => 'dark',
];
$dossier = $row['dossier_status'] ?? ($dossierStatus ?? 'draft');
$pct = (int)($row['dossier_complete_pct'] ?? 0);
$isVoid = !empty($isVoid) || (($row['status'] ?? 'active') === 'void');
$canRpApprove = !empty($canRpApprove);
$hasActiveApprovalProfile = !empty($hasActiveApprovalProfile);
$qualificationDecisionDisplay = $qualificationDecisionDisplay
    ?? (in_array($dossier, ['draft', 'in_progress', 'under_review'], true) ? 'Not submitted' : (string)($row['approval_decision'] ?? '—'));
$preSubmit = in_array($dossier, ['draft', 'in_progress', 'under_review'], true);
$isPendingRp = $dossier === 'pending_rp';
$isCompletedDecision = in_array($dossier, ['approved', 'conditional', 'rejected', 'suspended'], true);
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><?= e($row['qualification_number']) ?><?php if ($isVoid): ?> <span class="badge bg-secondary">Void</span><?php endif; ?></h1>
    <p class="text-muted mb-0">
      <?= e($row['customer_name'] ?: ($row['company_name'] ?: '—')) ?>
      · <?= e(Qualification::TYPES[$row['party_type']] ?? $row['party_type']) ?>
      · <?= e($dossierLabels[$dossier] ?? $dossier) ?>
      · <?= (int)$pct ?>% complete
    </p>
  </div>
  <div class="d-flex gap-2">
    <?php if (!$isVoid): ?>
      <?php if (!empty($canEdit)): ?>
      <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/qualification/<?= (int)$id ?>/edit">Edit header</a>
      <?php endif; ?>
      <?php
      $moduleSlug = 'qualifications';
      $recordId = (int)$id;
      $recordLabel = $row['qualification_number'] ?? ('qualification #' . $id);
      $voidButtonRequiredAction = 'void';
      require __DIR__ . '/../partials/void_button.php';
      ?>
    <?php endif; ?>
    <a class="btn btn-outline-primary" href="<?= \App\Core\Url::base() ?>/qualification">List</a>
  </div>
</div>
<?php if ($isVoid): ?>
<div class="alert alert-secondary">Voided<?= !empty($row['void_reason']) ? ': ' . e($row['void_reason']) : '' ?>. Retained for audit. Documents and checklist are locked.</div>
<?php endif; ?>

<div class="alert alert-info">
  <strong>Partner Qualification Dossier:</strong> complete each checklist item, upload evidence, record licence reviews, then submit for RP approval before trade.
  TradeGate blocks sales/procurement until the dossier is <em>approved</em> or <em>conditionally approved</em>.
</div>

<div class="row g-3 mb-3">
  <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= (int)$pct ?>%</div><div class="stat-label">Dossier complete</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= e($qualificationDecisionDisplay) ?></div><div class="stat-label">Decision</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= e($row['risk_rating']) ?></div><div class="stat-label">Risk</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= qvd($row['next_licence_review_date'] ?? null) ?></div><div class="stat-label">Next licence review</div></div></div>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="form-card">
      <h5 class="mb-3">Summary</h5>
      <dl class="row mb-0">
        <dt class="col-sm-4">Licence / GDP check</dt><dd class="col-sm-8"><?= nl2br(e($row['licence_check'] ?: '—')) ?></dd>
        <dt class="col-sm-4">Questionnaire</dt><dd class="col-sm-8"><?= nl2br(e($row['questionnaire'] ?: '—')) ?></dd>
        <dt class="col-sm-4">Risk assessment</dt><dd class="col-sm-8"><?= nl2br(e($row['risk_assessment'] ?: '—')) ?></dd>
        <dt class="col-sm-4">Technical agreement</dt>
        <dd class="col-sm-8">
          <?php if (!empty($row['agreement_number'])): ?>
            <a href="<?= \App\Core\Url::base() ?>/technical-agreement/<?= (int)$row['technical_agreement_id'] ?>"><?= e($row['agreement_number']) ?></a>
          <?php else: ?>—<?php endif; ?>
        </dd>
        <dt class="col-sm-4">RP approval</dt>
        <dd class="col-sm-8"><?= e($row['rp_approved_by_name'] ?: '—') ?> on <?= qvd($row['rp_approval_date']) ?></dd>
        <dt class="col-sm-4">Review due</dt><dd class="col-sm-8"><?= qvd($row['review_due_date']) ?></dd>
        <dt class="col-sm-4">Notes</dt><dd class="col-sm-8"><?= nl2br(e($row['notes'] ?: '—')) ?></dd>
      </dl>
    </div>

    <div class="form-card mt-3">
      <h5 class="mb-3">Account-opening checklist</h5>
      <?php if (empty($checklist)): ?>
        <p class="text-muted mb-0">Checklist not initialised yet. Save the qualification header again after applying migration 004.</p>
      <?php else: ?>
      <div class="table-responsive">
        <table class="table table-sm align-middle" style="font-size:.83rem">
          <thead><tr><th>Item</th><th>Status</th><th>Docs</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($checklist as $it): ?>
            <?php
              $ist = (string)($it['status'] ?? 'not_started');
              $itemNext = \App\Models\Qualification::ITEM_TRANSITIONS[$ist] ?? [];
              $allowedItemStatuses = array_unique(array_merge([$ist], $itemNext));
            ?>
            <tr>
              <td>
                <strong><?= e($it['title']) ?></strong>
                <?php if ((int)$it['is_required']): ?><span class="badge bg-light text-dark border ms-1">Required</span><?php endif; ?>
                <div class="small text-muted"><?= e($it['description'] ?: '') ?></div>
                <?php if ($it['notes']): ?><div class="small mt-1"><?= e($it['notes']) ?></div><?php endif; ?>
                <?php if (!empty($it['status_changed_at'])): ?><div class="small text-muted">Changed <?= e($it['status_changed_at']) ?></div><?php endif; ?>
              </td>
              <td><span class="badge bg-<?= $statusBadge[$it['status']] ?? 'secondary' ?>"><?= e($itemStatuses[$it['status']] ?? $it['status']) ?></span></td>
              <td><?= (int)($it['doc_count'] ?? 0) ?></td>
              <td class="text-nowrap">
                <?php if (!empty($canEdit) && ($it['item_code'] ?? '') !== 'rp_approval'): ?>
                <?php foreach ($itemNext as $to): ?>
                <form method="POST" class="d-inline">
                  <?php csrfField(); ?>
                  <input type="hidden" name="qd_action" value="advance_item">
                  <input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>">
                  <input type="hidden" name="advance_status" value="<?= e($to) ?>">
                  <button type="submit" class="btn btn-sm btn-outline-primary" title="→ <?= e($itemStatuses[$to] ?? $to) ?>">→ <?= e($itemStatuses[$to] ?? $to) ?></button>
                </form>
                <?php endforeach; ?>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#item-<?= (int)$it['id'] ?>">Notes</button>
                <?php endif; ?>
              </td>
            </tr>
            <?php if (!empty($canEdit) && ($it['item_code'] ?? '') !== 'rp_approval'): ?>
            <tr class="collapse" id="item-<?= (int)$it['id'] ?>">
              <td colspan="4" class="bg-light">
                <form method="POST" class="row g-2 align-items-end">
                  <?php csrfField(); ?>
                  <input type="hidden" name="qd_action" value="update_item">
                  <input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>">
                  <div class="col-md-3">
                    <label class="form-label small">Status</label>
                    <select name="status" class="form-select form-select-sm">
                      <?php foreach ($allowedItemStatuses as $k): if ($k === 'overdue' && $ist !== 'overdue') continue; ?>
                      <option value="<?= e($k) ?>" <?= $ist === $k ? 'selected' : '' ?>><?= e($itemStatuses[$k] ?? $k) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <div class="form-text">One legal step only.</div>
                  </div>
                  <div class="col-md-3">
                    <label class="form-label small">Due</label>
                    <input type="date" name="due_date" class="form-control form-control-sm" value="<?= e(substr($it['due_date'] ?? '', 0, 10)) ?>">
                  </div>
                  <div class="col-md-4">
                    <label class="form-label small">Notes</label>
                    <input name="notes" class="form-control form-control-sm" value="<?= e($it['notes'] ?? '') ?>">
                  </div>
                  <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Save</button></div>
                </form>
              </td>
            </tr>
            <?php endif; ?>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>

    <div class="form-card mt-3">
      <h5 class="mb-3">Documents</h5>
      <p class="small text-muted">Path: active→superseded (e-sign). Void uses SoftLifecycle.</p>
      <table class="table table-sm" style="font-size:.83rem">
        <thead><tr><th>Title</th><th>Checklist</th><th>Status</th><th>By</th><th>File</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($documents as $doc): ?>
          <?php $dst = (string)($doc['status'] ?? 'active'); ?>
          <tr>
            <td><?= e($doc['title']) ?></td>
            <td><?= e($doc['checklist_title'] ?? '—') ?></td>
            <td><?= e(($docStatuses ?? \App\Models\Qualification::DOC_STATUSES)[$dst] ?? $dst) ?></td>
            <td><?= e($doc['uploaded_by_name'] ?: '—') ?></td>
            <td><a href="<?= e(fileUrl($doc['file_path'])) ?>" target="_blank"><?= e($doc['original_filename'] ?: 'Download') ?></a></td>
            <td class="text-nowrap">
              <?php if (!empty($canEdit) && $dst === 'active'): ?>
              <form method="POST" class="border rounded p-2 mb-1">
                <?php csrfField(); ?>
                <input type="hidden" name="qd_action" value="advance_doc">
                <input type="hidden" name="doc_id" value="<?= (int)$doc['id'] ?>">
                <input type="hidden" name="advance_status" value="superseded">
                <p class="small mb-1">→ Superseded (e-sign)</p>
                <?php $esignSignatures = $esignSignatures ?? []; require __DIR__ . '/../partials/esign_fields.php'; ?>
                <button class="btn btn-sm btn-outline-dark w-100">Supersede</button>
              </form>
              <?php endif; ?>
              <?php if (!empty($canVoid) && $dst === 'active'): ?>
              <form method="POST" onsubmit="var r=prompt('Void document?\nMandatory reason:'); if(!r||!r.trim()){alert('Reason required');return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;">
                <?php csrfField(); ?>
                <input type="hidden" name="qd_action" value="void_doc">
                <input type="hidden" name="doc_id" value="<?= (int)$doc['id'] ?>">
                <input type="hidden" name="void_reason" value="">
                <button type="submit" class="btn btn-sm btn-outline-warning">Void</button>
              </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($documents)): ?><tr><td colspan="6" class="text-muted">No documents uploaded yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>

    <div class="form-card mt-3">
      <h5 class="mb-3">Licence reviews</h5>
      <table class="table table-sm" style="font-size:.83rem">
        <thead><tr><th>Date</th><th>Type</th><th>Outcome</th><th>Licence</th><th>By</th></tr></thead>
        <tbody>
        <?php foreach ($licenceReviews as $lr): ?>
          <tr>
            <td><?= qvd($lr['review_date']) ?></td>
            <td><?= e($lr['review_type']) ?></td>
            <td><?= e($lr['outcome']) ?></td>
            <td><?= e($lr['licence_number'] ?: '—') ?> <?= $lr['licence_expiry'] ? '(exp ' . qvd($lr['licence_expiry']) . ')' : '' ?></td>
            <td><?= e($lr['reviewed_by_name'] ?: '—') ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($licenceReviews)): ?><tr><td colspan="5" class="text-muted">No licence reviews yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="col-lg-5">
    <?php if (!empty($canEdit)): ?>
    <div class="form-card mb-3">
      <h5>Upload evidence</h5>
      <form method="POST" enctype="multipart/form-data">
        <?php csrfField(); ?>
        <input type="hidden" name="qd_action" value="upload_doc">
        <div class="mb-2">
          <label class="form-label">Checklist item</label>
          <select name="checklist_item_id" class="form-select" required>
            <option value="">— Select —</option>
            <?php foreach ($checklist as $it): if (($it['item_code'] ?? '') === 'rp_approval') continue; ?>
            <option value="<?= (int)$it['id'] ?>"><?= e($it['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-2"><label class="form-label">Title</label><input name="title" class="form-control" placeholder="e.g. WDA copy"></div>
        <div class="mb-2"><label class="form-label">File *</label><input type="file" name="evidence_file" class="form-control" required></div>
        <div class="mb-2"><label class="form-label">Notes</label><input name="notes" class="form-control"></div>
        <button class="btn btn-primary">Upload</button>
      </form>
    </div>

    <div class="form-card mb-3">
      <h5>Licence review</h5>
      <form method="POST" enctype="multipart/form-data">
        <?php csrfField(); ?>
        <input type="hidden" name="qd_action" value="licence_review">
        <div class="mb-2"><label class="form-label">Review date *</label><input type="date" name="review_date" class="form-control" value="<?= e(date('Y-m-d')) ?>" required></div>
        <div class="mb-2">
          <label class="form-label">Type</label>
          <select name="review_type" class="form-select">
            <option value="monthly_licence">Monthly licence check</option>
            <option value="annual">Annual</option>
            <option value="requalification">Requalification</option>
            <option value="ad_hoc">Ad hoc</option>
          </select>
        </div>
        <div class="mb-2"><label class="form-label">Licence number</label><input name="licence_number" class="form-control"></div>
        <div class="mb-2"><label class="form-label">Licence expiry</label><input type="date" name="licence_expiry" class="form-control"></div>
        <div class="mb-2">
          <label class="form-label">Outcome</label>
          <select name="outcome" class="form-select">
            <option value="satisfactory">Satisfactory</option>
            <option value="concern">Concern</option>
            <option value="expired">Expired</option>
            <option value="suspended">Suspended</option>
          </select>
        </div>
        <div class="mb-2"><label class="form-label">Evidence (optional)</label><input type="file" name="licence_evidence" class="form-control"></div>
        <div class="mb-2"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2"></textarea></div>
        <button class="btn btn-outline-primary">Record review</button>
      </form>
    </div>

    <div class="form-card mb-3">
      <h5>Link technical agreement</h5>
      <form method="POST">
        <?php csrfField(); ?>
        <input type="hidden" name="qd_action" value="link_ta">
        <select name="technical_agreement_id" class="form-select mb-2">
          <option value="">— None —</option>
          <?php foreach ($agreements as $ta): ?>
          <option value="<?= (int)$ta['id'] ?>" <?= (int)($row['technical_agreement_id'] ?? 0) === (int)$ta['id'] ? 'selected' : '' ?>>
            <?= e($ta['agreement_number'] . ' — ' . ($ta['party_name'] ?? '')) ?>
          </option>
          <?php endforeach; ?>
        </select>
        <button class="btn btn-outline-secondary">Save link</button>
      </form>
    </div>

    <?php if (!in_array($dossier, ['approved', 'conditional', 'rejected', 'suspended'], true)): ?>
    <div class="form-card mb-3">
      <h5>Submit to RP</h5>
      <?php if ($preSubmit): ?>
        <p class="small text-muted mb-2">Dossier status: <strong><?= e($dossierLabels[$dossier] ?? $dossier) ?></strong>. Decision: <strong>Not submitted</strong>. Complete required checklist items, then submit for RP approval.</p>
      <?php elseif ($isPendingRp): ?>
        <p class="small text-muted mb-2">This dossier is awaiting RP approval.</p>
      <?php endif; ?>
      <?php if (!empty($missing)): ?>
        <div class="alert alert-warning small">Still incomplete:<ul class="mb-0"><?php foreach ($missing as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul></div>
      <?php endif; ?>
      <?php if ($preSubmit || $dossier === 'pending_rp'): ?>
      <form method="POST" onsubmit="return confirm('Submit this dossier for RP approval?');">
        <?php csrfField(); ?>
        <input type="hidden" name="qd_action" value="submit_rp">
        <button class="btn btn-warning" <?= !empty($missing) || $isPendingRp ? 'disabled' : '' ?>><?= $isPendingRp ? 'Already submitted for RP approval' : 'Submit for RP approval' ?></button>
      </form>
      <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>

    <?php if ($isPendingRp && !$isVoid): ?>
    <div class="form-card">
      <h5>RP approval</h5>
      <?php if ($canRpApprove && $hasActiveApprovalProfile): ?>
      <p class="small text-muted">Awaiting RP approval. Password re-authentication and an active approval signature profile are required. Approving also sets the customer/supplier approval flag for TradeGate.</p>
      <?php if (!empty($missing)): ?>
        <div class="alert alert-danger small">Cannot approve yet — incomplete items remain.</div>
      <?php endif; ?>
      <form method="POST">
        <?php csrfField(); ?>
        <input type="hidden" name="qd_action" value="rp_approve">
        <div class="mb-2">
          <label class="form-label">Decision *</label>
          <select name="decision" class="form-select" required>
            <option value="">— Select —</option>
            <option value="approved">Approved</option>
            <option value="conditional">Conditional</option>
            <option value="rejected">Rejected</option>
            <option value="suspended">Suspended</option>
          </select>
        </div>
        <div class="mb-2"><label class="form-label">RP notes</label><textarea name="rp_notes" class="form-control" rows="2"></textarea></div>
        <?php require __DIR__ . '/../partials/esign_fields.php'; ?>
        <button class="btn btn-success" <?= !empty($missing) ? 'disabled' : '' ?>>Record RP decision</button>
      </form>
      <?php elseif ($canRpApprove && !$hasActiveApprovalProfile): ?>
      <div class="alert alert-warning mb-0">
        <strong>Electronic signature profile required.</strong>
        <p class="small mb-2 mt-2">An active approval-purpose signature profile is required before you can record an RP decision. A forgotten phrase cannot be recovered — revoke the existing profile under Electronic Signatures, then create/re-enrol a new profile with a new confidential phrase.</p>
        <a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::base() ?>/electronic-signature">Open Electronic Signatures</a>
      </div>
      <?php else: ?>
      <div class="alert alert-secondary mb-0">
        <strong>Awaiting RP approval.</strong>
        <p class="small mb-0 mt-2">Approval must be completed by an authorised RP or a user with an active RP delegation. Admin or Deputy RP role alone is not sufficient.</p>
      </div>
      <?php endif; ?>
    </div>
    <?php elseif ($isCompletedDecision && !$isVoid): ?>
    <div class="form-card">
      <h5>RP decision (recorded)</h5>
      <dl class="row mb-0 small">
        <dt class="col-sm-4">Decision</dt>
        <dd class="col-sm-8"><?= e($qualificationDecisionDisplay) ?></dd>
        <dt class="col-sm-4">Signer</dt>
        <dd class="col-sm-8"><?= e($row['rp_approved_by_name'] ?: '—') ?></dd>
        <dt class="col-sm-4">Signed date</dt>
        <dd class="col-sm-8"><?= qvd($row['rp_approval_date']) ?></dd>
        <dt class="col-sm-4">Notes / conditions</dt>
        <dd class="col-sm-8"><?= nl2br(e($row['notes'] ?: '—')) ?></dd>
      </dl>
    </div>
    <?php endif; ?>
  </div>
</div>
