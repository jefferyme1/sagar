<?php use App\Models\Audit; function ukDateAudV(?string $d): string { if(!$d||$d==='0000-00-00')return '—'; try{return (new DateTime($d))->format('d/m/Y');}catch(Exception $e){return e($d);} } ?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header"><div><h1><i class="bi bi-clipboard-check me-2"></i><?= e($audit['audit_number']) ?> <span class="badge bg-secondary"><?= e(Audit::STATUSES[$audit['status']] ?? $audit['status']) ?></span></h1></div><div class="d-flex gap-2"><?php if(hasAccess('audits','edit') && !in_array($audit['status'],['closed','void'],true)): ?><a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/audit/<?= (int)$id ?>/edit">Edit</a><?php endif; ?><a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/audit">Back</a></div></div>
<div class="row g-3"><div class="col-lg-8"><div class="form-card"><div class="section-heading">Audit Details</div><dl class="row"><dt class="col-sm-4">Title</dt><dd class="col-sm-8"><?= e($audit['title']) ?></dd><dt class="col-sm-4">Type</dt><dd class="col-sm-8"><?= e(Audit::TYPES[$audit['audit_type']]??$audit['audit_type']) ?></dd><dt class="col-sm-4">Site</dt><dd class="col-sm-8"><?= e($audit['site_name'] ?? '—') ?></dd><dt class="col-sm-4">Date</dt><dd class="col-sm-8"><?= ukDateAudV($audit['audit_date']) ?></dd><dt class="col-sm-4">Auditor</dt><dd class="col-sm-8"><?= e($audit['auditor_name']?:($audit['auditor_user_name']?:'—')) ?></dd><dt class="col-sm-4">Scope</dt><dd class="col-sm-8"><?= nl2br(e($audit['scope'])) ?></dd><dt class="col-sm-4">Findings Summary</dt><dd class="col-sm-8"><?= nl2br(e($audit['findings_summary']?:'—')) ?></dd></dl></div><div class="form-card mt-3"><div class="section-heading">Findings</div><p><strong>Critical:</strong><br><?= nl2br(e($audit['critical_findings']?:'—')) ?></p><p><strong>Major:</strong><br><?= nl2br(e($audit['major_findings']?:'—')) ?></p><p class="mb-0"><strong>Minor:</strong><br><?= nl2br(e($audit['minor_findings']?:'—')) ?></p></div></div><div class="col-lg-4"><div class="form-card"><div class="section-heading">Rating / CAPA</div><dl class="row"><dt class="col-5">Rating</dt><dd class="col-7"><?= e(Audit::RATINGS[$audit['overall_rating']]??$audit['overall_rating']) ?></dd><dt class="col-5">Status</dt><dd class="col-7"><?= e(Audit::STATUSES[$audit['status']]??$audit['status']) ?></dd><dt class="col-5">CAPA Required</dt><dd class="col-7"><?= $audit['capa_required']?'Yes':'No' ?></dd><dt class="col-5">CAPA</dt><dd class="col-7"><?php if($audit['capa_id']): ?><a href="<?= \App\Core\Url::base() ?>/capa/<?= (int)$audit['capa_id'] ?>"><?= e($audit['capa_number']) ?></a><?php else: ?>—<?php endif; ?></dd><dt class="col-5">Next Due</dt><dd class="col-7"><?= ukDateAudV($audit['next_audit_due']) ?></dd></dl></div><div class="form-card mt-3"><div class="section-heading">Closure Notes</div><p class="mb-0"><?= nl2br(e($audit['closure_notes']?:'Not closed yet.')) ?></p></div>

<?php $nextStatuses = $nextStatuses ?? []; ?>
<?php if (hasAccess('audits', 'edit') && !empty($nextStatuses)): ?>
<div class="form-card mt-3">
    <div class="section-heading">Advance status</div>
    <p class="small text-muted mb-2">Forward path only. CAPA Required / critical / major findings cannot skip to Closed. Void uses SoftLifecycle.</p>
    <?php foreach ($nextStatuses as $to): ?>
      <?php if ($to === 'closed'): ?>
      <form method="POST" class="mb-2 border rounded p-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="closed">
        <p class="small mb-2">→ <strong>Closed</strong> — electronic signature required.</p>
        <label class="form-label small mb-0">Closure notes</label>
        <textarea name="closure_notes" class="form-control form-control-sm mb-2" rows="2" required><?= e($audit['closure_notes'] ?? '') ?></textarea>
        <?php $esignSignatures = $esignSignatures ?? []; require __DIR__ . '/../partials/esign_fields.php'; ?>
        <button class="btn btn-sm btn-success w-100">→ Closed</button>
      </form>
      <?php else: ?>
      <form method="POST" class="mb-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="<?= e($to) ?>">
        <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(Audit::STATUSES[$to] ?? $to) ?></button>
      </form>
      <?php endif; ?>
    <?php endforeach; ?>
</div>
<?php endif; ?>

</div></div>
