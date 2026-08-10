<?php flash('flash_error'); ?>

<div class="page-header">
    <div>
        <h1><i class="bi bi-pencil-square me-2"></i>Edit Supplier</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/supplier">Suppliers</a></li>
                <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/supplier/<?= $id ?>"><?= e($supplier['company_name']) ?></a></li>
                <li class="breadcrumb-item active">Edit</li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= \App\Core\Url::base() ?>/supplier/<?= $id ?>" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Back
        </a>
    </div>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    <strong>Please correct the following errors:</strong>
    <ul class="mb-0 mt-1">
        <?php foreach ($errors as $err): ?>
        <li><?= e($err) ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<form method="POST" action="<?= \App\Core\Url::base() ?>/supplier/<?= $id ?>/edit" novalidate>
    <?php csrfField(); ?>

    <!-- Section 1: Basic Company Details -->
    <div class="form-card mb-4">
        <div class="section-heading">
            <i class="bi bi-building me-2"></i>Section 1 — Basic Company Details
        </div>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Legal Company Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control <?= isset($errors['company_name']) ? 'is-invalid' : '' ?>"
                       name="company_name" value="<?= e($d['company_name']) ?>" maxlength="200">
                <?php if (isset($errors['company_name'])): ?>
                <div class="invalid-feedback"><?= e($errors['company_name']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-6">
                <label class="form-label">Trading Name <small class="text-muted">(if different)</small></label>
                <input type="text" class="form-control" name="trading_name"
                       value="<?= e($d['trading_name']) ?>" maxlength="200">
            </div>
            <div class="col-md-4">
                <label class="form-label">Companies House Number</label>
                <input type="text" class="form-control" name="company_reg_number"
                       value="<?= e($d['company_reg_number']) ?>" maxlength="50">
            </div>
            <div class="col-md-4">
                <label class="form-label">VAT Registration Number</label>
                <input type="text" class="form-control" name="vat_number"
                       value="<?= e($d['vat_number']) ?>" maxlength="30">
            </div>
            <div class="col-md-2">
                <label class="form-label">Country</label>
                <input type="text" class="form-control" name="country"
                       value="<?= e($d['country']) ?>" maxlength="100">
            </div>
            <div class="col-md-2">
                <label class="form-label">Currency</label>
                <select class="form-select" name="currency">
                    <option value="GBP" <?= $d['currency'] === 'GBP' ? 'selected' : '' ?>>GBP (£)</option>
                    <option value="EUR" <?= $d['currency'] === 'EUR' ? 'selected' : '' ?>>EUR (€)</option>
                    <option value="USD" <?= $d['currency'] === 'USD' ? 'selected' : '' ?>>USD ($)</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Section 2: Addresses -->
    <div class="form-card mb-4">
        <div class="section-heading"><i class="bi bi-geo-alt me-2"></i>Section 2 — Addresses</div>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Registered Address <span class="text-danger">*</span></label>
                <textarea class="form-control <?= isset($errors['registered_address']) ? 'is-invalid' : '' ?>"
                          name="registered_address" rows="3"><?= e($d['registered_address']) ?></textarea>
                <?php if (isset($errors['registered_address'])): ?>
                <div class="invalid-feedback"><?= e($errors['registered_address']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-6">
                <label class="form-label">Trading Address <small class="text-muted">(if different)</small></label>
                <textarea class="form-control" name="trading_address" rows="3"><?= e($d['trading_address']) ?></textarea>
            </div>
            <div class="col-md-4">
                <label class="form-label">City <span class="text-danger">*</span></label>
                <input type="text" class="form-control <?= isset($errors['city']) ? 'is-invalid' : '' ?>"
                       name="city" value="<?= e($d['city']) ?>" maxlength="100">
                <?php if (isset($errors['city'])): ?>
                <div class="invalid-feedback"><?= e($errors['city']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-4">
                <label class="form-label">Postcode <span class="text-danger">*</span></label>
                <input type="text" class="form-control <?= isset($errors['postcode']) ? 'is-invalid' : '' ?>"
                       name="postcode" value="<?= e($d['postcode']) ?>"
                       maxlength="15" style="text-transform:uppercase;">
                <?php if (isset($errors['postcode'])): ?>
                <div class="invalid-feedback"><?= e($errors['postcode']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-4">
                <label class="form-label">Status</label>
                <?php $allowedStatuses = $allowedStatuses ?? ['active', 'inactive']; ?>
                <select class="form-select <?= isset($errors['status']) ? 'is-invalid' : '' ?>" name="status">
                    <?php foreach ($allowedStatuses as $k): ?>
                    <option value="<?= e($k) ?>" <?= ($d['status'] ?? '') === $k ? 'selected' : '' ?>><?= e(\App\Models\Supplier::STATUSES[$k] ?? ucfirst($k)) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['status'])): ?><div class="invalid-feedback d-block"><?= e($errors['status']) ?></div><?php endif; ?>
                <div class="form-text">Use Advance on view for workflow steps.</div>
            </div>
        </div>
    </div>

    <!-- Section 3: Contact -->
    <div class="form-card mb-4">
        <div class="section-heading"><i class="bi bi-person-lines-fill me-2"></i>Section 3 — Contact Information</div>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Contact Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control <?= isset($errors['contact_name']) ? 'is-invalid' : '' ?>"
                       name="contact_name" value="<?= e($d['contact_name']) ?>" maxlength="150">
                <?php if (isset($errors['contact_name'])): ?>
                <div class="invalid-feedback"><?= e($errors['contact_name']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-4">
                <label class="form-label">Email Address <span class="text-danger">*</span></label>
                <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                       name="email" value="<?= e($d['email']) ?>" maxlength="150">
                <?php if (isset($errors['email'])): ?>
                <div class="invalid-feedback"><?= e($errors['email']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-4">
                <label class="form-label">Phone</label>
                <input type="tel" class="form-control" name="phone" value="<?= e($d['phone']) ?>" maxlength="30">
            </div>
            <div class="col-md-4">
                <label class="form-label">Website</label>
                <input type="url" class="form-control" name="website" value="<?= e($d['website']) ?>" maxlength="255">
            </div>
            <div class="col-12"><hr class="my-1"><small class="text-muted"><strong>Supplier Ordering Portal</strong></small></div>
            <div class="col-md-5"><label class="form-label">Portal URL</label><input type="url" class="form-control" name="portal_url" value="<?= e($d['portal_url']??'') ?>"></div>
            <div class="col-md-3"><label class="form-label">Portal Username / ID</label><input class="form-control" name="portal_username" value="<?= e($d['portal_username']??'') ?>"></div>
            <div class="col-md-4"><label class="form-label">Encrypted Credential</label><select class="form-select" name="portal_credential_id"><option value="">— None —</option><?php foreach(($portalCredentials??[]) as $credential): ?><option value="<?= (int)$credential['id'] ?>" <?= (int)($d['portal_credential_id']??0)===(int)$credential['id']?'selected':'' ?>><?= e($credential['credential_name']) ?></option><?php endforeach; ?></select></div>
            <div class="col-12"><hr class="my-1"><small class="text-muted"><strong>Emergency Contact</strong></small></div>
            <div class="col-md-4">
                <label class="form-label">Emergency Contact Name</label>
                <input type="text" class="form-control" name="emergency_contact_name"
                       value="<?= e($d['emergency_contact_name']) ?>" maxlength="150">
            </div>
            <div class="col-md-4">
                <label class="form-label">Emergency Phone</label>
                <input type="tel" class="form-control" name="emergency_contact_phone"
                       value="<?= e($d['emergency_contact_phone']) ?>" maxlength="50">
            </div>
            <div class="col-md-4">
                <label class="form-label">Emergency Email</label>
                <input type="email" class="form-control" name="emergency_contact_email"
                       value="<?= e($d['emergency_contact_email']) ?>" maxlength="150">
            </div>
        </div>
    </div>

    <!-- Section 4: Responsible Persons -->
    <div class="form-card mb-4">
        <div class="section-heading">
            <i class="bi bi-shield-check me-2"></i>Section 4 — Responsible Persons
            <span class="badge bg-warning text-dark ms-2" style="font-size:0.7rem;">UK Legal Requirement</span>
        </div>
        <div class="alert alert-info py-2 mb-3" style="font-size:0.83rem;">
            <i class="bi bi-info-circle me-1"></i>
            Required under the <strong>Human Medicines Regulations 2012 (HMR 2012)</strong>, Regulation 45.
        </div>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Responsible Person (RP) Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control <?= isset($errors['responsible_person_name']) ? 'is-invalid' : '' ?>"
                       name="responsible_person_name" value="<?= e($d['responsible_person_name']) ?>" maxlength="150">
                <?php if (isset($errors['responsible_person_name'])): ?>
                <div class="invalid-feedback"><?= e($errors['responsible_person_name']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-4">
                <label class="form-label">RP Email</label>
                <input type="email" class="form-control" name="responsible_person_email"
                       value="<?= e($d['responsible_person_email']) ?>" maxlength="150">
            </div>
            <div class="col-md-4">
                <label class="form-label">RP Phone</label>
                <input type="tel" class="form-control" name="responsible_person_phone"
                       value="<?= e($d['responsible_person_phone']) ?>" maxlength="30">
            </div>
            <div class="col-12"><hr class="my-1"><small class="text-muted"><strong>Qualified Person (QP)</strong> — manufacturers only</small></div>
            <div class="col-md-4">
                <label class="form-label">Qualified Person (QP) Name</label>
                <input type="text" class="form-control" name="qualified_person_name"
                       value="<?= e($d['qualified_person_name']) ?>" maxlength="150">
            </div>
            <div class="col-md-4">
                <label class="form-label">QP Email</label>
                <input type="email" class="form-control" name="qualified_person_email"
                       value="<?= e($d['qualified_person_email']) ?>" maxlength="150">
            </div>
        </div>
    </div>

    <!-- Section 5: Regulatory Licences -->
    <div class="form-card mb-4">
        <div class="section-heading"><i class="bi bi-patch-check me-2"></i>Section 5 — Regulatory Licences</div>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">WDA(H) Licence Number</label>
                <input type="text" class="form-control" name="wda_licence_number"
                       value="<?= e($d['wda_licence_number']) ?>" maxlength="100">
            </div>
            <div class="col-md-4">
                <label class="form-label">WDA(H) Expiry Date</label>
                <input type="date" class="form-control" name="wda_expiry_date" value="<?= e($d['wda_expiry_date']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">MHRA Site Registration</label>
                <input type="text" class="form-control" name="mhra_registration"
                       value="<?= e($d['mhra_registration']) ?>" maxlength="100">
            </div>
            <div class="col-md-4">
                <label class="form-label">GMP Certificate Number</label>
                <input type="text" class="form-control" name="gmp_certificate_number"
                       value="<?= e($d['gmp_certificate_number']) ?>" maxlength="100">
            </div>
            <div class="col-md-4">
                <label class="form-label">GMP Expiry Date</label>
                <input type="date" class="form-control" name="gmp_expiry_date" value="<?= e($d['gmp_expiry_date']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">GDP Certificate Number</label>
                <input type="text" class="form-control" name="gdp_certificate_number"
                       value="<?= e($d['gdp_certificate_number']) ?>" maxlength="100">
            </div>
            <div class="col-md-4">
                <label class="form-label">GDP Expiry Date</label>
                <input type="date" class="form-control" name="gdp_expiry_date" value="<?= e($d['gdp_expiry_date']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Specials (MS) Licence</label>
                <input type="text" class="form-control" name="specials_licence_number"
                       value="<?= e($d['specials_licence_number']) ?>" maxlength="100">
            </div>
            <div class="col-md-4">
                <label class="form-label">Import Licence</label>
                <input type="text" class="form-control" name="import_licence_number"
                       value="<?= e($d['import_licence_number']) ?>" maxlength="100">
            </div>
            <div class="col-md-4">
                <label class="form-label">Controlled Drugs Licence</label>
                <input type="text" class="form-control" name="controlled_drugs_licence"
                       value="<?= e($d['controlled_drugs_licence']) ?>" maxlength="100">
            </div>
            <div class="col-md-4">
                <label class="form-label">EudraGMDP Reference</label>
                <input type="text" class="form-control" name="eudragmdp_number"
                       value="<?= e($d['eudragmdp_number']) ?>" maxlength="100">
            </div>
            <div class="col-md-4">
                <label class="form-label">ISO Certifications</label>
                <input type="text" class="form-control" name="iso_certifications"
                       value="<?= e($d['iso_certifications']) ?>" maxlength="255">
            </div>
        </div>
    </div>

    <!-- Section 6: Categories -->
    <div class="form-card mb-4">
        <div class="section-heading"><i class="bi bi-tags me-2"></i>Section 6 — Partner Categories (same list for Customers & Suppliers)</div>
        <?php if (isset($errors['categories'])): ?>
        <div class="alert alert-danger py-2" style="font-size:0.83rem;">
            <i class="bi bi-exclamation-triangle me-1"></i><?= e($errors['categories']) ?>
        </div>
        <?php endif; ?>
        <div class="row g-2">
            <?php foreach ($allCategories as $cat): ?>
            <div class="col-sm-6 col-md-4 col-lg-3">
                <label class="d-flex align-items-start gap-2 p-2 rounded border"
                       style="cursor:pointer;transition:all .15s;
                              <?= in_array($cat['id'], $selectedCats) ? 'border-color:#0d6efd;background:rgba(13,110,253,.07);' : '' ?>">
                    <input type="checkbox" name="categories[]" value="<?= $cat['id'] ?>"
                           class="form-check-input mt-1" style="flex-shrink:0;"
                           <?= in_array($cat['id'], $selectedCats) ? 'checked' : '' ?>
                           onchange="var l=this.closest('label');
                                     l.style.borderColor=this.checked?'#0d6efd':'';
                                     l.style.background=this.checked?'rgba(13,110,253,.07)':'';
                                    ">
                    <div>
                        <div style="font-size:0.83rem;font-weight:600;">
                            <i class="bi bi-<?= e($cat['icon']) ?>" style="color:<?= e($cat['color']) ?>;"></i>
                            <?= e($cat['name']) ?>
                        </div>
                        <?php if ($cat['requires_licence']): ?>
                        <div style="font-size:0.7rem;" class="text-warning">
                            <i class="bi bi-exclamation-circle me-1"></i><?= e($cat['licence_type']) ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </label>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="form-card mb-4">
        <div class="section-heading"><i class="bi bi-diagram-3 me-2"></i>Dual role — link to Customer (same legal entity)</div>
        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label">Linked customer record</label>
                <select name="linked_customer_id" class="form-select">
                    <option value="">— Not linked —</option>
                    <?php foreach (($customers ?? []) as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= (int)($linkedCustomerId ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['customer_name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text">Categories are chosen in Section 6 above (shared list for Customers and Suppliers).</div>
            </div>
        </div>
    </div>

    <!-- Section 7: Risk & Approval -->
    <div class="form-card mb-4">
        <div class="section-heading"><i class="bi bi-shield-exclamation me-2"></i>Section 7 — Risk &amp; Approval</div>
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Approval Status</label>
                <select class="form-select" name="approved_status">
                    <option value="pending"   <?= $d['approved_status'] === 'pending'   ? 'selected' : '' ?>>Pending</option>
                    <option value="approved"  <?= $d['approved_status'] === 'approved'  ? 'selected' : '' ?>>Approved</option>
                    <option value="suspended" <?= $d['approved_status'] === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                    <option value="rejected"  <?= $d['approved_status'] === 'rejected'  ? 'selected' : '' ?>>Rejected</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Risk Level</label>
                <select class="form-select" name="risk_level">
                    <option value="low"      <?= $d['risk_level'] === 'low'      ? 'selected' : '' ?>>Low</option>
                    <option value="medium"   <?= $d['risk_level'] === 'medium'   ? 'selected' : '' ?>>Medium</option>
                    <option value="high"     <?= $d['risk_level'] === 'high'     ? 'selected' : '' ?>>High</option>
                    <option value="critical" <?= $d['risk_level'] === 'critical' ? 'selected' : '' ?>>Critical</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Onboarding Date</label>
                <input type="date" class="form-control" name="onboarding_date" value="<?= e($d['onboarding_date']) ?>">
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="nhs_supplier"
                           id="nhsSupplierCheck" value="1"
                           <?= $d['nhs_supplier'] === '1' ? 'checked' : '' ?>
                           onchange="document.getElementById('nhsFrameworkWrap').style.display=this.checked?'block':'none'">
                    <label class="form-check-label" for="nhsSupplierCheck">
                        <i class="bi bi-heart-pulse text-info me-1"></i>NHS Supplier
                    </label>
                </div>
            </div>
            <div class="col-md-4" id="nhsFrameworkWrap"
                 style="display:<?= $d['nhs_supplier'] === '1' ? 'block' : 'none' ?>;">
                <label class="form-label">NHS Framework Reference</label>
                <input type="text" class="form-control" name="nhs_framework_ref"
                       value="<?= e($d['nhs_framework_ref']) ?>" maxlength="100">
            </div>
            <div class="col-12">
                <label class="form-label">Risk Notes</label>
                <textarea class="form-control" name="risk_notes" rows="2"><?= e($d['risk_notes']) ?></textarea>
            </div>
        </div>
    </div>

    <!-- Section 8: Banking & Payment -->
    <div class="form-card mb-4">
        <div class="section-heading"><i class="bi bi-bank me-2"></i>Section 8 — Banking &amp; Payment</div>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Bank Name</label>
                <input type="text" class="form-control" name="bank_name" value="<?= e($d['bank_name']) ?>" maxlength="100">
            </div>
            <div class="col-md-3">
                <label class="form-label">Account Number</label>
                <input type="text" class="form-control" name="bank_account_number"
                       value="<?= e($d['bank_account_number']) ?>" maxlength="20">
            </div>
            <div class="col-md-2">
                <label class="form-label">Sort Code</label>
                <input type="text" class="form-control" name="bank_sort_code"
                       value="<?= e($d['bank_sort_code']) ?>" placeholder="XX-XX-XX" maxlength="10">
            </div>
            <div class="col-md-3">
                <label class="form-label">Payment Terms</label>
                <select class="form-select" name="default_payment_terms_code">
                    <?php foreach (\App\Helpers\PaymentTermHelper::OPTIONS as $code=>$term): if($code==='custom') continue; ?>
                    <option value="<?= e($code) ?>" <?= ($d['default_payment_terms_code']??'net_30') === $code ? 'selected' : '' ?>><?= e($term['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Credit Limit (£)</label>
                <div class="input-group">
                    <span class="input-group-text">£</span>
                    <input type="number" class="form-control" name="credit_limit"
                           value="<?= e($d['credit_limit']) ?>" min="0" step="0.01">
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label">Direct debit day</label>
                <input type="number" class="form-control" name="direct_debit_day"
                       value="<?= e($d['direct_debit_day'] ?? '') ?>" min="1" max="28" placeholder="e.g. 15">
                <div class="form-text">Day of month (1–28). Used on Cash Flow calendar.</div>
            </div>
            <div class="col-md-3">
                <label class="form-label">Warn at % used</label>
                <input type="number" class="form-control" name="credit_warning_pct"
                       value="<?= e($d['credit_warning_pct'] ?? '80') ?>" min="50" max="95" step="1">
            </div>
        </div>
    </div>

    <!-- Transport / collection (inbound defaults) -->
    <div class="form-card mb-4">
        <div class="section-heading"><i class="bi bi-truck me-2"></i>Delivery / collection arrangement</div>
        <p class="small text-muted">Inbound defaults for purchase / collection. Legal duties stay on the Technical Agreement.</p>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Transport arrangement</label>
                <select name="transport_arrangement" class="form-select">
                    <?php foreach (\App\Models\Customer::TRANSPORT_ARRANGEMENTS as $k => $v): ?>
                    <option value="<?= e($k) ?>" <?= ($d['transport_arrangement'] ?? 'per_order') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Preferred transport / 3PL (optional)</label>
                <select name="preferred_transport_provider_id" class="form-select">
                    <option value="">— None —</option>
                    <?php foreach (($transportProviders ?? []) as $tp): ?>
                    <option value="<?= (int)$tp['id'] ?>" <?= (int)($d['preferred_transport_provider_id'] ?? 0) === (int)$tp['id'] ? 'selected' : '' ?>><?= e($tp['company_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Linked technical agreement (optional)</label>
                <select name="transport_ta_id" class="form-select">
                    <option value="">— None —</option>
                    <?php foreach (($technicalAgreements ?? []) as $ta): ?>
                    <option value="<?= (int)$ta['id'] ?>" <?= (int)($d['transport_ta_id'] ?? 0) === (int)$ta['id'] ? 'selected' : '' ?>><?= e(($ta['agreement_number'] ?? '') . ' — ' . ($ta['party_name'] ?? '')) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Transport notes</label>
                <input name="transport_notes" class="form-control" value="<?= e($d['transport_notes'] ?? '') ?>" placeholder="Collection window, fridge van, booking rules…">
            </div>
        </div>
    </div>

    <!-- Section 9: Additional -->
    <div class="form-card mb-4">
        <div class="section-heading"><i class="bi bi-sticky me-2"></i>Section 9 — Additional Notes</div>
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label">Internal Notes</label>
                <textarea class="form-control" name="notes" rows="3"><?= e($d['notes']) ?></textarea>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center">
        <small class="text-muted">
            <i class="bi bi-clock me-1"></i>
            Last updated: <?= e($supplier['updated_at'] ?? '—') ?>
        </small>
        <div class="d-flex gap-2">
            <a href="<?= \App\Core\Url::base() ?>/supplier/<?= $id ?>" class="btn btn-outline-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-circle me-1"></i>Save Changes
            </button>
        </div>
    </div>
</form>
