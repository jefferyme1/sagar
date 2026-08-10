<?php
use App\Models\TransportProvider;
function tvp($d){return (!$d||$d==='0000-00-00')?'—':e(date('d/m/Y',strtotime($d)));}
$status = $row['approval_status'] ?? 'pending';
$badge = [
    'pending'=>'warning','approved'=>'success','conditional'=>'info',
    'suspended'=>'danger','rejected'=>'dark','inactive'=>'secondary','void'=>'dark',
];
$nextStatuses = $nextStatuses ?? [];
$canEdit = hasAccess('transport_providers','edit') && $status !== 'void';
$canVoid = hasAccess('transport_providers','void') && $status !== 'void';
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><?= e($row['provider_number']) ?>
      <span class="badge bg-<?= $badge[$status] ?? 'secondary' ?>"><?= e(TransportProvider::STATUS[$status] ?? $status) ?></span>
    </h1>
    <p class="text-muted mb-0"><?= e($row['company_name']) ?></p>
  </div>
  <div class="d-flex gap-2">
    <?php if ($canEdit): ?>
    <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/transport-provider/<?= (int)$id ?>/edit">Edit</a>
    <?php endif; ?>
    <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/transport-provider">Back</a>
  </div>
</div>
<?php if (($canEdit && !empty($nextStatuses)) || $canVoid): ?>
<div class="alert alert-light border mb-3">
  <?php if ($canEdit && !empty($nextStatuses)): ?>
  <strong class="me-2">Advance approval status</strong>
  <?php foreach ($nextStatuses as $to): ?>
  <form method="POST" class="d-inline me-1"><?php csrfField(); ?>
    <input type="hidden" name="advance_status" value="<?= e($to) ?>">
    <button class="btn btn-sm btn-outline-primary">→ <?= e(TransportProvider::STATUS[$to] ?? $to) ?></button>
  </form>
  <?php endforeach; ?>
  <?php endif; ?>
  <?php if ($canVoid): ?>
  <form method="POST" class="d-inline float-end" onsubmit="return confirm('Void this transport provider?');"><?php csrfField(); ?>
    <input type="hidden" name="void_id" value="<?= (int)$id ?>">
    <input type="hidden" name="void_reason" value="Voided from Transport / 3PL view">
    <button class="btn btn-sm btn-outline-danger" type="submit">Void</button>
  </form>
  <?php endif; ?>
</div>
<?php endif; ?>
<div class="form-card">
  <dl class="row mb-0">
    <dt class="col-sm-3">Capability</dt><dd class="col-sm-9"><?= e(TransportProvider::CAPABILITY[$row['temperature_capability']] ?? $row['temperature_capability']) ?></dd>
    <dt class="col-sm-3">Contact</dt><dd class="col-sm-9"><?= e($row['contact_name']?:'—') ?> · <?= e($row['phone']?:'') ?> · <?= e($row['email']?:'') ?></dd>
    <dt class="col-sm-3">Agreement</dt><dd class="col-sm-9"><?= e($row['agreement_number']?:'—') ?></dd>
    <dt class="col-sm-3">Review</dt><dd class="col-sm-9"><?= tvp($row['review_date']) ?> · Approved by <?= e($row['approved_by_name']?:'—') ?><?php if (!empty($row['status_changed_at'])): ?> · Status changed <?= e($row['status_changed_at']) ?><?php endif; ?></dd>
    <dt class="col-sm-3">Collection Responsibility</dt><dd class="col-sm-9"><?= nl2br(e($row['collection_responsibility']?:'—')) ?></dd>
    <dt class="col-sm-3">Documents</dt><dd class="col-sm-9">GDP <?= e($row['gdp_declaration_file']?:'—') ?> / Insurance <?= e($row['insurance_file']?:'—') ?> / Licence <?= e($row['licence_file']?:'—') ?></dd>
    <?php if (!empty($row['notes'])): ?>
    <dt class="col-sm-3">Notes</dt><dd class="col-sm-9"><?= nl2br(e($row['notes'])) ?></dd>
    <?php endif; ?>
  </dl>
</div>
