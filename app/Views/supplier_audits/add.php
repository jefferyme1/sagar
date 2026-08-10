<?php flash('flash_error'); ?>

<div class="page-header">
    <div>
        <h1><i class="bi bi-clipboard-check me-2"></i>Add Supplier Audit</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/supplier">Suppliers</a></li>
                <li class="breadcrumb-item">
                    <a href="<?= \App\Core\Url::base() ?>/supplier/<?= $supplierId ?>"><?= e($supplier['company_name']) ?></a>
                </li>
                <li class="breadcrumb-item active">Add Audit</li>
            </ol>
        </nav>
    </div>
    <a href="<?= \App\Core\Url::base() ?>/supplier/<?= $supplierId ?>?tab=audits" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back
    </a>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    <strong>Please correct the following:</strong>
    <ul class="mb-0 mt-1">
        <?php foreach ($errors as $err): ?>
        <li><?= e($err) ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<div class="alert alert-info py-2 mb-3" style="font-size:0.83rem;">
    <i class="bi bi-building me-1"></i>
    Auditing: <strong><?= e($supplier['company_name']) ?></strong>
    — Responsible Person: <strong><?= e($supplier['responsible_person_name'] ?? 'Not recorded') ?></strong>
</div>

<form method="POST" action="<?= \App\Core\Url::to('supplier_audit_add', ['supplier_id' => $supplierId]) ?>" novalidate>
    <?php csrfField(); ?>
    <input type="hidden" name="supplier_id" value="<?= $supplierId ?>">

    <!-- Section: Audit Details -->
    <div class="form-card mb-4">
        <div class="section-heading"><i class="bi bi-info-circle me-2"></i>Audit Details</div>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Audit Type <span class="text-danger">*</span></label>
                <select class="form-select" name="audit_type">
                    <option value="initial_qualification" <?= $d['audit_type'] === 'initial_qualification' ? 'selected' : '' ?>>Initial Qualification</option>
                    <option value="periodic"              <?= $d['audit_type'] === 'periodic'              ? 'selected' : '' ?>>Periodic</option>
                    <option value="for_cause"             <?= $d['audit_type'] === 'for_cause'             ? 'selected' : '' ?>>For Cause</option>
                    <option value="remote"                <?= $d['audit_type'] === 'remote'                ? 'selected' : '' ?>>Remote</option>
                    <option value="desk_based"            <?= $d['audit_type'] === 'desk_based'            ? 'selected' : '' ?>>Desk-Based</option>
                    <option value="follow_up"             <?= $d['audit_type'] === 'follow_up'             ? 'selected' : '' ?>>Follow-Up</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Audit Date <span class="text-danger">*</span></label>
                <input type="date" class="form-control <?= isset($errors['audit_date']) ? 'is-invalid' : '' ?>"
                       name="audit_date" value="<?= e($d['audit_date']) ?>">
                <?php if (isset($errors['audit_date'])): ?>
                <div class="invalid-feedback"><?= e($errors['audit_date']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-4">
                <label class="form-label">Next Audit Date</label>
                <input type="date" class="form-control" name="next_audit_date"
                       value="<?= e($d['next_audit_date']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Site</label>
                <select class="form-select <?= isset($errors['site_id']) ? 'is-invalid' : '' ?>" name="site_id">
                    <option value="">— Unassigned —</option>
                    <?php foreach (($sites ?? []) as $s): ?>
                    <option value="<?= (int)$s['id'] ?>" <?= (int)($d['site_id'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['site_name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['site_id'])): ?>
                <div class="invalid-feedback"><?= e($errors['site_id']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-4">
                <label class="form-label">Status</label>
                <?php $allowedStatuses = $allowedStatuses ?? array_keys(\App\Models\SupplierAudit::CREATE_STATUSES); ?>
                <select class="form-select <?= isset($errors['status']) ? 'is-invalid' : '' ?>" name="status">
                    <?php foreach ($allowedStatuses as $val): ?>
                    <option value="<?= e($val) ?>" <?= ($d['status'] ?? '') === $val ? 'selected' : '' ?>><?= e(\App\Models\SupplierAudit::STATUSES[$val] ?? $val) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['status'])): ?><div class="invalid-feedback d-block"><?= e($errors['status']) ?></div><?php endif; ?>
                <div class="form-text">Advance to CAPA Required / Closed from the audit view (e-sign on close).</div>
            </div>
            <div class="col-md-4">
                <label class="form-label">Report Reference <span class="text-danger">*</span>
                    <small class="text-muted">(Internal ref number)</small>
                </label>
                <input type="text" class="form-control <?= isset($errors['report_reference']) ? 'is-invalid' : '' ?>"
                       name="report_reference" value="<?= e($d['report_reference']) ?>"
                       placeholder="e.g. AUD-2026-001" maxlength="100">
                <?php if (isset($errors['report_reference'])): ?>
                <div class="invalid-feedback"><?= e($errors['report_reference']) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Section: Auditor Information -->
    <div class="form-card mb-4">
        <div class="section-heading"><i class="bi bi-person-badge me-2"></i>Auditor Information</div>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Auditor Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control <?= isset($errors['auditor_name']) ? 'is-invalid' : '' ?>"
                       name="auditor_name" value="<?= e($d['auditor_name']) ?>"
                       placeholder="Full name of the auditor" maxlength="150">
                <?php if (isset($errors['auditor_name'])): ?>
                <div class="invalid-feedback"><?= e($errors['auditor_name']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-6">
                <label class="form-label">Auditor Role / Title</label>
                <input type="text" class="form-control" name="auditor_role"
                       value="<?= e($d['auditor_role']) ?>"
                       placeholder="e.g. Responsible Person, QP, External Auditor" maxlength="100">
            </div>
        </div>
    </div>

    <!-- Section: Audit Scope -->
    <div class="form-card mb-4">
        <div class="section-heading"><i class="bi bi-search me-2"></i>Audit Scope</div>
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label">Audit Scope <span class="text-danger">*</span></label>
                <textarea class="form-control <?= isset($errors['audit_scope']) ? 'is-invalid' : '' ?>"
                          name="audit_scope" rows="3"
                          placeholder="Describe areas audited: storage conditions, GDP compliance, cold chain, documentation, staff training, recall procedures, deviation management, change control, complaints handling, etc."><?= e($d['audit_scope']) ?></textarea>
                <?php if (isset($errors['audit_scope'])): ?>
                <div class="invalid-feedback"><?= e($errors['audit_scope']) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Section: Compliance Scores & Rating -->
    <div class="form-card mb-4">
        <div class="section-heading"><i class="bi bi-bar-chart me-2"></i>Compliance Scores &amp; Rating</div>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">GDP Compliance Score (%)</label>
                <input type="number" class="form-control" name="gdp_compliance_score"
                       value="<?= e($d['gdp_compliance_score']) ?>"
                       min="0" max="100" step="0.1" placeholder="0–100"
                       id="gdpScoreInput" oninput="updateScoreBar('gdp',this.value)">
                <div class="progress mt-2" style="height:8px;">
                    <div class="progress-bar" id="gdpScoreBar"
                         style="width:<?= $d['gdp_compliance_score'] ? e($d['gdp_compliance_score']) : '0' ?>%;
                                background:<?= ($d['gdp_compliance_score'] ?? 0) >= 90 ? '#198754' : (($d['gdp_compliance_score'] ?? 0) >= 70 ? '#ffc107' : '#dc3545') ?>;">
                    </div>
                </div>
            </div>

            <?php if ($isManufacturer): ?>
            <div class="col-md-4">
                <label class="form-label">GMP Compliance Score (%)</label>
                <input type="number" class="form-control" name="gmp_compliance_score"
                       value="<?= e($d['gmp_compliance_score']) ?>"
                       min="0" max="100" step="0.1" placeholder="0–100 (manufacturers only)"
                       id="gmpScoreInput" oninput="updateScoreBar('gmp',this.value)">
                <div class="progress mt-2" style="height:8px;">
                    <div class="progress-bar" id="gmpScoreBar"
                         style="width:<?= $d['gmp_compliance_score'] ? e($d['gmp_compliance_score']) : '0' ?>%;background:#198754;">
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="col-md-4">
                <label class="form-label">Overall Rating <span class="text-danger">*</span></label>
                <select class="form-select <?= isset($errors['overall_rating']) ? 'is-invalid' : '' ?>"
                        name="overall_rating">
                    <option value="">— Select rating —</option>
                    <option value="satisfactory"   <?= $d['overall_rating'] === 'satisfactory'   ? 'selected' : '' ?>>✅ Satisfactory</option>
                    <option value="conditional"    <?= $d['overall_rating'] === 'conditional'    ? 'selected' : '' ?>>⚠️ Conditional</option>
                    <option value="unsatisfactory" <?= $d['overall_rating'] === 'unsatisfactory' ? 'selected' : '' ?>>🔶 Unsatisfactory</option>
                    <option value="critical"       <?= $d['overall_rating'] === 'critical'       ? 'selected' : '' ?>>🔴 Critical</option>
                </select>
                <?php if (isset($errors['overall_rating'])): ?>
                <div class="invalid-feedback"><?= e($errors['overall_rating']) ?></div>
                <?php endif; ?>
                <small class="text-danger mt-1 d-block">
                    ⚠️ Rating of Unsatisfactory or Critical will automatically suspend this supplier.
                </small>
            </div>
        </div>
    </div>

    <!-- Section: Findings -->
    <div class="form-card mb-4">
        <div class="section-heading"><i class="bi bi-list-check me-2"></i>Audit Findings</div>
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label">Findings Summary <span class="text-danger">*</span></label>
                <textarea class="form-control <?= isset($errors['findings_summary']) ? 'is-invalid' : '' ?>"
                          name="findings_summary" rows="3"
                          placeholder="Overall summary of audit findings"><?= e($d['findings_summary']) ?></textarea>
                <?php if (isset($errors['findings_summary'])): ?>
                <div class="invalid-feedback"><?= e($errors['findings_summary']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-12">
                <label class="form-label text-danger">Critical Findings (CNCs)</label>
                <textarea class="form-control" name="critical_findings" rows="2"
                          style="border-color:#dc3545;"
                          placeholder="Critical non-conformances requiring immediate action. Leave blank if none."><?= e($d['critical_findings']) ?></textarea>
            </div>
            <div class="col-12">
                <label class="form-label text-warning">Major Findings</label>
                <textarea class="form-control" name="major_findings" rows="2"
                          style="border-color:#fd7e14;"
                          placeholder="Major non-conformances. Leave blank if none."><?= e($d['major_findings']) ?></textarea>
            </div>
            <div class="col-12">
                <label class="form-label" style="color:#b8860b;">Minor Findings</label>
                <textarea class="form-control" name="minor_findings" rows="2"
                          style="border-color:#ffc107;"
                          placeholder="Minor observations / opportunities for improvement."><?= e($d['minor_findings']) ?></textarea>
            </div>
        </div>
    </div>

    <!-- Section: CAPA -->
    <div class="form-card mb-4">
        <div class="section-heading"><i class="bi bi-wrench me-2"></i>CAPA (Corrective and Preventive Action)</div>
        <div class="row g-3">
            <div class="col-12">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="capa_required"
                           id="capaRequired" value="1"
                           <?= $d['capa_required'] === '1' ? 'checked' : '' ?>
                           onchange="document.getElementById('capaWrap').style.display=this.checked?'block':'none'">
                    <label class="form-check-label fw-semibold" for="capaRequired">
                        CAPA Required
                    </label>
                </div>
            </div>
            <div class="col-12" id="capaWrap"
                 style="display:<?= $d['capa_required'] === '1' ? 'block' : 'none' ?>;">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">CAPA Details <span class="text-danger">*</span></label>
                        <textarea class="form-control <?= isset($errors['capa_details']) ? 'is-invalid' : '' ?>"
                                  name="capa_details" rows="3"
                                  placeholder="Describe required corrective and preventive actions"><?= e($d['capa_details']) ?></textarea>
                        <?php if (isset($errors['capa_details'])): ?>
                        <div class="invalid-feedback"><?= e($errors['capa_details']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">CAPA Due Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control <?= isset($errors['capa_due_date']) ? 'is-invalid' : '' ?>"
                               name="capa_due_date" value="<?= e($d['capa_due_date']) ?>">
                        <?php if (isset($errors['capa_due_date'])): ?>
                        <div class="invalid-feedback"><?= e($errors['capa_due_date']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">CAPA Status</label>
                        <select class="form-select" name="capa_status">
                            <option value="open"        <?= $d['capa_status'] === 'open'        ? 'selected' : '' ?>>Open</option>
                            <option value="in_progress" <?= $d['capa_status'] === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                            <option value="completed"   <?= $d['capa_status'] === 'completed'   ? 'selected' : '' ?>>Completed</option>
                            <option value="overdue"     <?= $d['capa_status'] === 'overdue'     ? 'selected' : '' ?>>Overdue</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Section: Follow-Up -->
    <div class="form-card mb-4">
        <div class="section-heading"><i class="bi bi-calendar-check me-2"></i>Follow-Up</div>
        <div class="row g-3">
            <div class="col-12">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="follow_up_required"
                           id="followUpRequired" value="1"
                           <?= $d['follow_up_required'] === '1' ? 'checked' : '' ?>
                           onchange="document.getElementById('followUpWrap').style.display=this.checked?'block':'none'">
                    <label class="form-check-label" for="followUpRequired">Follow-Up Required</label>
                </div>
            </div>
            <div id="followUpWrap"
                 style="display:<?= $d['follow_up_required'] === '1' ? 'block' : 'none' ?>;width:100%;">
                <div class="col-md-4 mt-2">
                    <label class="form-label">Follow-Up Date</label>
                    <input type="date" class="form-control" name="follow_up_date"
                           value="<?= e($d['follow_up_date']) ?>">
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2">
        <a href="<?= \App\Core\Url::base() ?>/supplier/<?= $supplierId ?>?tab=audits" class="btn btn-outline-secondary">
            Cancel
        </a>
        <button type="submit" class="btn btn-success">
            <i class="bi bi-check-circle me-1"></i>Submit Audit Report
        </button>
    </div>
</form>

<script>
function updateScoreBar(type, val) {
    var bar   = document.getElementById(type + 'ScoreBar');
    var score = Math.max(0, Math.min(100, parseFloat(val) || 0));
    bar.style.width = score + '%';
    bar.style.background = score >= 90 ? '#198754' : (score >= 70 ? '#ffc107' : '#dc3545');
}
</script>
