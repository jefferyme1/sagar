<?php
function gbpP($n){return '£'.number_format((float)$n,2);}
function ddP(?string $d){return (!$d||$d==='0000-00-00')?'—':e(date('d/m/Y',strtotime($d)));}
$ledgerPayments = $ledgerPayments ?? [];
$canVoid = hasAccess('accounts_finance', 'void');
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header"><div><h1>Payment Tracker</h1><p class="text-muted mb-0">Invoice-derived tracker plus standalone accounts payment ledger. SoftLifecycle void on unsettled ledger rows only — paid/part_paid and rows with bank evidence cannot be voided (no allocation reversal engine).</p></div><a href="?export=csv" class="btn btn-outline-success">Export CSV</a></div>
<div class="table-card mb-4"><div class="card-header"><strong>Invoice payments</strong></div><table class="table"><thead><tr><th>Type</th><th>Reference</th><th>Party</th><th>Amount</th><th>Terms</th><th>Due</th><th>Days Overdue</th><th>Status</th><th>Bank Ref</th><th></th></tr></thead><tbody><?php foreach($payments as $p): $days=($p['due_date']&&strtotime($p['due_date'])<time())?floor((time()-strtotime($p['due_date']))/86400):0; ?><tr class="<?= $days>0?'table-warning':'' ?>"><td><?= e($p['party_type']) ?></td><td><?= e($p['invoice_reference']) ?></td><td><?= e($p['party_name']?:'—') ?></td><td><?= gbpP($p['amount']) ?></td><td><?= e($p['payment_terms_label']??'—') ?></td><td><?= ddP($p['due_date']) ?></td><td><?= $days ?></td><td><?= e($p['payment_status']) ?></td><td><?= e($p['bank_reference']?:'—') ?></td><td><?php if(in_array($p['party_type'],['customer','supplier'],true)&&hasAccess('accounts_finance','edit')): ?><a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::base() ?>/accounts/payment/<?= e($p['party_type']) ?>/<?= (int)$p['ref_id'] ?>">Update</a><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php if (!empty($ledgerPayments)): ?>
<div class="table-card"><div class="card-header"><strong>Accounts payment ledger</strong> <span class="text-muted small">(accounts_payments — SoftLifecycle void)</span></div><table class="table" style="font-size:.84rem"><thead><tr><th>Type</th><th>Reference</th><th>Party</th><th>Amount</th><th>Due</th><th>Status</th><th>Bank Ref</th><th></th></tr></thead><tbody><?php foreach ($ledgerPayments as $lp): ?><tr><td><?= e($lp['party_type']) ?></td><td><?= e($lp['invoice_reference']) ?></td><td><?= e($lp['party_name'] ?: '—') ?></td><td><?= gbpP($lp['amount']) ?></td><td><?= ddP($lp['due_date'] ?? null) ?></td><td><?= e(\App\Models\AccountsFinance::PAYMENT_STATUSES[$lp['payment_status']] ?? $lp['payment_status']) ?></td><td><?= e($lp['bank_reference'] ?: '—') ?></td><td class="text-nowrap"><?php
$lpStatus = (string)($lp['payment_status'] ?? '');
$lpSettled = in_array($lpStatus, ['paid', 'part_paid', 'void'], true)
    || !empty($lp['paid_date'])
    || trim((string)($lp['bank_reference'] ?? '')) !== '';
if ($canVoid && !$lpSettled):
    $moduleSlug='accounts_finance'; $recordId=(int)$lp['id']; $recordLabel=$lp['invoice_reference']; $voidButtonRequiredAction='void';
    require __DIR__.'/../partials/void_button.php';
    unset($voidButtonRequiredAction);
elseif ($canVoid && $lpStatus !== 'void'):
    ?><span class="small text-muted">Void blocked</span><?php
endif; ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php endif; ?>
