<?php flash('flash_error'); ?>

<div class="page-header">
    <div>
        <h1><i class="bi bi-person-plus me-2"></i>Add Customer</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/customer">Customers</a></li>
                <li class="breadcrumb-item active">Add Customer</li>
            </ol>
        </nav>
    </div>
    <a href="<?= \App\Core\Url::base() ?>/customer" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back to Customers
    </a>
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

<form method="POST" action="<?= \App\Core\Url::base() ?>/customer/create" novalidate>
    <?php csrfField(); ?>

    <!-- Section 1: Basic Company Details -->
    <div class="form-card mb-4">
        <div class="section-heading">
            <i class="bi bi-people me-2"></i>Section 1 — Basic Company Details
        </div>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Customer / Legal Company Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control <?= isset($errors['customer_name']) ? 'is-invalid' : '' ?>"
                       name="customer_name" value="<?= e($d['customer_name']) ?>"
                       placeholder="Full legal registered name" maxlength="200">
                <?php if (isset($errors['customer_name'])): ?>
                <div class="invalid-feedback"><?= e($errors['customer_name']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-6">
                <label class="form-label">Trading Name
                    <small class="text-muted">(if different from legal name)</small>
                </label>
                <input type="text" class="form-control" name="trading_name"
                       value="<?= e($d['trading_name']) ?>" placeholder="Trading / DBA name" maxlength="200">
            </div>
            <div class="col-md-4">
                <label class="form-label">Companies House Number <span class="text-danger">*</span>
                    <small class="text-muted">(8 digits)</small>
                </label>
                <input type="text" class="form-control <?= isset($errors['company_reg_number']) ? 'is-invalid' : '' ?>"
                       name="company_reg_number" value="<?= e($d['company_reg_number']) ?>"
                       placeholder="e.g. 12345678" maxlength="50">
                <?php if (isset($errors['company_reg_number'])): ?>
                <div class="invalid-feedback"><?= e($errors['company_reg_number']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-4">
                <label class="form-label">VAT Registration Number
                    <small class="text-muted">(GB + 9 digits)</small>
                </label>
                <input type="text" class="form-control" name="vat_number"
                       value="<?= e($d['vat_number']) ?>" placeholder="e.g. GB123456789" maxlength="30">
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

    <!-- Primary partner classification -->
    <div class="form-card mb-4 border-primary">
        <div class="section-heading"><i class="bi bi-tags me-2"></i>Primary classification — Partner Categories</div>
        <p class="text-muted small mb-3">
            Select all categories that apply. More than one may be chosen. Options come from
            <a href="<?= \App\Core\Url::base() ?>/supplier-category">Partner Categories</a>.
        </p>
        <?php if (isset($errors['categories'])): ?>
        <div class="alert alert-danger py-2"><i class="bi bi-exclamation-triangle me-1"></i><?= e($errors['categories']) ?></div>
        <?php endif; ?>
        <div class="row g-2">
            <?php if (empty($allCategories)): ?>
            <div class="col-12 text-muted">No categories defined yet. <a href="<?= \App\Core\Url::base() ?>/supplier-category">Add partner categories</a> first.</div>
            <?php else: ?>
            <?php foreach ($allCategories as $cat): ?>
            <?php $isOtherCategory = strtolower(trim((string)$cat['name'])) === 'other'; ?>
            <div class="col-sm-6 col-md-4 col-lg-3">
                <label class="d-flex align-items-start gap-2 p-2 rounded border <?= in_array($cat['id'], $selectedCats) ? 'border-primary bg-primary bg-opacity-10' : '' ?>" style="cursor:pointer">
                    <input type="checkbox" name="categories[]" value="<?= (int)$cat['id'] ?>"
                           class="form-check-input mt-1 partner-category-choice"
                           data-is-other="<?= $isOtherCategory ? '1' : '0' ?>"
                           <?= in_array($cat['id'], $selectedCats) ? 'checked' : '' ?>>
                    <span>
                        <strong><i class="bi bi-<?= e($cat['icon']) ?>" style="color:<?= e($cat['color']) ?>;"></i> <?= e($cat['name']) ?></strong>
                        <?php if ($cat['requires_licence']): ?><span class="d-block small text-warning">Requires <?= e($cat['licence_type']) ?></span><?php endif; ?>
                    </span>
                </label>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Section 2: Addresses -->
    <div class="form-card mb-4">
        <div class="section-heading"><i class="bi bi-geo-alt me-2"></i>Section 2 — Addresses</div>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Registered Address <span class="text-danger">*</span>
                    <small class="text-muted">(official Companies House address)</small>
                </label>
                <textarea class="form-control <?= isset($errors['registered_address']) ? 'is-invalid' : '' ?>"
                          name="registered_address" rows="3"
                          placeholder="Full registered address including postcode"><?= e($d['registered_address']) ?></textarea>
                <?php if (isset($errors['registered_address'])): ?>
                <div class="invalid-feedback"><?= e($errors['registered_address']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-6">
                <label class="form-label">Trading Address
                    <small class="text-muted">(if different from registered)</small>
                </label>
                <textarea class="form-control" name="trading_address" id="tradingAddressField" rows="3"
                          placeholder="Leave blank if same as registered address"><?= e($d['trading_address']) ?></textarea>
                <div class="form-check mt-1">
                    <input class="form-check-input" type="checkbox" id="sameAsRegistered">
                    <label class="form-check-label text-muted" for="sameAsRegistered" style="font-size:0.8rem;">
                        Same as registered address
                    </label>
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label">City <span class="text-danger">*</span></label>
                <input type="text" class="form-control <?= isset($errors['city']) ? 'is-invalid' : '' ?>"
                       name="city" value="<?= e($d['city']) ?>" placeholder="e.g. Manchester" maxlength="100">
                <?php if (isset($errors['city'])): ?>
                <div class="invalid-feedback"><?= e($errors['city']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-4">
                <label class="form-label">Postcode <span class="text-danger">*</span></label>
                <input type="text" class="form-control <?= isset($errors['postcode']) ? 'is-invalid' : '' ?>"
                       name="postcode" value="<?= e($d['postcode']) ?>" placeholder="e.g. M1 1AB"
                       maxlength="15" style="text-transform:uppercase;">
                <?php if (isset($errors['postcode'])): ?>
                <div class="invalid-feedback"><?= e($errors['postcode']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-4">
                <label class="form-label">Account Status</label>
                <?php $allowedStatuses = $allowedStatuses ?? ['active', 'inactive']; ?>
                <select class="form-select <?= isset($errors['account_status']) ? 'is-invalid' : '' ?>" name="account_status">
                    <?php foreach ($allowedStatuses as $k): ?>
                    <option value="<?= e($k) ?>" <?= ($d['account_status'] ?? '') === $k ? 'selected' : '' ?>><?= e(\App\Models\Customer::STATUSES[$k] ?? ucfirst($k)) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['account_status'])): ?><div class="invalid-feedback d-block"><?= e($errors['account_status']) ?></div><?php endif; ?>
                <div class="form-text">Use Advance on view for workflow steps.</div>
            </div>
        </div>
    </div>

    <!-- Section 3: Contact Information -->
    <div class="form-card mb-4">
        <div class="section-heading"><i class="bi bi-person-lines-fill me-2"></i>Section 3 — Contact Information</div>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Primary Contact Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control <?= isset($errors['main_contact_name']) ? 'is-invalid' : '' ?>"
                       name="main_contact_name" value="<?= e($d['main_contact_name']) ?>"
                       placeholder="e.g. John Smith" maxlength="150">
                <?php if (isset($errors['main_contact_name'])): ?>
                <div class="invalid-feedback"><?= e($errors['main_contact_name']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-4">
                <label class="form-label">Email Address <span class="text-danger">*</span></label>
                <input type="email" class="form-control <?= isset($errors['order_email']) ? 'is-invalid' : '' ?>"
                       name="order_email" value="<?= e($d['order_email']) ?>"
                       placeholder="contact@supplier.co.uk" maxlength="150">
                <?php if (isset($errors['order_email'])): ?>
                <div class="invalid-feedback"><?= e($errors['order_email']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-4">
                <label class="form-label">Phone</label>
                <input type="tel" class="form-control" name="main_contact_phone"
                       value="<?= e($d['main_contact_phone']) ?>" placeholder="e.g. 020 7946 0123" maxlength="30">
            </div>
            <div class="col-md-4">
                <label class="form-label">Website</label>
                <input type="url" class="form-control" name="website"
                       value="<?= e($d['website']) ?>" placeholder="https://www.supplier.co.uk" maxlength="255">
            </div>
            
            <div class="col-md-4">
                <label class="form-label">Accounts Email</label>
                <input type="email" class="form-control" name="accounts_email"
                       value="<?= e($d['accounts_email'] ?? '') ?>" maxlength="150">
            </div>
            <div class="col-md-4">
                <label class="form-label">Quality / Recall Email</label>
                <input type="email" class="form-control" name="quality_recall_email"
                       value="<?= e($d['quality_recall_email'] ?? '') ?>" maxlength="150">
            </div>
            <div class="col-md-4">
                <label class="form-label">Customer Portal Link</label>
                <input type="text" class="form-control" name="customer_portal_link"
                       value="<?= e($d['customer_portal_link'] ?? '') ?>" maxlength="255">
            </div>
            <div class="col-md-4">
                <label class="form-label">Delivery / Collection Contact</label>
                <input type="text" class="form-control" name="delivery_collection_contact"
                       value="<?= e($d['delivery_collection_contact'] ?? '') ?>" maxlength="200">
            </div>
            <div class="col-md-4" id="otherTypeDetailsWrap" hidden>
                <label class="form-label">Other type details <small class="text-muted">(optional)</small></label>
                <input type="text" class="form-control" name="customer_type"
                       value="<?= e($d['customer_type'] ?? '') ?>" placeholder="Clarify the selected Other category" maxlength="100">
                <div class="form-text">Legacy field retained for compatibility; use only to clarify “Other”.</div>
            </div>
            <div class="col-md-4">
                <label class="form-label">Next Review Date</label>
                <input type="date" class="form-control" name="next_review_date"
                       value="<?= e($d['next_review_date'] ?? '') ?>">
            </div>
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

    <!-- Section 4: Responsible Persons (UK Legal Requirement) -->
    <div class="form-card mb-4">
        <div class="section-heading">
            <i class="bi bi-shield-check me-2"></i>Section 4 — Responsible Persons
            <span class="badge bg-warning text-dark ms-2" style="font-size:0.7rem;">
                <i class="bi bi-exclamation-triangle me-1"></i>UK Legal Requirement
            </span>
        </div>
        <div class="alert alert-info py-2 mb-3" style="font-size:0.83rem;">
            <i class="bi bi-info-circle me-1"></i>
            Required under the <strong>Human Medicines Regulations 2012 (HMR 2012)</strong>.
            All wholesale dealers must have a named Responsible Person (RP) as per Regulation 45.
        </div>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Responsible Person (RP) Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control <?= isset($errors['responsible_person_name']) ? 'is-invalid' : '' ?>"
                       name="responsible_person_name" value="<?= e($d['responsible_person_name']) ?>"
                       placeholder="Full name of Responsible Person" maxlength="150">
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
            <div class="col-12">
                <hr class="my-1">
                <small class="text-muted"><strong>Qualified Person (QP)</strong> — required for manufacturers only</small>
            </div>
            <div class="col-md-4">
                <label class="form-label">Qualified Person (QP) Name</label>
                <input type="text" class="form-control" name="qualified_person_name"
                       value="<?= e($d['qualified_person_name']) ?>"
                       placeholder="Manufacturers only" maxlength="150">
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
        <div class="section-heading">
            <i class="bi bi-patch-check me-2"></i>Section 5 — Regulatory Licences &amp; Registrations
        </div>
        <div class="alert alert-warning py-2 mb-3" style="font-size:0.83rem;">
            <i class="bi bi-exclamation-triangle me-1"></i>
            <strong>All licences will be verified before customer approval.</strong>
            Primary licences can also be tracked individually on the customer profile.
        </div>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">WDA(H) Licence Number</label>
                <input type="text" class="form-control" name="wda_licence_number"
                       value="<?= e($d['wda_licence_number']) ?>"
                       placeholder="e.g. WDA(H) 12345" maxlength="100">
            </div>
            <div class="col-md-4">
                <label class="form-label">WDA(H) Expiry Date</label>
                <input type="date" class="form-control" name="wda_expiry_date"
                       value="<?= e($d['wda_expiry_date']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">MHRA Site Registration Number</label>
                <input type="text" class="form-control" name="mhra_registration"
                       value="<?= e($d['mhra_registration']) ?>"
                       placeholder="e.g. SI12345/0001" maxlength="100">
            </div>
            <div class="col-md-4">
                <label class="form-label">GMP Certificate Number</label>
                <input type="text" class="form-control" name="gmp_certificate_number"
                       value="<?= e($d['gmp_certificate_number']) ?>"
                       placeholder="Manufacturers only" maxlength="100">
            </div>
            <div class="col-md-4">
                <label class="form-label">GMP Expiry Date</label>
                <input type="date" class="form-control" name="gmp_expiry_date"
                       value="<?= e($d['gmp_expiry_date']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">GDP Certificate Number</label>
                <input type="text" class="form-control" name="gdp_certificate_number"
                       value="<?= e($d['gdp_certificate_number']) ?>" maxlength="100">
            </div>
            <div class="col-md-4">
                <label class="form-label">GDP Expiry Date</label>
                <input type="date" class="form-control" name="gdp_expiry_date"
                       value="<?= e($d['gdp_expiry_date']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Specials (MS) Licence Number</label>
                <input type="text" class="form-control" name="specials_licence_number"
                       value="<?= e($d['specials_licence_number']) ?>"
                       placeholder="Unlicensed medicines (specials)" maxlength="100">
            </div>
            <div class="col-md-4">
                <label class="form-label">Import Licence Number</label>
                <input type="text" class="form-control" name="import_licence_number"
                       value="<?= e($d['import_licence_number']) ?>" maxlength="100">
            </div>
            <div class="col-md-4">
                <label class="form-label">Controlled Drugs Licence (Home Office)</label>
                <input type="text" class="form-control" name="controlled_drugs_licence"
                       value="<?= e($d['controlled_drugs_licence']) ?>"
                       placeholder="CD licence number" maxlength="100">
            </div>
            <div class="col-md-4">
                <label class="form-label">EudraGMDP Reference</label>
                <input type="text" class="form-control" name="eudragmdp_number"
                       value="<?= e($d['eudragmdp_number']) ?>"
                       placeholder="EudraGMDP database ref" maxlength="100">
            </div>
            <div class="col-md-4">
                <label class="form-label">ISO Certifications</label>
                <input type="text" class="form-control" name="iso_certifications"
                       value="<?= e($d['iso_certifications']) ?>"
                       placeholder="e.g. ISO 9001, ISO 13485" maxlength="255">
            </div>
        </div>
    </div>

    <!-- Section 7: Risk & Approval -->
    <div class="form-card mb-4">
        <div class="section-heading"><i class="bi bi-shield-exclamation me-2"></i>Section 7 — Risk &amp; Approval</div>
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Approval Status</label>
                <select class="form-select" name="approval_status">
                    <option value="pending"   <?= $d['approval_status'] === 'pending'   ? 'selected' : '' ?>>Pending</option>
                    <option value="approved"  <?= $d['approval_status'] === 'approved'  ? 'selected' : '' ?>>Approved</option>
                    <option value="suspended" <?= $d['approval_status'] === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                    <option value="rejected"  <?= $d['approval_status'] === 'rejected'  ? 'selected' : '' ?>>Rejected</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Risk Level</label>
                <select class="form-select" name="risk_rating">
                    <option value="low"      <?= $d['risk_rating'] === 'low'      ? 'selected' : '' ?>>Low</option>
                    <option value="medium"   <?= $d['risk_rating'] === 'medium'   ? 'selected' : '' ?>>Medium</option>
                    <option value="high"     <?= $d['risk_rating'] === 'high'     ? 'selected' : '' ?>>High</option>
                    <option value="critical" <?= $d['risk_rating'] === 'critical' ? 'selected' : '' ?>>Critical</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Onboarding Date</label>
                <input type="date" class="form-control" name="onboarding_date"
                       value="<?= e($d['onboarding_date']) ?>">
            </div>
            <div class="col-md-3">
                <div class="d-flex align-items-center h-100 pt-4">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="nhs_customer"
                               id="nhsSupplierCheck" value="1"
                               <?= $d['nhs_customer'] === '1' ? 'checked' : '' ?>
                               onchange="document.getElementById('nhsFrameworkWrap').style.display=this.checked?'block':'none'">
                        <label class="form-check-label" for="nhsSupplierCheck">
                            <i class="bi bi-heart-pulse text-info me-1"></i>NHS Accredited Supplier
                        </label>
                    </div>
                </div>
            </div>
            <div class="col-md-4" id="nhsFrameworkWrap"
                 style="display:<?= $d['nhs_customer'] === '1' ? 'block' : 'none' ?>;">
                <label class="form-label">NHS Framework Reference</label>
                <input type="text" class="form-control" name="nhs_framework_ref"
                       value="<?= e($d['nhs_framework_ref']) ?>" maxlength="100">
            </div>
            <div class="col-12">
                <label class="form-label">Risk Notes</label>
                <textarea class="form-control" name="risk_notes" rows="2"
                          placeholder="Any known risks, concerns, or caveats"><?= e($d['risk_notes']) ?></textarea>
            </div>
        </div>
    </div>

    <!-- Section 8: Banking & Payment -->
    <div class="form-card mb-4">
        <div class="section-heading"><i class="bi bi-bank me-2"></i>Section 8 — Banking &amp; Payment</div>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Bank Name</label>
                <input type="text" class="form-control" name="bank_name"
                       value="<?= e($d['bank_name']) ?>" placeholder="e.g. Barclays" maxlength="100">
            </div>
            <div class="col-md-3">
                <label class="form-label">Account Number</label>
                <input type="text" class="form-control" name="bank_account_number"
                       value="<?= e($d['bank_account_number']) ?>"
                       placeholder="8 digits" maxlength="20" inputmode="numeric">
            </div>
            <div class="col-md-2">
                <label class="form-label">Sort Code</label>
                <input type="text" class="form-control" name="bank_sort_code"
                       value="<?= e($d['bank_sort_code']) ?>"
                       placeholder="XX-XX-XX" maxlength="10">
            </div>
            <div class="col-md-3">
                <label class="form-label">Payment Terms</label>
                <select class="form-select" name="default_payment_terms_code">
                    <?php foreach (\App\Helpers\PaymentTermHelper::OPTIONS as $code=>$term): if($code==='custom') continue; ?>
                    <option value="<?= e($code) ?>" <?= ($d['default_payment_terms_code']??'net_30') === $code ? 'selected' : '' ?>>
                        <?= e($term['label']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php require __DIR__ . '/../partials/party_payment_cycle_fields.php'; ?>
            <div class="col-md-3">
                <label class="form-label">Credit Limit (£)</label>
                <div class="input-group">
                    <span class="input-group-text">£</span>
                    <input type="number" class="form-control" name="credit_limit"
                           value="<?= e($d['credit_limit']) ?>" min="0" step="0.01" placeholder="0.00">
                </div>
            </div>
        </div>
    </div>

    <!-- Section 8b: Transport / collection arrangement -->
    <div class="form-card mb-4">
        <div class="section-heading"><i class="bi bi-truck me-2"></i>Delivery / collection arrangement</div>
        <p class="small text-muted">Defaults for Sales Orders and Dispatch. Legal responsibilities stay on the Technical Agreement.</p>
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
                <input name="transport_notes" class="form-control" value="<?= e($d['transport_notes'] ?? '') ?>" placeholder="Gate code, fridge van only, booking rules…">
            </div>
        </div>
    </div>

    <!-- Section 9: Additional -->
    <div class="form-card mb-4">
        <div class="section-heading"><i class="bi bi-sticky me-2"></i>Section 9 — Additional Notes</div>
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label">Internal Notes</label>
                <textarea class="form-control" name="notes" rows="3"
                          placeholder="Internal notes, special instructions, or additional information"><?= e($d['notes']) ?></textarea>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2">
        <a href="<?= \App\Core\Url::base() ?>/customer" class="btn btn-outline-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-check-circle me-1"></i>Save Customer
        </button>
    </div>
</form>

<script>
// "Same as registered" checkbox
(function() {
    var chk = document.getElementById('sameAsRegistered');
    var tf  = document.getElementById('tradingAddressField');
    var reg = document.querySelector('textarea[name="registered_address"]');
    if (chk && tf && reg) {
        chk.addEventListener('change', function() {
            if (this.checked) {
                tf.value    = reg.value;
                tf.readOnly = true;
                reg.addEventListener('input', function() { tf.value = reg.value; });
            } else {
                tf.readOnly = false;
            }
        });
    }
})();

(function() {
    var wrap = document.getElementById('otherTypeDetailsWrap');
    var choices = document.querySelectorAll('.partner-category-choice');
    function syncOtherDetails() {
        var otherSelected = Array.prototype.some.call(choices, function(choice) {
            return choice.dataset.isOther === '1' && choice.checked;
        });
        if (wrap) wrap.hidden = !otherSelected;
    }
    choices.forEach(function(choice) {
        choice.addEventListener('change', function() {
            var label = choice.closest('label');
            label.classList.toggle('border-primary', choice.checked);
            label.classList.toggle('bg-primary', choice.checked);
            label.classList.toggle('bg-opacity-10', choice.checked);
            syncOtherDetails();
        });
    });
    syncOtherDetails();
})();
</script>
