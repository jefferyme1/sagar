<?php
function ukDateDev(?string $d): string { if (!$d || $d==='0000-00-00') return '—'; try { return (new DateTime($d))->format('d/m/Y'); } catch(Exception $e){ return htmlspecialchars($d);} }
$typeBadge = [
    'temperature_excursion' => '<span class="badge bg-info">Temp Excursion</span>',
    'dispatch_error' => '<span class="badge bg-warning text-dark">Dispatch Error</span>',
    'documentation' => '<span class="badge bg-secondary">Documentation</span>',
    'product_quality' => '<span class="badge bg-danger">Product Quality</span>',
    'equipment' => '<span class="badge bg-dark">Equipment</span>',
    'premises' => '<span class="badge bg-secondary">Premises</span>',
    'supplier' => '<span class="badge bg-primary">Supplier</span>',
    'customer_complaint' => '<span class="badge bg-info">Customer Complaint</span>',
    'other' => '<span class="badge bg-light text-dark border">Other</span>',
];
$severityBadge = [
    'minor' => '<span class="badge bg-success">Minor</span>',
    'major' => '<span class="badge bg-warning text-dark">Major</span>',
    'critical' => '<span class="badge bg-danger">Critical</span>',
];
$statusBadge = [
    'open' => '<span class="badge bg-secondary">Open</span>',
    'under_investigation' => '<span class="badge bg-info">Under Investigation</span>',
    'pending_capa' => '<span class="badge bg-warning text-dark">Pending CAPA</span>',
    'closed' => '<span class="badge bg-success">Closed</span>',
    'void' => '<span class="badge bg-dark">Void</span>',
];
?>
<?php flash('flash_success'); flash('flash_error'); ?>

<div class="page-header">
    <div>
        <h1><i class="bi bi-exclamation-triangle me-2"></i><?= e($dev['deviation_number']) ?> <?= $severityBadge[$dev['severity']] ?? '' ?> <?= $statusBadge[$dev['status']] ?? '' ?></h1>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/deviation">Deviations</a></li>
            <li class="breadcrumb-item active"><?= e($dev['deviation_number']) ?></li>
        </ol></nav>
    </div>
    <div class="d-flex gap-2">
        <?php if (hasAccess('deviations','edit') && !in_array($dev['status'],['closed','void'])): ?>
        <a href="<?= \App\Core\Url::base() ?>/deviation/<?= $id ?>/edit" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <?php endif; ?>
        <a href="<?= \App\Core\Url::base() ?>/deviation" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-8">
        <div class="form-card">
            <div class="section-heading">What Went Wrong?</div>
            <div style="font-size:0.9rem;">
                <h5><?= e($dev['title']) ?></h5>
                <p style="white-space:pre-wrap;"><?= e($dev['description']) ?></p>
                <hr>
                <div class="row g-3">
                    <div class="col-md-4"><strong>Date:</strong> <?= ukDateDev($dev['deviation_date']) ?></div>
                    <div class="col-md-4"><strong>Type:</strong> <?= $typeBadge[$dev['deviation_type']] ?? e($dev['deviation_type']) ?></div>
                    <div class="col-md-4"><strong>Severity:</strong> <?= $severityBadge[$dev['severity']] ?? e($dev['severity']) ?></div>
                    <div class="col-md-6"><strong>Reported By:</strong> <?= e($dev['reported_by_name'] ?? '—') ?></div>
                    <div class="col-md-6"><strong>Assigned To:</strong> <?= e($dev['assigned_to_name'] ?? '—') ?></div>
                    <div class="col-md-6"><strong>Site:</strong> <?= e($dev['site_name'] ?? '—') ?></div>
                </div>
            </div>
        </div>

        <div class="form-card mt-3">
            <div class="section-heading">Immediate Action, Root Cause, Impact (GDP Required)</div>
            <div class="row g-3" style="font-size:0.86rem;">
                <div class="col-12"><strong>Immediate Action / Containment:</strong><div class="p-2 bg-light rounded mt-1" style="white-space:pre-wrap;"><?= e($dev['immediate_action'] ?: '—') ?></div></div>
                <div class="col-md-6"><strong>Root Cause:</strong><div class="p-2 bg-light rounded mt-1" style="white-space:pre-wrap;"><?= e($dev['root_cause'] ?: '—') ?></div></div>
                <div class="col-md-6"><strong>Impact Assessment:</strong><div class="p-2 bg-light rounded mt-1" style="white-space:pre-wrap;"><?= e($dev['impact_assessment'] ?: '—') ?></div></div>
            </div>
        </div>

        <div class="form-card mt-3">
            <div class="section-heading">Closure</div>
            <div class="row g-3" style="font-size:0.86rem;">
                <div class="col-md-4"><strong>Status:</strong> <?= $statusBadge[$dev['status']] ?? e($dev['status']) ?></div>
                <div class="col-md-4"><strong>Closure Date:</strong> <?= ukDateDev($dev['closure_date']) ?></div>
                <div class="col-12"><strong>Closure Notes:</strong><div class="p-2 bg-light rounded mt-1" style="white-space:pre-wrap;"><?= e($dev['closure_notes'] ?: '—') ?></div></div>
            </div>
        </div>

        <?php require __DIR__ . '/../partials/evidence_panel.php'; ?>
        <?php require __DIR__ . '/../partials/workflow_tasks_panel.php'; ?>
    </div>
    <div class="col-md-4">
        <div class="form-card">
            <div class="section-heading">Links & Traceability</div>
            <div style="font-size:0.85rem;">
                <div class="mb-2"><strong>Product:</strong> <?php if (!empty($dev['product_id'])): ?><a href="<?= \App\Core\Url::base() ?>/product/<?= $dev['product_id'] ?>" class="text-decoration-none"><?= e($dev['product_name']) ?> [<?= e($dev['sku'] ?? '') ?>]</a><?php else: ?>—<?php endif; ?></div>
                <div class="mb-2"><strong>Batch:</strong> <?php if (!empty($dev['batch_id'])): ?><a href="<?= \App\Core\Url::base() ?>/batch/<?= $dev['batch_id'] ?>" class="text-decoration-none fw-semibold"><?= e($dev['batch_number']) ?></a> Exp: <?= ukDateDev($dev['expiry_date']) ?> QtyAvail: <?= $dev['quantity_available'] ?? '' ?> Status: <?= e($dev['batch_status'] ?? '') ?><?php else: ?>—<?php endif; ?></div>
                <div class="mb-2"><strong>Dispatch:</strong> <?php if (!empty($dev['dispatch_id'])): ?><a href="<?= \App\Core\Url::base() ?>/dispatch/<?= $dev['dispatch_id'] ?>" class="text-decoration-none"><?= e($dev['dispatch_number']) ?></a> Customer: <?= e($dev['customer_name'] ?? '') ?><?php else: ?>—<?php endif; ?></div>
                <div class="mb-2"><strong>Created By:</strong> <?= e($dev['created_by_name'] ?? 'System') ?> on <?= ukDateDev($dev['created_at']) ?></div>
            </div>
            <hr>
            <div style="font-size:0.82rem;">
                <p><strong>Next Step:</strong> Investigate → raise CAPA when needed → close under e-sign.</p>
                <?php if (empty($dev['capa_id'])): ?>
                <a href="<?= \App\Core\Url::base() ?>/capa/create?deviation_id=<?= $id ?>&source_type=deviation" class="btn btn-warning btn-sm w-100"><i class="bi bi-plus-circle me-1"></i>Raise CAPA from this Deviation</a>
                <?php else: ?>
                <div>Linked CAPA: <a href="<?= \App\Core\Url::base() ?>/capa/<?= $dev['capa_id'] ?>" class="text-decoration-none">CAPA #<?= $dev['capa_id'] ?></a></div>
                <?php endif; ?>
            </div>
        </div>

        <?php $nextStatuses = $nextStatuses ?? []; ?>
        <?php if (hasAccess('deviations', 'edit') && !empty($nextStatuses)): ?>
        <div class="form-card mt-3">
            <div class="section-heading">Advance status</div>
            <p class="small text-muted mb-2">Forward path only. Major/critical must go via Pending CAPA. Void uses SoftLifecycle.</p>
            <?php foreach ($nextStatuses as $to): ?>
              <?php if ($to === 'closed'): ?>
              <form method="POST" class="mb-2 border rounded p-2">
                <?php csrfField(); ?>
                <input type="hidden" name="advance_status" value="closed">
                <p class="small mb-2">→ <strong>Closed</strong> — electronic signature required.</p>
                <label class="form-label small mb-0">Closure notes</label>
                <textarea name="closure_notes" class="form-control form-control-sm mb-2" rows="2"><?= e($dev['closure_notes'] ?? '') ?></textarea>
                <?php $esignSignatures = $esignSignatures ?? []; require __DIR__ . '/../partials/esign_fields.php'; ?>
                <button class="btn btn-sm btn-success w-100">→ Closed</button>
              </form>
              <?php else: ?>
              <form method="POST" class="mb-2">
                <?php csrfField(); ?>
                <input type="hidden" name="advance_status" value="<?= e($to) ?>">
                <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(\App\Models\Deviation::STATUSES[$to] ?? $to) ?></button>
              </form>
              <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="form-card mt-3">
            <div class="section-heading">GDP Compliance Note</div>
            <div style="font-size:0.80rem;">
                <ul class="mb-0 ps-3">
                    <li>Deviation logged per UK GDP Guidelines</li>
                    <li>Immediate action + root cause + impact required</li>
                    <li>Product/Batch/Dispatch linkage gives full traceability</li>
                    <li>Can raise CAPA directly (shared UI pattern)</li>
                    <li>No hard delete — void with reason per global rule §8</li>
                    <li>Retained min 5 years (retention_flag=1 in activity_log)</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="d-flex justify-content-end gap-2 mt-3">
    <a href="<?= \App\Core\Url::base() ?>/deviation" class="btn btn-outline-secondary">Back to List</a>
    <?php if (hasAccess('deviations','edit') && !in_array($dev['status'],['closed','void'])): ?>
    <a href="<?= \App\Core\Url::base() ?>/deviation/<?= $id ?>/edit" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit Deviation</a>
    <?php endif; ?>
</div>
