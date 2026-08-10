<?php
use App\Models\Contract;
$statusBadge = ['active'=>'success','expired'=>'danger','renewed'=>'info','terminated'=>'dark','draft'=>'secondary','void'=>'secondary'];
function ukDateCV(?string $d): string { if(!$d||$d==='0000-00-00') return '—'; try{return (new DateTime($d))->format('d/m/Y');}catch(Exception $e){return htmlspecialchars($d);} }
$nextStatuses = $nextStatuses ?? [];
$canAdvance = hasAccess('contracts','edit') && !in_array($con['status'], ['expired','renewed','terminated','void'], true);
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-file-earmark-text me-2"></i><?= e($con['contract_number']) ?></h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/contract">Contracts</a></li>
        <li class="breadcrumb-item active"><?= e($con['contract_number']) ?></li>
    </ol></nav></div>
    <div class="d-flex gap-2">
        <button class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print</button>
        <a href="<?= \App\Core\Url::base() ?>/contract" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

<?php if ($isExpired): ?><div class="alert alert-danger"><i class="bi bi-exclamation-octagon-fill me-2"></i><strong>CONTRACT EXPIRED</strong> — This contract expired on <?= ukDateCV($con['end_date']) ?>. Please review and update.</div><?php endif; ?>
<?php if ($isExpiring && !$isExpired): ?><div class="alert alert-warning"><i class="bi bi-exclamation-triangle-fill me-2"></i><strong>Expiring Soon</strong> — This contract expires on <?= ukDateCV($con['end_date']) ?>. Consider renewal.</div><?php endif; ?>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="form-card mb-3">
            <div class="d-flex justify-content-between align-items-start mb-4">
                <div>
                    <h4 class="mb-0"><?= e($con['title']) ?></h4>
                    <div class="text-muted"><?= e($con['contract_number']) ?></div>
                </div>
                <span class="badge bg-<?= $statusBadge[$con['status']] ?? 'secondary' ?>" style="font-size:0.9rem;padding:0.5em 1em;"><?= ucfirst(e($con['status'])) ?></span>
            </div>
            <div class="row mb-3" style="font-size:0.88rem;">
                <div class="col-sm-6">
                    <strong>Supplier:</strong><div><a href="<?= \App\Core\Url::base() ?>/supplier/<?= $con['supplier_id'] ?>"><?= e($con['company_name']) ?></a></div>
                    <strong>Type:</strong><div class="text-muted"><?= ucwords(str_replace('_',' ',$con['contract_type'])) ?></div>
                </div>
                <div class="col-sm-6">
                    <strong>Contract Value:</strong><div><?= $con['contract_value']!==null ? '£'.number_format((float)$con['contract_value'],2).' '.e($con['currency']??'GBP') : '—' ?></div>
                    <strong>Document Ref:</strong><div class="text-muted"><?= e($con['document_reference']??'—') ?></div>
                </div>
            </div>
            <?php if ($con['description']): ?>
            <div class="mb-3"><strong>Description:</strong><div class="text-muted mt-1" style="font-size:0.88rem;"><?= nl2br(e($con['description'])) ?></div></div>
            <?php endif; ?>
            <?php if ($con['key_terms']): ?>
            <div class="mb-3"><strong>Key Terms:</strong><div class="p-3 bg-light rounded mt-2" style="font-size:0.85rem;white-space:pre-wrap;"><?= e($con['key_terms']) ?></div></div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header"><span><i class="bi bi-calendar3 me-2"></i>Key Dates</span></div>
            <div class="card-body" style="font-size:0.86rem;">
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Start Date:</span><strong><?= ukDateCV($con['start_date']) ?></strong></div>
                <div class="d-flex justify-content-between mb-2 <?= $isExpired?'text-danger':'' ?>"><span class="<?= $isExpired?'text-danger':($isExpiring?'text-warning':'text-muted') ?>">End Date:</span><strong><?= ukDateCV($con['end_date']) ?><?= $isExpired?' <span class="badge bg-danger" style="font-size:0.65rem;">EXPIRED</span>':($isExpiring?' <span class="badge bg-warning text-dark" style="font-size:0.65rem;">EXPIRING</span>':'') ?></strong></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Renewal Date:</span><strong><?= ukDateCV($con['renewal_date']) ?></strong></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Review Date:</span><strong><?= ukDateCV($con['review_date']) ?></strong></div>
                <div class="d-flex justify-content-between"><span class="text-muted">Reviewed By:</span><strong><?= e($con['reviewed_by_name']??'—') ?></strong></div>
            </div>
        </div>
        <div class="card mb-3">
            <div class="card-header"><span><i class="bi bi-person-check me-2"></i>Signatories</span></div>
            <div class="card-body" style="font-size:0.86rem;">
                <div class="mb-2"><div class="text-muted">Our Signatory:</div><strong><?= e($con['signatory_name']??'—') ?></strong></div>
                <div><div class="text-muted">Supplier Signatory:</div><strong><?= e($con['supplier_signatory_name']??'—') ?></strong></div>
            </div>
        </div>
        <div class="card mb-3">
            <div class="card-body p-3" style="font-size:0.83rem;">
                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Created By:</span><span><?= e($con['created_by_name']??'—') ?></span></div>
                <div class="d-flex justify-content-between"><span class="text-muted">Last Updated:</span><span><?= ukDateCV($con['updated_at']) ?></span></div>
            </div>
        </div>
        <?php if ($canAdvance && !empty($nextStatuses)): ?>
        <div class="form-card mb-3">
            <div class="section-heading">Advance status</div>
            <p class="small text-muted mb-2">Path draft→active→expired|terminated|renewed. E-sign required on activate/terminate. Void uses SoftLifecycle.</p>
            <?php foreach ($nextStatuses as $to): ?>
              <?php if (in_array($to, ['active', 'terminated'], true)): ?>
              <form method="POST" class="mb-2 border rounded p-2">
                <?php csrfField(); ?>
                <input type="hidden" name="advance_status" value="<?= e($to) ?>">
                <p class="small mb-2">→ <strong><?= e(Contract::STATUSES[$to] ?? $to) ?></strong> — electronic signature required.</p>
                <?php $esignSignatures = $esignSignatures ?? []; require __DIR__ . '/../partials/esign_fields.php'; ?>
                <button class="btn btn-sm <?= $to === 'terminated' ? 'btn-outline-danger' : 'btn-success' ?> w-100">→ <?= e(Contract::STATUSES[$to] ?? $to) ?></button>
              </form>
              <?php else: ?>
              <form method="POST" class="mb-2">
                <?php csrfField(); ?>
                <input type="hidden" name="advance_status" value="<?= e($to) ?>">
                <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(Contract::STATUSES[$to] ?? $to) ?></button>
              </form>
              <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php if (hasAccess('contracts','delete') && ($con['status'] ?? '') !== 'void'): ?>
        <div class="form-card">
            <div class="section-heading">Void</div>
            <form method="POST" onsubmit="var r=prompt('Void this contract?\nMandatory reason:'); if(!r||!r.trim()){alert('Reason required');return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;">
                <?php csrfField(); ?>
                <input type="hidden" name="void_id" value="<?= (int)$id ?>">
                <input type="hidden" name="void_reason" value="">
                <button type="submit" class="btn btn-sm btn-outline-danger w-100">Void contract</button>
            </form>
        </div>
        <?php endif; ?>
    </div>
</div>
