<?php use App\Models\ContactDirectory; ?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>
<?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="form-card">
  <form method="POST" id="commForm"><?php csrfField(); ?>
    <div class="row g-3">
      <div class="col-md-3">
        <label>Party Type</label>
        <select name="party_type" class="form-select">
          <?php foreach (['customer','supplier','contractor','staff','accountant','other'] as $t): ?>
            <option value="<?= $t ?>" <?= $d['party_type']===$t?'selected':'' ?>><?= ucfirst($t) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2"><label>Party ID</label><input name="party_id" class="form-control" value="<?= e($d['party_id']) ?>"></div>
      <div class="col-md-4"><label>Party Name</label><input name="party_name" class="form-control" value="<?= e($d['party_name']) ?>"></div>
      <div class="col-md-3"><label>Date/Time</label><input type="datetime-local" name="contact_datetime" class="form-control" value="<?= e($d['contact_datetime']) ?>"></div>
      <div class="col-md-3">
        <label>Method</label>
        <select name="method" id="commMethod" class="form-select">
          <?php foreach (ContactDirectory::METHODS as $k=>$v): if ($k==='in_person') continue; ?>
            <option value="<?= e($k) ?>" <?= $d['method']===$k?'selected':'' ?>><?= e($v) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="form-text" id="methodHint">Email/WhatsApp: open link then log summary. Phone/letter/meeting: log only.</div>
      </div>
      <div class="col-md-3">
        <label>Reason</label>
        <select name="reason" class="form-select">
          <?php foreach (ContactDirectory::REASONS as $k=>$v): ?>
            <option value="<?= e($k) ?>" <?= $d['reason']===$k?'selected':'' ?>><?= e($v) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3"><label>Person Contacted</label><input name="person_contacted" class="form-control" value="<?= e($d['person_contacted']) ?>"></div>
      <div class="col-md-3">
        <label>Status</label>
        <select name="status" class="form-select">
          <?php foreach (ContactDirectory::CREATE_STATUSES as $k => $label): ?>
            <option value="<?= e($k) ?>" <?= ($d['status'] ?? 'open') === $k ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="form-text">Create as Open; advance on the list.</div>
      </div>
      <div class="col-md-4 method-email">
        <label>Contact email (for mailto)</label>
        <input type="email" name="contact_email" id="contactEmail" class="form-control" value="<?= e($d['contact_email'] ?? '') ?>">
      </div>
      <div class="col-md-4 method-whatsapp">
        <label>Contact phone / WhatsApp</label>
        <input name="contact_phone" id="contactPhone" class="form-control" value="<?= e($d['contact_phone'] ?? '') ?>" placeholder="+447...">
      </div>
      <div class="col-md-4 method-link-actions d-flex align-items-end gap-2">
        <a href="#" id="openMailto" class="btn btn-outline-primary btn-sm d-none" target="_blank">Open email (mailto)</a>
        <a href="#" id="openWhatsapp" class="btn btn-outline-success btn-sm d-none" target="_blank">Open WhatsApp</a>
      </div>
      <div class="col-12"><label>Subject</label><input name="subject" id="commSubject" class="form-control" value="<?= e($d['subject']) ?>"></div>
      <div class="col-12">
        <label>Summary <span class="text-danger">*</span></label>
        <textarea name="summary" id="commSummary" rows="5" class="form-control <?= isset($errors['summary'])?'is-invalid':'' ?>"><?= e($d['summary']) ?></textarea>
        <div class="form-text">Required for all methods — especially email/WhatsApp after using the compose link.</div>
      </div>
      <div class="col-md-4"><label>Attachment File Path</label><input name="attachment_file" class="form-control" value="<?= e($d['attachment_file']) ?>"></div>
      <div class="col-md-2">
        <label>Follow-up</label>
        <select name="follow_up_required" class="form-select">
          <option value="0">No</option>
          <option value="1" <?= ($d['follow_up_required'] ?? '') === '1' ? 'selected' : '' ?>>Yes</option>
        </select>
      </div>
      <div class="col-md-3"><label>Follow-up Due</label><input type="date" name="follow_up_due_date" class="form-control" value="<?= e($d['follow_up_due_date']) ?>"></div>
      <div class="col-md-3">
        <label>Owner</label>
        <select name="follow_up_owner" class="form-select">
          <option value="">—</option>
          <?php foreach ($users as $u): ?>
            <option value="<?= $u['id'] ?>" <?= (string)($d['follow_up_owner'] ?? '') === (string)$u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="mt-4 text-end"><button class="btn btn-primary">Save log</button></div>
  </form>
</div>
<script>
(function () {
  var method = document.getElementById('commMethod');
  var mailto = document.getElementById('openMailto');
  var wa = document.getElementById('openWhatsapp');
  var email = document.getElementById('contactEmail');
  var phone = document.getElementById('contactPhone');
  var subject = document.getElementById('commSubject');
  var summary = document.getElementById('commSummary');
  function digits(p) { return (p || '').replace(/[^\d]/g, ''); }
  function refresh() {
    var m = method.value;
    mailto.classList.toggle('d-none', m !== 'email');
    wa.classList.toggle('d-none', m !== 'whatsapp');
    document.querySelectorAll('.method-email').forEach(function (el) { el.style.display = (m === 'email') ? '' : 'none'; });
    document.querySelectorAll('.method-whatsapp').forEach(function (el) { el.style.display = (m === 'whatsapp' || m === 'phone') ? '' : 'none'; });
    if (m === 'email' && email.value) {
      mailto.href = 'mailto:' + encodeURIComponent(email.value)
        + '?subject=' + encodeURIComponent(subject.value || '')
        + '&body=' + encodeURIComponent(summary.value || '');
    }
    if (m === 'whatsapp') {
      var n = digits(phone.value);
      wa.href = n ? ('https://wa.me/' + n + '?text=' + encodeURIComponent((subject.value ? subject.value + '\n\n' : '') + (summary.value || ''))) : '#';
    }
  }
  [method, email, phone, subject, summary].forEach(function (el) {
    if (el) el.addEventListener('input', refresh);
    if (el) el.addEventListener('change', refresh);
  });
  refresh();
})();
</script>
