<?php
$statuses=$type==='customer'
 ? ['sent'=>'Sent','pending'=>'Payment Pending','part_paid'=>'Part Paid','paid'=>'Paid','overdue'=>'Overdue','cancelled'=>'Cancelled','credit_note_issued'=>'Credit Note Issued','sent_to_accountant'=>'Sent to Accountant']
 : ['received'=>'Received','pending'=>'Payment Pending','part_paid'=>'Part Paid','paid'=>'Paid','overdue'=>'Overdue','cancelled'=>'Cancelled','sent_to_accountant'=>'Sent to Accountant'];
?>
<div class="page-header"><div><h1><?= e($pageTitle) ?></h1><p class="text-muted mb-0">Finance fields only. Products, quantities, rates, VAT, batch and expiry remain locked.</p></div></div>
<form method="POST"><?php csrfField(); ?>
  <div class="form-card"><div class="row g-3">
    <div class="col-md-4"><label>Invoice</label><input class="form-control field-locked" value="<?= e($row['reference']) ?>" readonly></div>
    <div class="col-md-4"><label>Customer / Supplier</label><input class="form-control field-locked" value="<?= e($row['party_name']) ?>" readonly></div>
    <div class="col-md-4"><label>Gross Amount</label><input class="form-control field-locked" value="£<?= number_format((float)$row['gross_amount'],2) ?>" readonly></div>
    <div class="col-md-4"><label>Terms / Due</label><input class="form-control field-locked" value="<?= e($row['payment_terms_label'].' · '.$row['due_date']) ?>" readonly></div>
    <div class="col-md-4"><label>Payment Status</label><select name="payment_status" class="form-select"><?php foreach($statuses as $code=>$label): ?><option value="<?= e($code) ?>" <?= $d['payment_status']===$code?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-4"><label>Paid Date</label><input type="date" name="paid_date" class="form-control" value="<?= e($d['paid_date']) ?>"></div>
    <div class="col-md-6"><label>Bank Reference</label><input name="bank_reference" class="form-control" value="<?= e($d['bank_reference']) ?>"></div>
  </div><div class="mt-4 text-end"><a href="<?= \App\Core\Url::base() ?>/accounts/payment-tracker" class="btn btn-outline-secondary">Cancel</a> <button class="btn btn-primary">Update payment</button></div></div>
</form>
