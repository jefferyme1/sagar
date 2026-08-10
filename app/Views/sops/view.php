<?php
function ukDateSOP(?string $d): string { if (!$d || $d==='0000-00-00') return '—'; try { return (new DateTime($d))->format('d/m/Y'); } catch(Exception $e){ return htmlspecialchars($d);} }
$statusBadge = [
    'draft' => '<span class="badge bg-secondary">Draft</span>',
    'under_review' => '<span class="badge bg-warning text-dark">Under Review</span>',
    'approved' => '<span class="badge bg-primary">Approved</span>',
    'effective' => '<span class="badge bg-success">Effective</span>',
    'superseded' => '<span class="badge bg-dark">Superseded</span>',
    'obsolete' => '<span class="badge bg-secondary">Obsolete / Archived</span>',
    'void' => '<span class="badge bg-danger">Void</span>',
];
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div>
        <h1><i class="bi bi-file-earmark-text me-2"></i><?= e($sop['sop_number']) ?> v<?= e($sop['version']) ?> <?= $statusBadge[$sop['status']] ?? '' ?></h1>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/sop">SOPs</a></li>
            <li class="breadcrumb-item active"><?= e($sop['sop_number']) ?> v<?= e($sop['version']) ?></li>
        </ol></nav>
        <p class="small text-muted mb-0 mt-1">Status: <strong>effective</strong> = current · <strong>superseded</strong> = replaced (keep forever) · <strong>obsolete</strong> = archived / withdrawn · void via SoftLifecycle.</p>
    </div>
    <div class="d-flex gap-2">
        <?php if (hasAccess('sops','edit') && !in_array($sop['status'],['superseded','obsolete','void'])): ?>
        <a href="<?= \App\Core\Url::base() ?>/sop/<?= $id ?>/edit" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <?php endif; ?>
        <a href="<?= \App\Core\Url::base() ?>/sop" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-8">
        <div class="form-card">
            <div class="section-heading">SOP Details</div>
            <div style="font-size:0.9rem;">
                <h5><?= e($sop['title']) ?></h5>
                <div class="row g-3 mt-2">
                    <div class="col-md-4"><strong>SOP Number:</strong> <?= e($sop['sop_number']) ?></div>
                    <div class="col-md-2"><strong>Version:</strong> <span class="badge bg-info"><?= e($sop['version']) ?></span></div>
                    <div class="col-md-3"><strong>Effective:</strong> <?= ukDateSOP($sop['effective_date']) ?></div>
                    <div class="col-md-3"><strong>Review Due:</strong> <?= ukDateSOP($sop['review_date']) ?></div>
                    <div class="col-md-4"><strong>Author:</strong> <?= e($sop['author'] ?? '—') ?></div>
                    <div class="col-md-4"><strong>Approved By:</strong> <?= e($sop['approved_by_name'] ?? '—') ?></div>
                    <div class="col-md-4"><strong>Site:</strong> <?= e($sop['site_name'] ?? $sop['applicable_site'] ?? '—') ?><?php if (!empty($sop['applicable_site'])): ?> <small class="text-muted">(<?= e($sop['applicable_site']) ?>)</small><?php endif; ?></div>
                    <div class="col-md-6"><strong>Roles:</strong> <?= e($sop['applicable_roles'] ?? '—') ?></div>
                    <div class="col-md-6"><strong>Status:</strong> <?= $statusBadge[$sop['status']] ?? e($sop['status']) ?></div>
                    <div class="col-12"><strong>Content hash:</strong>
                        <?php if (!empty($sop['content_hash'])): ?>
                        <code class="d-block p-2 bg-light rounded mt-1" style="font-size:0.75rem;word-break:break-all;"><?= e($sop['content_hash']) ?></code>
                        <?php else: ?> — <?php endif; ?>
                    </div>
                    <div class="col-12"><strong>Change History:</strong><div class="p-2 bg-light rounded mt-1" style="white-space:pre-wrap;"><?= e($sop['change_history'] ?: '—') ?></div></div>
                    <?php if (!empty($sop['why_change']) || !empty($sop['what_changed']) || !empty($sop['who_affected']) || !empty($sop['training_impact'])): ?>
                    <div class="col-12 mt-2"><strong>Revision change pack</strong>
                      <div class="row g-2 mt-1 small">
                        <div class="col-md-6"><em>Why:</em> <?= nl2br(e($sop['why_change'] ?: '—')) ?></div>
                        <div class="col-md-6"><em>What:</em> <?= nl2br(e($sop['what_changed'] ?: '—')) ?></div>
                        <div class="col-md-6"><em>Who affected:</em> <?= nl2br(e($sop['who_affected'] ?: '—')) ?></div>
                        <div class="col-md-3"><em>Scope:</em> <?= e(\App\Models\Sop::CHANGE_SCOPES[$sop['change_scope'] ?? ''] ?? ($sop['change_scope'] ?: '—')) ?></div>
                        <div class="col-md-3"><em>Linked CC:</em> <?= e($sop['linked_change_control_id'] ?: '—') ?></div>
                        <div class="col-12"><em>Training impact:</em> <?= nl2br(e($sop['training_impact'] ?: '—')) ?></div>
                      </div>
                    </div>
                    <?php endif; ?>
                    <div class="col-md-6"><strong>Critical (full e-sign):</strong> <?= !empty($sop['requires_full_esign']) ? 'Yes' : 'No (acknowledge OK)' ?></div>
                    <?php if (!empty($sop['file_path'])): ?>
                    <div class="col-12"><a href="<?= e(fileUrl($sop['file_path'])) ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-paperclip me-1"></i>View SOP File</a></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php if (!empty($history)): ?>
        <div class="form-card mt-3">
            <div class="section-heading">Version tree — <?= e($sop['sop_number']) ?></div>
            <div class="table-responsive">
                <table class="table table-sm" style="font-size:0.82rem;">
                    <thead><tr><th>Version</th><th>Title</th><th>Effective</th><th>Status</th><th>Hash</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($history as $h): ?>
                    <tr>
                        <td><span class="badge bg-info"><?= e($h['version']) ?></span></td>
                        <td><?= e($h['title']) ?></td>
                        <td><?= ukDateSOP($h['effective_date']) ?></td>
                        <td><span class="badge bg-secondary"><?= e($h['status']) ?></span></td>
                        <td><?php if (!empty($h['content_hash'])): ?><code style="font-size:0.68rem"><?= e(substr($h['content_hash'],0,10)) ?>…</code><?php else: ?>—<?php endif; ?></td>
                        <td><a href="<?= \App\Core\Url::base() ?>/sop/<?= $h['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <div class="form-card mt-3">
            <div class="section-heading">Attachments</div>
            <p class="small text-muted mb-2">Multiple SoftLifecycle attachments (controlled copy, redline, approval, training).</p>
            <ul class="list-unstyled small mb-3">
              <?php foreach (($attachments ?? []) as $att): ?>
              <li class="mb-2 border-bottom pb-2">
                <strong><?= e(\App\Models\SopAttachment::TYPES[$att['attachment_type']] ?? $att['attachment_type']) ?></strong>
                — <a href="<?= e(fileUrl($att['file_path'])) ?>" target="_blank"><?= e($att['original_name'] ?: basename($att['file_path'])) ?></a>
                <?php if (hasAccess('sops','void')): ?>
                <form method="POST" class="d-inline ms-2" onsubmit="return confirm('Void attachment?');">
                  <?php csrfField(); ?>
                  <input type="hidden" name="void_sop_attachment_id" value="<?= (int)$att['id'] ?>">
                  <input type="hidden" name="void_reason" value="Voided from SOP view">
                  <button class="btn btn-link btn-sm text-danger p-0">Void</button>
                </form>
                <?php endif; ?>
              </li>
              <?php endforeach; ?>
              <?php if (empty($attachments)): ?><li class="text-muted">No attachments yet.</li><?php endif; ?>
            </ul>
            <?php if (hasAccess('sops','edit') && !in_array($sop['status'], ['obsolete','void'], true)): ?>
            <form method="POST" enctype="multipart/form-data">
              <?php csrfField(); ?>
              <input type="hidden" name="upload_sop_attachment" value="1">
              <select name="attachment_type" class="form-select form-select-sm mb-2">
                <?php foreach (($attachmentTypes ?? []) as $k=>$lab): ?>
                <option value="<?= e($k) ?>"><?= e($lab) ?></option>
                <?php endforeach; ?>
              </select>
              <?php
                $saName = 'sop_attachment_file';
                $saId = 'sop_attachment_file';
                $saAccept = '.pdf,.doc,.docx,.jpg,.jpeg,.png';
                $saRequired = true;
                $saClass = 'form-control-sm mb-2';
                $saAriaLabel = 'SOP attachment file';
                require __DIR__ . '/../partials/smart_attachment.php';
              ?>
              <input type="text" name="attachment_notes" class="form-control form-control-sm mb-2" placeholder="Notes">
              <button class="btn btn-sm btn-primary">Upload</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-card">
            <div class="section-heading">Links &amp; Control</div>
            <div style="font-size:0.85rem;">
                <div class="mb-2"><strong>Created:</strong> <?= ukDateSOP($sop['created_at']) ?> by <?= e($sop['created_by_name'] ?? 'System') ?></div>
                <div class="mb-2"><strong>Updated:</strong> <?= ukDateSOP($sop['updated_at']) ?></div>
                <?php if (!empty($sop['superseded_by_number'])): ?>
                <div class="mb-2"><strong>Superseded By:</strong> <a href="<?= \App\Core\Url::base() ?>/sop/<?= $sop['superseded_by_id'] ?>" class="text-decoration-none"><?= e($sop['superseded_by_number']) ?></a></div>
                <?php endif; ?>
                <?php if (!empty($sop['supersedes_id'])): ?>
                <div class="mb-2"><strong>Supersedes:</strong> <a href="<?= \App\Core\Url::base() ?>/sop/<?= (int)$sop['supersedes_id'] ?>">prior version #<?= (int)$sop['supersedes_id'] ?></a></div>
                <?php endif; ?>
            </div>
            <?php if (hasAccess('sops','create') && !in_array($sop['status'], ['superseded','obsolete','void'], true)): ?>
            <hr>
            <div class="section-heading">Issue new version</div>
            <form method="POST" class="mt-2">
                <?php csrfField(); ?>
                <input type="hidden" name="issue_new_version" value="1">
                <div class="mb-2">
                    <label class="form-label form-label-sm">New version</label>
                    <input name="new_version" class="form-control form-control-sm" value="<?= e($suggestedVersion ?? '') ?>" required>
                </div>
                <div class="mb-2">
                    <label class="form-label form-label-sm">Change note</label>
                    <textarea name="change_note" class="form-control form-control-sm" rows="2" placeholder="What changed?"></textarea>
                </div>
                <button type="submit" class="btn btn-sm btn-warning" onclick="return confirm('Supersede current version and create a new draft? Prior signers get re-sign tasks.');">Issue version</button>
            </form>
            <?php endif; ?>
            <div class="alert alert-info mt-3 mb-0" style="font-size:0.78rem;"><i class="bi bi-info-circle me-1"></i>Issuing a new version supersedes this record and queues Read &amp; Sign for prior signers. Link a Change Control separately where your SOP requires it.</div>
        </div>
    </div>
</div>

<?php $nextStatuses = $nextStatuses ?? []; $allSops = $allSops ?? []; ?>
<?php if (hasAccess('sops', 'edit') && !empty($nextStatuses)): ?>
<div class="form-card mt-3">
    <div class="section-heading">Advance status</div>
    <p class="small text-muted mb-2">Forward path only. Approve/Effective require e-sign. Issue new version also supersedes. Void uses SoftLifecycle.</p>
    <?php foreach ($nextStatuses as $to): ?>
      <?php if (in_array($to, ['approved', 'effective'], true)): ?>
      <form method="POST" class="mb-2 border rounded p-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="<?= e($to) ?>">
        <p class="small mb-2">→ <strong><?= e(\App\Models\Sop::STATUSES[$to] ?? $to) ?></strong> — electronic signature required.</p>
        <?php if ($to === 'effective'): ?>
        <label class="form-label small mb-0">Effective date</label>
        <input type="date" name="effective_date" class="form-control form-control-sm mb-2" value="<?= e(substr((string)($sop['effective_date'] ?? date('Y-m-d')), 0, 10)) ?>">
        <?php endif; ?>
        <?php $esignSignatures = $esignSignatures ?? []; require __DIR__ . '/../partials/esign_fields.php'; ?>
        <button class="btn btn-sm btn-success w-100">→ <?= e(\App\Models\Sop::STATUSES[$to] ?? $to) ?></button>
      </form>
      <?php elseif ($to === 'superseded'): ?>
      <form method="POST" class="mb-2 border rounded p-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="superseded">
        <p class="small mb-2">→ <strong>Superseded</strong> — prefer Issue new version when creating the replacement.</p>
        <label class="form-label small mb-0">Superseded by</label>
        <select name="superseded_by_id" class="form-select form-select-sm mb-2" required>
          <option value="">— Select —</option>
          <?php foreach ($allSops as $as): ?>
          <option value="<?= (int)$as['id'] ?>"><?= e($as['sop_number']) ?> v<?= e($as['version']) ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn btn-sm btn-outline-dark w-100">→ Superseded</button>
      </form>
      <?php else: ?>
      <form method="POST" class="mb-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="<?= e($to) ?>">
        <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(\App\Models\Sop::STATUSES[$to] ?? $to) ?></button>
      </form>
      <?php endif; ?>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="d-flex justify-content-end gap-2 mt-3">
    <a href="<?= \App\Core\Url::base() ?>/sop" class="btn btn-outline-secondary">Back to List</a>
    <?php if (hasAccess('sops','edit') && !in_array($sop['status'],['superseded','void'])): ?>
    <a href="<?= \App\Core\Url::base() ?>/sop/<?= $id ?>/edit" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit SOP</a>
    <?php endif; ?>
</div>
