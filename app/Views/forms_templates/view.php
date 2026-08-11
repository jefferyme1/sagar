<?php
use App\Models\FormTemplate;
$statusBadge = ['draft'=>'<span class="badge bg-secondary">Draft</span>','under_review'=>'<span class="badge bg-warning text-dark">Under Review</span>','approved'=>'<span class="badge bg-primary">Approved</span>','effective'=>'<span class="badge bg-success">Effective</span>','superseded'=>'<span class="badge bg-dark">Superseded</span>','void'=>'<span class="badge bg-danger">Void</span>'];
function ukDateFTV(?string $d): string { if (!$d || $d==='0000-00-00') return '—'; try { return (new DateTime($d))->format('d/m/Y'); } catch(Exception $e){ return htmlspecialchars($d); } }
$canIssue = hasAccess('forms_templates','view') && in_array(($form['status'] ?? ''), ['approved','effective'], true);
$issuedCopies = $issuedCopies ?? [];
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header"><div><h1><i class="bi bi-ui-checks-grid me-2"></i><?= e($form['form_number']) ?> <?= $statusBadge[$form['status']] ?? '' ?></h1><nav aria-label="breadcrumb"><ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li><li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/forms-templates">Forms & Templates</a></li><li class="breadcrumb-item active"><?= e($form['form_number']) ?></li></ol></nav></div><div class="d-flex gap-2"><?php if(hasAccess('forms_templates','edit') && !in_array($form['status'], ['superseded','void'], true)): ?><a href="<?= \App\Core\Url::base() ?>/forms-templates/<?= (int)$id ?>/edit" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit</a><?php endif; ?><?php if(hasAccess('forms_templates','void') && ($form['status'] ?? '') !== 'void'): $moduleSlug='forms_templates'; $recordId=(int)$id; $recordLabel=$form['form_number']; $voidButtonRequiredAction='void'; require __DIR__.'/../partials/void_button.php'; unset($voidButtonRequiredAction); endif; ?><a href="<?= \App\Core\Url::base() ?>/forms-templates" class="btn btn-outline-secondary">Back</a></div></div>
<?php if (($form['status'] ?? '') === 'void'): ?>
<div class="alert alert-secondary">Voided<?= !empty($form['void_reason']) ? ': ' . e($form['void_reason']) : '' ?>.</div>
<?php endif; ?>
<div class="row g-3"><div class="col-lg-8"><div class="form-card"><div class="section-heading">Template Details</div><dl class="row mb-0"><dt class="col-sm-4">Name</dt><dd class="col-sm-8"><?= e($form['form_name']) ?></dd><dt class="col-sm-4">Template code</dt><dd class="col-sm-8"><code><?= e($form['template_code'] ?? '—') ?></code></dd><dt class="col-sm-4">Category</dt><dd class="col-sm-8"><?= e(FormTemplate::CATEGORIES[$form['category']] ?? $form['category']) ?></dd><dt class="col-sm-4">Version</dt><dd class="col-sm-8"><span class="badge bg-info"><?= e($form['version']) ?></span></dd><dt class="col-sm-4">Applicable Module</dt><dd class="col-sm-8"><?= e(FormTemplate::MODULES[$form['applicable_module']] ?? $form['applicable_module']) ?></dd><dt class="col-sm-4">Review Date</dt><dd class="col-sm-8"><?= ukDateFTV($form['review_date']) ?></dd><dt class="col-sm-4">Status</dt><dd class="col-sm-8"><?= $statusBadge[$form['status']] ?? e($form['status']) ?></dd><dt class="col-sm-4">File</dt><dd class="col-sm-8"><?php if($form['file_path']): ?><a href="<?= e(fileUrl($form['file_path'])) ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-download me-1"></i><?= e(basename($form['file_path'])) ?></a><?php else: ?>—<?php endif; ?></dd><dt class="col-sm-4">Linked Document</dt><dd class="col-sm-8"><?php if($form['linked_document_id']): ?><a href="<?= \App\Core\Url::base() ?>/document-control/<?= (int)$form['linked_document_id'] ?>"><?= e($form['linked_document_number'].' — '.$form['linked_document_title']) ?></a><?php else: ?>—<?php endif; ?></dd></dl>
<?php if (!empty($form['template_fields_json'])): ?>
<hr>
<div class="section-heading">Structured fields schema</div>
<pre class="small bg-light border rounded p-2 mb-0" style="max-height:180px;overflow:auto;"><?= e($form['template_fields_json']) ?></pre>
<?php endif; ?>
</div>

<?php if ($canIssue): ?>
<div class="form-card mt-3">
    <div class="section-heading">Issue blank copy</div>
    <p class="small text-muted mb-2">Records an issued-copy log entry and downloads the controlled blank with a stamped filename (<code>template_code_YYYYMMDD.ext</code>). Approved/Effective only.</p>
    <form method="POST" class="row g-2 align-items-end">
        <?php csrfField(); ?>
        <input type="hidden" name="issue_blank" value="1">
        <div class="col-md-8"><label class="form-label">Notes (optional)</label><input type="text" name="issue_notes" class="form-control" placeholder="e.g. Issued to goods-in desk"></div>
        <div class="col-md-4"><button class="btn btn-success w-100"><i class="bi bi-printer me-1"></i>Issue blank copy</button></div>
    </form>
</div>
<?php endif; ?>

<?php if (!empty($issuedCopies)): ?>
<div class="form-card mt-3">
    <div class="section-heading">Issued blank copies</div>
    <div class="table-responsive"><table class="table table-sm mb-0" style="font-size:0.82rem;"><thead><tr><th>Issued code</th><th>Filename</th><th>By</th><th>When</th><th>Notes</th></tr></thead><tbody>
    <?php foreach ($issuedCopies as $ic): ?>
    <tr>
        <td><code><?= e($ic['issued_code']) ?></code></td>
        <td><?= e($ic['issued_filename'] ?? '—') ?></td>
        <td><?= e($ic['issued_by_name'] ?? '—') ?></td>
        <td><?= e($ic['issued_at'] ?? '') ?></td>
        <td><?= e($ic['notes'] ?? '—') ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div>
<?php endif; ?>

</div><div class="col-lg-4"><div class="form-card"><div class="section-heading">GDP Usage Notes</div><p class="mb-0"><?= nl2br(e($form['notes'] ?: 'No notes recorded.')) ?></p></div><div class="form-card mt-3"><div class="section-heading">Audit Trail Anchor</div><p class="text-muted mb-0" style="font-size:0.86rem;">Updates and blank-copy issues are logged in Activity Log with record type <code>form_template</code> for GDP inspection traceability.</p></div>

<?php $nextStatuses = $nextStatuses ?? []; ?>
<?php if (hasAccess('forms_templates', 'edit') && !empty($nextStatuses) && ($form['status'] ?? '') !== 'void'): ?>
<div class="form-card mt-3">
    <div class="section-heading">Advance status</div>
    <p class="small text-muted mb-2">Forward path only. Approve/Effective require e-sign. Void uses SoftLifecycle.</p>
    <?php foreach ($nextStatuses as $to): ?>
      <?php if (in_array($to, ['approved', 'effective'], true)): ?>
      <form method="POST" class="mb-2 border rounded p-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="<?= e($to) ?>">
        <p class="small mb-2">→ <strong><?= e(FormTemplate::STATUSES[$to] ?? $to) ?></strong> — electronic signature required.</p>
        <?php $esignSignatures = $esignSignatures ?? []; require __DIR__ . '/../partials/esign_fields.php'; ?>
        <button class="btn btn-sm btn-success w-100">→ <?= e(FormTemplate::STATUSES[$to] ?? $to) ?></button>
      </form>
      <?php else: ?>
      <form method="POST" class="mb-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="<?= e($to) ?>">
        <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(FormTemplate::STATUSES[$to] ?? $to) ?></button>
      </form>
      <?php endif; ?>
    <?php endforeach; ?>
</div>
<?php endif; ?>

</div></div>
