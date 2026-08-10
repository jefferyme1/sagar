<?php
use App\Models\CreditNote;
function moneyCNView($n){return '£'.number_format((float)$n,2);}
function dateCNView($d){return (!$d||$d==='0000-00-00')?'—':e(date('d/m/Y',strtotime($d)));}
flash('flash_success'); flash('flash_error');
$nextStatuses = $nextStatuses ?? [];
$linkedReturns = $linkedReturns ?? [];
$gdpLinked = !empty($gdpLinked);
$status = (string)($row['status'] ?? '');
$canEdit = hasAccess('credit_notes','edit') && !in_array($status,['void','sent_to_accountant'],true);
?>
<div class="page-header">
  <div>
    <h1><?= e($row['credit_number']) ?></h1>
    <p class="text-muted mb-0"><?= e(CreditNote::STATUSES[$status] ?? $status) ?> · <?= e($row['party_type']) ?> · <?= e($row['party_name']?:'—') ?></p>
  </div>
  <div class="d-flex gap-2">
    <?php if(($row['party_type']??'')==='customer'): ?>
    <a class="btn btn-outline-primary" href="<?= \App\Core\Url::base() ?>/communication/credit-note/<?= (int)$id ?>"><i class="bi bi-envelope me-1"></i>Email</a>
    <?php endif; ?>
    <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/accounts/credit-notes">Back</a>
  </div>
</div>

<?php if ($status === 'void'): ?>
<div class="alert alert-secondary">Void<?= !empty($row['void_reason']) ? ': ' . e($row['void_reason']) : '' ?></div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-md-8">
    <div class="form-card mb-3">
      <dl class="row mb-0">
        <dt class="col-sm-3">Linked invoice</dt><dd class="col-sm-9"><?= e($row['linked_invoice_reference']?:($row['customer_invoice_number']?:'—')) ?><?php if(!empty($row['customer_invoice_id'])): ?> <a href="<?= \App\Core\Url::base() ?>/customer-invoice/<?= (int)$row['customer_invoice_id'] ?>">Open</a><?php endif; ?></dd>
        <dt class="col-sm-3">Sales order</dt><dd class="col-sm-9"><?= e($row['order_number']?:'—') ?></dd>
        <dt class="col-sm-3">Date</dt><dd class="col-sm-9"><?= dateCNView($row['credit_date']) ?></dd>
        <dt class="col-sm-3">Amounts</dt><dd class="col-sm-9">Net <?= moneyCNView($row['net_amount']) ?> · VAT <?= moneyCNView($row['vat_amount']) ?> · Gross <?= moneyCNView($row['gross_amount']) ?></dd>
        <dt class="col-sm-3">Tax category</dt><dd class="col-sm-9"><?= e($row['tax_category_name']?:'—') ?></dd>
        <dt class="col-sm-3">Reason</dt><dd class="col-sm-9"><?= nl2br(e($row['reason'])) ?></dd>
        <dt class="col-sm-3">GDP link</dt><dd class="col-sm-9"><?= $gdpLinked ? 'Yes — linked return(s); e-sign required to issue' : 'No return link' ?></dd>
      </dl>
    </div>
    <?php if (!empty($linkedReturns)): ?>
    <div class="form-card">
      <div class="section-heading">Linked returns</div>
      <ul class="mb-0">
        <?php foreach ($linkedReturns as $ret): ?>
        <li><a href="<?= \App\Core\Url::base() ?>/return/<?= (int)$ret['id'] ?>"><?= e($ret['return_number']) ?></a> · <?= e($ret['status']) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>
  </div>
  <div class="col-md-4">
    <?php if ($canEdit && !empty($nextStatuses)): ?>
    <div class="form-card mb-3">
      <div class="section-heading">Advance status</div>
      <p class="small text-muted mb-2">Forward path: draft→issued→sent_to_accountant. Void uses SoftLifecycle. E-sign on issue only when GDP-linked (returns).</p>
      <?php foreach ($nextStatuses as $to): ?>
        <?php if ($to === 'issued' && $gdpLinked): ?>
        <form method="POST" class="mb-2 border rounded p-2">
          <?php csrfField(); ?>
          <input type="hidden" name="advance_status" value="issued">
          <p class="small mb-2">→ <strong>Issued</strong> — electronic signature required (GDP-linked return).</p>
          <?php $esignSignatures = $esignSignatures ?? []; require __DIR__ . '/../partials/esign_fields.php'; ?>
          <button class="btn btn-sm btn-success w-100">→ Issued</button>
        </form>
        <?php else: ?>
        <form method="POST" class="mb-2">
          <?php csrfField(); ?>
          <input type="hidden" name="advance_status" value="<?= e($to) ?>">
          <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(CreditNote::STATUSES[$to] ?? $to) ?></button>
        </form>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (hasAccess('credit_notes','void') && $status === 'draft'): ?>
    <div class="form-card">
      <div class="section-heading">Void</div>
      <p class="small text-muted mb-2">Draft only. Issued credits cannot be voided (no allocation reversal). SoftLifecycle retains the record.</p>
      <form method="POST" onsubmit="var r=prompt('Void this credit note?\nMandatory reason:'); if(!r||!r.trim()){alert('Reason required');return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;">
        <?php csrfField(); ?>
        <input type="hidden" name="void_id" value="<?= (int)$id ?>">
        <input type="hidden" name="void_reason" value="">
        <button type="submit" class="btn btn-sm btn-outline-warning w-100">Void credit note</button>
      </form>
    </div>
    <?php elseif (hasAccess('credit_notes','void') && in_array($status, ['issued', 'sent_to_accountant'], true)): ?>
    <div class="form-card">
      <div class="section-heading">Void</div>
      <p class="small text-muted mb-0">Void blocked for <?= e(\App\Models\CreditNote::STATUSES[$status] ?? $status) ?> credits — no payment allocation reversal engine.</p>
    </div>
    <?php endif; ?>
  </div>
</div>
