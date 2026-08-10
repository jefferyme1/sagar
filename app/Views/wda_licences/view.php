<?php use App\Models\WdaLicence; flash('flash_success'); flash('flash_error');
function wdad($d){ return (!$d||$d==='0000-00-00')?'—':e(date('d/m/Y',strtotime($d))); }
$siteMap = [];
foreach ($sites as $s) { $siteMap[(int)$s['id']] = $s['site_name']; }
$canEdit = hasAccess('company_sites', 'edit');
$nextStatuses = $nextStatuses ?? [];
?>
<div class="page-header">
  <div>
    <h1><?= e($row['licence_number']) ?></h1>
    <p class="text-muted mb-0"><?= e($row['licence_holder']) ?> · <?= e(WdaLicence::STATUSES[$row['status']] ?? $row['status']) ?></p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= \App\Core\Url::base() ?>/company-sites" class="btn btn-outline-secondary">Company &amp; Sites</a>
    <?php if ($canEdit && !in_array($row['status'] ?? '', ['void', 'expired'], true)): ?>
    <a href="<?= \App\Core\Url::base() ?>/wda-licence/<?= (int)$id ?>/edit" class="btn btn-primary">Edit</a>
    <?php endif; ?>
  </div>
</div>
<?php if (($row['status']??'')==='void'): ?><div class="alert alert-secondary">Voided<?= !empty($row['void_reason'])?': '.e($row['void_reason']):'' ?>.</div><?php endif; ?>
<div class="row g-3">
  <div class="col-lg-8">
    <div class="form-card mb-3"><dl class="row mb-0" style="font-size:0.9rem;">
      <dt class="col-sm-3">Company</dt><dd class="col-sm-9"><?= e($row['company_name'] ?? '—') ?></dd>
      <dt class="col-sm-3">Authority / RP</dt><dd class="col-sm-9"><?= e($row['issuing_authority'] ?: '—') ?> · <?= e($row['named_rp'] ?: '—') ?></dd>
      <dt class="col-sm-3">Dates</dt><dd class="col-sm-9">Issue <?= wdad($row['issue_date']??null) ?> · Review <?= wdad($row['review_date']??null) ?> · Expiry <?= wdad($row['expiry_date']??null) ?></dd>
      <dt class="col-sm-3">Scope</dt><dd class="col-sm-9" style="white-space:pre-wrap;"><?= e($row['scope'] ?: '—') ?></dd>
      <dt class="col-sm-3">Conditions notes</dt><dd class="col-sm-9" style="white-space:pre-wrap;"><?= e($row['conditions_notes'] ?: '—') ?></dd>
      <dt class="col-sm-3">Covered sites</dt><dd class="col-sm-9"><?php
        $names=[]; foreach ($siteIds as $sid) { if (!empty($siteMap[$sid])) $names[]=$siteMap[$sid]; }
        echo $names ? e(implode(', ', $names)) : '—';
      ?></dd>
    </dl></div>
    <div class="table-card"><div class="card-header">Structured conditions</div>
    <table class="table" style="font-size:0.85rem;"><thead><tr><th>Applies</th><th>Condition</th><th>Notes</th></tr></thead><tbody>
    <?php foreach ($conditions as $c): ?>
    <tr>
      <td><?= !empty($c['applies'])?'<span class="badge bg-success">Yes</span>':'<span class="text-muted">No</span>' ?></td>
      <td><?= e($c['condition_label']) ?></td>
      <td class="text-muted"><?= e($c['notes'] ?: '—') ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody></table></div>
  </div>
  <div class="col-lg-4">
    <?php if ($canEdit && !empty($nextStatuses)): ?>
    <div class="form-card">
      <div class="section-heading">Advance status</div>
      <p class="small text-muted mb-2">Suspend / Expire require e-sign. Void uses SoftLifecycle.</p>
      <?php foreach ($nextStatuses as $to): ?>
        <?php if (in_array($to, ['suspended', 'expired'], true)): ?>
        <form method="POST" class="mb-2 border rounded p-2">
          <?php csrfField(); ?>
          <input type="hidden" name="advance_status" value="<?= e($to) ?>">
          <p class="small mb-2">→ <strong><?= e(WdaLicence::STATUSES[$to] ?? $to) ?></strong> — electronic signature required.</p>
          <?php $esignSignatures = $esignSignatures ?? []; $esignRequired = true; require __DIR__ . '/../partials/esign_fields.php'; ?>
          <button class="btn btn-sm btn-warning w-100">→ <?= e(WdaLicence::STATUSES[$to] ?? $to) ?></button>
        </form>
        <?php else: ?>
        <form method="POST" class="mb-2">
          <?php csrfField(); ?>
          <input type="hidden" name="advance_status" value="<?= e($to) ?>">
          <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(WdaLicence::STATUSES[$to] ?? $to) ?></button>
        </form>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
