<?php
use App\Models\EmailReminder;
function erd($d){return (!$d)?'—':e(date('d/m/Y H:i',strtotime($d)));}
flash('flash_success'); flash('flash_error');
$canCancel = hasAccess('email_reminders', 'delete');
?>
<div class="page-header">
  <div>
    <h1><i class="bi bi-envelope-bell me-2"></i>Email Reminders</h1>
    <p class="text-muted mb-0">Queued/dry-run reminders for training, SOP signoff, calibration, CAPA and licence tasks. No SMTP send is performed by this module.</p>
  </div>
  <div>
    <a class="btn btn-outline-primary" href="?generate=1">Generate Due</a>
    <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/email-reminder/create">New Reminder</a>
  </div>
</div>
<div class="row g-3 mb-3">
  <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= $kpis['queued'] ?></div><div class="stat-label">Queued</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= $kpis['sent'] ?></div><div class="stat-label">Sent</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value text-danger"><?= $kpis['failed'] ?></div><div class="stat-label">Failed</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value text-warning"><?= $kpis['suggested'] ?></div><div class="stat-label">Suggested Now</div></div></div>
</div>
<div class="table-card mb-3">
  <div class="card-header">Reminder Queue</div>
  <table class="table" style="font-size:.83rem">
    <thead><tr><th>#</th><th>Type</th><th>Target</th><th>Recipient</th><th>Subject</th><th>Due</th><th>Send After</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach($rows as $r):
      $st = (string)$r['status'];
    ?>
    <tr>
      <td><?= e($r['reminder_number']) ?></td>
      <td><?= e(EmailReminder::TYPES[$r['reminder_type']]??$r['reminder_type']) ?></td>
      <td><?= e($r['target_module']?:'—') ?> #<?= e($r['target_id']?:'') ?></td>
      <td><?= e($r['recipient_email']) ?></td>
      <td><?= e($r['subject']) ?></td>
      <td><?= erd($r['due_date']) ?></td>
      <td><?= erd($r['send_after']) ?></td>
      <td><?= e(EmailReminder::STATUS[$st] ?? $st) ?></td>
      <td class="text-nowrap">
        <?php if (in_array('dry_run', EmailReminder::TRANSITIONS[$st] ?? [], true)): ?>
        <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/email-reminder/<?= (int)$r['id'] ?>/dry-run">Dry Run</a>
        <?php endif; ?>
        <?php if ($canCancel && !in_array($st, ['sent', 'cancelled'], true)): ?>
        <form method="POST" class="d-inline" onsubmit="var r=prompt('Cancel reminder?\nMandatory reason:'); if(!r||!r.trim()){alert('Reason required');return false;} this.querySelector('[name=cancel_reason]').value=r.trim(); return true;">
          <?php csrfField(); ?>
          <input type="hidden" name="cancel_id" value="<?= (int)$r['id'] ?>">
          <input type="hidden" name="cancel_reason" value="">
          <button type="submit" class="btn btn-sm btn-outline-warning">Cancel</button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<div class="table-card">
  <div class="card-header">Current Suggestions</div>
  <table class="table" style="font-size:.82rem">
    <thead><tr><th>Type</th><th>Target</th><th>Recipient</th><th>Subject</th><th>Due</th></tr></thead>
    <tbody>
    <?php foreach($suggestions as $s): ?>
    <tr>
      <td><?= e($s['reminder_type']) ?></td>
      <td><?= e($s['target_module']) ?> #<?= e($s['target_id']) ?></td>
      <td><?= e($s['recipient_email']) ?></td>
      <td><?= e($s['subject']) ?></td>
      <td><?= e($s['due_date']) ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
