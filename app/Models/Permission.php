<?php
namespace App\Models;

use App\Core\Model;

class Permission extends Model
{
    /** @var list<string> */
    public const PERM_ACTIONS = [
        'view', 'create', 'edit', 'delete',
        'submit', 'approve', 'release', 'sign', 'void', 'export', 'override',
    ];

    /**
     * Expected modules developed in this build. This lets existing cPanel
     * databases self-heal their `modules` table from the Permissions screen
     * without needing a destructive full install.sql import.
     */
    public const EXPECTED_MODULES = [
        ['Dashboard','dashboard','Main dashboard and KPIs','speedometer2',1],
        ['Global Search','search','Global permission-filtered search','search',2],
        ['Dashboard Analytics','dashboard_analytics','Management analytics and snapshots','graph-up-arrow',2],
        ['RP Portal','rp_portal','Responsible Person dashboard — CAPA, deviations, recalls, excursions, training, licences','person-badge',4],
        ['Inspector Portal','inspector_portal','Read-only MHRA/inspector overview — WDA, SOPs, recalls, excursions, training','clipboard2-check',5],
        ['Company & Sites','company_sites','Company profile, sites, WDA, BCP and emergency contacts','buildings',3],
        ['Storage Profiles','storage_profiles','GDP storage condition profiles','thermometer-half',6],
        ['Invoices','invoices','Legacy invoices (redirects to customer/supplier invoices)','receipt',3],
        ['Suppliers','suppliers','Supplier master','building',10],
        ['Supplier Categories','supplier_categories','Supplier categories','tags',11],
        ['Customers','customers','Customer master','people',12],
        ['Contact Directory','contact_directory','Global contact directory','person-lines-fill',13],
        ['Party Contacts','party_contacts','Department contacts for customers, suppliers and contractors','person-vcard',13],
        ['Communication Log','communication_logs','Global communication log','chat-left-text',14],
        ['Qualifications','qualifications','Customer and supplier qualification','patch-check',15],
        ['Account Reopening','account_reopenings','Customer account reopening workflow','unlock',16],
        ['Technical Agreements','technical_agreements','GDP technical agreements','file-earmark-check',17],
        ['Products','products','Product master','capsule',20],
        ['Batch / Stock','stock_batches','Batch and stock traceability','boxes',21],
        ['Stock Transfers','stock_transfers','Stock transfers between sites','arrow-left-right',22],
        ['Non-saleable Stock','non_saleable_stock','Expired/dead stock workflow','slash-circle',23],
        ['Sales Orders','sales_orders','Sales orders','cart4',30],
        ['Dispatch','dispatches','Dispatch and handover evidence','truck',31],
        ['Transport / 3PL','transport_providers','Transport and 3PL approval','truck-front',32],
        ['Purchase Requests','purchase_requests','Internal purchase requests','cart-plus',33],
        ['Goods Receiving','goods_receivings','Goods receiving','box-arrow-in-down',34],
        ['Customer Invoices','customer_invoices','Customer proforma/final invoices','receipt-cutoff',35],
        ['Supplier Invoices','supplier_invoices','Supplier invoices','receipt',36],
        ['Contractor Invoices','contractor_invoices','Contractor invoices','receipt',37],
        ['Returns','returns','Returns workflow','arrow-return-left',38],
        ['Purchase Orders','purchase_orders','Legacy purchase orders','cart-check',39],
        ['Deliveries','deliveries','Legacy deliveries','truck',40],
        ['Contracts','contracts','Legacy contracts','file-earmark-text',41],
        ['Temperature Logs','temperature_logs','Manual temperature logs','thermometer-half',42],
        ['Deviations','deviations','GDP deviations','exclamation-triangle',50],
        ['CAPA','capas','Corrective and preventive actions','wrench',51],
        ['Change Control','change_controls','Change control','arrow-repeat',52],
        ['SOPs','sops','SOP master','file-earmark-text',53],
        ['Document Control','document_controls','Controlled document library','file-earmark',54],
        ['Evidence Attachments','evidence_attachments','Central evidence attachments','paperclip',55],
        ['Historic Documents','historic_documents','Past PDF docs with batch/expiry lines','archive',56],
        ['Trade Packs','trade_packs','Historic trade cycle: customer invoice + supplier docs + qty split','boxes',57],
        ['Workflow Tasks','workflow_tasks','GDP workflow tasks create/assign/complete','list-task',54],
        ['Forms & Templates','forms_templates','Controlled forms and templates','ui-checks-grid',56],
        ['Risk Assessments','risk_assessments','GDP risk assessments','shield-exclamation',57],
        ['Complaints','complaints','Complaints','chat-dots',58],
        ['Recalls','recalls','Recall workflow','megaphone',59],
        ['Recall Finder','recall_finder','Automated recall finder','search-heart',60],
        ['Falsified Medicines','falsified_medicines','Falsified/counterfeit medicines','shield-slash',61],
        ['Defective Stock','defective_stock','Defective stock','box-seam',62],
        ['Audits','audits','Audits','clipboard-check',63],
        ['MHRA Inspections','mhra_inspections','MHRA inspection history','bank',64],
        ['GDP Gap Analysis','gdp_gap_analysis','Inspection readiness checklist','clipboard-data',65],
        ['Inspection Packs','inspection_packs','Inspection evidence packs','file-earmark-zip',66],
        ['Validation Packs','validation_packs','URS IQ OQ PQ-UAT validation evidence packs','shield-check',67],
        ['Production Releases','production_releases','RP-controlled production release gate','rocket-takeoff',68],
        ['Training Matrix','training_matrix','Training requirements','diagram-3',70],
        ['SOP Read & Sign','sop_signoffs','SOP read and sign','pen',71],
        ['Training Records','training_records','Training evidence','journal-check',72],
        ['External Certificates','external_certificates','External certificates','award',73],
        ['Electronic Signatures','electronic_signatures','Electronic signatures and approvals','pen',74],
        ['Premises & Equipment','premises_equipment','Assets, contractors and calibration','building-gear',80],
        ['Temperature Mapping','temperature_mappings','Temperature mapping','thermometer-snow',81],
        ['Temperature Reviews','temperature_reviews','Temperature reviews','thermometer-half',82],
        ['Temperature Excursions','temperature_excursions','GDP temperature excursion investigation, quarantine and RP disposition','thermometer-sun',50],
        ['Premises Checks','premises_checks','Premises checks','building-check',83],
        ['Cleaning Logs','cleaning_logs','Cleaning records','stars',84],
        ['Pest Control','pest_control_logs','Pest control','bug',85],
        ['Fire & Safety','fire_safety_records','Fire and safety','fire',86],
        ['Cold-chain Imports','cold_chain_imports','Cold-chain import workflow','cloud-arrow-down',87],
        ['Accounts & Tax','accounts_finance','Accounts dashboard, payments and VAT','cash-coin',90],
        ['Tax Categories','tax_categories','Tax categories','tags',91],
        ['Credit Notes','credit_notes','Credit notes','arrow-counterclockwise',92],
        ['Asset Purchases','asset_purchases','Asset purchase register','pc-display',93],
        ['Account Statements','account_statements','Customer/supplier statements','file-text',94],
        ['Export History','export_history','Export audit history','download',95],
        ['Accounting Integrations','accounting_integrations','Accounting integration stubs','plug',96],
        ['Secure Credentials','secure_credentials','Secure credential metadata','key',97],
        ['Email Reminders','email_reminders','Email reminder queue','envelope-bell',100],
        ['Email Templates','email_templates','Email templates and SMTP metadata','envelope-paper',101],
        ['Scheduled Jobs','scheduled_jobs','Scheduled jobs and dry runs','calendar2-week',102],
        ['Data Imports','data_imports','Data import validation','upload',103],
        ['Advanced Tools','advanced_tools','AI reports and QR labels','magic',110],
        ['AI Assistant','ai_assistant','Role-based AI assistant','robot',111],
        ['QR Trace','qr_trace','QR trace landing pages/logs','qr-code-scan',112],
        ['IT / Portal Admin','it_portal_admin','IT admin, backups and change log','hdd-network',113],
        ['System Health','system_health','System health and release readiness','shield-check',114],
        ['Users','users','Manage users','people',120],
        ['Permissions','permissions','Manage permissions','shield-lock',121],
        ['Site Settings','site_settings','Site settings','gear',122],
        ['Activity Log','activity_log','Audit activity log','clock-history',123],
        ['Notifications','notifications','Notifications','bell',124],
        ['Reports','reports','Legacy reports','bar-chart-line',125],
    ];

    public function ensureExpectedModules(): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO modules (name, slug, description, icon, sort_order)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                name = VALUES(name),
                description = VALUES(description),
                icon = VALUES(icon),
                sort_order = VALUES(sort_order)"
        );
        foreach (self::EXPECTED_MODULES as $m) {
            $stmt->execute($m);
        }
    }

    public function allModules(): array
    {
        return $this->db->query("SELECT * FROM modules ORDER BY sort_order, name")->fetchAll();
    }

    public function editableModuleSlugs(): array
    {
        return $this->db->query("SELECT slug FROM modules WHERE slug NOT IN ('users','permissions') ORDER BY sort_order, name")->fetchAll(\PDO::FETCH_COLUMN);
    }

    public function forUser(int $userId): array
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT module_slug, can_view, can_create, can_edit, can_delete,
                        can_submit, can_approve, can_release, can_sign, can_void, can_export, can_override
                 FROM permissions WHERE user_id = ?'
            );
            $stmt->execute([$userId]);
        } catch (\Throwable $e) {
            $stmt = $this->db->prepare(
                'SELECT module_slug, can_view, can_create, can_edit, can_delete FROM permissions WHERE user_id = ?'
            );
            $stmt->execute([$userId]);
        }

        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $normalized = [];
            foreach (self::PERM_ACTIONS as $action) {
                $normalized['can_' . $action] = (int)($row['can_' . $action] ?? 0);
            }
            $out[$row['module_slug']] = $normalized;
        }
        return $out;
    }

    public function saveForUser(int $userId, array $editableSlugs, array $submitted): void
    {
        $this->db->beginTransaction();
        try {
            foreach ($editableSlugs as $slug) {
                $p = $submitted[$slug] ?? [];
                $flags = [];
                foreach (self::PERM_ACTIONS as $action) {
                    $flags[$action] = isset($p[$action]) ? 1 : 0;
                }
                if (!$flags['view']) {
                    foreach (self::PERM_ACTIONS as $action) {
                        if ($action !== 'view') {
                            $flags[$action] = 0;
                        }
                    }
                }

                try {
                    $stmt = $this->db->prepare(
                        'INSERT INTO permissions
                           (user_id, module_slug, can_view, can_create, can_edit, can_delete,
                            can_submit, can_approve, can_release, can_sign, can_void, can_export, can_override)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                         ON DUPLICATE KEY UPDATE
                           can_view=VALUES(can_view), can_create=VALUES(can_create),
                           can_edit=VALUES(can_edit), can_delete=VALUES(can_delete),
                           can_submit=VALUES(can_submit), can_approve=VALUES(can_approve),
                           can_release=VALUES(can_release), can_sign=VALUES(can_sign),
                           can_void=VALUES(can_void), can_export=VALUES(can_export),
                           can_override=VALUES(can_override), updated_at=CURRENT_TIMESTAMP'
                    );
                    $stmt->execute([
                        $userId, $slug,
                        $flags['view'], $flags['create'], $flags['edit'], $flags['delete'],
                        $flags['submit'], $flags['approve'], $flags['release'], $flags['sign'],
                        $flags['void'], $flags['export'], $flags['override'],
                    ]);
                } catch (\Throwable $e) {
                    $stmt = $this->db->prepare(
                        'INSERT INTO permissions (user_id, module_slug, can_view, can_create, can_edit, can_delete)
                         VALUES (?, ?, ?, ?, ?, ?)
                         ON DUPLICATE KEY UPDATE can_view=VALUES(can_view), can_create=VALUES(can_create),
                           can_edit=VALUES(can_edit), can_delete=VALUES(can_delete), updated_at=CURRENT_TIMESTAMP'
                    );
                    $stmt->execute([
                        $userId, $slug,
                        $flags['view'], $flags['create'], $flags['edit'], $flags['delete'],
                    ]);
                }
            }
            $this->db->commit();
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
