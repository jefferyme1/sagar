<?php
function ukDateComp(?string $d): string
{
    if (!$d || $d === '0000-00-00') {
        return '—';
    }
    try {
        return (new DateTime($d))->format('d/m/Y');
    } catch (Exception $e) {
        return htmlspecialchars((string)$d);
    }
}
$statusBadge = [
    'open' => '<span class="badge bg-secondary">Open</span>',
    'under_investigation' => '<span class="badge bg-info">Under Investigation</span>',
    'pending_capa' => '<span class="badge bg-warning text-dark">Pending CAPA</span>',
    'closed' => '<span class="badge bg-success">Closed</span>',
    'void' => '<span class="badge bg-dark">Void</span>',
];
$nextStatuses = $nextStatuses ?? [];
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div>
        <h1><i class="bi bi-chat-dots me-2"></i><?= e($comp['complaint_number']) ?> <?= $statusBadge[$comp['status']] ?? '' ?></h1>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/complaint">Complaints</a></li>
            <li class="breadcrumb-item active"><?= e($comp['complaint_number']) ?></li>
        </ol></nav>
    </div>
    <div class="d-flex gap-2">
        <?php if (hasAccess('complaints', 'edit') && !in_array($comp['status'], ['closed', 'void'], true)): ?>
        <a href="<?= \App\Core\Url::base() ?>/complaint/<?= $id ?>/edit" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <?php endif; ?>
        <?php if (hasAccess('capas', 'create') && empty($comp['capa_id']) && ($comp['status'] ?? '') !== 'void'): ?>
        <a href="<?= \App\Core\Url::base() ?>/capa/create?source_type=complaint&complaint_id=<?= (int)$id ?>" class="btn btn-warning"><i class="bi bi-wrench me-1"></i>Raise CAPA</a>
        <?php endif; ?>
        <a href="<?= \App\Core\Url::base() ?>/complaint" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-8">
        <div class="form-card">
            <div class="section-heading">Complaint Details</div>
            <div style="font-size:0.9rem;">
                <h5><?= e($comp['title']) ?></h5>
                <p style="white-space:pre-wrap;"><?= e($comp['description']) ?></p>
                <hr>
                <div class="row g-3">
                    <div class="col-md-3"><strong>Source:</strong> <?= e($comp['source']) ?></div>
                    <div class="col-md-3"><strong>Received:</strong> <?= ukDateComp($comp['received_date']) ?></div>
                    <div class="col-md-3"><strong>Priority:</strong> <?= e($comp['priority']) ?></div>
                    <div class="col-md-3"><strong>Status:</strong> <?= $statusBadge[$comp['status']] ?? e($comp['status']) ?></div>
                    <div class="col-12"><strong>Investigation:</strong><div class="p-2 bg-light rounded mt-1" style="white-space:pre-wrap;"><?= e($comp['investigation'] ?: '—') ?></div></div>
                    <div class="col-12"><strong>Root cause:</strong><div class="p-2 bg-light rounded mt-1" style="white-space:pre-wrap;"><?= e($comp['root_cause'] ?: '—') ?></div></div>
                    <div class="col-12"><strong>Outcome:</strong><div class="p-2 bg-light rounded mt-1" style="white-space:pre-wrap;"><?= e($comp['outcome'] ?: '—') ?></div></div>
                    <?php if (!empty($comp['closure_date'])): ?>
                    <div class="col-md-3"><strong>Closed:</strong> <?= ukDateComp($comp['closure_date']) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php require __DIR__ . '/../partials/evidence_panel.php'; ?>
        <?php require __DIR__ . '/../partials/workflow_tasks_panel.php'; ?>
    </div>
    <div class="col-md-4">
        <div class="form-card">
            <div class="section-heading">Links</div>
            <div style="font-size:0.85rem;">
                <div class="mb-2"><strong>Customer:</strong> <?= e($comp['customer_name'] ?? '—') ?></div>
                <div class="mb-2"><strong>Supplier:</strong> <?= e($comp['supplier_name'] ?? '—') ?></div>
                <div class="mb-2"><strong>Product:</strong> <?= e($comp['product_name'] ?? '—') ?><?php if (!empty($comp['batch_number'])): ?> · Batch: <?= e($comp['batch_number']) ?><?php endif; ?></div>
                <div class="mb-2"><strong>CAPA:</strong> <?php if (!empty($comp['capa_id'])): ?><a href="<?= \App\Core\Url::base() ?>/capa/<?= $comp['capa_id'] ?>"><?= e($comp['capa_number'] ?? 'CAPA #'.$comp['capa_id']) ?></a><?php else: ?>—<?php endif; ?></div>
                <div class="mb-2"><strong>Assigned To:</strong> <?= e($comp['assigned_to_name'] ?? '—') ?></div>
                <div class="mb-2"><strong>Site:</strong> <?= e($comp['site_name'] ?? '—') ?></div>
            </div>
        </div>

        <?php if (hasAccess('complaints', 'edit') && !empty($nextStatuses)): ?>
        <div class="form-card mt-3">
            <div class="section-heading">Advance status</div>
            <p class="small text-muted mb-2">Forward path only. High/critical must go via Pending CAPA. Void uses SoftLifecycle.</p>
            <?php foreach ($nextStatuses as $to): ?>
              <?php if ($to === 'closed'): ?>
              <form method="POST" class="mb-2 border rounded p-2">
                <?php csrfField(); ?>
                <input type="hidden" name="advance_status" value="closed">
                <p class="small mb-2">→ <strong>Closed</strong> — electronic signature required.</p>
                <?php $esignSignatures = $esignSignatures ?? []; require __DIR__ . '/../partials/esign_fields.php'; ?>
                <button class="btn btn-sm btn-success w-100">→ Closed</button>
              </form>
              <?php else: ?>
              <form method="POST" class="mb-2">
                <?php csrfField(); ?>
                <input type="hidden" name="advance_status" value="<?= e($to) ?>">
                <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(\App\Models\Complaint::STATUSES[$to] ?? $to) ?></button>
              </form>
              <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
<div class="d-flex justify-content-end gap-2 mt-3">
    <a href="<?= \App\Core\Url::base() ?>/complaint" class="btn btn-outline-secondary">Back to List</a>
</div>
