<?php
use App\Models\TechnicalAgreementResponsibility;

function tvd($d)
{
    return (!$d || $d === '0000-00-00') ? '—' : e(date('d/m/Y', strtotime($d)));
}
$canEdit = hasAccess('technical_agreements', 'edit');
$canVoid = hasAccess('technical_agreements', 'void');
$partyBadge = [
    'aarjay' => 'primary',
    'counterparty' => 'warning',
    'shared' => 'info',
    'not_applicable' => 'secondary',
];
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div>
        <h1><?= e($row['agreement_number']) ?></h1>
        <p class="text-muted mb-0"><?= e($row['party_name']) ?> · <?= e($row['agreement_type']) ?> · <?= e(\App\Models\TechnicalAgreement::DIRECTIONS[$row['direction'] ?? ''] ?? ($row['direction'] ?? 'outbound')) ?></p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print / PDF</button>
        <?php if ($canEdit && !in_array($row['status'], ['superseded', 'void'], true)): ?>
        <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/technical-agreement/<?= (int)$id ?>/edit">Edit header</a>
        <?php endif; ?>
        <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/technical-agreement">Back</a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= (int)($matrixCounts['aarjay'] ?? 0) ?></div><div class="stat-label">AARJAY</div></div></div>
    <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= (int)($matrixCounts['counterparty'] ?? 0) ?></div><div class="stat-label">Counterparty</div></div></div>
    <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= (int)($matrixCounts['shared'] ?? 0) ?></div><div class="stat-label">Shared</div></div></div>
    <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= (int)($matrixCounts['not_applicable'] ?? 0) ?></div><div class="stat-label">N/A</div></div></div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="form-card mb-3">
            <div class="section-heading">GDP Responsibility Matrix</div>
            <p class="text-muted small mb-3">Click <strong>AARJAY</strong>, <strong>Counterparty</strong>, <strong>Shared</strong> or <strong>N/A</strong> for each row (like a paper TA checklist). Save when finished.</p>
            <form method="POST" id="taMatrixForm">
                <?php csrfField(); ?>
                <input type="hidden" name="save_matrix" value="1">
                <div class="table-responsive">
                    <table class="table table-sm align-middle" style="font-size:0.82rem">
                        <thead>
                            <tr>
                                <th style="min-width:200px">Responsibility</th>
                                <th style="min-width:220px">Who is responsible?</th>
                                <th>Obligation / evidence</th>
                                <th style="min-width:100px">Site</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php
                        $prevGroup = '';
                        foreach ($responsibilities as $r):
                            $rid = (int)$r['id'];
                            $code = (string)($r['responsibility_code'] ?? '');
                            $group = preg_match('/^(r\d+)/i', $code, $gm) ? strtoupper($gm[1]) : '';
                            if ($group !== '' && $group !== $prevGroup):
                                $prevGroup = $group;
                        ?>
                            <tr class="table-light"><td colspan="4"><strong><?= e($group) ?> — section</strong></td></tr>
                        <?php endif; ?>
                            <tr>
                                <td>
                                    <strong><?= e($r['responsibility_label']) ?></strong>
                                    <div class="text-muted" style="font-size:0.72rem"><?= e($code) ?></div>
                                </td>
                                <td>
                                    <input type="hidden" name="resp[<?= $rid ?>][responsible_party]" class="ta-party-value" value="<?= e($r['responsible_party'] ?? 'not_applicable') ?>">
                                    <?php if ($canEdit): ?>
                                    <div class="ta-party-chips" data-row="<?= $rid ?>">
                                      <?php foreach ($partyLabels as $k => $lab): ?>
                                      <button type="button" class="ta-party-chip<?= ($r['responsible_party'] ?? '') === $k ? ' is-active' : '' ?>" data-party="<?= e($k) ?>"><?= e($lab) ?></button>
                                      <?php endforeach; ?>
                                    </div>
                                    <?php else: ?>
                                    <span class="badge bg-<?= $partyBadge[$r['responsible_party']] ?? 'secondary' ?>"><?= e($partyLabels[$r['responsible_party']] ?? $r['responsible_party']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($canEdit): ?>
                                    <textarea name="resp[<?= $rid ?>][obligation_detail]" class="form-control form-control-sm" rows="2"><?= e($r['obligation_detail'] ?? '') ?></textarea>
                                    <input type="text" name="resp[<?= $rid ?>][required_evidence]" class="form-control form-control-sm mt-1" placeholder="Required evidence" value="<?= e($r['required_evidence'] ?? '') ?>">
                                    <input type="hidden" name="resp[<?= $rid ?>][sla_timescale]" value="<?= e($r['sla_timescale'] ?? '') ?>">
                                    <input type="hidden" name="resp[<?= $rid ?>][escalation_contact]" value="<?= e($r['escalation_contact'] ?? '') ?>">
                                    <input type="hidden" name="resp[<?= $rid ?>][audit_right]" value="<?= !empty($r['audit_right']) ? '1' : '0' ?>">
                                    <input type="hidden" name="resp[<?= $rid ?>][acknowledged]" value="<?= !empty($r['acknowledged']) ? '1' : '0' ?>">
                                    <?php else: ?>
                                    <?= nl2br(e($r['obligation_detail'] ?: '—')) ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($canEdit): ?>
                                    <select name="resp[<?= $rid ?>][applicable_site_id]" class="form-select form-select-sm">
                                        <option value="">All / n/a</option>
                                        <?php foreach ($sites as $s): ?>
                                        <option value="<?= (int)$s['id'] ?>" <?= (int)($r['applicable_site_id'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>><?= e(($s['site_code'] ? $s['site_code'] . ' · ' : '') . $s['site_name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php else: ?>
                                    <?= e($r['site_code'] ?: ($r['site_name'] ?: '—')) ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($responsibilities)): ?>
                            <tr><td colspan="4" class="text-muted">No matrix rows yet.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($canEdit && !empty($responsibilities)): ?>
                <div class="text-end mt-2"><button type="submit" class="btn btn-primary">Save matrix</button></div>
                <?php endif; ?>
            </form>
            <script>
            (function () {
              document.querySelectorAll('.ta-party-chips').forEach(function (wrap) {
                wrap.addEventListener('click', function (e) {
                  var btn = e.target.closest('.ta-party-chip');
                  if (!btn) return;
                  var row = wrap.closest('tr');
                  var hidden = row && row.querySelector('.ta-party-value');
                  if (!hidden) return;
                  hidden.value = btn.getAttribute('data-party') || '';
                  wrap.querySelectorAll('.ta-party-chip').forEach(function (b) { b.classList.remove('is-active'); });
                  btn.classList.add('is-active');
                });
              });
            })();
            </script>
        </div>

        <div class="form-card">
            <div class="section-heading">Narrative GDP summary (legacy free-text)</div>
            <p><strong>Summary</strong><br><?= nl2br(e($row['gdp_responsibility_summary'])) ?></p>
            <p><strong>Cold Chain</strong><br><?= nl2br(e($row['cold_chain_responsibility'] ?: '—')) ?></p>
            <p><strong>3PL / Collection</strong><br><?= nl2br(e($row['third_party_collection_responsibility'] ?: '—')) ?></p>
            <p><strong>Recall</strong><br><?= nl2br(e($row['recall_responsibility'] ?: '—')) ?></p>
            <p><strong>Returns</strong><br><?= nl2br(e($row['returns_responsibility'] ?: '—')) ?></p>
            <p><strong>Complaints</strong><br><?= nl2br(e($row['complaint_responsibility'] ?: '—')) ?></p>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="form-card">
            <div class="section-heading">Agreement Control</div>
            <dl class="row mb-0">
                <dt class="col-5">Start</dt><dd class="col-7"><?= tvd($row['start_date']) ?></dd>
                <dt class="col-5">Review</dt><dd class="col-7"><?= tvd($row['review_date']) ?></dd>
                <dt class="col-5">Expiry</dt><dd class="col-7"><?= tvd($row['expiry_date']) ?></dd>
                <dt class="col-5">Approved By</dt><dd class="col-7"><?= e($row['approved_by_name'] ?: '—') ?></dd>
                <dt class="col-5">Direction</dt><dd class="col-7"><?= e(\App\Models\TechnicalAgreement::DIRECTIONS[$row['direction'] ?? ''] ?? '—') ?></dd>
                <dt class="col-5">Status</dt><dd class="col-7"><?= e(\App\Models\TechnicalAgreement::STATUSES[$row['status']] ?? $row['status']) ?></dd>
                <dt class="col-5">Signed Copy</dt>
                <dd class="col-7">
                  <?php if (!empty($row['signed_copy_file'])): ?>
                    <a href="<?= \App\Core\Url::base() ?>/<?= e(ltrim($row['signed_copy_file'], '/')) ?>" target="_blank">Download</a>
                  <?php else: ?>—<?php endif; ?>
                </dd>
                <?php if (($row['direction'] ?? '') === 'inbound_counterparty'): ?>
                <dt class="col-5">Inbound TA</dt>
                <dd class="col-7">
                  <?php if (!empty($row['inbound_source_file'])): ?>
                    <a href="<?= \App\Core\Url::base() ?>/<?= e(ltrim($row['inbound_source_file'], '/')) ?>" target="_blank">Download</a>
                  <?php else: ?>—<?php endif; ?>
                </dd>
                <?php endif; ?>
            </dl>
            <p class="small text-muted mt-3 mb-0">Software records the agreement matrix; it does not certify MHRA approval or automatic GDP compliance.</p>
        </div>

        <div class="form-card mt-3">
            <div class="section-heading">Site coverage</div>
            <?php $selectedSiteIds = $selectedSiteIds ?? []; ?>
            <?php if ($canEdit): ?>
            <form method="POST" class="mb-2">
              <?php csrfField(); ?>
              <input type="hidden" name="save_sites" value="1">
              <div class="d-flex flex-wrap gap-2 mb-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-site-helper="one">One</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-site-helper="two">Two</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-site-helper="both">Both</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-site-helper="all">All</button>
              </div>
              <?php foreach (($sites ?? []) as $i => $s): $sid=(int)$s['id']; ?>
              <div class="form-check">
                <input class="form-check-input ta-site-cb" type="checkbox" name="site_ids[]" value="<?= $sid ?>" data-site-index="<?= (int)$i ?>" <?= in_array($sid, $selectedSiteIds, true)?'checked':'' ?>>
                <label class="form-check-label"><?= e(($s['site_code']?$s['site_code'].' · ':'').($s['site_name']??'')) ?></label>
              </div>
              <?php endforeach; ?>
              <button class="btn btn-sm btn-primary mt-2">Save sites</button>
            </form>
            <?php else: ?>
            <ul class="mb-0 small"><?php foreach (($siteCoverage ?? []) as $sc): ?><li><?= e($sc['site_name']) ?></li><?php endforeach; ?></ul>
            <?php endif; ?>
        </div>

        <div class="form-card mt-3">
            <div class="section-heading">Attachments</div>
            <p class="small text-muted">Draft PDF, signed copy, emails — SoftLifecycle void only.</p>
            <ul class="list-unstyled small mb-3">
              <?php foreach (($attachments ?? []) as $att): ?>
              <li class="mb-2 border-bottom pb-2">
                <strong><?= e(\App\Models\TechnicalAgreementAttachment::TYPES[$att['attachment_type']] ?? $att['attachment_type']) ?></strong>
                — <a href="<?= \App\Core\Url::base() ?>/<?= e(ltrim($att['file_path'], '/')) ?>" target="_blank"><?= e($att['original_name'] ?: basename($att['file_path'])) ?></a>
                <?php if ($canVoid): ?>
                <form method="POST" class="d-inline ms-2" onsubmit="return confirm('Void this attachment?');">
                  <?php csrfField(); ?>
                  <input type="hidden" name="void_attachment_id" value="<?= (int)$att['id'] ?>">
                  <input type="hidden" name="void_reason" value="Voided from TA view">
                  <button class="btn btn-link btn-sm text-danger p-0">Void</button>
                </form>
                <?php endif; ?>
              </li>
              <?php endforeach; ?>
              <?php if (empty($attachments)): ?><li class="text-muted">No attachments yet.</li><?php endif; ?>
            </ul>
            <?php if ($canEdit): ?>
            <form method="POST" enctype="multipart/form-data">
              <?php csrfField(); ?>
              <input type="hidden" name="upload_attachment" value="1">
              <select name="attachment_type" class="form-select form-select-sm mb-2">
                <?php foreach (($attachmentTypes ?? []) as $k=>$lab): ?>
                <option value="<?= e($k) ?>"><?= e($lab) ?></option>
                <?php endforeach; ?>
              </select>
              <?php
                $saName = 'attachment_file';
                $saId = 'ta_view_attachment_file';
                $saAccept = '.pdf,.doc,.docx,.jpg,.jpeg,.png';
                $saRequired = true;
                $saClass = 'form-control-sm mb-2';
                $saAriaLabel = 'Technical agreement attachment';
                require __DIR__ . '/../partials/smart_attachment.php';
              ?>
              <input type="text" name="attachment_notes" class="form-control form-control-sm mb-2" placeholder="Notes (optional)">
              <button class="btn btn-sm btn-primary w-100">Upload</button>
            </form>
            <?php endif; ?>
        </div>

        <?php if (($row['direction'] ?? '') === 'inbound_counterparty' && $canEdit): ?>
        <div class="form-card mt-3">
            <div class="section-heading">Inbound RP review</div>
            <form method="POST">
              <?php csrfField(); ?>
              <input type="hidden" name="save_inbound_review" value="1">
              <textarea name="rp_review_notes" class="form-control form-control-sm mb-2" rows="4" placeholder="RP review notes"><?= e($row['rp_review_notes'] ?? '') ?></textarea>
              <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="countersign_optional" value="1" id="cso" <?= !empty($row['countersign_optional'])?'checked':'' ?>>
                <label class="form-check-label" for="cso">Countersign / e-sign optional</label>
              </div>
              <button class="btn btn-sm btn-primary">Save review</button>
            </form>
        </div>
        <?php endif; ?>

        <?php $nextStatuses = $nextStatuses ?? []; ?>
        <?php if ($canEdit && !empty($nextStatuses)): ?>
        <div class="form-card mt-3">
            <div class="section-heading">Advance status</div>
            <p class="small text-muted mb-2">Outbound: Generate → Issue → Signed → Active. Active/Signed require e-sign. Void uses SoftLifecycle.</p>
            <?php foreach ($nextStatuses as $to): ?>
              <?php if (in_array($to, ['active', 'signed'], true)): ?>
              <form method="POST" class="mb-2 border rounded p-2">
                <?php csrfField(); ?>
                <input type="hidden" name="advance_status" value="<?= e($to) ?>">
                <p class="small mb-2">→ <strong><?= e(\App\Models\TechnicalAgreement::STATUSES[$to] ?? $to) ?></strong> — electronic signature required.</p>
                <?php if ($to === 'active'): ?>
                <label class="form-label small mb-0">Approval date</label>
                <input type="date" name="approval_date" class="form-control form-control-sm mb-2" value="<?= e(substr((string)($row['approval_date'] ?? date('Y-m-d')), 0, 10)) ?>">
                <?php endif; ?>
                <?php $esignSignatures = $esignSignatures ?? []; require __DIR__ . '/../partials/esign_fields.php'; ?>
                <button class="btn btn-sm btn-success w-100">→ <?= e(\App\Models\TechnicalAgreement::STATUSES[$to] ?? $to) ?></button>
              </form>
              <?php else: ?>
              <form method="POST" class="mb-2">
                <?php csrfField(); ?>
                <input type="hidden" name="advance_status" value="<?= e($to) ?>">
                <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(\App\Models\TechnicalAgreement::STATUSES[$to] ?? $to) ?></button>
              </form>
              <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
<script>
(function () {
  var checks = Array.prototype.slice.call(document.querySelectorAll('.ta-site-cb'));
  document.querySelectorAll('[data-site-helper]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var mode = btn.getAttribute('data-site-helper');
      checks.forEach(function (cb) { cb.checked = false; });
      var n = mode === 'all' ? checks.length : (mode === 'one' ? 1 : 2);
      checks.slice(0, n).forEach(function (cb) { cb.checked = true; });
    });
  });
})();
</script>
