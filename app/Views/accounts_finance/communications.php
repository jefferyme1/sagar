<?php
use App\Models\AccountsFinance;
function dateAC($d){return (!$d||$d==='0000-00-00')?'—':e(date('d/m/Y',strtotime($d)));}
$canEdit = hasAccess('accounts_finance', 'edit');
$canVoid = hasAccess('accounts_finance', 'void');
$statusBadge = static function (string $s): string {
    return match ($s) {
        'open' => 'primary',
        'waiting_response' => 'warning',
        'closed' => 'secondary',
        'void' => 'dark',
        default => 'secondary',
    };
};
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><i class="bi bi-chat-left-text me-2"></i>Accounts Communication Log</h1>
    <p class="text-muted mb-0">Soft-void only — no hard delete. Voided rows are retained for audit.</p>
  </div>
  <a href="<?= \App\Core\Url::base() ?>/accounts/communication/create" class="btn btn-primary">New Communication</a>
</div>
<div class="table-card">
  <table class="table" style="font-size:.84rem">
    <thead>
      <tr>
        <th>Date</th><th>Party</th><th>Subject</th><th>Notes</th><th>Status</th><th>By</th>
        <?php if ($canEdit || $canVoid): ?><th></th><?php endif; ?>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= dateAC($r['communication_date']) ?></td>
        <td><?= e($r['party_type']) ?> · <?= e($r['party_name']?:'—') ?></td>
        <td><strong><?= e($r['subject']) ?></strong></td>
        <td><?= e(mb_substr($r['notes']?:'',0,120)) ?></td>
        <td>
          <span class="badge bg-<?= $statusBadge((string)$r['status']) ?>">
            <?= e(AccountsFinance::COMM_STATUSES[$r['status']] ?? $r['status']) ?>
          </span>
        </td>
        <td><?= e($r['created_by_name']?:'—') ?></td>
        <?php if ($canEdit || $canVoid): ?>
        <td class="text-nowrap">
          <?php if ($canEdit): foreach (AccountsFinance::COMM_TRANSITIONS[$r['status']] ?? [] as $to): ?>
          <form method="POST" class="d-inline"><?php csrfField(); ?>
            <input type="hidden" name="advance_id" value="<?= (int)$r['id'] ?>">
            <input type="hidden" name="advance_status" value="<?= e($to) ?>">
            <button class="btn btn-sm btn-outline-primary" type="submit">→ <?= e(AccountsFinance::COMM_STATUSES[$to] ?? $to) ?></button>
          </form>
          <?php endforeach; endif; ?>
          <?php if ($canVoid && ($r['status'] ?? '') !== 'void'): ?>
            <?php
            $moduleSlug = 'accounts_finance';
            $recordId = (int)$r['id'];
            $recordLabel = $r['subject'];
            $voidButtonRequiredAction = 'void';
            require __DIR__ . '/../partials/void_button.php';
            unset($voidButtonRequiredAction);
            ?>
          <?php endif; ?>
        </td>
        <?php endif; ?>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<p class="small text-muted mt-2">Status path: open → waiting response → closed. SoftLifecycle void available from any non-void status.</p>
