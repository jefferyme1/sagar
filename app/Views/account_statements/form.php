<?php
use App\Models\AccountStatement;
$allowedStatuses = $allowedStatuses ?? array_keys(AccountStatement::CREATE_STATUSES);
?>
<?php $suggestedOpening = $suggestedOpening ?? null; ?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<p class="text-muted">Open-item snapshot: unpaid invoices and issued credits in the period. Paid, void and draft are excluded. Not a bank statement and not a payment-allocation ledger.</p>
<?php if(!empty($errors['db'])): ?><div class="alert alert-danger"><?= e($errors['db']) ?></div><?php endif; ?>
<?php if(!empty($errors) && empty($errors['db'])): ?><div class="alert alert-danger"><?php foreach($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div><?php endif; ?>
<div class="form-card">
<form method="POST"><?php csrfField(); ?>
<div class="row g-3">
  <div class="col-md-3"><label>Party Type</label><select name="party_type" class="form-select"><option value="customer" <?= ($d['party_type']??'')==='customer'?'selected':'' ?>>Customer</option><option value="supplier" <?= ($d['party_type']??'')==='supplier'?'selected':'' ?>>Supplier</option></select></div>
  <div class="col-md-4"><label>Party</label><select name="party_id" class="form-select" required><option value="">— choose customer or supplier —</option><?php foreach($customers as $c): ?><option value="<?= $c['id'] ?>" data-party-type="customer" <?= (int)($d['party_id']??0)===(int)$c['id'] && ($d['party_type']??'')==='customer'?'selected':'' ?>>Customer: <?= e($c['customer_name']) ?></option><?php endforeach; ?><?php foreach($suppliers as $s): ?><option value="<?= $s['id'] ?>" data-party-type="supplier" <?= (int)($d['party_id']??0)===(int)$s['id'] && ($d['party_type']??'')==='supplier'?'selected':'' ?>>Supplier: <?= e($s['company_name']) ?></option><?php endforeach; ?></select><div class="form-text">Party type must match the selected row (validated on save).</div></div>
  <div class="col-md-2"><label>Opening Balance</label><input type="number" step="0.01" name="opening_balance" class="form-control" value="<?= e($d['opening_balance']) ?>"><?php if ($suggestedOpening !== null): ?><div class="form-text">Prior closing: £<?= number_format((float)$suggestedOpening, 2) ?></div><?php endif; ?></div>
  <div class="col-md-3"><label>Status</label><select name="status" class="form-select"><?php foreach($allowedStatuses as $k): ?><option value="<?= e($k) ?>" <?= ($d['status']??'')===$k?'selected':'' ?>><?= e(AccountStatement::STATUS[$k]??$k) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><label>Period Start</label><input type="date" name="period_start" class="form-control" value="<?= e($d['period_start']) ?>"></div>
  <div class="col-md-3"><label>Period End</label><input type="date" name="period_end" class="form-control" value="<?= e($d['period_end']) ?>"></div>
  <div class="col-md-3"><label>Statement Date</label><input type="date" name="statement_date" class="form-control" value="<?= e($d['statement_date']) ?>"></div>
  <div class="col-12"><label>Notes</label><textarea name="notes" class="form-control"><?= e($d['notes']) ?></textarea></div>
</div>
<div class="mt-4 text-end"><button class="btn btn-primary">Generate Statement</button></div>
</form>
</div>
