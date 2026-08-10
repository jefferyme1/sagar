<?php
/**
 * Shared department contacts panel.
 * Expects: $partyType, $partyId, $partyContacts (array), optional $canEditPartyContacts
 */
use App\Models\PartyContact;
$partyType = $partyType ?? '';
$partyId = (int)($partyId ?? 0);
$partyContacts = $partyContacts ?? [];
$canEdit = $canEditPartyContacts ?? (
    ($partyType === 'customer' && hasAccess('customers', 'edit'))
    || ($partyType === 'supplier' && hasAccess('suppliers', 'edit'))
    || ($partyType === 'contractor' && hasAccess('premises_equipment', 'edit'))
    || hasAccess('party_contacts', 'edit')
);
$canVoid = ($partyType === 'customer' && hasAccess('customers', 'delete'))
    || ($partyType === 'supplier' && hasAccess('suppliers', 'delete'))
    || ($partyType === 'contractor' && hasAccess('premises_equipment', 'delete'))
    || hasAccess('party_contacts', 'delete')
    || hasAccess('party_contacts', 'edit');
$base = \App\Core\Url::base();
?>
<div class="form-card mb-3">
  <div class="d-flex justify-content-between align-items-center mb-2">
    <div class="section-heading mb-0"><i class="bi bi-person-rolodex me-1"></i>Department contacts</div>
    <span class="small text-muted">Active only on create · void retains history</span>
  </div>
  <div class="table-responsive">
    <table class="table table-sm align-middle mb-2" style="font-size:0.85rem">
      <thead>
        <tr>
          <th>Department</th>
          <th>Name / title</th>
          <th>Email</th>
          <th>Phone</th>
          <th>Status</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
      <?php if (empty($partyContacts)): ?>
        <tr><td colspan="6" class="text-muted text-center">No department contacts yet. Legacy fields above remain until cutover.</td></tr>
      <?php else: foreach ($partyContacts as $pc): ?>
        <tr class="<?= ($pc['status'] ?? '') === 'void' ? 'table-secondary text-muted' : '' ?>">
          <td>
            <?= e(PartyContact::DEPARTMENTS[$pc['department']] ?? $pc['department']) ?>
            <?php if (!empty($pc['is_primary'])): ?><span class="badge bg-primary ms-1">Primary</span><?php endif; ?>
          </td>
          <td>
            <?= e($pc['contact_name'] ?: '—') ?>
            <?php if (!empty($pc['job_title'])): ?><div class="small text-muted"><?= e($pc['job_title']) ?></div><?php endif; ?>
          </td>
          <td><?php if (!empty($pc['email'])): ?><a href="mailto:<?= e($pc['email']) ?>"><?= e($pc['email']) ?></a><?php else: ?>—<?php endif; ?></td>
          <td>
            <?= e($pc['phone'] ?: '—') ?>
            <?php if (!empty($pc['mobile'])): ?><div class="small text-muted"><?= e($pc['mobile']) ?></div><?php endif; ?>
          </td>
          <td>
            <span class="badge bg-<?= ($pc['status'] ?? '') === 'active' ? 'success' : 'secondary' ?>">
              <?= e(PartyContact::STATUSES[$pc['status'] ?? ''] ?? ucfirst((string)($pc['status'] ?? ''))) ?>
            </span>
          </td>
          <td class="text-end text-nowrap">
            <?php if ($canVoid && ($pc['status'] ?? '') === 'active'): ?>
            <form method="POST" action="<?= $base ?>/party-contact/void" class="d-inline"
              onsubmit="var r=prompt('Void this contact?\nMandatory reason:'); if(!r||!r.trim()){alert('Reason required');return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;">
              <?php csrfField(); ?>
              <input type="hidden" name="void_id" value="<?= (int)$pc['id'] ?>">
              <input type="hidden" name="void_reason" value="">
              <button type="submit" class="btn btn-sm btn-outline-danger">Void</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($canEdit): ?>
  <details class="mt-2">
    <summary class="btn btn-sm btn-outline-primary" style="list-style:none;cursor:pointer">+ Add department contact</summary>
    <form method="POST" action="<?= $base ?>/party-contact/save" class="mt-3 border rounded p-3 bg-light">
      <?php csrfField(); ?>
      <input type="hidden" name="party_type" value="<?= e($partyType) ?>">
      <input type="hidden" name="party_id" value="<?= (int)$partyId ?>">
      <input type="hidden" name="status" value="active">
      <p class="small text-muted mb-2">New contacts are created as <strong>Active</strong>. Void via SoftLifecycle (no hard delete).</p>
      <div class="row g-2">
        <div class="col-md-3">
          <label class="form-label small mb-0">Department *</label>
          <select name="department" class="form-select form-select-sm" required>
            <?php foreach (PartyContact::DEPARTMENTS as $k => $label): ?>
              <option value="<?= e($k) ?>"><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label small mb-0">Name</label>
          <input name="contact_name" class="form-control form-control-sm" maxlength="150">
        </div>
        <div class="col-md-3">
          <label class="form-label small mb-0">Job title</label>
          <input name="job_title" class="form-control form-control-sm" maxlength="120">
        </div>
        <div class="col-md-3">
          <label class="form-label small mb-0">Email</label>
          <input type="email" name="email" class="form-control form-control-sm" maxlength="190">
        </div>
        <div class="col-md-3">
          <label class="form-label small mb-0">Phone</label>
          <input name="phone" class="form-control form-control-sm" maxlength="50">
        </div>
        <div class="col-md-3">
          <label class="form-label small mb-0">Mobile</label>
          <input name="mobile" class="form-control form-control-sm" maxlength="50">
        </div>
        <div class="col-md-3 d-flex align-items-end">
          <div class="form-check mb-1">
            <input class="form-check-input" type="checkbox" name="is_primary" value="1" id="pc_primary_<?= e($partyType) ?>_<?= (int)$partyId ?>">
            <label class="form-check-label small" for="pc_primary_<?= e($partyType) ?>_<?= (int)$partyId ?>">Primary contact</label>
          </div>
        </div>
        <div class="col-md-3">
          <label class="form-label small mb-0">Notes</label>
          <input name="notes" class="form-control form-control-sm">
        </div>
      </div>
      <div class="mt-2 text-end">
        <button type="submit" class="btn btn-sm btn-primary">Save contact</button>
      </div>
    </form>
  </details>
  <?php endif; ?>
</div>
