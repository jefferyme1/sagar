<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Helpers\Auth;
use App\Models\SupplierAudit;
use App\Services\AuditService;

class SupplierAuditController extends Controller
{
    public function addAction(): void
    {
        $this->requireAccess('suppliers', 'create');
        $model = new SupplierAudit();

        // Fix: prioritize POST over GET so hidden field works even if pretty URL has 0
        $supplierId = (int)($_POST['supplier_id'] ?? $_GET['supplier_id'] ?? 0);
        if (!$supplierId) {
            $this->redirect('suppliers');
        }

        $supplier = $model->supplierWithCategorySlugs($supplierId);
        if (!$supplier) {
            Session::flash('flash_error', 'Supplier not found.');
            $this->redirect('suppliers');
        }

        $isManufacturer = $supplier['cat_slugs'] &&
            (strpos($supplier['cat_slugs'], 'licensed_manufacturer') !== false
            || strpos($supplier['cat_slugs'], 'specials_manufacturer') !== false);

        $errors = [];

        $d = [
            'audit_type'           => 'periodic',
            'audit_date'           => date('Y-m-d'),
            'next_audit_date'      => '',
            'report_reference'     => '',
            'auditor_name'         => '',
            'auditor_role'         => '',
            'audit_scope'          => '',
            'gdp_compliance_score' => '',
            'gmp_compliance_score' => '',
            'overall_rating'       => '',
            'findings_summary'     => '',
            'critical_findings'    => '',
            'major_findings'       => '',
            'minor_findings'       => '',
            'capa_required'        => '0',
            'capa_details'         => '',
            'capa_due_date'        => '',
            'capa_status'          => 'open',
            'follow_up_required'   => '0',
            'follow_up_date'       => '',
            'site_id'              => Auth::primarySiteId() ?? '',
            'status'               => 'report_draft',
            'closure_notes'        => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();

            foreach (array_keys($d) as $k) { $d[$k] = trim($_POST[$k] ?? ''); }
            // Robust checkbox handling: treat '0', empty, or missing as unchecked
            $d['capa_required']      = (!empty($_POST['capa_required']) && $_POST['capa_required'] !== '0') ? '1' : '0';
            $d['follow_up_required'] = (!empty($_POST['follow_up_required']) && $_POST['follow_up_required'] !== '0') ? '1' : '0';

            if (empty($d['audit_date']))       $errors['audit_date']       = 'Audit date is required.';
            if (empty($d['report_reference'])) $errors['report_reference'] = 'Report reference is required.';
            if (empty($d['auditor_name']))     $errors['auditor_name']     = 'Auditor name is required.';
            if (empty($d['audit_scope']))      $errors['audit_scope']      = 'Audit scope is required.';
            if (empty($d['findings_summary'])) $errors['findings_summary'] = 'Findings summary is required.';
            if (!in_array($d['overall_rating'], SupplierAudit::RATINGS, true)) $errors['overall_rating'] = 'Please select an overall rating.';
            if (!in_array($d['audit_type'], SupplierAudit::AUDIT_TYPES, true)) $d['audit_type'] = 'periodic';
            if (!isset(SupplierAudit::CREATE_STATUSES[$d['status'] ?? ''])) {
                $errors['status'] = 'New supplier audits must start as Planned, In Progress, or Report Draft. Advance status from the view.';
                $d['status'] = 'report_draft';
            }
            if (!empty($d['site_id']) && !Auth::canAccessSite((int)$d['site_id'])) {
                $errors['site_id'] = 'You do not have access to the selected site.';
            }

            if ($d['capa_required'] === '1') {
                if (empty($d['capa_details']))  $errors['capa_details']  = 'CAPA details are required when CAPA is needed.';
                if (empty($d['capa_due_date'])) $errors['capa_due_date'] = 'CAPA due date is required when CAPA is needed.';
            }

            if (empty($errors)) {
                $newAuditId = $model->create($supplierId, $d, (bool)$isManufacturer, (int)Session::get('user_id'));

                $severity = in_array($d['overall_rating'], ['critical', 'unsatisfactory'], true) ? 'critical' : 'info';

                $this->logActivity('CREATE', 'supplier_audits',
                    "Audit added for {$supplier['company_name']}: {$d['overall_rating']} (ref: {$d['report_reference']})", [
                    'record_id'      => $supplierId,
                    'record_type'    => 'supplier',
                    'new_values'     => [
                        'audit_id'          => $newAuditId,
                        'audit_type'        => $d['audit_type'],
                        'audit_date'        => $d['audit_date'],
                        'overall_rating'    => $d['overall_rating'],
                        'report_reference'  => $d['report_reference'],
                        'site_id'           => $d['site_id'] ?: null,
                        'status'            => $d['status'],
                    ],
                    'severity'       => $severity,
                    'retention_flag' => 1,
                ]);

                if ($severity === 'critical') {
                    Session::flash('flash_error', "⚠️ Supplier '{$supplier['company_name']}' has been SUSPENDED due to critical/unsatisfactory audit rating.");
                }

                Session::flash('flash_success', "Audit record added successfully (Ref: {$d['report_reference']}).");
                $this->redirect('supplier_audit_view', ['id' => $newAuditId]);
            }
        }

        $this->render('supplier_audits/add', [
            'pageTitle'  => 'Add Supplier Audit',
            'breadcrumb' => [
                ['label' => 'Suppliers', 'url' => \App\Core\Url::to('suppliers')],
                ['label' => $supplier['company_name'], 'url' => \App\Core\Url::to('supplier_view', ['id' => $supplier['id']])],
                ['label' => 'Add Audit'],
            ],
            'supplierId'      => $supplierId,
            'supplier'        => $supplier,
            'isManufacturer'  => $isManufacturer,
            'errors'          => $errors,
            'd'               => $d,
            'sites'           => $model->sites(),
            'allowedStatuses' => array_keys(SupplierAudit::CREATE_STATUSES),
        ]);
    }

    public function viewAction(): void
    {
        $this->requireAccess('suppliers', 'view');
        $model = new SupplierAudit();

        $auditId = (int)($_GET['id'] ?? 0);
        if (!$auditId) {
            $this->redirect('suppliers');
        }

        $audit = $model->findForView($auditId);
        if (!$audit) {
            Session::flash('flash_error', 'Audit record not found.');
            $this->redirect('suppliers');
        }
        $this->requireSiteAccess(!empty($audit['site_id']) ? (int)$audit['site_id'] : null, 'suppliers');

        $ratingInfo = [
            'satisfactory'   => ['bg' => '#198754', 'label' => 'Satisfactory'],
            'conditional'    => ['bg' => '#ffc107', 'label' => 'Conditional', 'color' => '#000'],
            'unsatisfactory' => ['bg' => '#fd7e14', 'label' => 'Unsatisfactory'],
            'critical'       => ['bg' => '#dc3545', 'label' => 'Critical'],
        ];
        $ri = $ratingInfo[$audit['overall_rating']] ?? ['bg' => '#6c757d', 'label' => ucfirst($audit['overall_rating'])];

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('suppliers', 'edit');
            $this->requireSiteAccess(!empty($audit['site_id']) ? (int)$audit['site_id'] : null, 'suppliers');
            $to = trim((string)$_POST['advance_status']);
            $auth = null;
            $extra = [];
            if ($to === 'closed') {
                $extra['closure_notes'] = trim((string)($_POST['closure_notes'] ?? $audit['closure_notes'] ?? ''));
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'supplier_audit',
                    'record_id' => $auditId,
                    'approval_context' => 'Supplier audit advance ' . ($audit['report_reference'] ?? $auditId) . ' → closed',
                    'meaning' => 'I close this supplier audit. Findings and CAPA outcomes are adequate for the declared scope.',
                    'notes' => $extra['closure_notes'],
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('supplier_audit_view', ['id' => $auditId]);
                }
            }
            $result = $model->advanceStatus($auditId, $to, (int)Session::get('user_id'), $extra);
            if ($result['ok']) {
                AuditService::updated(
                    'Supplier Audits',
                    "Advanced supplier audit {$audit['report_reference']} {$result['from']} → {$result['to']}" . ($to === 'closed' ? ' (e-signed)' : ''),
                    $auditId,
                    'supplier_audit',
                    ['status' => $result['from']],
                    ['status' => $result['to'], 'approval_id' => is_array($auth) ? ($auth['approval_id'] ?? null) : null]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('supplier_audit_view', ['id' => $auditId]);
        }

        // ── Handle Update CAPA Status POST ──────────────────────────────────
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_action'] ?? '') === 'update_capa') {
            $this->verifyCsrf();
            $this->requireAccess('suppliers', 'edit');
            $this->requireSiteAccess(!empty($audit['site_id']) ? (int)$audit['site_id'] : null, 'suppliers');

            if (in_array((string)($audit['status'] ?? ''), ['closed', 'void'], true)) {
                Session::flash('flash_error', 'Cannot update CAPA on a closed/void supplier audit.');
                $this->redirect('supplier_audit_view', ['id' => $auditId]);
            }

            $newCapaStatus     = $_POST['capa_status'] ?? '';
            $capaCompletedDate = trim($_POST['capa_completed_date'] ?? '');

            if (in_array($newCapaStatus, SupplierAudit::CAPA_STATUSES, true)) {
                $model->updateCapaStatus($auditId, $newCapaStatus, $capaCompletedDate ?: null);

                $this->logActivity('UPDATE', 'supplier_audits',
                    "Updated CAPA status to '{$newCapaStatus}' on audit {$audit['report_reference']}", [
                    'record_id'      => $audit['supplier_id'],
                    'record_type'    => 'supplier',
                    'new_values'     => ['capa_status' => $newCapaStatus, 'capa_completed_date' => $capaCompletedDate],
                    'severity'       => 'info',
                    'retention_flag' => 1,
                ]);

                Session::flash('flash_success', 'CAPA status updated.');
                $this->redirect('supplier_audit_view', ['id' => $auditId]);
            }
        }

        $audit = $model->findForView($auditId);

        $this->render('supplier_audits/view', [
            'pageTitle'  => 'Audit Report — ' . $audit['company_name'],
            'breadcrumb' => [
                ['label' => 'Suppliers', 'url' => \App\Core\Url::to('suppliers')],
                ['label' => $audit['company_name'] ?? '', 'url' => \App\Core\Url::to('supplier_view', ['id' => $audit['supplier_id'] ?? ''])],
                ['label' => 'Audit Report'],
            ],
            'auditId' => $auditId,
            'audit'   => $audit,
            'ri'      => $ri,
            'nextStatuses' => $model->allowedNextStatuses((string)($audit['status'] ?? 'report_draft'), $audit),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }
}
