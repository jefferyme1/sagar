<?php
$base = \App\Core\Url::base();
$kpiMeta = [
    'partner_dossiers_pending_rp' => [
        'label' => 'Partner Dossiers Awaiting RP',
        'icon' => 'bi-person-check',
        'href' => $base . '/qualification?queue=awaiting_rp',
        'tone' => 'bg-warning-soft',
    ],
    'open_capas' => ['label' => 'Open CAPAs', 'icon' => 'bi-wrench', 'href' => $base . '/capa', 'tone' => 'bg-warning-soft'],
    'open_deviations' => ['label' => 'Open Deviations', 'icon' => 'bi-exclamation-triangle', 'href' => $base . '/deviation', 'tone' => 'bg-danger-soft'],
    'open_recalls' => ['label' => 'Open Recalls', 'icon' => 'bi-megaphone', 'href' => $base . '/recall', 'tone' => 'bg-danger-soft'],
    'excursions_pending_rp' => ['label' => 'Excursions Pending RP', 'icon' => 'bi-thermometer-sun', 'href' => $base . '/temperature-excursion', 'tone' => 'bg-warning-soft'],
    'training_overdue' => ['label' => 'Training Overdue', 'icon' => 'bi-mortarboard', 'href' => $base . '/training-matrix', 'tone' => 'bg-info-soft'],
    'licence_expiry' => ['label' => 'Licence Review ≤90d', 'icon' => 'bi-card-checklist', 'href' => $base . '/company-sites', 'tone' => 'bg-accent-soft'],
    'sop_signoffs_due' => ['label' => 'SOP Signoffs Due', 'icon' => 'bi-pen', 'href' => $base . '/sop-signoff', 'tone' => 'bg-primary-soft'],
];
$errors = $errors ?? [];
$d = $d ?? ['staff_user_id' => 0, 'subject' => '', 'summary' => ''];
$staffUsers = $staffUsers ?? [];
$showPartnerPending = !empty($showPartnerPending);
$partnerPendingQueue = $partnerPendingQueue ?? [];
$partnerPendingCount = (int)($kpis['partner_dossiers_pending_rp'] ?? 0);
?>
<?php flash('flash_success'); flash('flash_error'); ?>

<div class="page-header">
  <div>
    <h1><i class="bi bi-person-badge me-2"></i>RP Portal</h1>
    <p class="text-muted mb-0" style="max-width:40rem">Responsible Person dashboard — partner dossier review, open quality actions, cold-chain disposition, training and licence watch-list.</p>
  </div>
</div>

<section class="portal-kpi-grid-v2 mb-4" aria-label="RP Portal key performance indicators">
<?php foreach ($kpis as $k => $v):
  $meta = $kpiMeta[$k] ?? ['label' => ucwords(str_replace('_', ' ', $k)), 'icon' => 'bi-bar-chart', 'href' => $base . '/', 'tone' => 'bg-primary-soft'];
  $value = (int)$v;
  $zeroClass = $value === 0 ? ' portal-kpi-card-v2--zero' : '';
  $ariaLabel = $meta['label'] . ': ' . $value;
?>
  <a href="<?= e($meta['href']) ?>"
     class="portal-kpi-card-v2<?= $zeroClass ?>"
     aria-label="<?= e($ariaLabel) ?>">
    <span class="portal-kpi-card-v2__icon <?= e($meta['tone']) ?>" aria-hidden="true">
      <i class="bi <?= e($meta['icon']) ?>"></i>
    </span>
    <span class="portal-kpi-card-v2__body">
      <span class="portal-kpi-card-v2__value"><?= $value ?></span>
      <span class="portal-kpi-card-v2__label"><?= e($meta['label']) ?></span>
    </span>
  </a>
<?php endforeach; ?>
</section>

<?php if ($showPartnerPending): ?>
<div class="table-card mb-4" id="rp-partner-pending-queue">
  <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
    <span><i class="bi bi-hourglass-split me-2 text-warning"></i>Partner dossiers awaiting RP</span>
    <a href="<?= e($base . '/qualification?queue=awaiting_rp') ?>" class="btn btn-sm btn-outline-secondary">View all</a>
  </div>
  <div class="table-responsive">
    <table class="table" style="font-size:0.83rem;">
      <thead>
        <tr>
          <th>Type</th>
          <th>Partner</th>
          <th>Dossier</th>
          <th>Submitted / awaiting</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
      <?php if ($partnerPendingCount === 0 || empty($partnerPendingQueue)): ?>
        <tr>
          <td colspan="5" class="text-center text-muted py-4">No partner dossiers awaiting RP approval</td>
        </tr>
      <?php else: ?>
        <?php foreach ($partnerPendingQueue as $row):
          $partyType = (string)($row['party_type'] ?? '');
          $typeLabel = $partyType === 'customer' ? 'Customer' : ($partyType === 'supplier' ? 'Supplier' : ucfirst($partyType ?: '—'));
          $partnerName = trim((string)($row['customer_name'] ?? '')) !== ''
              ? (string)$row['customer_name']
              : (trim((string)($row['company_name'] ?? '')) !== '' ? (string)$row['company_name'] : '—');
          $dossierRef = trim((string)($row['qualification_number'] ?? ''));
          $submittedAt = (string)($row['submitted_at'] ?? '');
          $submittedHint = ($submittedAt !== '' && !str_starts_with($submittedAt, '0000-00-00'))
              ? ('Submitted ' . $submittedAt)
              : 'Awaiting RP approval';
          if (!empty($row['submitted_by_name'])) {
              $submittedHint .= ' · by ' . (string)$row['submitted_by_name'];
          }
        ?>
        <tr>
          <td><span class="badge bg-light text-dark border"><?= e($typeLabel) ?></span></td>
          <td class="fw-semibold"><?= e($partnerName) ?></td>
          <td><?= $dossierRef !== '' ? e($dossierRef) : '—' ?></td>
          <td class="text-muted"><?= e($submittedHint) ?></td>
          <td class="text-nowrap">
            <a class="btn btn-sm btn-outline-primary" href="<?= e($base . '/qualification/' . (int)($row['id'] ?? 0)) ?>">
              <i class="bi bi-eye me-1"></i>Review
            </a>
          </td>
        </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-5">
    <div class="form-card h-100">
      <div class="section-heading">Quick links</div>
      <div class="d-flex flex-column gap-2">
        <a class="btn btn-outline-primary text-start" href="<?= $base ?>/capa"><i class="bi bi-wrench me-2"></i>CAPAs</a>
        <a class="btn btn-outline-primary text-start" href="<?= $base ?>/deviation"><i class="bi bi-exclamation-triangle me-2"></i>Deviations</a>
        <a class="btn btn-outline-primary text-start" href="<?= $base ?>/recall"><i class="bi bi-megaphone me-2"></i>Recalls</a>
        <a class="btn btn-outline-primary text-start" href="<?= $base ?>/temperature-excursion"><i class="bi bi-thermometer-sun me-2"></i>Temperature Excursions</a>
        <a class="btn btn-outline-primary text-start" href="<?= $base ?>/sop-signoff"><i class="bi bi-pen me-2"></i>SOP Signoffs</a>
        <a class="btn btn-outline-primary text-start" href="<?= $base ?>/production-release"><i class="bi bi-rocket-takeoff me-2"></i>Production Releases</a>
        <a class="btn btn-outline-primary text-start" href="<?= $base ?>/electronic-signature"><i class="bi bi-pen-fill me-2"></i>Electronic Signatures</a>
      </div>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="form-card">
      <div class="section-heading">Message to staff</div>
      <p class="text-muted small">Creates a communication log entry (party = staff) and a portal notification.</p>
      <form method="POST" novalidate>
        <?php csrfField(); ?>
        <input type="hidden" name="message_staff" value="1">
        <div class="mb-3">
          <label class="form-label">Staff member</label>
          <select name="staff_user_id" class="form-select <?= isset($errors['staff_user_id']) ? 'is-invalid' : '' ?>">
            <option value="">— select —</option>
            <?php foreach ($staffUsers as $u): ?>
            <option value="<?= (int)$u['id'] ?>" <?= (int)$d['staff_user_id'] === (int)$u['id'] ? 'selected' : '' ?>>
              <?= e($u['name']) ?> (<?= e($u['role']) ?>)
            </option>
            <?php endforeach; ?>
          </select>
          <?php if (!empty($errors['staff_user_id'])): ?><div class="invalid-feedback d-block"><?= e($errors['staff_user_id']) ?></div><?php endif; ?>
        </div>
        <div class="mb-3">
          <label class="form-label">Subject</label>
          <input type="text" name="subject" class="form-control <?= isset($errors['subject']) ? 'is-invalid' : '' ?>" maxlength="255" value="<?= e($d['subject']) ?>">
          <?php if (!empty($errors['subject'])): ?><div class="invalid-feedback d-block"><?= e($errors['subject']) ?></div><?php endif; ?>
        </div>
        <div class="mb-3">
          <label class="form-label">Message</label>
          <textarea name="summary" rows="4" class="form-control <?= isset($errors['summary']) ? 'is-invalid' : '' ?>"><?= e($d['summary']) ?></textarea>
          <?php if (!empty($errors['summary'])): ?><div class="invalid-feedback d-block"><?= e($errors['summary']) ?></div><?php endif; ?>
        </div>
        <button type="submit" class="btn btn-primary"><i class="bi bi-send me-1"></i>Send / log message</button>
      </form>
    </div>
  </div>
</div>
