<?php
// Local helper functions (suffixed *SV to avoid collisions with other views)
function ukDateTimeSV(?string $d): string {
    if (!$d || $d === '0000-00-00 00:00:00') return '—';
    try { return (new DateTime($d))->format('d/m/Y H:i:s'); } catch (Exception $e) { return e($d); }
}
function licenceStatusSV(?string $expiry): string {
    if (!$expiry || $expiry === '0000-00-00') return '<span class="badge bg-secondary">No Expiry</span>';
    $today = date('Y-m-d');
    $soon  = date('Y-m-d', strtotime('+30 days'));
    if ($expiry < $today) return '<span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Expired</span>';
    if ($expiry <= $soon) return '<span class="badge bg-warning text-dark"><i class="bi bi-exclamation-triangle me-1"></i>Expiring Soon</span>';
    return '<span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Active</span>';
}
function auditRatingBadgeSV(string $rating): string {
    $map = [
        'satisfactory'   => 'bg-success',
        'conditional'    => 'bg-warning text-dark',
        'unsatisfactory' => 'bg-orange" style="background:#fd7e14 !important;color:#fff;',
        'critical'       => 'bg-danger',
    ];
    $cls = $map[$rating] ?? 'bg-secondary';
    return '<span class="badge ' . $cls . '">' . ucfirst(str_replace('_', ' ', $rating)) . '</span>';
}
function capaStatusBadgeSV(string $status): string {
    $map = [
        'not_required' => 'bg-secondary',
        'open'         => 'bg-danger',
        'in_progress'  => 'bg-warning text-dark',
        'completed'    => 'bg-success',
        'overdue'      => 'bg-dark',
    ];
    $cls = $map[$status] ?? 'bg-secondary';
    return '<span class="badge ' . $cls . '">' . ucfirst(str_replace('_', ' ', $status)) . '</span>';
}

$appBadge = [
    'pending'   => '<span class="badge bg-warning text-dark">Pending Approval</span>',
    'approved'  => '<span class="badge bg-success">Approved</span>',
    'suspended' => '<span class="badge bg-danger">Suspended</span>',
    'rejected'  => '<span class="badge bg-dark">Rejected</span>',
];
$riskBadge = [
    'low'      => '<span class="badge bg-success">Low Risk</span>',
    'medium'   => '<span class="badge bg-warning text-dark">Medium Risk</span>',
    'high'     => '<span class="badge bg-orange" style="background:#fd7e14 !important;color:#fff;">High Risk</span>',
    'critical' => '<span class="badge bg-danger">Critical Risk</span>',
];
?>

<?php flash('flash_success'); flash('flash_error'); ?>

<?php if ($supplier['blacklisted']): ?>
<div class="alert alert-danger d-flex align-items-center gap-2 mb-3">
    <i class="bi bi-ban fs-4"></i>
    <div>
        <strong>BLACKLISTED SUPPLIER</strong>
        <?php if ($supplier['blacklist_reason']): ?>
        — <?= e($supplier['blacklist_reason']) ?>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<div class="alert alert-info d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <strong>Trading Partner / Qualification Dossier</strong>
    <?php if (!empty($dossier)): ?>
      — <?= e($dossier['qualification_number'] ?? '') ?>
      · <?= e($dossier['dossier_status'] ?? $dossier['approval_decision'] ?? '') ?>
      <?php if (isset($dossier['dossier_complete_pct'])): ?> · <?= (int)$dossier['dossier_complete_pct'] ?>% complete<?php endif; ?>
    <?php else: ?>
      — No supplier qualification dossier yet. TradeGate will block procurement until RP-approved.
    <?php endif; ?>
    <?php if (!empty($linkedCustomer)): ?>
      <div class="small mt-1">Also linked as customer: <a href="<?= \App\Core\Url::base() ?>/customer/<?= (int)$linkedCustomer['id'] ?>"><?= e($linkedCustomer['customer_name']) ?></a></div>
    <?php endif; ?>
    <?php if (!empty($partyCategories)): ?>
      <div class="mt-1"><?php foreach ($partyCategories as $pc): ?><span class="badge me-1" style="background:<?= e($pc['color'] ?? '#0d6efd') ?>"><?= e($pc['name']) ?></span><?php endforeach; ?></div>
    <?php endif; ?>
  </div>
  <div class="d-flex gap-2">
    <?php if (!empty($dossier['id'])): ?>
      <a class="btn btn-sm btn-primary" href="<?= \App\Core\Url::base() ?>/qualification/<?= (int)$dossier['id'] ?>">Open dossier</a>
    <?php elseif (hasAccess('qualifications', 'create')): ?>
      <a class="btn btn-sm btn-warning" href="<?= \App\Core\Url::base() ?>/qualification/create?type=supplier">Start qualification dossier</a>
    <?php endif; ?>
  </div>
</div>

<div class="page-header">
    <div>
        <h1>
            <i class="bi bi-building me-2"></i>
            <?= e($supplier['company_name']) ?>
            <?php echo $appBadge[$supplier['approved_status'] ?? 'pending'] ?? ''; ?>
            <?php echo $riskBadge[$supplier['risk_level'] ?? 'medium'] ?? ''; ?>
        </h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/supplier">Suppliers</a></li>
                <li class="breadcrumb-item active"><?= e($supplier['company_name']) ?></li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="<?= \App\Core\Url::base() ?>/supplier" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back
        </a>
        <?php if (hasAccess('suppliers', 'edit')): ?>
        <a href="<?= \App\Core\Url::base() ?>/supplier/<?= $id ?>/edit" class="btn btn-primary btn-sm">
            <i class="bi bi-pencil me-1"></i>Edit
        </a>
        <a href="<?= \App\Core\Url::base() ?>/supplier/<?= $id ?>/audit/create" class="btn btn-outline-success btn-sm">
            <i class="bi bi-clipboard-check me-1"></i>Add Audit
        </a>
        <a href="<?= \App\Core\Url::base() ?>/supplier/<?= $id ?>/licence/create" class="btn btn-outline-info btn-sm">
            <i class="bi bi-patch-plus me-1"></i>Add Licence
        </a>
        <?php endif; ?>
    </div>
</div>

<?php
$partyType = 'supplier';
$partyId = (int)$id;
$verificationStatus = $verificationStatus ?? ($supplier['verification_status'] ?? 'draft');
$verificationDocs = $verificationDocs ?? [];
require __DIR__ . '/../partials/party_verification_panel.php';
?>

<!-- Category Badges -->
<?php if (!empty($categories)): ?>
<div class="mb-3 d-flex flex-wrap gap-2">
    <?php foreach ($categories as $cat): ?>
    <span class="badge" style="background:<?= e($cat['color']) ?>;font-size:0.78rem;padding:6px 10px;">
        <i class="bi bi-<?= e($cat['icon']) ?> me-1"></i><?= e($cat['name']) ?>
    </span>
    <?php endforeach; ?>
    <?php if ($supplier['nhs_supplier']): ?>
    <span class="badge bg-info text-dark" style="font-size:0.78rem;padding:6px 10px;">
        <i class="bi bi-heart-pulse me-1"></i>NHS Supplier
    </span>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Bootstrap Tabs -->
<ul class="nav nav-tabs mb-4" id="supplierTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link <?= $activeTab === 'overview' ? 'active' : '' ?>"
                data-bs-toggle="tab" data-bs-target="#tab-overview"
                type="button" role="tab">
            <i class="bi bi-info-circle me-1"></i>Overview
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link <?= $activeTab === 'licences' ? 'active' : '' ?>"
                data-bs-toggle="tab" data-bs-target="#tab-licences"
                type="button" role="tab">
            <i class="bi bi-patch-check me-1"></i>Regulatory &amp; Licences
            <?php if (!empty($licences)): ?>
            <span class="badge bg-secondary ms-1"><?= count($licences) ?></span>
            <?php endif; ?>
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link <?= $activeTab === 'audits' ? 'active' : '' ?>"
                data-bs-toggle="tab" data-bs-target="#tab-audits"
                type="button" role="tab">
            <i class="bi bi-clipboard-check me-1"></i>Audits
            <?php if (!empty($audits)): ?>
            <span class="badge bg-secondary ms-1"><?= count($audits) ?></span>
            <?php endif; ?>
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link <?= $activeTab === 'invoices' ? 'active' : '' ?>"
                data-bs-toggle="tab" data-bs-target="#tab-invoices"
                type="button" role="tab">
            <i class="bi bi-receipt me-1"></i>Invoices
            <?php if ($invGrandCount > 0): ?>
            <span class="badge bg-secondary ms-1"><?= $invGrandCount ?></span>
            <?php endif; ?>
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link <?= $activeTab === 'activity' ? 'active' : '' ?>"
                data-bs-toggle="tab" data-bs-target="#tab-activity"
                type="button" role="tab">
            <i class="bi bi-clock-history me-1"></i>Activity History
            <?php if (!empty($actLogs)): ?>
            <span class="badge bg-secondary ms-1"><?= count($actLogs) ?></span>
            <?php endif; ?>
        </button>
    </li>
</ul>

<div class="tab-content" id="supplierTabsContent">

<!-- ═══════════════════════════════════════════════════════════════════
     TAB 1: OVERVIEW
     ═══════════════════════════════════════════════════════════════════ -->
<div class="tab-pane fade <?= $activeTab === 'overview' ? 'show active' : '' ?>" id="tab-overview" role="tabpanel">
    <div class="row g-3">
        <!-- Company Details -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header"><span><i class="bi bi-building me-2"></i>Company Details</span></div>
                <div class="card-body">
                    <div class="row g-3">
                        <?php
                        $detail = function (string $label, ?string $val, string $icon = '') {
                            $v = $val ?: '—';
                            $isEmpty = !$val;
                            echo '<div class="col-sm-6">';
                            echo '<div style="font-size:0.72rem;color:#9ca3af;text-transform:uppercase;letter-spacing:.5px;margin-bottom:3px;">';
                            if ($icon) echo '<i class="bi bi-' . $icon . ' me-1"></i>';
                            echo e($label) . '</div>';
                            echo '<div ' . ($isEmpty ? 'class="text-muted"' : 'class="fw-semibold"') . '>' . e($v) . '</div>';
                            echo '</div>';
                        };
                        ?>
                        <?php $detail('Legal Company Name', $supplier['company_name'], 'building'); ?>
                        <?php $detail('Trading Name', $supplier['trading_name'] ?? null, 'tag'); ?>
                        <?php $detail('Companies House Number', $supplier['company_reg_number'] ?? null, 'file-earmark'); ?>
                        <?php $detail('VAT Number', $supplier['vat_number'] ?? null, 'receipt'); ?>
                        <?php $detail('Country', $supplier['country'] ?? null, 'globe'); ?>
                        <?php $detail('Currency', $supplier['currency'] ?? null, 'currency-pound'); ?>
                        <?php $detail('Onboarding Date', ukDate($supplier['onboarding_date'] ?? null), 'calendar'); ?>
                        <?php $detail('Payment Terms', $supplier['payment_terms'] ?? null, 'clock'); ?>
                        <?php
                        $cl = $supplier['credit_limit'] ?? null;
                        $detail('Credit Limit', $cl !== null && $cl !== '' ? '£' . number_format((float)$cl, 2) : null, 'cash-stack');
                        if (array_key_exists('direct_debit_day', $supplier)) {
                            $dd = $supplier['direct_debit_day'] ?? null;
                            $detail('Direct debit day', $dd !== null && $dd !== '' ? (string)(int)$dd : null, 'calendar2-month');
                        }
                        if (hasAccess('accounts_finance', 'view')) {
                            try {
                                $cf = (new \App\Models\AccountsFinance())->supplierCreditSummary();
                                foreach ($cf as $row) {
                                    if ((int)$row['id'] === (int)$supplier['id']) {
                                        $detail('Credit used', '£' . number_format((float)$row['credit_used'], 2), 'arrow-up-right');
                                        $detail('Credit remaining', $row['credit_remaining'] !== null ? '£' . number_format((float)$row['credit_remaining'], 2) : '—', 'arrow-down-left');
                                        echo '<div class="col-12"><a class="btn btn-sm btn-outline-primary" href="' . e(\App\Core\Url::base()) . '/accounts/cash-flow">Open Cash Flow &amp; Credit</a></div>';
                                        break;
                                    }
                                }
                            } catch (\Throwable $e) {
                            }
                        }
                        ?>
                        <?php $detail('Bank Name', $supplier['bank_name'] ?? null, 'bank'); ?>
                        <?php $detail('Account Number', $supplier['bank_account_number'] ?? null, 'hash'); ?>
                        <?php $detail('Sort Code', $supplier['bank_sort_code'] ?? null, 'hash'); ?>
                        <?php if(!empty($supplier['portal_url'])): ?><div class="col-12"><div class="border rounded p-3"><strong>Supplier Ordering Portal</strong><div class="mt-2"><a class="btn btn-sm btn-outline-primary" href="<?= e($supplier['portal_url']) ?>" target="_blank" rel="noopener">Open Portal</a><?php if(!empty($supplier['portal_credential_id'])&&hasAccess('secure_credentials','view')): ?> <a class="btn btn-sm btn-outline-danger" href="<?= \App\Core\Url::base() ?>/secure-credential/<?= (int)$supplier['portal_credential_id'] ?>">Open Credential</a><?php endif; ?></div><div class="small text-muted mt-2">Username: <?= e($supplier['portal_username']??'—') ?></div></div></div><?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Status & Risk -->
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header"><span><i class="bi bi-shield-check me-2"></i>Status</span></div>
                <div class="card-body">
                    <div class="mb-2">
                        <small class="text-muted d-block mb-1">Approval Status</small>
                        <?= $appBadge[$supplier['approved_status'] ?? 'pending'] ?? '' ?>
                        <?php if ($supplier['approved_date']): ?>
                        <small class="text-muted ms-2">on <?= ukDate($supplier['approved_date']) ?></small>
                        <?php endif; ?>
                    </div>
                    <div class="mb-2">
                        <small class="text-muted d-block mb-1">Risk Level</small>
                        <?= $riskBadge[$supplier['risk_level'] ?? 'medium'] ?? '' ?>
                    </div>
                    <div class="mb-2">
                        <small class="text-muted d-block mb-1">System Status</small>
                        <span class="badge badge-status-<?= e($supplier['status'] ?? 'active') ?>">
                            <?= e(\App\Models\Supplier::STATUSES[$supplier['status'] ?? 'active'] ?? ucfirst($supplier['status'] ?? 'active')) ?>
                        </span>
                        <?php if (!empty($supplier['status_changed_at'])): ?>
                        <small class="text-muted d-block mt-1">Changed: <?= e($supplier['status_changed_at']) ?></small>
                        <?php endif; ?>
                    </div>
                    <?php
                    $nextStatuses = $nextStatuses ?? [];
                    $canEditStatus = hasAccess('suppliers', 'edit') && ($supplier['status'] ?? '') !== 'void';
                    if ($canEditStatus && !empty($nextStatuses)):
                    ?>
                    <div class="mt-3 pt-2 border-top">
                        <small class="text-muted d-block mb-2">Advance status (active↔inactive)</small>
                        <?php foreach ($nextStatuses as $to): ?>
                        <form method="POST" class="mb-2">
                            <?php csrfField(); ?>
                            <input type="hidden" name="advance_status" value="<?= e($to) ?>">
                            <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(\App\Models\Supplier::STATUSES[$to] ?? $to) ?></button>
                        </form>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <?php if ($supplier['nhs_supplier']): ?>
                    <div class="mb-2">
                        <span class="badge bg-info text-dark">
                            <i class="bi bi-heart-pulse me-1"></i>NHS Supplier
                        </span>
                        <?php if ($supplier['nhs_framework_ref']): ?>
                        <small class="text-muted d-block mt-1">Ref: <?= e($supplier['nhs_framework_ref']) ?></small>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    <?php if ($supplier['risk_notes']): ?>
                    <div class="mt-2 p-2 rounded" style="background:#fff3cd;font-size:0.8rem;">
                        <i class="bi bi-exclamation-triangle text-warning me-1"></i>
                        <?= e($supplier['risk_notes']) ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <!-- Invoice Summary -->
            <div class="card">
                <div class="card-header"><span><i class="bi bi-bar-chart me-2"></i>Invoice Summary</span></div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-1">
                        <small class="text-muted">Total Invoices:</small>
                        <strong><?= (int)$invGrandCount ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <small class="text-muted">Total Value:</small>
                        <strong>£<?= number_format((float)$invGrandTotal, 2) ?></strong>
                    </div>
                    <?php foreach (['pending' => 'warning', 'paid' => 'success', 'overdue' => 'danger', 'draft' => 'secondary'] as $st => $col): ?>
                    <?php if (!empty($invStatMap[$st])): ?>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="badge bg-<?= $col ?>"><?= ucfirst($st) ?></span>
                        <small><?= (int)$invStatMap[$st]['cnt'] ?> &nbsp;·&nbsp; £<?= number_format((float)$invStatMap[$st]['total'], 2) ?></small>
                    </div>
                    <?php endif; ?>
                    <?php endforeach; ?>
                    <div class="mt-3">
                        <a href="<?= \App\Core\Url::base() ?>/supplier-invoice/create?supplier_id=<?= $id ?>" class="btn btn-primary btn-sm w-100">
                            <i class="bi bi-plus-circle me-1"></i>New Invoice
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Addresses -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><span><i class="bi bi-geo-alt me-2"></i>Addresses</span></div>
                <div class="card-body">
                    <div class="mb-3">
                        <small class="text-muted">Registered Address</small>
                        <div class="fw-semibold white-space-pre-wrap"><?= e($supplier['registered_address'] ?? '—') ?></div>
                    </div>
                    <div>
                        <small class="text-muted">Trading Address</small>
                        <div class="fw-semibold"><?= e($supplier['trading_address'] ?? $supplier['address'] ?? '—') ?></div>
                        <?php if ($supplier['city'] || $supplier['postcode']): ?>
                        <div><?= e($supplier['city']) ?>, <?= e($supplier['postcode']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contacts -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><span><i class="bi bi-person-lines-fill me-2"></i>Contacts</span></div>
                <div class="card-body">
                    <div class="mb-2">
                        <small class="text-muted">Primary Contact</small>
                        <div class="fw-semibold"><?= e($supplier['contact_name'] ?? '—') ?></div>
                        <?php if ($supplier['email']): ?>
                        <a href="mailto:<?= e($supplier['email']) ?>" class="text-decoration-none small">
                            <i class="bi bi-envelope me-1"></i><?= e($supplier['email']) ?>
                        </a>
                        <?php endif; ?>
                        <?php if ($supplier['phone']): ?>
                        <div><a href="tel:<?= e($supplier['phone']) ?>" class="text-decoration-none small">
                            <i class="bi bi-telephone me-1"></i><?= e($supplier['phone']) ?>
                        </a></div>
                        <?php endif; ?>
                        <?php if ($supplier['website']): ?>
                        <div><a href="<?= e($supplier['website']) ?>" target="_blank" rel="noopener" class="text-decoration-none small">
                            <i class="bi bi-globe me-1"></i><?= e($supplier['website']) ?>
                        </a></div>
                        <?php endif; ?>
                    </div>
                    <?php if ($supplier['emergency_contact_name']): ?>
                    <div class="mt-2 pt-2 border-top">
                        <small class="text-muted">Emergency Contact</small>
                        <div class="fw-semibold"><?= e($supplier['emergency_contact_name']) ?></div>
                        <?php if ($supplier['emergency_contact_phone']): ?>
                        <small><?= e($supplier['emergency_contact_phone']) ?></small>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php
            $partyType = 'supplier';
            $partyId = (int)$id;
            $partyContacts = $partyContacts ?? [];
            // Panel spans full width below the contacts card
            ?>
        </div>

        <div class="col-12">
            <?php require __DIR__ . '/../partials/party_contacts_panel.php'; ?>
        </div>

        <?php if ($supplier['notes']): ?>
        <div class="col-12">
            <div class="card">
                <div class="card-header"><span><i class="bi bi-sticky me-2"></i>Notes</span></div>
                <div class="card-body" style="font-size:0.875rem;"><?= nl2br(e($supplier['notes'])) ?></div>
            </div>
        </div>
        <?php endif; ?>
    </div><!-- /row -->
</div><!-- /tab-pane overview -->

<!-- ═══════════════════════════════════════════════════════════════════
     TAB 2: REGULATORY & LICENCES
     ═══════════════════════════════════════════════════════════════════ -->
<div class="tab-pane fade <?= $activeTab === 'licences' ? 'show active' : '' ?>" id="tab-licences" role="tabpanel">
    <div class="row g-3">
        <!-- Key Licence Numbers -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><span><i class="bi bi-patch-check me-2"></i>Key Regulatory Licences</span></div>
                <div class="card-body">
                    <?php
                    $licRow = function (string $label, ?string $num, ?string $expiry = null) {
                        echo '<div class="d-flex justify-content-between align-items-start border-bottom py-2">';
                        echo '<div>';
                        echo '<small class="text-muted d-block">' . e($label) . '</small>';
                        if ($num) echo '<code style="font-size:0.82rem;">' . e($num) . '</code>';
                        else echo '<span class="text-muted">Not recorded</span>';
                        echo '</div>';
                        if ($expiry) echo licenceStatusSV($expiry);
                        echo '</div>';
                    };
                    $licRow('WDA(H) Licence', $supplier['wda_licence_number'], $supplier['wda_expiry_date'] ?? null);
                    $licRow('MHRA Registration', $supplier['mhra_registration'] ?? null);
                    $licRow('GMP Certificate', $supplier['gmp_certificate_number'] ?? null, $supplier['gmp_expiry_date'] ?? null);
                    $licRow('GDP Certificate', $supplier['gdp_certificate_number'] ?? null, $supplier['gdp_expiry_date'] ?? null);
                    $licRow('Specials (MS) Licence', $supplier['specials_licence_number'] ?? null);
                    $licRow('Import Licence', $supplier['import_licence_number'] ?? null);
                    $licRow('CD Licence (Home Office)', $supplier['controlled_drugs_licence'] ?? null);
                    $licRow('EudraGMDP Reference', $supplier['eudragmdp_number'] ?? null);
                    $licRow('ISO Certifications', $supplier['iso_certifications'] ?? null);
                    ?>
                </div>
            </div>
        </div>

        <!-- Responsible Person -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <span><i class="bi bi-shield-check me-2"></i>Responsible Persons (HMR 2012)</span>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <small class="text-muted">Responsible Person (RP)</small>
                        <div class="fw-semibold"><?= e($supplier['responsible_person_name'] ?? '—') ?></div>
                        <?php if ($supplier['responsible_person_email'] ?? null): ?>
                        <a href="mailto:<?= e($supplier['responsible_person_email']) ?>" class="small text-decoration-none">
                            <i class="bi bi-envelope me-1"></i><?= e($supplier['responsible_person_email']) ?>
                        </a>
                        <?php endif; ?>
                        <?php if ($supplier['responsible_person_phone'] ?? null): ?>
                        <div class="small"><i class="bi bi-telephone me-1"></i><?= e($supplier['responsible_person_phone']) ?></div>
                        <?php endif; ?>
                    </div>
                    <?php if ($supplier['qualified_person_name'] ?? null): ?>
                    <div class="pt-2 border-top">
                        <small class="text-muted">Qualified Person (QP)</small>
                        <div class="fw-semibold"><?= e($supplier['qualified_person_name']) ?></div>
                        <?php if ($supplier['qualified_person_email'] ?? null): ?>
                        <a href="mailto:<?= e($supplier['qualified_person_email']) ?>" class="small text-decoration-none">
                            <i class="bi bi-envelope me-1"></i><?= e($supplier['qualified_person_email']) ?>
                        </a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Licence Records Table -->
        <div class="col-12">
            <div class="table-card">
                <div class="card-header">
                    <span><i class="bi bi-list-check me-2"></i>Individual Licence Records (<?= count($licences) ?>)</span>
                    <?php if (hasAccess('suppliers', 'edit')): ?>
                    <a href="<?= \App\Core\Url::base() ?>/supplier/<?= $id ?>/licence/create" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-plus-circle me-1"></i>Add Licence
                    </a>
                    <?php endif; ?>
                </div>
                <div class="table-responsive">
                    <table class="table" style="font-size:0.85rem;">
                        <thead>
                            <tr>
                                <th>Licence Type</th>
                                <th>Licence Number</th>
                                <th>Issuing Authority</th>
                                <th>Issue Date</th>
                                <th>Expiry Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($licences)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    No individual licence records. Click <em>Add Licence</em> to begin.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($licences as $lic): ?>
                            <?php
                            $licStatus = (string)($lic['status'] ?? (((int)($lic['is_active'] ?? 1) === 1) ? 'active' : 'inactive'));
                            $isVoid    = $licStatus === 'void';
                            $isExpired  = (!$isVoid && $lic['expiry_date'] && $lic['expiry_date'] < date('Y-m-d'));
                            $isSoon     = (!$isVoid && !$isExpired && $lic['expiry_date'] && $lic['expiry_date'] <= date('Y-m-d', strtotime('+30 days')));
                            $rowClass   = $isVoid ? 'table-secondary' : ($isExpired ? 'table-danger' : ($isSoon ? 'table-warning' : ''));
                            $nextLic    = \App\Models\SupplierLicence::TRANSITIONS[$licStatus] ?? [];
                            ?>
                            <tr class="<?= $rowClass ?>">
                                <td><strong><?= e($lic['licence_type']) ?></strong></td>
                                <td><code><?= e($lic['licence_number']) ?></code></td>
                                <td><?= e($lic['issuing_authority'] ?? '—') ?></td>
                                <td><?= ukDate($lic['issue_date']) ?></td>
                                <td><?= $lic['expiry_date'] ? ukDate($lic['expiry_date']) : '—' ?></td>
                                <td>
                                  <?php if ($isVoid): ?>
                                    <span class="badge bg-secondary">Void</span>
                                  <?php else: ?>
                                    <span class="badge bg-<?= $licStatus === 'active' ? 'success' : 'secondary' ?>"><?= e(ucfirst($licStatus)) ?></span>
                                    <?= licenceStatusSV($lic['expiry_date']) ?>
                                  <?php endif; ?>
                                  <?php if (!empty($lic['status_changed_at'])): ?><div class="small text-muted"><?= e($lic['status_changed_at']) ?></div><?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        <?php if (!$isVoid && hasAccess('suppliers', 'edit')): ?>
                                        <a href="<?= \App\Core\Url::base() ?>/supplier/<?= $id ?>/licence/<?= $lic['id'] ?>/edit"
                                           class="btn btn-sm btn-outline-secondary">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <?php foreach ($nextLic as $to): ?>
                                        <form method="POST" action="<?= \App\Core\Url::to('supplier_licence_advance', ['id' => $lic['id']]) ?>" class="d-inline">
                                          <?php csrfField(); ?>
                                          <input type="hidden" name="licence_id" value="<?= (int)$lic['id'] ?>">
                                          <input type="hidden" name="advance_status" value="<?= e($to) ?>">
                                          <button aria-label="Advance to <?= e($to) ?>" class="btn btn-sm btn-outline-primary" title="Advance to <?= e($to) ?>"><?= e($to === 'active' ? 'Activate' : 'Deactivate') ?></button>
                                        </form>
                                        <?php endforeach; ?>
                                        <?php endif; ?>
                                        <?php if (!$isVoid && hasAccess('suppliers', 'void')): ?>
                                        <form method="POST" action="<?= \App\Core\Url::to('supplier_licence_void', ['id' => $lic['id']]) ?>" class="d-inline"
                                              onsubmit="var r=prompt('Void licence?\nMandatory reason:'); if(!r||!r.trim()){alert('Reason required');return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;">
                                          <?php csrfField(); ?>
                                          <input type="hidden" name="void_id" value="<?= (int)$lic['id'] ?>">
                                          <input type="hidden" name="void_reason" value="">
                                          <button class="btn btn-sm btn-outline-warning">Void</button>
                                        </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div><!-- /tab-pane licences -->

<!-- ═══════════════════════════════════════════════════════════════════
     TAB 3: AUDITS
     ═══════════════════════════════════════════════════════════════════ -->
<div class="tab-pane fade <?= $activeTab === 'audits' ? 'show active' : '' ?>" id="tab-audits" role="tabpanel">

    <!-- Audit Status Summary -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-icon bg-primary-soft"><i class="bi bi-clipboard-check"></i></div>
                <div>
                    <div class="stat-value"><?= count($audits) ?></div>
                    <div class="stat-label">Total Audits</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-icon bg-warning-soft"><i class="bi bi-calendar-check"></i></div>
                <div>
                    <div class="stat-value"><?= $supplier['last_audit_date'] ? ukDate($supplier['last_audit_date']) : 'Never' ?></div>
                    <div class="stat-label">Last Audit</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <?php
                $nextAudit = $supplier['next_audit_due'] ?? null;
                $nextClass = 'bg-success-soft';
                if ($nextAudit) {
                    if ($nextAudit < date('Y-m-d')) $nextClass = 'bg-danger-soft';
                    elseif ($nextAudit <= date('Y-m-d', strtotime('+30 days'))) $nextClass = 'bg-warning-soft';
                }
                ?>
                <div class="stat-icon <?= $nextClass ?>"><i class="bi bi-calendar-event"></i></div>
                <div>
                    <div class="stat-value"><?= $nextAudit ? ukDate($nextAudit) : 'Not set' ?></div>
                    <div class="stat-label">Next Audit Due</div>
                </div>
            </div>
        </div>
    </div>

    <div class="table-card">
        <div class="card-header">
            <span><i class="bi bi-clipboard-check me-2"></i>Audit History</span>
            <?php if (hasAccess('suppliers', 'create') || hasAccess('suppliers', 'edit')): ?>
            <a href="<?= \App\Core\Url::base() ?>/supplier/<?= $id ?>/audit/create" class="btn btn-sm btn-outline-success">
                <i class="bi bi-plus-circle me-1"></i>Add Audit
            </a>
            <?php endif; ?>
        </div>
        <div class="table-responsive">
            <table class="table" style="font-size:0.85rem;">
                <thead>
                    <tr>
                        <th>Audit Date</th>
                        <th>Type</th>
                        <th>Auditor</th>
                        <th>Report Ref</th>
                        <th>Overall Rating</th>
                        <th>CAPA Status</th>
                        <th>Next Due</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($audits)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            No audit records yet. Click <em>Add Audit</em> to begin.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($audits as $aud): ?>
                    <tr>
                        <td><?= ukDate($aud['audit_date']) ?></td>
                        <td><span class="badge bg-light text-dark border" style="font-size:0.7rem;">
                            <?= ucfirst(str_replace('_', ' ', $aud['audit_type'])) ?>
                        </span></td>
                        <td><?= e($aud['auditor_name']) ?></td>
                        <td><code style="font-size:0.78rem;"><?= e($aud['report_reference'] ?? '—') ?></code></td>
                        <td><?= auditRatingBadgeSV($aud['overall_rating']) ?></td>
                        <td><?= capaStatusBadgeSV($aud['capa_status'] ?? 'not_required') ?></td>
                        <td><?= $aud['next_audit_date'] ? ukDate($aud['next_audit_date']) : '—' ?></td>
                        <td>
                            <a href="<?= \App\Core\Url::base() ?>/supplier-audit/<?= $aud['id'] ?>"
                               class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-eye me-1"></i>View
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div><!-- /tab-pane audits -->

<!-- ═══════════════════════════════════════════════════════════════════
     TAB 4: INVOICES
     ═══════════════════════════════════════════════════════════════════ -->
<div class="tab-pane fade <?= $activeTab === 'invoices' ? 'show active' : '' ?>" id="tab-invoices" role="tabpanel">
    <div class="table-card">
        <div class="card-header">
            <span><i class="bi bi-receipt me-2"></i>Invoices for <?= e($supplier['company_name']) ?></span>
            <a href="<?= \App\Core\Url::base() ?>/supplier-invoice/create?supplier_id=<?= $id ?>" class="btn btn-sm btn-primary">
                <i class="bi bi-plus-circle me-1"></i>New Invoice
            </a>
        </div>
        <div class="table-responsive">
            <table class="table" style="font-size:0.85rem;">
                <thead>
                    <tr>
                        <th>Invoice #</th>
                        <th>Invoice Date</th>
                        <th>Due Date</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($invoices)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">No invoices for this supplier yet.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($invoices as $inv): ?>
                    <tr>
                        <td><strong><?= e($inv['invoice_number']) ?></strong></td>
                        <td><?= ukDate($inv['invoice_date']) ?></td>
                        <td><?= ukDate($inv['due_date']) ?></td>
                        <td><strong>£<?= number_format((float)$inv['total_amount'], 2) ?></strong></td>
                        <td>
                            <span class="badge badge-status-<?= e($inv['status']) ?>">
                                <?= ucfirst(e($inv['status'])) ?>
                            </span>
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="<?= \App\Core\Url::base() ?>/supplier-invoice/<?= $inv['id'] ?>"
                                   class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                                <a href="<?= \App\Core\Url::base() ?>/supplier-invoice/<?= $inv['id'] ?>/edit"
                                   class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div><!-- /tab-pane invoices -->

<!-- ═══════════════════════════════════════════════════════════════════
     TAB 5: ACTIVITY HISTORY (UK Compliance)
     ═══════════════════════════════════════════════════════════════════ -->
<div class="tab-pane fade <?= $activeTab === 'activity' ? 'show active' : '' ?>" id="tab-activity" role="tabpanel">
    <div class="alert alert-info py-2 mb-3" style="font-size:0.82rem;">
        <i class="bi bi-shield-check me-1"></i>
        Audit trail maintained in compliance with <strong>UK GDP Guidelines</strong> and <strong>UK GDPR</strong>.
        Records marked 🔒 must be retained for a minimum of 5 years.
    </div>
    <div class="table-card">
        <div class="card-header">
            <span><i class="bi bi-clock-history me-2"></i>Activity History (<?= count($actLogs) ?> records)</span>
        </div>
        <div class="table-responsive">
            <table class="table" style="font-size:0.83rem;">
                <thead>
                    <tr>
                        <th>Date/Time</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Severity</th>
                        <th>Description</th>
                        <th>IP</th>
                        <th>Changes</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($actLogs)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">No activity records for this supplier.</td>
                    </tr>
                <?php else: ?>
                    <?php
                    $actionColors = ['CREATE' => 'primary', 'UPDATE' => 'info', 'DELETE' => 'danger', 'LOGIN' => 'success', 'VIEW' => 'secondary'];
                    $sevColors    = ['info' => 'primary', 'warning' => 'warning', 'critical' => 'danger'];
                    foreach ($actLogs as $i => $log):
                        $hasChanges = ($log['old_values'] || $log['new_values']);
                        $collapseId = 'act-collapse-' . $i;
                    ?>
                    <tr>
                        <td style="white-space:nowrap;color:#6c757d;">
                            <?= ukDateTimeSV($log['created_at']) ?>
                        </td>
                        <td><?= e($log['user_name'] ?? 'System') ?></td>
                        <td>
                            <?php $ac = $actionColors[$log['action']] ?? 'dark'; ?>
                            <span class="badge bg-<?= $ac ?>"><?= e($log['action']) ?></span>
                        </td>
                        <td>
                            <?php $sc = $sevColors[$log['severity'] ?? 'info'] ?? 'primary'; ?>
                            <span class="badge bg-<?= $sc ?>"><?= ucfirst(e($log['severity'] ?? 'info')) ?></span>
                            <?php if ($log['retention_flag']): ?> 🔒<?php endif; ?>
                        </td>
                        <td><?= e($log['description']) ?></td>
                        <td><code style="font-size:0.75rem;"><?= e($log['ip_address'] ?? '—') ?></code></td>
                        <td>
                            <?php if ($hasChanges): ?>
                            <button class="btn btn-sm btn-outline-secondary"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#<?= $collapseId ?>">
                                <i class="bi bi-code-slash"></i>
                            </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php if ($hasChanges): ?>
                    <tr>
                        <td colspan="7" class="p-0">
                            <div class="collapse" id="<?= $collapseId ?>">
                                <div class="p-3" style="background:#f8f9fa;font-size:0.78rem;">
                                    <div class="row g-2">
                                        <?php if ($log['old_values']): ?>
                                        <div class="col-md-6">
                                            <div class="fw-bold text-danger mb-1">Before Changes:</div>
                                            <pre style="font-size:0.72rem;background:#fff5f5;padding:8px;border-radius:4px;border:1px solid #f5c6cb;overflow:auto;max-height:200px;"><?= e(json_encode(json_decode($log['old_values']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
                                        </div>
                                        <?php endif; ?>
                                        <?php if ($log['new_values']): ?>
                                        <div class="col-md-6">
                                            <div class="fw-bold text-success mb-1">After Changes:</div>
                                            <pre style="font-size:0.72rem;background:#f0fff4;padding:8px;border-radius:4px;border:1px solid #c3e6cb;overflow:auto;max-height:200px;"><?= e(json_encode(json_decode($log['new_values']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div><!-- /tab-pane activity -->

</div><!-- /tab-content -->

<script>
// If URL has ?tab=xxx, activate the correct tab on page load
(function() {
    var tab = '<?= e($activeTab) ?>';
    var el  = document.querySelector('[data-bs-target="#tab-' + tab + '"]');
    if (el) {
        var bsTab = new bootstrap.Tab(el);
        bsTab.show();
    }
})();
</script>
