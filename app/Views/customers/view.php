<?php
function ukDateC(?string $d): string {
    if (!$d || $d === '0000-00-00') return '—';
    try { return (new DateTime($d))->format('d/m/Y'); } catch (Exception $e) { return e($d); }
}
$approvalBadge = ['pending' => 'warning', 'approved' => 'success', 'suspended' => 'danger', 'rejected' => 'dark'];
$accountBadge  = ['active' => 'success', 'inactive' => 'secondary', 'suspended' => 'danger', 'reopened' => 'info', 'closed' => 'secondary', 'void' => 'dark'];
$riskBadge     = ['low' => 'success', 'medium' => 'warning', 'high' => 'danger', 'critical' => 'dark'];
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div>
        <h1><i class="bi bi-people me-2"></i><?= e($cust['customer_name']) ?></h1>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/customer">Customers</a></li>
            <li class="breadcrumb-item active"><?= e($cust['customer_name']) ?></li>
        </ol></nav>
    </div>
    <div class="d-flex gap-2">
        <?php if (hasAccess('customers', 'edit') && ($cust['account_status'] ?? '') !== 'void'): ?>
        <a href="<?= \App\Core\Url::base() ?>/customer/<?= $id ?>/edit" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <?php endif; ?>
        <a href="<?= \App\Core\Url::base() ?>/customer" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

<?php if ($licenceExpired): ?>
<div class="alert alert-danger"><i class="bi bi-exclamation-octagon-fill me-2"></i><strong>LICENCE EXPIRED</strong> — This customer's licence expired on <?= ukDateC($cust['licence_expiry_date']) ?>. Orders should not be processed until this is resolved.</div>
<?php elseif ($licenceExpiringSoon): ?>
<div class="alert alert-warning"><i class="bi bi-exclamation-triangle-fill me-2"></i><strong>LICENCE EXPIRING SOON</strong> — This customer's licence expires on <?= ukDateC($cust['licence_expiry_date']) ?>.</div>
<?php endif; ?>

<div class="alert alert-info d-flex flex-wrap justify-content-between align-items-center gap-2">
  <div>
    <strong>Trading Partner / Qualification Dossier</strong>
    <?php if (!empty($dossier)): ?>
      — <?= e($dossier['qualification_number'] ?? '') ?>
      · <?= e($dossier['dossier_status'] ?? $dossier['approval_decision'] ?? '') ?>
      <?php if (isset($dossier['dossier_complete_pct'])): ?> · <?= (int)$dossier['dossier_complete_pct'] ?>% complete<?php endif; ?>
    <?php else: ?>
      — No customer qualification dossier yet. TradeGate will block sales until RP-approved.
    <?php endif; ?>
    <?php if (!empty($linkedSupplier)): ?>
      <div class="small mt-1">Also linked as supplier: <a href="<?= \App\Core\Url::base() ?>/supplier/<?= (int)$linkedSupplier['id'] ?>"><?= e($linkedSupplier['company_name']) ?></a></div>
    <?php endif; ?>
    <?php if (!empty($partyCategories)): ?>
      <div class="mt-1"><?php foreach ($partyCategories as $pc): ?><span class="badge me-1" style="background:<?= e($pc['color'] ?? '#0d6efd') ?>"><?= e($pc['name']) ?></span><?php endforeach; ?></div>
    <?php endif; ?>
  </div>
  <div class="d-flex gap-2">
    <?php if (!empty($dossier['id'])): ?>
      <a class="btn btn-sm btn-primary" href="<?= \App\Core\Url::base() ?>/qualification/<?= (int)$dossier['id'] ?>">Open dossier</a>
    <?php elseif (hasAccess('qualifications', 'create')): ?>
      <a class="btn btn-sm btn-warning" href="<?= \App\Core\Url::base() ?>/qualification/create?type=customer">Start qualification dossier</a>
    <?php endif; ?>
  </div>
</div>

<?php if (!empty($cust['transport_arrangement']) || !empty($cust['transport_notes'])): ?>
<div class="alert alert-secondary">
  <strong>Transport:</strong> <?= e(\App\Models\Customer::TRANSPORT_ARRANGEMENTS[$cust['transport_arrangement'] ?? ''] ?? ($cust['transport_arrangement'] ?? '—')) ?>
  <?php if (!empty($cust['transport_notes'])): ?> — <?= e($cust['transport_notes']) ?><?php endif; ?>
</div>
<?php endif; ?>

<?php
$partyType = 'customer';
$partyId = (int)$id;
$verificationStatus = $verificationStatus ?? ($cust['verification_status'] ?? 'draft');
$verificationDocs = $verificationDocs ?? [];
require __DIR__ . '/../partials/party_verification_panel.php';
?>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="form-card mb-3">
            <div class="section-heading">Basic Details</div>
            <div class="row g-3" style="font-size:0.88rem;">
                <div class="col-sm-4"><strong>Trading Name:</strong><div class="text-muted"><?= e($cust['trading_name'] ?? '—') ?></div></div>
                <div class="col-sm-4"><strong>Companies House:</strong><div class="text-muted"><?= e($cust['company_reg_number'] ?? '—') ?></div></div>
                <div class="col-sm-4"><strong>VAT:</strong><div class="text-muted"><?= e($cust['vat_number'] ?? '—') ?></div></div>
                <div class="col-sm-4"><strong>Customer Type:</strong><div class="text-muted"><?= $cust['customer_type'] ? ucfirst(e($cust['customer_type'])) : '—' ?></div></div>
                <div class="col-sm-4"><strong>Approval Status:</strong><div><span class="badge bg-<?= $approvalBadge[$cust['approval_status']] ?? 'secondary' ?>"><?= ucfirst(e($cust['approval_status'])) ?></span></div></div>
                <div class="col-sm-4"><strong>Risk Rating:</strong><div><span class="badge bg-<?= $riskBadge[$cust['risk_rating']] ?? 'secondary' ?>"><?= ucfirst(e($cust['risk_rating'])) ?></span></div></div>
                <div class="col-sm-4"><strong>Licence Number:</strong><div><code><?= e($cust['licence_number'] ?? ($cust['wda_licence_number'] ?? '—')) ?></code></div></div>
                <div class="col-sm-4"><strong>Licence Expiry:</strong><div class="<?= $licenceExpired ? 'text-danger fw-semibold' : ($licenceExpiringSoon ? 'text-warning fw-semibold' : '') ?>"><?= ukDateC($cust['licence_expiry_date'] ?? ($cust['wda_expiry_date'] ?? null)) ?></div></div>
                <div class="col-sm-4"><strong>Next Review Date:</strong><div><?= ukDateC($cust['next_review_date']) ?></div></div>
                <div class="col-sm-12"><strong>Licence Details:</strong><div class="text-muted"><?= e($cust['licence_details'] ?? '—') ?></div></div>
            </div>
        </div>
        <div class="form-card mb-3">
            <div class="section-heading">Regulatory licences (same fields as Supplier)</div>
            <div class="row g-3" style="font-size:0.88rem;">
                <div class="col-sm-4"><strong>WDA(H):</strong><div><?= e($cust['wda_licence_number'] ?? '—') ?> · <?= ukDateC($cust['wda_expiry_date'] ?? null) ?></div></div>
                <div class="col-sm-4"><strong>MHRA:</strong><div><?= e($cust['mhra_registration'] ?? '—') ?></div></div>
                <div class="col-sm-4"><strong>GDP:</strong><div><?= e($cust['gdp_certificate_number'] ?? '—') ?> · <?= ukDateC($cust['gdp_expiry_date'] ?? null) ?></div></div>
                <div class="col-sm-4"><strong>GMP:</strong><div><?= e($cust['gmp_certificate_number'] ?? '—') ?> · <?= ukDateC($cust['gmp_expiry_date'] ?? null) ?></div></div>
                <div class="col-sm-4"><strong>Specials:</strong><div><?= e($cust['specials_licence_number'] ?? '—') ?></div></div>
                <div class="col-sm-4"><strong>Controlled Drugs:</strong><div><?= e($cust['controlled_drugs_licence'] ?? '—') ?></div></div>
            </div>
        </div>
        <div class="form-card mb-3">
            <div class="section-heading">Responsible Person</div>
            <div class="row g-3" style="font-size:0.88rem;">
                <div class="col-sm-4"><strong>RP Name:</strong><div><?= e($cust['responsible_person_name'] ?? '—') ?></div></div>
                <div class="col-sm-4"><strong>RP Email:</strong><div><?= e($cust['responsible_person_email'] ?? '—') ?></div></div>
                <div class="col-sm-4"><strong>RP Phone:</strong><div><?= e($cust['responsible_person_phone'] ?? '—') ?></div></div>
            </div>
        </div>
        <div class="form-card mb-3">
            <div class="section-heading">Address</div>
            <div class="row g-3" style="font-size:0.88rem;">
                <div class="col-sm-12"><strong>Address:</strong><div class="text-muted"><?= nl2br(e($cust['address'] ?? '—')) ?></div></div>
                <div class="col-sm-4"><strong>City:</strong><div class="text-muted"><?= e($cust['city'] ?? '—') ?></div></div>
                <div class="col-sm-4"><strong>Postcode:</strong><div class="text-muted"><?= e($cust['postcode'] ?? '—') ?></div></div>
                <div class="col-sm-4"><strong>Country:</strong><div class="text-muted"><?= e($cust['country'] ?? '—') ?></div></div>
            </div>
        </div>
        <div class="form-card mb-3">
            <div class="section-heading">Contacts</div>
            <div class="row g-3" style="font-size:0.88rem;">
                <div class="col-sm-6"><strong>Main Contact:</strong><div class="text-muted"><?= e($cust['main_contact_name'] ?? '—') ?></div></div>
                <div class="col-sm-6"><strong>Main Contact Phone:</strong><div class="text-muted"><?= e($cust['main_contact_phone'] ?? '—') ?></div></div>
                <div class="col-sm-6"><strong>Order Email:</strong><div class="text-muted"><?= e($cust['order_email'] ?? '—') ?></div></div>
                <div class="col-sm-6"><strong>Accounts Email:</strong><div class="text-muted"><?= e($cust['accounts_email'] ?? '—') ?></div></div>
                <div class="col-sm-6"><strong>Quality/Recall Email:</strong><div class="text-muted"><?= e($cust['quality_recall_email'] ?? '—') ?></div></div>
                <div class="col-sm-6"><strong>Website:</strong><div class="text-muted"><?= e($cust['website'] ?? '—') ?></div></div>
                <div class="col-sm-6"><strong>Customer Portal Link:</strong><div class="text-muted"><?= e($cust['customer_portal_link'] ?? '—') ?></div></div>
                <div class="col-sm-6"><strong>Delivery/Collection Contact:</strong><div class="text-muted"><?= e($cust['delivery_collection_contact'] ?? '—') ?></div></div>
                <div class="col-sm-6"><strong>Emergency Contact:</strong><div class="text-muted"><?= e($cust['emergency_contact_name'] ?? '—') ?></div></div>
                <div class="col-sm-6"><strong>Emergency Contact Phone:</strong><div class="text-muted"><?= e($cust['emergency_contact_phone'] ?? '—') ?></div></div>
            </div>
        </div>
        <?php
        $partyType = 'customer';
        $partyId = (int)$id;
        $partyContacts = $partyContacts ?? [];
        require __DIR__ . '/../partials/party_contacts_panel.php';
        ?>
        <?php require __DIR__ . '/../partials/party_credit_exposure.php'; ?>
        <div class="form-card mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2"><div class="section-heading mb-0">Sales / Customer Invoices</div><div><a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::base() ?>/sales-order/create?customer_id=<?= (int)$id ?>">New sales order</a> <a class="btn btn-sm btn-primary" href="<?= \App\Core\Url::base() ?>/customer-invoice/create?customer_id=<?= (int)$id ?>">New invoice</a></div></div>
            <div class="small text-muted mb-2">Default payment terms: <?= e($cust['payment_terms']??'—') ?>
              <?php if (!empty($cust['payment_cycle'])): ?>
              · cycle: <?= e(\App\Helpers\PaymentTermHelper::CYCLES[\App\Helpers\PaymentTermHelper::normalizeCycle($cust['payment_cycle'])] ?? $cust['payment_cycle']) ?>
              <?php endif; ?>
            </div>
            <div class="table-responsive"><table class="table table-sm"><thead><tr><th>Invoice</th><th>Type</th><th>Date</th><th>Terms / Due</th><th>Status</th><th class="text-end">Total</th></tr></thead><tbody>
            <?php if(empty($customerInvoices)): ?><tr><td colspan="6" class="text-center text-muted">No customer invoices yet.</td></tr><?php else: foreach($customerInvoices as $inv): ?><tr>
              <td><a href="<?= \App\Core\Url::base() ?>/customer-invoice/<?= (int)$inv['id'] ?>"><?= e($inv['invoice_number']) ?></a></td><td><?= e(ucfirst($inv['invoice_type'])) ?></td><td><?= ukDateC($inv['invoice_date']) ?></td><td><?= e($inv['payment_terms_label']??'—') ?> · <?= ukDateC($inv['due_date']??null) ?></td><td><?= e($inv['payment_status']) ?></td><td class="text-end">£<?= number_format((float)$inv['gross_amount'],2) ?></td>
            </tr><?php endforeach; endif; ?></tbody></table></div>
        </div>
        <?php if ($cust['notes']): ?>
        <div class="form-card mb-3">
            <div class="section-heading">Notes</div>
            <div style="font-size:0.88rem;" class="text-muted"><?= nl2br(e($cust['notes'])) ?></div>
        </div>
        <?php endif; ?>
    </div>
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header"><span><i class="bi bi-shield-check me-2"></i>Account Status</span></div>
            <div class="card-body text-center">
                <span class="badge bg-<?= $accountBadge[$cust['account_status']] ?? 'secondary' ?>" style="font-size:1rem;padding:0.5rem 1rem;"><?= e(\App\Models\Customer::STATUSES[$cust['account_status']] ?? ucfirst($cust['account_status'])) ?></span>
                <?php if (!empty($cust['status_changed_at'])): ?>
                <small class="text-muted d-block mt-2">Changed: <?= e($cust['status_changed_at']) ?></small>
                <?php endif; ?>
                <?php
                $nextStatuses = $nextStatuses ?? [];
                $canEditStatus = hasAccess('customers', 'edit') && ($cust['account_status'] ?? '') !== 'void';
                if ($canEditStatus && !empty($nextStatuses)):
                ?>
                <div class="mt-3 pt-2 border-top text-start">
                    <small class="text-muted d-block mb-2">Advance status (active↔inactive)</small>
                    <?php foreach ($nextStatuses as $to): ?>
                    <form method="POST" class="mb-2">
                        <?php csrfField(); ?>
                        <input type="hidden" name="advance_status" value="<?= e($to) ?>">
                        <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(\App\Models\Customer::STATUSES[$to] ?? $to) ?></button>
                    </form>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="card">
            <div class="card-body p-3" style="font-size:0.83rem;">
                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Record ID:</span><span>#<?= $cust['id'] ?></span></div>
                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Added:</span><span><?= ukDateC($cust['created_at']) ?></span></div>
                <div class="d-flex justify-content-between"><span class="text-muted">Updated:</span><span><?= ukDateC($cust['updated_at']) ?></span></div>
            </div>
        </div>
    </div>
</div>
