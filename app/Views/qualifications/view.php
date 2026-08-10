<?php
use App\Models\Qualification;
function qvd($d) {
    return (!$d || $d === '0000-00-00') ? '—' : e(date('d/m/Y', strtotime($d)));
}
$statusClass = [
    'not_started' => 'qd-status-missing',
    'received' => 'qd-status-partial',
    'verified' => 'qd-status-complete',
    'overdue' => 'qd-status-missing',
    'na' => 'qd-status-na',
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
$activelyReturned = !empty($activelyReturned);
$missingDetails = $missingDetails ?? [];
$returnedCorrectionItems = $returnedCorrectionItems ?? [];
$documentsByItem = $documentsByItem ?? [];
$completeCount = 0;
$evidenceGapCount = 0;
foreach ($checklist as $it) {
    if (!(int)($it['is_required'] ?? 1) || ($it['item_code'] ?? '') === 'rp_approval') {
        continue;
    }
    $st = (string)($it['status'] ?? '');
    $docs = (int)($it['doc_count'] ?? 0);
    if ($st === 'na' || ($st === 'verified' && $docs > 0)) {
        $completeCount++;
    } elseif ($st === 'verified' && $docs < 1) {
        $evidenceGapCount++;
    }
}
$naCount = count(array_filter($checklist, static fn(array $it): bool => ($it['status'] ?? '') === 'na'));
$gapLabel = static function (string $missing): string {
    return match ($missing) {
        'document' => 'document is missing — upload evidence (or use N/A with a reason)',
        'na_rationale' => 'N/A rationale is missing',
        default => 'completion status is missing',
    };
};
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
  <div class="d-flex gap-2 flex-wrap">
    <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print / PDF</button>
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
<?php if ($isPendingRp && !$isVoid): ?>
<div class="alert alert-warning">
  <strong><i class="bi bi-lock-fill me-1"></i>Submitted pack locked.</strong>
  Staff can view but cannot change the header, checklist, evidence, licence reviews, agreements or submission while RP review is pending.
  <?php if (!empty($row['submitted_at'])): ?>
    <div class="small mt-1">Submitted <?= e($row['submitted_at']) ?> by <?= e($row['submitted_by_name'] ?? '—') ?> · submission version <?= (int)($row['submission_version'] ?? 0) ?></div>
  <?php endif; ?>
</div>
<?php endif; ?>
<?php if ($activelyReturned): ?>
<div class="alert alert-warning">
  <strong><i class="bi bi-arrow-return-left me-1"></i>Returned for correction.</strong>
  <?= nl2br(e($row['return_reason'] ?? 'Correction requested by RP.')) ?>
  <div class="small mt-1">Returned by <?= e($row['returned_by_name'] ?? 'RP') ?> at <?= e($row['returned_at'] ?? '—') ?> from submission version <?= (int)($row['return_submission_version'] ?? 0) ?>.</div>
  <?php if ($returnedCorrectionItems): ?>
  <div class="small mt-2"><strong>Named items:</strong> <?= e(implode(', ', array_column($returnedCorrectionItems, 'title'))) ?></div>
  <?php endif; ?>
</div>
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

<div class="form-card mb-3 qd-gap-summary">
  <div class="d-flex flex-wrap justify-content-between gap-2 align-items-center mb-2">
    <h5 class="mb-0">What is missing</h5>
    <div class="small text-muted">
      <span class="qd-status qd-status-complete"><i class="bi bi-check-circle"></i> <?= $completeCount ?> complete</span>
      <span class="qd-status qd-status-partial"><i class="bi bi-dash-circle"></i> <?= $naCount ?> N/A</span>
      <span class="qd-status qd-status-missing"><i class="bi bi-exclamation-circle"></i> <?= count($missingDetails) ?> required gaps</span>
      <?php if ($evidenceGapCount > 0): ?>
      <span class="qd-status qd-status-partial"><i class="bi bi-file-earmark-x"></i> <?= $evidenceGapCount ?> verified without file</span>
      <?php endif; ?>
    </div>
  </div>
  <?php if ($missingDetails): ?>
  <ul class="mb-0 ps-3">
    <?php foreach ($missingDetails as $gap): ?>
    <li><strong><?= e($gap['title']) ?></strong> — required <?= e($gapLabel((string)($gap['missing'] ?? 'status'))) ?>.</li>
    <?php endforeach; ?>
  </ul>
  <?php else: ?>
  <p class="mb-0 text-success"><i class="bi bi-check-circle me-1"></i>No required checklist status or document gaps remain.</p>
  <?php endif; ?>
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

    <div class="form-card mt-3 qd-checklist-card">
      <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
        <div>
          <h5 class="mb-1">Account-opening checklist</h5>
          <p class="small text-muted mb-0">N/A counts as complete without a document, but requires an auditable rationale.</p>
        </div>
        <?php if ($naCount > 0): ?><button type="button" class="btn btn-sm btn-outline-secondary flex-shrink-0" id="toggleNaRows">Hide N/A (<?= $naCount ?>)</button><?php endif; ?>
      </div>
      <?php if (empty($checklist)): ?>
        <p class="text-muted mb-0">Checklist not initialised yet. Save the qualification header again after applying migration 004.</p>
      <?php else: ?>
      <div class="qd-checklist" role="list">
        <div class="qd-checklist__head" aria-hidden="true">
          <span class="qd-checklist__col-item">Item</span>
          <span class="qd-checklist__col-status">Status</span>
          <span class="qd-checklist__col-docs">Docs</span>
          <?php if (!empty($canEdit)): ?><span class="qd-checklist__col-actions">Actions</span><?php endif; ?>
        </div>
        <?php foreach ($checklist as $it): ?>
          <?php
            $ist = (string)($it['status'] ?? 'not_started');
            $itemNext = \App\Models\Qualification::ITEM_TRANSITIONS[$ist] ?? [];
            $allowedItemStatuses = array_unique(array_merge([$ist], $itemNext));
            $itemDocs = $documentsByItem[(int)$it['id']] ?? [];
            $activeItemDocs = array_values(array_filter($itemDocs, static fn(array $d): bool => ($d['status'] ?? 'active') === 'active'));
            $otherItemDocs = array_values(array_filter($itemDocs, static fn(array $d): bool => ($d['status'] ?? 'active') !== 'active'));
            $showItemEdit = !empty($canEdit) && ($it['item_code'] ?? '') !== 'rp_approval';
          ?>
          <div class="qd-checklist__row <?= $ist === 'na' ? 'qd-row-na' : '' ?>" role="listitem" data-item-status="<?= e($ist) ?>">
            <div class="qd-checklist__col-item">
              <div class="qd-checklist__title-row">
                <strong class="qd-checklist__title"><?= e($it['title']) ?></strong>
                <?php if ((int)$it['is_required']): ?><span class="badge bg-light text-dark border">Required</span><?php endif; ?>
              </div>
              <?php if (!empty($it['description'])): ?>
                <div class="qd-checklist__desc"><?= e($it['description']) ?></div>
              <?php endif; ?>
              <?php if (!empty($it['status_changed_at']) || !empty($it['notes']) || !empty($it['na_reason'])): ?>
                <div class="qd-checklist__meta">
                  <?php if (!empty($it['status_changed_at'])): ?><span>Changed <?= e($it['status_changed_at']) ?></span><?php endif; ?>
                  <?php if ($it['notes']): ?><span><?= e($it['notes']) ?></span><?php endif; ?>
                  <?php if (!empty($it['na_reason'])): ?><span><strong><?= $ist === 'na' ? 'N/A rationale' : 'Previous N/A' ?>:</strong> <?= e($it['na_reason']) ?></span><?php endif; ?>
                </div>
              <?php endif; ?>
              <div class="qd-item-docs" data-checklist-item-docs="<?= (int)$it['id'] ?>">
                <?php if ($ist === 'na'): ?>
                  <div class="qd-item-docs__empty"><i class="bi bi-dash-circle me-1"></i>N/A — document not required</div>
                <?php elseif ($activeItemDocs): ?>
                  <ul class="list-unstyled mb-0 qd-item-docs__list">
                    <?php foreach ($activeItemDocs as $doc): ?>
                      <?php
                        $docLabel = (string)($doc['original_filename'] ?: ($doc['title'] ?: 'Open document'));
                        $docTitle = (string)($doc['title'] ?? '');
                      ?>
                      <li class="qd-item-docs__row">
                        <i class="bi bi-paperclip" aria-hidden="true"></i>
                        <a aria-label="<?= e($docLabel) ?>" href="<?= e(fileUrl($doc['file_path'] ?? '')) ?>" target="_blank" rel="noopener" title="<?= e($docLabel) ?>"><?= e($docLabel) ?></a>
                        <?php if ($docTitle !== '' && $docTitle !== $docLabel): ?>
                          <span class="qd-item-docs__kind"><?= e($docTitle) ?></span>
                        <?php endif; ?>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                <?php else: ?>
                  <div class="qd-item-docs__empty">No document attached yet<?= (int)$it['is_required'] ? ' (required before submit)' : '' ?>.</div>
                <?php endif; ?>
                <?php if ($otherItemDocs): ?>
                  <details class="qd-item-docs__history">
                    <summary>Earlier versions (<?= count($otherItemDocs) ?>)</summary>
                    <ul class="mb-0">
                      <?php foreach ($otherItemDocs as $doc): ?>
                      <li>
                        <a href="<?= e(fileUrl($doc['file_path'] ?? '')) ?>" target="_blank" rel="noopener"><?= e($doc['original_filename'] ?: ($doc['title'] ?: 'Document')) ?></a>
                        <span class="text-muted">(<?= e(($docStatuses ?? \App\Models\Qualification::DOC_STATUSES)[$doc['status'] ?? ''] ?? ($doc['status'] ?? '')) ?>)</span>
                      </li>
                      <?php endforeach; ?>
                    </ul>
                  </details>
                <?php endif; ?>
              </div>
            </div>
            <div class="qd-checklist__col-status">
              <span class="qd-status <?= e($statusClass[$ist] ?? 'qd-status-missing') ?>"><i class="bi <?= $ist === 'verified' || $ist === 'na' ? 'bi-check-circle' : 'bi-exclamation-circle' ?>"></i> <?= e($itemStatuses[$it['status']] ?? $it['status']) ?></span>
            </div>
            <div class="qd-checklist__col-docs">
              <span class="qd-checklist__doc-count"><?= $ist === 'na' ? 'N/A' : (int)($it['doc_count'] ?? 0) ?></span>
            </div>
            <?php if (!empty($canEdit)): ?>
            <div class="qd-checklist__col-actions">
              <?php if ($showItemEdit): ?>
                <div class="qd-check-chips" role="group" aria-label="Checklist answer">
                  <?php
                    $chipMap = [
                      'received' => ['label' => 'Received', 'class' => 'qd-chip qd-chip--received'],
                      'verified' => ['label' => 'Yes', 'class' => 'qd-chip qd-chip--yes'],
                      'na' => ['label' => 'N/A', 'class' => 'qd-chip qd-chip--na'],
                      'not_started' => ['label' => 'Reset', 'class' => 'qd-chip qd-chip--pending'],
                    ];
                    foreach ($itemNext as $to):
                      if (!isset($chipMap[$to])) continue;
                      $chip = $chipMap[$to];
                      $active = $ist === $to;
                  ?>
                  <form method="POST" class="d-inline" <?= $to === 'na' ? 'onsubmit="var r=prompt(\'Why is this item not applicable? A rationale is required.\'); if(!r||!r.trim()){return false;} this.querySelector(\'[name=na_reason]\').value=r.trim();"' : '' ?>>
                    <?php csrfField(); ?>
                    <input type="hidden" name="qd_action" value="advance_item">
                    <input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>">
                    <input type="hidden" name="advance_status" value="<?= e($to) ?>">
                    <input type="hidden" name="na_reason" value="">
                    <button aria-label="Mark as <?= e($chip['label']) ?>" type="submit" class="<?= e($chip['class']) ?><?= $active ? ' is-active' : '' ?>" title="Mark as <?= e($chip['label']) ?>"><?= e($chip['label']) ?></button>
                  </form>
                  <?php endforeach; ?>
                  <?php if ($ist === 'verified'): ?>
                  <span class="qd-chip qd-chip--yes is-active" title="Verified">Yes</span>
                  <?php elseif ($ist === 'na' && !in_array('na', $itemNext, true)): ?>
                  <span class="qd-chip qd-chip--na is-active">N/A</span>
                  <?php endif; ?>
                  <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#item-<?= (int)$it['id'] ?>">Notes</button>
                </div>
              <?php endif; ?>
            </div>
            <?php endif; ?>
            <?php if ($showItemEdit): ?>
            <div class="collapse qd-checklist__notes" id="item-<?= (int)$it['id'] ?>">
              <form method="POST" class="qd-checklist__notes-form">
                <?php csrfField(); ?>
                <input type="hidden" name="qd_action" value="update_item">
                <input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>">
                <div class="row g-2 align-items-end">
                  <div class="col-sm-6 col-lg-3">
                    <label class="form-label small">Status</label>
                    <select name="status" class="form-select form-select-sm">
                      <?php foreach ($allowedItemStatuses as $k): if ($k === 'overdue' && $ist !== 'overdue') continue; ?>
                      <option value="<?= e($k) ?>" <?= $ist === $k ? 'selected' : '' ?>><?= e($itemStatuses[$k] ?? $k) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-sm-6 col-lg-3">
                    <label class="form-label small">Due</label>
                    <input type="date" name="due_date" class="form-control form-control-sm" value="<?= e(substr($it['due_date'] ?? '', 0, 10)) ?>">
                  </div>
                  <div class="col-sm-6 col-lg-3">
                    <label class="form-label small">Notes</label>
                    <input name="notes" class="form-control form-control-sm" value="<?= e($it['notes'] ?? '') ?>">
                  </div>
                  <div class="col-sm-6 col-lg-3">
                    <label class="form-label small">N/A rationale</label>
                    <input name="na_reason" class="form-control form-control-sm" value="<?= e($it['na_reason'] ?? '') ?>" placeholder="Required when N/A">
                  </div>
                  <div class="col-12 col-lg-auto ms-lg-auto">
                    <button class="btn btn-sm btn-primary">Save item</button>
                  </div>
                </div>
              </form>
            </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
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
        <div class="mb-2">
          <label class="form-label">File *</label>
          <?php
            $saName = 'evidence_file';
            $saId = 'qd_evidence_file';
            $saRequired = true;
            $saAccept = '.pdf,.jpg,.jpeg,.png,.gif,.webp,.doc,.docx,.xls,.xlsx';
            $saAriaLabel = 'Qualification evidence file';
            require __DIR__ . '/../partials/smart_attachment.php';
          ?>
        </div>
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
        <div class="mb-2">
          <label class="form-label">Evidence (optional)</label>
          <?php
            $saName = 'licence_evidence';
            $saId = 'qd_licence_evidence';
            $saRequired = false;
            $saAccept = '.pdf,.jpg,.jpeg,.png,.gif,.webp,.doc,.docx,.xls,.xlsx';
            $saAriaLabel = 'Licence review evidence';
            require __DIR__ . '/../partials/smart_attachment.php';
          ?>
        </div>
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
    <div class="form-card qd-rp-panel">
      <h5 class="qd-rp-panel__title">RP approval</h5>
      <?php if ($canRpApprove): ?>
      <div class="qd-rp-panel__return mb-3">
        <h6 class="mb-1">Return for correction</h6>
        <p class="small text-muted mb-2">Unlocks the pack for staff. A reason is mandatory; named checklist items are optional.</p>
        <form method="POST">
          <?php csrfField(); ?>
          <input type="hidden" name="qd_action" value="rp_return">
          <div class="mb-2">
            <label class="form-label">Return reason *</label>
            <textarea name="return_reason" class="form-control" rows="2" required></textarea>
          </div>
          <details class="mb-2">
            <summary class="small">Name checklist items needing correction</summary>
            <div class="row g-1 mt-1">
              <?php foreach ($checklist as $it): if (($it['item_code'] ?? '') === 'rp_approval') continue; ?>
              <div class="col-md-6">
                <label class="form-check small">
                  <input class="form-check-input" type="checkbox" name="return_item_ids[]" value="<?= (int)$it['id'] ?>">
                  <span class="form-check-label"><?= e($it['title']) ?></span>
                </label>
              </div>
              <?php endforeach; ?>
            </div>
          </details>
          <button class="btn btn-outline-warning" onclick="return confirm('Return this dossier and unlock it for correction?')">Return for correction</button>
        </form>
      </div>
      <?php endif; ?>
      <?php if ($canRpApprove && $hasActiveApprovalProfile): ?>
      <p class="small text-muted qd-rp-panel__intro">Password re-authentication and an active approval signature profile are required. Approving also sets the partner approval flag for TradeGate.</p>
      <?php if (!empty($missing)): ?>
        <div class="alert alert-danger small">Cannot approve yet — incomplete items remain.</div>
      <?php endif; ?>
      <form method="POST" id="qdRpDecisionForm" class="qd-rp-panel__form">
        <?php csrfField(); ?>
        <input type="hidden" name="qd_action" value="rp_approve">
        <div class="mb-3">
          <label class="form-label">Decision *</label>
          <select name="decision" id="qdRpDecision" class="form-select" required>
            <option value="">— Select —</option>
            <option value="approved">Approve — full approval</option>
            <option value="conditional">Conditional — partial / temporary approval</option>
            <option value="rejected">Rejected</option>
            <option value="suspended">Suspended</option>
          </select>
          <div class="form-text">
            <strong>Approve</strong> = full approval.
            <strong>Conditional</strong> = partial / temporary (conditions required).
            Reject and Suspend are unchanged.
          </div>
        </div>
        <div class="mb-3" id="qdRpConditionsWrap" hidden>
          <label class="form-label">Conditions *</label>
          <textarea name="rp_conditions" id="qdRpConditions" class="form-control" rows="2" placeholder="State the partial / temporary approval conditions"></textarea>
          <label class="form-label mt-2">Optional review / expiry date</label>
          <input type="date" name="condition_review_date" id="qdRpConditionDate" class="form-control" min="<?= e(date('Y-m-d')) ?>">
          <div class="form-text">Stored in RP notes and, when set, updates the existing review due date.</div>
        </div>
        <div class="mb-3"><label class="form-label">RP notes</label><textarea name="rp_notes" class="form-control" rows="3"></textarea></div>
        <?php require __DIR__ . '/../partials/esign_fields.php'; ?>
        <div class="qd-rp-panel__actions">
          <button class="btn btn-success" <?= !empty($missing) ? 'disabled' : '' ?>>Record RP decision</button>
        </div>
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

<div class="form-card mt-3 qd-doc-register">
  <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
      <h5 class="mb-1">All documents (register)</h5>
      <p class="small text-muted mb-0">Full-width evidence register. Open a file to review. Supersede opens e-sign only when you need it.</p>
    </div>
    <span class="badge bg-light text-dark border align-self-center"><?= count($documents) ?> file<?= count($documents) === 1 ? '' : 's' ?></span>
  </div>

  <?php if (empty($documents)): ?>
    <p class="text-muted mb-0 py-3 text-center">No documents uploaded yet.</p>
  <?php else: ?>
    <ul class="list-unstyled qd-doc-register__list mb-0">
      <?php foreach ($documents as $doc): ?>
        <?php
          $dst = (string)($doc['status'] ?? 'active');
          $docId = (int)$doc['id'];
          $fileLabel = (string)($doc['original_filename'] ?: ($doc['title'] ?: 'Download'));
          $title = (string)($doc['title'] ?: $fileLabel);
        ?>
        <li class="qd-doc-register__item">
          <div class="qd-doc-register__main">
            <div class="qd-doc-register__meta">
              <div class="qd-doc-register__title">
                <i class="bi bi-file-earmark-text me-2 text-muted" aria-hidden="true"></i>
                <span class="fw-semibold"><?= e($title) ?></span>
                <span class="badge bg-light text-dark border ms-2"><?= e(($docStatuses ?? \App\Models\Qualification::DOC_STATUSES)[$dst] ?? $dst) ?></span>
              </div>
              <div class="qd-doc-register__sub small text-muted">
                <span><?= e($doc['checklist_title'] ?? 'Unlinked') ?></span>
                <span class="mx-1" aria-hidden="true">·</span>
                <span><?= e($doc['uploaded_by_name'] ?: '—') ?></span>
              </div>
              <a class="qd-doc-register__file small" href="<?= e(fileUrl($doc['file_path'])) ?>" target="_blank" rel="noopener">
                <i class="bi bi-box-arrow-up-right me-1"></i><?= e($fileLabel) ?>
              </a>
            </div>
            <div class="qd-doc-register__actions">
              <a class="btn btn-sm btn-outline-primary" href="<?= e(fileUrl($doc['file_path'])) ?>" target="_blank" rel="noopener">Open</a>
              <?php if (!empty($canEdit) && $dst === 'active'): ?>
              <button type="button"
                      class="btn btn-sm btn-outline-dark"
                      data-bs-toggle="collapse"
                      data-bs-target="#qd-doc-supersede-<?= $docId ?>"
                      aria-expanded="false"
                      aria-controls="qd-doc-supersede-<?= $docId ?>">
                Supersede
              </button>
              <?php endif; ?>
              <?php if (!empty($canEdit) && !empty($canVoid) && $dst === 'active'): ?>
              <form method="POST" class="d-inline"
                    onsubmit="var r=prompt('Void document?\nMandatory reason:'); if(!r||!r.trim()){alert('Reason required');return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;">
                <?php csrfField(); ?>
                <input type="hidden" name="qd_action" value="void_doc">
                <input type="hidden" name="doc_id" value="<?= $docId ?>">
                <input type="hidden" name="void_reason" value="">
                <button type="submit" class="btn btn-sm btn-outline-warning">Void</button>
              </form>
              <?php endif; ?>
            </div>
          </div>
          <?php if (!empty($canEdit) && $dst === 'active'): ?>
          <div class="collapse qd-doc-register__panel" id="qd-doc-supersede-<?= $docId ?>">
            <form method="POST" class="qd-doc-register__esign">
              <?php csrfField(); ?>
              <input type="hidden" name="qd_action" value="advance_doc">
              <input type="hidden" name="doc_id" value="<?= $docId ?>">
              <input type="hidden" name="advance_status" value="superseded">
              <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <strong class="small mb-0">Supersede with e-sign</strong>
                <span class="small text-muted">Marks this file superseded after signature verification</span>
              </div>
              <?php
                $esignSignatures = $esignSignatures ?? [];
                require __DIR__ . '/../partials/esign_fields.php';
              ?>
              <div class="d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-sm btn-dark">Confirm supersede</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#qd-doc-supersede-<?= $docId ?>">Cancel</button>
              </div>
            </form>
          </div>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</div>

<script>
(function () {
  var button = document.getElementById('toggleNaRows');
  if (button) {
    var hidden = false;
    button.addEventListener('click', function () {
      hidden = !hidden;
      document.querySelectorAll('.qd-row-na').forEach(function (row) { row.hidden = hidden; });
      button.textContent = (hidden ? 'Show' : 'Hide') + ' N/A items (<?= $naCount ?>)';
    });
  }

  document.querySelectorAll('select[name="status"]').forEach(function (select) {
    var form = select.closest('form');
    var rationale = form ? form.querySelector('input[name="na_reason"]') : null;
    function syncRequired() {
      if (rationale) rationale.required = select.value === 'na';
    }
    select.addEventListener('change', syncRequired);
    syncRequired();
  });

  var decision = document.getElementById('qdRpDecision');
  var condWrap = document.getElementById('qdRpConditionsWrap');
  var condField = document.getElementById('qdRpConditions');
  function syncConditional() {
    if (!decision || !condWrap || !condField) return;
    var isCond = decision.value === 'conditional';
    condWrap.hidden = !isCond;
    condField.required = isCond;
  }
  if (decision) {
    decision.addEventListener('change', syncConditional);
    syncConditional();
  }
})();
</script>
