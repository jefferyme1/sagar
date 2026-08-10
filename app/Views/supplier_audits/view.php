<?php
$appName = \App\Core\Config::get('app')['name'] ?? 'PharmaWholesale';

// UK date helper (suffixed to avoid collisions with other views' date helpers)
function ukDateAud(?string $d): string {
    if (!$d || $d === '0000-00-00') return '—';
    try { return (new DateTime($d))->format('d/m/Y'); } catch (Exception $e) { return htmlspecialchars($d); }
}
?>
<?php flash('flash_success'); flash('flash_error'); ?>

<div class="page-header no-print">
    <div>
        <h1><i class="bi bi-clipboard-check me-2"></i>Audit Report</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/supplier">Suppliers</a></li>
                <li class="breadcrumb-item">
                    <a href="<?= \App\Core\Url::base() ?>/supplier/<?= $audit['supplier_id'] ?>"><?= e($audit['company_name']) ?></a>
                </li>
                <li class="breadcrumb-item active">Audit Report</li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-2 no-print">
        <a href="<?= \App\Core\Url::base() ?>/supplier/<?= $audit['supplier_id'] ?>?tab=audits" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Back
        </a>
        <button onclick="window.print()" class="btn btn-outline-primary">
            <i class="bi bi-printer me-1"></i>Print Report
        </button>
    </div>
</div>

<!-- ── PRINTABLE REPORT ────────────────────────────────────────────────────── -->
<div class="card" style="max-width:900px;margin:0 auto;">

    <!-- Report Header -->
    <div class="card-body border-bottom" style="background:<?= $ri['bg'] ?>;border-radius:11px 11px 0 0 !important;">
        <div class="d-flex justify-content-between align-items-start">
            <div>
                <h4 style="color:#fff;margin:0;font-weight:700;">
                    <?= e($appName) ?> — Supplier Audit Report
                </h4>
                <div style="color:rgba(255,255,255,0.85);font-size:0.85rem;margin-top:4px;">
                    Report Ref: <strong><?= e($audit['report_reference'] ?? '—') ?></strong>
                </div>
            </div>
            <div style="background:rgba(255,255,255,0.2);padding:10px 20px;border-radius:8px;text-align:center;">
                <div style="color:#fff;font-weight:700;font-size:1.1rem;">
                    <?= $ri['label'] ?>
                </div>
                <div style="color:rgba(255,255,255,0.8);font-size:0.75rem;">Overall Rating</div>
            </div>
        </div>
    </div>

    <div class="card-body">

        <!-- Company & Audit Info -->
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <h6 class="text-muted text-uppercase" style="font-size:0.72rem;letter-spacing:0.6px;">Company</h6>
                <div class="fw-bold fs-5"><?= e($audit['company_name']) ?></div>
                <?php if ($audit['wda_licence_number']): ?>
                <div class="text-muted" style="font-size:0.83rem;">
                    WDA(H): <code><?= e($audit['wda_licence_number']) ?></code>
                </div>
                <?php endif; ?>
                <?php if ($audit['responsible_person_name']): ?>
                <div class="text-muted" style="font-size:0.83rem;">
                    RP: <?= e($audit['responsible_person_name']) ?>
                </div>
                <?php endif; ?>
            </div>
            <div class="col-md-6">
                <div class="row g-2">
                    <?php
                    $infoItem = function(string $label, string $val) {
                        echo '<div class="col-6"><small class="text-muted d-block">' . e($label) . '</small><strong>' . e($val) . '</strong></div>';
                    };
                    $infoItem('Audit Date',       ukDateAud($audit['audit_date']));
                    $infoItem('Audit Type',       ucfirst(str_replace('_', ' ', $audit['audit_type'])));
                    $infoItem('Auditor',          $audit['auditor_name']);
                    $infoItem('Auditor Role',     $audit['auditor_role'] ?: '—');
                    $infoItem('Site',             $audit['site_name'] ?? '—');
                    $infoItem('Lifecycle Status', \App\Models\SupplierAudit::STATUSES[$audit['status'] ?? ''] ?? ($audit['status'] ?? '—'));
                    $infoItem('Next Audit Due',   $audit['next_audit_date'] ? ukDateAud($audit['next_audit_date']) : '—');
                    $infoItem('Report Created By',$audit['created_by_name'] ?: '—');
                    ?>
                </div>
            </div>
        </div>

        <!-- Compliance Scores -->
        <?php if ($audit['gdp_compliance_score'] !== null || $audit['gmp_compliance_score'] !== null): ?>
        <div class="mb-4">
            <h6 class="section-heading">Compliance Scores</h6>
            <div class="row g-3">
                <?php if ($audit['gdp_compliance_score'] !== null): ?>
                <div class="col-md-6">
                    <label class="fw-semibold">GDP Compliance: <?= number_format((float)$audit['gdp_compliance_score'],1) ?>%</label>
                    <div class="progress" style="height:14px;border-radius:4px;">
                        <div class="progress-bar" role="progressbar"
                             style="width:<?= $audit['gdp_compliance_score'] ?>%;
                                    background:<?= $audit['gdp_compliance_score'] >= 90 ? '#198754' : ($audit['gdp_compliance_score'] >= 70 ? '#ffc107' : '#dc3545') ?>;"
                             aria-valuenow="<?= $audit['gdp_compliance_score'] ?>" aria-valuemin="0" aria-valuemax="100">
                            <?= number_format((float)$audit['gdp_compliance_score'],1) ?>%
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                <?php if ($audit['gmp_compliance_score'] !== null): ?>
                <div class="col-md-6">
                    <label class="fw-semibold">GMP Compliance: <?= number_format((float)$audit['gmp_compliance_score'],1) ?>%</label>
                    <div class="progress" style="height:14px;border-radius:4px;">
                        <div class="progress-bar" role="progressbar"
                             style="width:<?= $audit['gmp_compliance_score'] ?>%;
                                    background:<?= $audit['gmp_compliance_score'] >= 90 ? '#198754' : ($audit['gmp_compliance_score'] >= 70 ? '#ffc107' : '#dc3545') ?>;"
                             aria-valuenow="<?= $audit['gmp_compliance_score'] ?>" aria-valuemin="0" aria-valuemax="100">
                            <?= number_format((float)$audit['gmp_compliance_score'],1) ?>%
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Audit Scope -->
        <div class="mb-4">
            <h6 class="section-heading">Audit Scope</h6>
            <div style="font-size:0.875rem;white-space:pre-wrap;"><?= e($audit['audit_scope']) ?></div>
        </div>

        <!-- Findings -->
        <div class="mb-4">
            <h6 class="section-heading">Findings Summary</h6>
            <div style="font-size:0.875rem;white-space:pre-wrap;"><?= e($audit['findings_summary']) ?></div>
        </div>

        <?php if ($audit['critical_findings']): ?>
        <div class="mb-3 p-3 rounded" style="background:#fff5f5;border:1px solid #f5c6cb;">
            <h6 style="color:#dc3545;font-size:0.8rem;text-transform:uppercase;letter-spacing:.5px;">
                <i class="bi bi-exclamation-octagon me-1"></i>Critical Findings (CNCs)
            </h6>
            <div style="font-size:0.875rem;white-space:pre-wrap;"><?= e($audit['critical_findings']) ?></div>
        </div>
        <?php endif; ?>

        <?php if ($audit['major_findings']): ?>
        <div class="mb-3 p-3 rounded" style="background:#fff8ef;border:1px solid #ffd69a;">
            <h6 style="color:#fd7e14;font-size:0.8rem;text-transform:uppercase;letter-spacing:.5px;">
                <i class="bi bi-exclamation-triangle me-1"></i>Major Findings
            </h6>
            <div style="font-size:0.875rem;white-space:pre-wrap;"><?= e($audit['major_findings']) ?></div>
        </div>
        <?php endif; ?>

        <?php if ($audit['minor_findings']): ?>
        <div class="mb-3 p-3 rounded" style="background:#fffdf0;border:1px solid #ffe066;">
            <h6 style="color:#b8860b;font-size:0.8rem;text-transform:uppercase;letter-spacing:.5px;">
                <i class="bi bi-info-circle me-1"></i>Minor Findings
            </h6>
            <div style="font-size:0.875rem;white-space:pre-wrap;"><?= e($audit['minor_findings']) ?></div>
        </div>
        <?php endif; ?>

        <!-- CAPA Table -->
        <?php if ($audit['capa_required']): ?>
        <div class="mb-4">
            <h6 class="section-heading">CAPA (Corrective and Preventive Action)</h6>
            <table class="table table-bordered" style="font-size:0.85rem;">
                <tbody>
                    <tr>
                        <th style="width:220px;background:#f8f9fa;">CAPA Details</th>
                        <td style="white-space:pre-wrap;"><?= e($audit['capa_details'] ?? '—') ?></td>
                    </tr>
                    <tr>
                        <th style="background:#f8f9fa;">Due Date</th>
                        <td><?= ukDateAud($audit['capa_due_date']) ?></td>
                    </tr>
                    <tr>
                        <th style="background:#f8f9fa;">Current Status</th>
                        <td>
                            <?php
                            $capaStatColors = [
                                'not_required' => 'secondary', 'open' => 'danger',
                                'in_progress'  => 'warning',   'completed' => 'success', 'overdue' => 'dark'
                            ];
                            $cs = $capaStatColors[$audit['capa_status'] ?? 'not_required'] ?? 'secondary';
                            ?>
                            <span class="badge bg-<?= $cs ?>">
                                <?= ucfirst(str_replace('_',' ',$audit['capa_status'] ?? 'not_required')) ?>
                            </span>
                        </td>
                    </tr>
                    <?php if ($audit['capa_completed_date']): ?>
                    <tr>
                        <th style="background:#f8f9fa;">Completed Date</th>
                        <td><?= ukDateAud($audit['capa_completed_date']) ?></td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Update CAPA Status Form (no-print) -->
        <?php if (hasAccess('suppliers','edit')): ?>
        <div class="card mb-4 no-print" style="border:2px dashed #dee2e6;">
            <div class="card-body">
                <h6 class="fw-bold mb-3"><i class="bi bi-pencil me-1"></i>Update CAPA Status</h6>
                <form method="POST" action="<?= \App\Core\Url::base() ?>/supplier-audit/<?= $auditId ?>">
                    <?php csrfField(); ?>
                    <input type="hidden" name="_action" value="update_capa">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label">CAPA Status</label>
                            <select class="form-select form-select-sm" name="capa_status">
                                <option value="open"        <?= ($audit['capa_status'] ?? '') === 'open'        ? 'selected' : '' ?>>Open</option>
                                <option value="in_progress" <?= ($audit['capa_status'] ?? '') === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                                <option value="completed"   <?= ($audit['capa_status'] ?? '') === 'completed'   ? 'selected' : '' ?>>Completed</option>
                                <option value="overdue"     <?= ($audit['capa_status'] ?? '') === 'overdue'     ? 'selected' : '' ?>>Overdue</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Completed Date</label>
                            <input type="date" class="form-control form-control-sm" name="capa_completed_date"
                                   value="<?= e($audit['capa_completed_date'] ?? '') ?>">
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-sm btn-primary">
                                <i class="bi bi-check-circle me-1"></i>Update
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
        <?php endif; ?>

        <?php if ($audit['follow_up_required']): ?>
        <div class="mb-4">
            <h6 class="section-heading">Follow-Up</h6>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-warning text-dark">Follow-Up Required</span>
                <?php if ($audit['follow_up_date']): ?>
                <span>Due: <strong><?= ukDateAud($audit['follow_up_date']) ?></strong></span>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($audit['closure_notes'])): ?>
        <div class="mb-4">
            <h6 class="section-heading">Closure Notes</h6>
            <div style="font-size:0.875rem;white-space:pre-wrap;"><?= e($audit['closure_notes']) ?></div>
        </div>
        <?php endif; ?>

        <?php $nextStatuses = $nextStatuses ?? []; ?>
        <?php if (hasAccess('suppliers', 'edit') && !empty($nextStatuses)): ?>
        <div class="card mb-4 no-print" style="border:2px dashed #dee2e6;">
            <div class="card-body">
                <h6 class="fw-bold mb-2"><i class="bi bi-arrow-right-circle me-1"></i>Advance status</h6>
                <p class="small text-muted mb-3">Forward path only. CAPA required / critical / unsatisfactory cannot skip to Closed. Void uses SoftLifecycle.</p>
                <?php foreach ($nextStatuses as $to): ?>
                  <?php if ($to === 'closed'): ?>
                  <form method="POST" class="mb-2 border rounded p-2">
                    <?php csrfField(); ?>
                    <input type="hidden" name="advance_status" value="closed">
                    <p class="small mb-2">→ <strong>Closed</strong> — electronic signature required.</p>
                    <label class="form-label small mb-0">Closure notes</label>
                    <textarea name="closure_notes" class="form-control form-control-sm mb-2" rows="2" required><?= e($audit['closure_notes'] ?? '') ?></textarea>
                    <?php $esignSignatures = $esignSignatures ?? []; require __DIR__ . '/../partials/esign_fields.php'; ?>
                    <button class="btn btn-sm btn-success w-100">→ Closed</button>
                  </form>
                  <?php else: ?>
                  <form method="POST" class="mb-2">
                    <?php csrfField(); ?>
                    <input type="hidden" name="advance_status" value="<?= e($to) ?>">
                    <button class="btn btn-sm btn-outline-primary w-100">→ <?= e(\App\Models\SupplierAudit::STATUSES[$to] ?? $to) ?></button>
                  </form>
                  <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Signature Block (Print) -->
        <div style="border-top:2px solid #dee2e6;padding-top:24px;margin-top:24px;">
            <div class="row g-4">
                <div class="col-md-6">
                    <div style="font-size:0.8rem;color:#6c757d;margin-bottom:8px;">Auditor Signature</div>
                    <div style="border-bottom:1px solid #6c757d;height:40px;"></div>
                    <div style="font-size:0.8rem;margin-top:4px;">
                        <?= e($audit['auditor_name']) ?> &nbsp;|&nbsp; <?= ukDateAud($audit['audit_date']) ?>
                    </div>
                </div>
                <div class="col-md-6">
                    <div style="font-size:0.8rem;color:#6c757d;margin-bottom:8px;">Responsible Person Signature</div>
                    <div style="border-bottom:1px solid #6c757d;height:40px;"></div>
                    <div style="font-size:0.8rem;margin-top:4px;">
                        <?= e($audit['responsible_person_name'] ?? '— Not specified —') ?>
                    </div>
                </div>
            </div>
            <div class="mt-3" style="font-size:0.75rem;color:#9ca3af;">
                Report generated: <?= date('d/m/Y H:i:s') ?> |
                System: <?= e($appName) ?> |
                Retained per UK GDP Guidelines (minimum 5 years)
            </div>
        </div>

    </div><!-- /card-body -->
</div><!-- /card -->
