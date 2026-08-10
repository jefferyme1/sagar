<?php
function ukDateCC(?string $d): string { if (!$d || $d==='0000-00-00') return '—'; try { return (new DateTime($d))->format('d/m/Y'); } catch(Exception $e){ return htmlspecialchars($d);} }
$typeBadge = [
    'equipment' => '<span class="badge bg-primary">Equipment</span>',
    'premises' => '<span class="badge bg-info">Premises</span>',
    'process' => '<span class="badge bg-warning text-dark">Process</span>',
    'document' => '<span class="badge bg-secondary">Document</span>',
    'system' => '<span class="badge bg-dark">System</span>',
    'supplier' => '<span class="badge bg-info">Supplier</span>',
    'other' => '<span class="badge bg-light text-dark border">Other</span>',
];
$statusBadge = [
    'draft' => '<span class="badge bg-secondary">Draft</span>',
    'pending_approval' => '<span class="badge bg-warning text-dark">Pending Approval</span>',
    'approved' => '<span class="badge bg-primary">Approved</span>',
    'in_progress' => '<span class="badge bg-info">In Progress</span>',
    'completed' => '<span class="badge bg-success">Completed</span>',
    'closed' => '<span class="badge bg-success">Closed</span>',
    'void' => '<span class="badge bg-dark">Void</span>',
    'rejected' => '<span class="badge bg-danger">Rejected</span>',
];
?>
<?php flash('flash_success'); flash('flash_error'); ?>

<div class="page-header">
    <div>
        <h1><i class="bi bi-arrow-repeat me-2"></i><?= e($cc['change_number']) ?> <?= $statusBadge[$cc['status']] ?? '' ?></h1>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/change-control">Change Control</a></li>
            <li class="breadcrumb-item active"><?= e($cc['change_number']) ?></li>
        </ol></nav>
    </div>
    <div class="d-flex gap-2">
        <?php if (hasAccess('validation_packs','create') && ($cc['status'] ?? '') !== 'void'): ?>
        <a href="<?= \App\Core\Url::base() ?>/validation-pack/create?change_control_id=<?= (int)$id ?>" class="btn btn-outline-primary"><i class="bi bi-shield-check me-1"></i>Raise Validation Pack</a>
        <?php endif; ?>
        <?php if (hasAccess('change_controls','edit') && !in_array($cc['status'],['closed','void'])): ?>
        <a href="<?= \App\Core\Url::base() ?>/change-control/<?= $id ?>/edit" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <?php endif; ?>
        <a href="<?= \App\Core\Url::base() ?>/change-control" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-8">
        <div class="form-card">
            <div class="section-heading">Change Details</div>
            <div style="font-size:0.9rem;">
                <h5><?= e($cc['title']) ?></h5>
                <p style="white-space:pre-wrap;"><?= e($cc['description']) ?></p>
                <hr>
                <div class="row g-3">
                    <div class="col-md-4"><strong>Type:</strong> <?= $typeBadge[$cc['change_type']] ?? e($cc['change_type']) ?></div>
                    <div class="col-md-4"><strong>Risk Rating:</strong> <span class="badge bg-<?= $cc['risk_rating']==='critical'?'danger':($cc['risk_rating']==='high'?'warning text-dark':'secondary') ?>"><?= ucfirst(e($cc['risk_rating'])) ?></span></div>
                    <div class="col-md-4"><strong>Site:</strong> <?= e($cc['site_name'] ?? '—') ?></div>
                    <div class="col-md-4"><strong>Site Impact:</strong> <?= e($cc['site_impact'] ?? '—') ?></div>
                    <div class="col-12"><strong>Linked Risk Assessment:</strong>
                        <?php if (!empty($cc['risk_assessment_id'])): ?>
                        <a href="<?= \App\Core\Url::base() ?>/risk-assessment/<?= (int)$cc['risk_assessment_id'] ?>"><?= e(($cc['risk_number'] ?? 'Risk').' — '.($cc['risk_title'] ?? '')) ?></a>
                        <?php else: ?>—<?php endif; ?>
                    </div>
                    <div class="col-md-6"><strong>Primary SOP:</strong>
                        <?php if (!empty($cc['primary_sop_id'])): ?>
                        <a href="<?= \App\Core\Url::base() ?>/sop/<?= (int)$cc['primary_sop_id'] ?>"><?= e(($cc['sop_number'] ?? '').' v'.($cc['sop_version'] ?? '')) ?></a>
                        <?php else: ?>—<?php endif; ?>
                    </div>
                    <div class="col-md-6"><strong>Equipment asset:</strong>
                        <?php if (!empty($cc['equipment_asset_id'])): ?>
                        <?= e(($cc['asset_tag'] ?? '').' — '.($cc['asset_name'] ?? '')) ?>
                        <?php else: ?>—<?php endif; ?>
                    </div>
                    <div class="col-12"><strong>Risk narrative:</strong><div class="p-2 bg-light rounded mt-1" style="white-space:pre-wrap;"><?= e($cc['risk_assessment'] ?: '—') ?></div></div>
                    <div class="col-md-6"><strong>SOP Impact notes:</strong><div class="p-2 bg-light rounded mt-1" style="white-space:pre-wrap;"><?= e($cc['sop_impact'] ?: '—') ?></div></div>
                    <div class="col-md-6"><strong>Training Impact:</strong><div class="p-2 bg-light rounded mt-1" style="white-space:pre-wrap;"><?= e($cc['training_impact'] ?: '—') ?></div></div>
                    <div class="col-12"><strong>Equipment notes:</strong><div class="p-2 bg-light rounded mt-1" style="white-space:pre-wrap;"><?= e($cc['equipment_impact'] ?: '—') ?></div></div>
                </div>
            </div>
        </div>

        <div class="form-card mt-3">
            <div class="section-heading">Completion Evidence</div>
            <div style="font-size:0.86rem;white-space:pre-wrap;"><?= e($cc['completion_evidence'] ?: '—') ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-card">
            <div class="section-heading">Approval & Status</div>
            <div style="font-size:0.85rem;">
                <div class="mb-2 d-flex justify-content-between"><span>Status:</span><?= $statusBadge[$cc['status']] ?? e($cc['status']) ?></div>
                <div class="mb-2 d-flex justify-content-between"><span>Approval Status:</span><span class="badge bg-info"><?= ucwords(str_replace('_',' ',e($cc['approval_status']))) ?></span></div>
                <div class="mb-2"><strong>Requested By:</strong> <?= e($cc['requested_by_name'] ?? '—') ?></div>
                <div class="mb-2"><strong>Approved By:</strong> <?= e($cc['approved_by_name'] ?? '—') ?> <?php if (!empty($cc['approval_date'])): ?>on <?= ukDateCC($cc['approval_date']) ?><?php endif; ?></div>
                <div class="mb-2"><strong>Completion Date:</strong> <?= ukDateCC($cc['completion_date']) ?></div>
                <div class="mb-2"><strong>Created:</strong> <?= ukDateCC($cc['created_at']) ?> by <?= e($cc['created_by_name'] ?? 'System') ?></div>
            </div>
        </div>

        <?php $nextStatuses = $nextStatuses ?? []; ?>
        <?php if (hasAccess('change_controls', 'edit') && !empty($nextStatuses)): ?>
        <div class="form-card mt-3">
            <div class="section-heading">Advance status</div>
            <p class="small text-muted mb-2">Forward path only. Approve / Close require e-sign. Void uses SoftLifecycle.</p>
            <?php foreach ($nextStatuses as $to): ?>
              <?php if (in_array($to, ['approved', 'closed'], true)): ?>
              <form method="POST" class="mb-2 border rounded p-2">
                <?php csrfField(); ?>
                <input type="hidden" name="advance_status" value="<?= e($to) ?>">
                <p class="small mb-2">→ <strong><?= e(\App\Models\ChangeControl::STATUSES[$to] ?? $to) ?></strong> — electronic signature required.</p>
                <?php $esignSignatures = $esignSignatures ?? []; require __DIR__ . '/../partials/esign_fields.php'; ?>
                <button class="btn btn-sm btn-success w-100">→ <?= e(\App\Models\ChangeControl::STATUSES[$to] ?? $to) ?></button>
              </form>
              <?php else: ?>
              <form method="POST" class="mb-2">
                <?php csrfField(); ?>
                <input type="hidden" name="advance_status" value="<?= e($to) ?>">
                <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(\App\Models\ChangeControl::STATUSES[$to] ?? $to) ?></button>
              </form>
              <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php require __DIR__ . '/../partials/workflow_tasks_panel.php'; ?>

        <div class="form-card mt-3">
            <div class="section-heading">Workflow</div>
            <div style="font-size:0.80rem;">
                <p>Example new fridge workflow:</p>
                <ol class="ps-3">
                    <li>Change Control</li>
                    <li>Site Profile</li>
                    <li>Fridge Asset + Contractor</li>
                    <li>Temperature Mapping</li>
                    <li>Logger Calibration</li>
                    <li>Cold Chain SOP Update</li>
                    <li>Staff Training</li>
                    <li>RP Approval → Fridge Active</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<div class="d-flex justify-content-end gap-2 mt-3">
    <a href="<?= \App\Core\Url::base() ?>/change-control" class="btn btn-outline-secondary">Back to List</a>
    <?php if (hasAccess('change_controls','edit') && !in_array($cc['status'],['closed','void'])): ?>
    <a href="<?= \App\Core\Url::base() ?>/change-control/<?= $id ?>/edit" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit Change Control</a>
    <?php endif; ?>
</div>
