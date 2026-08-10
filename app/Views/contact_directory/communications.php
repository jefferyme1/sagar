<?php
use App\Models\ContactDirectory;
function cdt($d){return (!$d)?'—':e(date('d/m/Y H:i',strtotime($d)));}
$canEdit = hasAccess('communication_logs', 'edit');
$canVoid = hasAccess('communication_logs', 'void');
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
    <h1><i class="bi bi-chat-left-text me-2"></i>Communication Log</h1>
    <p class="text-muted mb-0">Soft-void only — no hard delete. Voided rows are retained for audit.</p>
  </div>
  <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/communication-log/create">New Communication</a>
</div>
<div class="filter-bar mb-3">
  <form method="GET" class="row g-2">
    <div class="col-md-5"><input name="q" class="form-control" value="<?= e($q) ?>" placeholder="Search summary, party, subject"></div>
    <div class="col-md-3">
      <select name="party_type" class="form-select">
        <option value="">All parties</option>
        <?php foreach (['customer','supplier','contractor','staff','accountant','other'] as $t): ?>
          <option value="<?= $t ?>" <?= $partyType===$t?'selected':'' ?>><?= ucfirst($t) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2"><button class="btn btn-outline-primary w-100">Filter</button></div>
  </form>
</div>
<div class="table-card">
  <table class="table" style="font-size:.83rem">
    <thead>
      <tr>
        <th>Date/Time</th><th>Party</th><th>Method</th><th>Reason</th><th>Subject</th>
        <th>Summary</th><th>Follow-up</th><th>Status</th><th>By</th><?php if ($canEdit || $canVoid): ?><th></th><?php endif; ?>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= cdt($r['contact_datetime']) ?></td>
        <td><?= e($r['party_type']) ?> · <?= e($r['party_name']?:'—') ?></td>
        <td><?= e($r['method']) ?></td>
        <td><?= e($r['reason']) ?></td>
        <td><strong><?= e($r['subject']) ?></strong></td>
        <td><?= e(mb_substr($r['summary'],0,120)) ?></td>
        <td><?= $r['follow_up_required']?'Due '.e($r['follow_up_due_date']):'—' ?></td>
        <td>
          <span class="badge bg-<?= $statusBadge((string)$r['status']) ?>">
            <?= e(ContactDirectory::COMM_STATUSES[$r['status']] ?? $r['status']) ?>
          </span>
        </td>
        <td><?= e($r['created_by_name']?:'—') ?></td>
        <?php if ($canEdit || $canVoid): ?>
        <td class="text-nowrap">
          <?php if ($canEdit): foreach (ContactDirectory::TRANSITIONS[$r['status']] ?? [] as $to): ?>
          <form method="POST" class="d-inline"><?php csrfField(); ?>
            <input type="hidden" name="advance_id" value="<?= (int)$r['id'] ?>">
            <input type="hidden" name="advance_status" value="<?= e($to) ?>">
            <button class="btn btn-sm btn-outline-primary" type="submit">→ <?= e(ContactDirectory::COMM_STATUSES[$to] ?? $to) ?></button>
          </form>
          <?php endforeach; endif; ?>
          <?php if ($canVoid && ($r['status'] ?? '') !== 'void'): ?>
            <?php
            $moduleSlug = 'communication_logs';
            $recordId = (int)$r['id'];
            $recordLabel = $r['subject'];
            $voidButtonRequiredAction = 'void';
            require __DIR__ . '/../partials/void_button.php';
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
