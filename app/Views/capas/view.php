<?php
function ukDateCAPA(?string $d): string
{
    if (!$d || $d === '0000-00-00') {
        return '—';
    }
    try {
        return (new DateTime($d))->format('d/m/Y');
    } catch (Exception $e) {
        return htmlspecialchars($d);
    }
}
$sourceBadge = [
    'deviation' => ['Deviation', 'warning'],
    'supplier_audit' => ['Supplier Audit', 'info'],
    'complaint' => ['Complaint', 'danger'],
    'inspection' => ['Inspection', 'info'],
    'recall' => ['Recall', 'dark'],
    'other' => ['Other', 'secondary'],
];
$statusBadge = [
    'open' => ['Open', 'secondary'],
    'in_progress' => ['In Progress', 'info'],
    'effectiveness_check' => ['Effectiveness Check', 'info'],
    'completed' => ['Completed', 'success'],
    'overdue' => ['Overdue', 'danger'],
    'closed' => ['Closed', 'success'],
    'void' => ['Void', 'dark'],
];
$priorityBadge = [
    'low' => ['Low', 'success'],
    'medium' => ['Medium', 'warning'],
    'high' => ['High', 'danger'],
    'critical' => ['Critical', 'dark'],
];
$portalStatus = static function (array $map, $key, $fallback = '') {
    $key = (string)($key ?? '');
    if (isset($map[$key])) {
        $label = $map[$key][0];
        $tone = $map[$key][1];
        ob_start();
        require __DIR__ . '/../partials/ui/status_badge.php';
        return (string)ob_get_clean();
    }
    return htmlspecialchars((string)($fallback !== '' ? $fallback : $key), ENT_QUOTES, 'UTF-8');
};

?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="portal-ui-page">
<?php
$title = (string)($capa['capa_number'] ?? 'CAPA');
$subtitle = (string)($capa['title'] ?? '');
ob_start();
?>
        <?php if (hasAccess('capas', 'edit') && !in_array($capa['status'], ['closed', 'void'], true)): ?>
        <a href="<?= \App\Core\Url::base() ?>/capa/<?= $id ?>/edit" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <?php endif; ?>
        <a href="<?= \App\Core\Url::base() ?>/capa" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
<?php
$actionsHtml = ob_get_clean();
require __DIR__ . '/../partials/ui/page_header.php';
?>
<div class="portal-ui-action-group mb-3">
  <?= $portalStatus($priorityBadge, $capa['priority'] ?? '', $capa['priority'] ?? '') ?>
  <?= $portalStatus($statusBadge, $capa['status'] ?? '', $capa['status'] ?? '') ?>
</div>
<nav aria-label="breadcrumb" class="mb-3"><ol class="breadcrumb mb-0">
    <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/capa">CAPA</a></li>
    <li class="breadcrumb-item active"><?= e($capa['capa_number']) ?></li>
</ol></nav>

<div class="row g-3 mb-4">
    <div class="col-md-8">
        <?php
$heading = 'CAPA Details';
ob_start();
?>

            <div style="font-size:0.9rem;">
                <h5><?= e($capa['title']) ?></h5>
                <p style="white-space:pre-wrap;"><?= e($capa['description'] ?: '—') ?></p>
                <hr>
                <div class="row g-3">
                    <div class="col-md-4"><strong>Source Type:</strong> <?= $portalStatus($sourceBadge, $capa['source_type'], $capa['source_type']) ?></div>
                    <div class="col-md-4"><strong>Priority:</strong> <?= $portalStatus($priorityBadge, $capa['priority'], $capa['priority']) ?></div>
                    <div class="col-md-4"><strong>Status:</strong> <?= $portalStatus($statusBadge, $capa['status'], $capa['status']) ?></div>
                    <div class="col-md-4"><strong>Due Date:</strong> <?= ukDateCAPA($capa['due_date']) ?></div>
                    <div class="col-md-4"><strong>Assigned To:</strong> <?= e($capa['assigned_to_name'] ?? '—') ?></div>
                    <div class="col-md-4"><strong>Site:</strong> <?= e($capa['site_name'] ?? '—') ?></div>
                    <div class="col-md-4"><strong>Created By:</strong> <?= e($capa['created_by_name'] ?? 'System') ?></div>
                </div>
            </div>
        <?php
$bodyHtml = ob_get_clean();
require __DIR__ . '/../partials/ui/section_card.php';
?>


        <div class="portal-ui-section-card portal-ui-form-section mt-3">
            <h2 class="portal-ui-section-card__heading">Root Cause, Corrective &amp; Preventive Actions</h2>
            <div class="row g-3" style="font-size:0.86rem;">
                <div class="col-12"><strong>Root Cause Analysis:</strong><div class="p-2 bg-light rounded mt-1" style="white-space:pre-wrap;"><?= e($capa['root_cause'] ?: '—') ?></div></div>
                <div class="col-md-6"><strong>Corrective Action (fix now):</strong><div class="p-2 bg-light rounded mt-1" style="white-space:pre-wrap;"><?= e($capa['corrective_action'] ?: '—') ?></div></div>
                <div class="col-md-6"><strong>Preventive Action (avoid recurrence):</strong><div class="p-2 bg-light rounded mt-1" style="white-space:pre-wrap;"><?= e($capa['preventive_action'] ?: '—') ?></div></div>
            </div>
        </div>

        <div class="portal-ui-section-card portal-ui-form-section mt-3">
            <h2 class="portal-ui-section-card__heading">Effectiveness Check &amp; Closure</h2>
            <div class="row g-3" style="font-size:0.86rem;">
                <div class="col-12"><strong>Effectiveness Check Plan:</strong><div class="p-2 bg-light rounded mt-1" style="white-space:pre-wrap;"><?= e($capa['effectiveness_check'] ?: '—') ?></div></div>
                <div class="col-md-4"><strong>Effectiveness Check Date:</strong> <?= ukDateCAPA($capa['effectiveness_check_date']) ?></div>
                <div class="col-md-4"><strong>Closure Date:</strong> <?= ukDateCAPA($capa['closure_date']) ?></div>
                <div class="col-12"><strong>Closure Notes:</strong><div class="p-2 bg-light rounded mt-1" style="white-space:pre-wrap;"><?= e($capa['closure_notes'] ?: '—') ?></div></div>
            </div>
        </div>

        <div class="portal-ui-embedded-panel">
        <?php
        $evidenceItems = $evidenceItems ?? [];
        $evidenceRecordType = $evidenceRecordType ?? 'capa';
        $evidenceRecordId = $evidenceRecordId ?? $id;
        $evidenceCanUpload = $evidenceCanUpload ?? false;
        require __DIR__ . '/../partials/evidence_panel.php';
        require __DIR__ . '/../partials/workflow_tasks_panel.php';
        ?>
        </div>
    </div>

    <div class="col-md-4">
        <div class="portal-ui-section-card">
            <h2 class="portal-ui-section-card__heading">Links &amp; Traceability</h2>
            <div style="font-size:0.85rem;">
                <div class="mb-2"><strong>Source Deviation:</strong> <?php if (!empty($capa['deviation_id'])): ?><a href="<?= \App\Core\Url::base() ?>/deviation/<?= $capa['deviation_id'] ?>" class="text-decoration-none fw-semibold"><?= e($capa['deviation_number']) ?></a> — <?= e($capa['deviation_title'] ?? '') ?><?php else: ?>—<?php endif; ?></div>
                <div class="mb-2"><strong>Source Complaint:</strong> <?php if (!empty($capa['complaint_id'])): ?><a href="<?= \App\Core\Url::base() ?>/complaint/<?= $capa['complaint_id'] ?>"><?= e($capa['complaint_number'] ?? 'Complaint') ?></a> — <?= e($capa['complaint_title'] ?? '') ?><?php else: ?>—<?php endif; ?></div>
                <div class="mb-2"><strong>Source Audit:</strong> <?php if (!empty($capa['supplier_audit_id'])): ?><code><?= e($capa['audit_report_reference']) ?></code> <?= e($capa['audit_supplier_name'] ?? '') ?><?php else: ?>—<?php endif; ?></div>
                <div class="mb-2"><strong>Source Inspection:</strong> <?php if (!empty($capa['mhra_inspection_id'])): ?><a href="<?= \App\Core\Url::base() ?>/mhra-inspection/<?= $capa['mhra_inspection_id'] ?>"><?= e($capa['inspection_number'] ?? 'Inspection') ?></a><?php else: ?>—<?php endif; ?></div>
                <div class="mb-2"><strong>Source Recall:</strong> <?php if (!empty($capa['recall_id'])): ?><a href="<?= \App\Core\Url::base() ?>/recall/<?= $capa['recall_id'] ?>"><?= e($capa['recall_number'] ?? 'Recall') ?></a><?php else: ?>—<?php endif; ?></div>
                <div class="mb-2"><strong>Created:</strong> <?= ukDateCAPA($capa['created_at']) ?> by <?= e($capa['created_by_name'] ?? 'System') ?></div>
                <div class="mb-2"><strong>Updated:</strong> <?= ukDateCAPA($capa['updated_at']) ?></div>
            </div>
            <hr>
            <div style="font-size:0.82rem;">
                <p><strong>Next Step:</strong> Per GDP, after CAPA closed, effectiveness check must pass, then linked Deviation can be closed (if not already). Also may trigger Change Control / SOP update / Training.</p>
                <?php if ($capa['status'] !== 'closed'): ?>
                <div class="alert alert-info mb-0" style="font-size:0.78rem;"><i class="bi bi-info-circle me-1"></i>If this CAPA requires SOP update, training, or equipment change, raise a <strong>Change Control</strong>.</div>
                <?php endif; ?>
            </div>
        </div>

        <?php
        $nextStatuses = $nextStatuses ?? [];
        $needsEsign = array_intersect($nextStatuses, ['completed', 'closed']);
        ?>
        <?php if (hasAccess('capas', 'edit') && !empty($nextStatuses)): ?>
        <div class="portal-ui-section-card portal-ui-form-section mt-3">
            <h2 class="portal-ui-section-card__heading">Advance status</h2>
            <p class="small text-muted">Forward path only. Void uses SoftLifecycle with a mandatory reason.</p>
            <?php foreach ($nextStatuses as $to): ?>
              <?php if (in_array($to, ['completed', 'closed'], true)): ?>
              <form method="POST" class="mb-2 border rounded p-2">
                <?php csrfField(); ?>
                <input type="hidden" name="advance_status" value="<?= e($to) ?>">
                <p class="small mb-2">→ <strong><?= e(\App\Models\Capa::STATUSES[$to] ?? $to) ?></strong> — electronic signature required.</p>
                <?php if ($to === 'closed'): ?>
                <label class="form-label small mb-0">Closure notes</label>
                <textarea name="closure_notes" class="form-control form-control-sm mb-2" rows="2"><?= e($capa['closure_notes'] ?? '') ?></textarea>
                <?php endif; ?>
                <?php $esignSignatures = $esignSignatures ?? []; require __DIR__ . '/../partials/esign_fields.php'; ?>
                <button class="btn btn-sm btn-success w-100">→ <?= e(\App\Models\Capa::STATUSES[$to] ?? $to) ?></button>
              </form>
              <?php else: ?>
              <form method="POST" class="mb-2">
                <?php csrfField(); ?>
                <input type="hidden" name="advance_status" value="<?= e($to) ?>">
                <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(\App\Models\Capa::STATUSES[$to] ?? $to) ?></button>
              </form>
              <?php endif; ?>
            <?php endforeach; ?>
            <?php if ($needsEsign): ?>
              <p class="small text-muted mb-0 mt-1">Complete requires effectiveness notes + date. Close sets closure date under e-sign.</p>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="portal-ui-section-card portal-ui-form-section mt-3">
            <h2 class="portal-ui-section-card__heading">GDP Compliance Note</h2>
            <div style="font-size:0.80rem;">
                <ul class="mb-0 ps-3">
                    <li>CAPA is hub for Deviation, Audit, Complaint, Inspection, Recall</li>
                    <li>Root cause + corrective + preventive required</li>
                    <li>Owner, due date, effectiveness check mandatory</li>
                    <li>Evidence can be attached on this record (central register also available)</li>
                    <li>No hard delete — void with reason</li>
                    <li>Retained min 5 years</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="portal-ui-action-group mt-3 justify-content-end">
    <a href="<?= \App\Core\Url::base() ?>/capa" class="btn btn-outline-secondary">Back to List</a>
</div>
</div>
