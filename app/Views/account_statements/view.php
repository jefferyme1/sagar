<?php
use App\Models\AccountStatement;
function asvgbp($n){return '£'.number_format((float)$n,2);}
function asvd($d){return (!$d||$d==='0000-00-00')?'—':e(date('d/m/Y',strtotime($d)));}
flash('flash_success'); flash('flash_error');
$st = (string)($row['status'] ?? 'draft');
$canEdit = hasAccess('account_statements', 'edit');
$canVoid = hasAccess('account_statements', 'delete');
$nextStatuses = $nextStatuses ?? [];
?>
<div class="page-header">
  <div>
    <h1><?= e($row['statement_number']) ?></h1>
    <p class="text-muted mb-0"><?= e($row['party_type']) ?> · <?= e($row['party_name']) ?> · <?= e(AccountStatement::STATUS[$st] ?? $st) ?></p>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/account-statement">Back</a>
    <button onclick="window.print()" class="btn btn-outline-primary">Print</button>
  </div>
</div>
<?php if ($st === 'void'): ?>
<div class="alert alert-secondary">Voided<?= !empty($row['void_reason']) ? ': ' . e($row['void_reason']) : '' ?>. Retained for audit.</div>
<?php endif; ?>
<div class="row g-3">
  <div class="col-lg-8">
    <div class="form-card">
      <p class="mb-1">Period <?= asvd($row['period_start']) ?> to <?= asvd($row['period_end']) ?></p>
      <p class="mb-1">Opening <?= asvgbp($row['opening_balance']) ?> · Debits <?= asvgbp($row['total_debits']) ?> · Credits <?= asvgbp($row['total_credits']) ?> · <strong>Closing <?= asvgbp($row['closing_balance']) ?></strong></p>
      <p class="mb-0 small text-muted">Open-item snapshot at generation (paid/void/draft excluded). part_paid uses full gross — this portal has no payment allocation amounts. Status: <?= e(AccountStatement::STATUS[$st] ?? $st) ?><?php if (!empty($row['status_changed_at'])): ?> (changed <?= e($row['status_changed_at']) ?>)<?php endif; ?></p>
    </div>
    <div class="table-card mt-3">
      <table class="table">
        <thead><tr><th>Date</th><th>Reference</th><th>Description</th><th>Debit</th><th>Credit</th></tr></thead>
        <tbody>
        <?php foreach($lines as $l): ?>
        <tr><td><?= asvd($l['line_date']) ?></td><td><?= e($l['reference']) ?></td><td><?= e($l['description']) ?></td><td><?= asvgbp($l['debit']) ?></td><td><?= asvgbp($l['credit']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th colspan="3">Totals</th><th><?= asvgbp($row['total_debits']) ?></th><th><?= asvgbp($row['total_credits']) ?></th></tr></tfoot>
      </table>
    </div>
  </div>
  <div class="col-lg-4">
    <?php if ($canEdit && !empty($nextStatuses)): ?>
    <div class="form-card">
      <div class="section-heading">Advance status</div>
      <p class="small text-muted mb-2">draft→generated→sent. Void uses SoftLifecycle.</p>
      <?php foreach ($nextStatuses as $to): ?>
      <form method="POST" class="mb-2 border rounded p-2">
        <?php csrfField(); ?>
        <input type="hidden" name="advance_status" value="<?= e($to) ?>">
        <p class="small mb-1">→ <?= e(AccountStatement::STATUS[$to] ?? $to) ?></p>
        <button class="btn btn-sm btn-outline-primary w-100">Advance</button>
      </form>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if ($canVoid && $st !== 'void'): ?>
    <div class="form-card mt-2">
      <form method="POST" onsubmit="var r=prompt('Void statement?\nMandatory reason:'); if(!r||!r.trim()){alert('Reason required');return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;">
        <?php csrfField(); ?>
        <input type="hidden" name="void_id" value="<?= (int)$id ?>">
        <input type="hidden" name="void_reason" value="">
        <button type="submit" class="btn btn-sm btn-outline-warning w-100">Void</button>
      </form>
    </div>
    <?php endif; ?>
  </div>
</div>
