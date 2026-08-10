<?php
namespace App\Models;

use App\Core\Model;

class SystemHealth extends Model
{
    /** Tables expected to carry site_id for GDP site scoping (checked only if column exists). */
    private const SITE_SCOPED_TABLES = [
        'stock_batches',
        'equipment_assets',
        'training_matrix',
        'training_records',
        'sops',
        'non_saleable_stock',
        'temperature_excursions',
        'temperature_reviews',
        'temperature_logs',
        'temperature_mappings',
        'premises_checks',
        'cleaning_logs',
        'pest_control_logs',
        'fire_safety_records',
        'goods_receivings',
        'dispatches',
        'returns',
        'sales_orders',
        'purchase_requests',
        'falsified_medicines',
        'defective_stock',
        'document_controls',
        'forms_templates',
        'qualifications',
        'technical_agreements',
        'gdp_gap_analyses',
        'workflow_tasks',
        'production_releases',
        'calibration_certificates',
        'purchase_orders',
        'deliveries',
        'contracts',
        // QMS / premises expansions (site_id present after Phase 1h+)
        'deviations',
        'capas',
        'change_controls',
        'complaints',
        'recalls',
        'risk_assessments',
        'audits',
        'supplier_audits',
        'mhra_inspections',
        'emergency_contacts',
        'business_continuity_plans',
        'validation_packs',
        // Commercial / ops expansions (keys 233–240)
        'cold_chain_imports',
        'inspection_report_packs',
        'customer_invoices',
        'supplier_invoices',
        'credit_notes',
        'consignment_documents',
        'invoices',
    ];

    /** Sample SoftLifecycle tables — expect void_reason column and/or status able to be void. */
    private const SOFT_LIFECYCLE_SAMPLE_TABLES = [
        'stock_batches',
        'deviations',
        'capas',
        'change_controls',
        'temperature_logs',
        'returns',
        'contractors',
        'calibration_certificates',
        'forms_templates',
        'accounts_payments',
        'backup_register',
        'business_continuity_plans',
        'temperature_excursion_batches',
        'approval_signatures',
        'customer_category_map',
        'supplier_party_category_map',
        'company_documents',
        'site_documents',
        'site_contractor_assignment_sites',
        'party_verification_documents',
    ];

    /** Line-item / child tables sampled for status column presence (soft-void / line lifecycle). */
    private const LINE_ITEM_STATUS_SAMPLE_TABLES = [
        'goods_receiving_items',
        'dispatch_items',
        'sales_order_items',
        'purchase_request_items',
        'purchase_order_items',
        'delivery_items',
        'invoice_items',
        'customer_invoice_items',
        'supplier_invoice_items',
        'customer_category_map',
        'supplier_party_category_map',
        'supplier_category_map',
        'account_statement_lines',
        'cold_chain_import_rows',
        'data_import_rows',
        'ai_assistant_messages',
        'technical_agreement_responsibilities',
        'qualification_checklist_items',
        'gdp_gap_analysis_items',
        'validation_pack_items',
        'inspection_report_pack_items',
        'wda_licence_conditions',
        'qualification_licence_reviews',
        'recall_customer_contacts',
        'wda_licence_sites',
        'site_profile_activities',
        'stock_batch_movements',
    ];

    /** Minimum expected schema_migrations_applied numeric key (Commercial Pilot floor). */
    private const EXPECTED_MIGRATION_FLOOR = 288;

    public function checks(): array
    {
        $checks=[];
        $add=function(string $area,string $label,string $status,string $detail,string $action='') use (&$checks){$checks[]=['area'=>$area,'label'=>$label,'status'=>$status,'detail'=>$detail,'action'=>$action];};
        $cfg = require dirname(__DIR__) . '/config.php';
        $dbName = $cfg['database']['name'] ?? '';
        $add('Config','Database configured',$dbName ? 'pass':'fail','Database name: '.($dbName ?: 'missing'),$dbName?'':'Run installer / configure app/config.php');
        $add('Config','Production URL set',!empty($cfg['app']['url']) && $cfg['app']['url'] !== 'http://localhost' ? 'warn':'warn','Current URL: '.($cfg['app']['url'] ?? 'missing'),'Set production URL before final deployment.');
        $installLock = dirname(__DIR__,2).'/install.lock';
        $add('Security','Installer lock present',is_file($installLock)?'pass':'warn',is_file($installLock)?'install.lock present':'install.lock not found','After install, create install.lock or remove installer files.');
        foreach(['uploads/documents','uploads/sops','uploads/forms_templates','uploads/falsified_medicines','uploads/defective_stock','uploads/training'] as $dir){
            $full=dirname(__DIR__,2).'/'.$dir; $add('Filesystem',$dir.' writable',is_dir($full)&&is_writable($full)?'pass':'warn',(is_dir($full)?'exists':'missing').', '.(is_writable($full)?'writable':'not writable'),'Ensure web/PHP user can write where uploads are enabled.');
        }
        $required=['users','modules','permissions','suppliers','customers','products','stock_batches','sales_orders','customer_invoices','supplier_invoices','dispatches','purchase_requests','goods_receivings','deviations','capas','change_controls','sops','document_controls','forms_templates','risk_assessments','complaints','recalls','falsified_medicines','defective_stock','audits','gdp_gap_analyses','training_matrix','sop_signoffs','training_records','equipment_assets','contractors','calibration_certificates','premises_checks','cleaning_logs','pest_control_logs','fire_safety_records','tax_categories','contractor_invoices','credit_notes','communication_logs','ai_report_drafts','accounting_integrations','cold_chain_imports'];
        foreach($required as $t){
            try{ $count=(int)$this->db->query("SELECT COUNT(*) FROM `{$t}`")->fetchColumn(); $add('Database','Table '.$t,'pass',$count.' row(s)'); }
            catch(\Exception $e){ $add('Database','Table '.$t,'fail','Missing or inaccessible: '.$e->getMessage(),'Re-import latest install.sql.'); }
        }
        try{ $modules=(int)$this->db->query('SELECT COUNT(*) FROM modules')->fetchColumn(); $add('RBAC','Modules registered',$modules>=39?'pass':'warn',$modules.' module rows','Verify all new modules are visible in Permissions matrix.'); }catch(\Exception $e){}

        $this->addGdpIntegrityChecks($add);

        return $checks;
    }

    /**
     * GDP settlement integrity: site_id orphans, SoftLifecycle markers,
     * migration lag, search_index site scoping, pest/fire free-text DROP.
     */
    private function addGdpIntegrityChecks(callable $add): void
    {
        // 1) site_id IS NULL on scoped tables (should be 0 when column exists)
        foreach (self::SITE_SCOPED_TABLES as $table) {
            if (!$this->tableExists($table)) {
                $add('GDP Integrity', $table.' site_id', 'warn', 'Table missing', 'Apply migrations through site_id cutovers.');
                continue;
            }
            if (!$this->columnExists($table, 'site_id')) {
                $add('GDP Integrity', $table.' site_id', 'warn', 'site_id column not present', 'Apply Phase 1h/3e site_id migrations.');
                continue;
            }
            try {
                if ($table === 'sops' && $this->columnExists('sops', 'applicable_site')) {
                    // Company-wide SOPs (Both/All) may omit site_id by design.
                    $nulls = (int)$this->db->query(
                        "SELECT COUNT(*) FROM sops WHERE site_id IS NULL
                         AND (applicable_site IS NULL OR TRIM(applicable_site)='' OR LOWER(TRIM(applicable_site)) NOT IN ('both','all','all sites'))"
                    )->fetchColumn();
                    $both = (int)$this->db->query(
                        "SELECT COUNT(*) FROM sops WHERE site_id IS NULL
                         AND LOWER(TRIM(COALESCE(applicable_site,''))) IN ('both','all','all sites')"
                    )->fetchColumn();
                    $add(
                        'GDP Integrity',
                        'sops site_id populated',
                        $nulls === 0 ? 'pass' : 'fail',
                        $nulls === 0
                            ? ('0 site-specific SOPs with site_id NULL' . ($both > 0 ? "; {$both} company-wide (Both/All) without site_id OK" : ''))
                            : $nulls.' site-specific SOP(s) with site_id NULL',
                        $nulls === 0 ? '' : 'Assign site_id for site-specific SOPs.'
                    );
                    continue;
                }
                // Controlled docs/forms: company-wide may omit site_id.
                if (in_array($table, ['document_controls', 'forms_templates'], true)) {
                    $nulls = (int)$this->db->query("SELECT COUNT(*) FROM `{$table}` WHERE site_id IS NULL")->fetchColumn();
                    $add(
                        'GDP Integrity',
                        $table.' site_id populated',
                        'pass',
                        $nulls === 0
                            ? '0 rows with site_id NULL'
                            : $nulls.' company-wide without site_id OK (NULL allowed; no applicable_site)',
                        ''
                    );
                    continue;
                }
                $nulls = (int)$this->db->query("SELECT COUNT(*) FROM `{$table}` WHERE site_id IS NULL")->fetchColumn();
                $add(
                    'GDP Integrity',
                    $table.' site_id populated',
                    $nulls === 0 ? 'pass' : 'fail',
                    $nulls === 0 ? '0 rows with site_id NULL' : $nulls.' row(s) with site_id NULL',
                    $nulls === 0 ? '' : 'Backfill site_id from site_profiles / assignments; re-run site sync migrations.'
                );
            } catch (\Exception $e) {
                $add('GDP Integrity', $table.' site_id populated', 'fail', $e->getMessage(), 'Check table access and schema.');
            }
        }

        // 1b) stock_transfers use from_site_id / to_site_id (not site_id)
        if (!$this->tableExists('stock_transfers')) {
            $add('GDP Integrity', 'stock_transfers from/to site FKs', 'warn', 'Table missing', 'Apply migrations through stock transfers.');
        } elseif (!$this->columnExists('stock_transfers', 'from_site_id') || !$this->columnExists('stock_transfers', 'to_site_id')) {
            $add(
                'GDP Integrity',
                'stock_transfers from/to site FKs',
                'warn',
                'from_site_id / to_site_id column(s) not present',
                'Apply migration 016_phase3a_stock_transfers.'
            );
        } else {
            try {
                $nulls = (int)$this->db->query(
                    'SELECT COUNT(*) FROM stock_transfers WHERE from_site_id IS NULL OR to_site_id IS NULL'
                )->fetchColumn();
                $add(
                    'GDP Integrity',
                    'stock_transfers from/to site FKs',
                    $nulls === 0 ? 'pass' : 'fail',
                    $nulls === 0
                        ? 'from/to FKs populated'
                        : $nulls.' row(s) with from_site_id or to_site_id NULL',
                    $nulls === 0 ? '' : 'Backfill from_site_id / to_site_id from site_profiles; re-run 016_phase3a_stock_transfers.'
                );
            } catch (\Exception $e) {
                $add('GDP Integrity', 'stock_transfers from/to site FKs', 'fail', $e->getMessage(), 'Check table access and schema.');
            }
        }

        // 2) SoftLifecycle markers
        $svcPath = dirname(__DIR__) . '/Services/SoftLifecycle.php';
        $svcOk = is_file($svcPath);
        if ($svcOk) {
            try {
                $svcOk = class_exists(\App\Services\SoftLifecycle::class);
            } catch (\Throwable $e) {
                $svcOk = false;
            }
        }
        $add(
            'GDP Integrity',
            'SoftLifecycle service present',
            $svcOk ? 'pass' : 'fail',
            $svcOk ? 'App\\Services\\SoftLifecycle loaded' : 'SoftLifecycle.php missing or not loadable',
            $svcOk ? '' : 'Restore app/Services/SoftLifecycle.php.'
        );

        foreach (self::SOFT_LIFECYCLE_SAMPLE_TABLES as $table) {
            if (!$this->tableExists($table)) {
                $add('GDP Integrity', $table.' SoftLifecycle markers', 'warn', 'Table missing', 'Re-import install.sql / migrations.');
                continue;
            }
            $hasVoidReason = $this->columnExists($table, 'void_reason');
            $hasStatus = $this->columnExists($table, 'status');
            $voidStatusOk = false;
            if ($hasStatus) {
                try {
                    // Column accepts void (enum/set) or any varchar — probe information_schema + sample
                    $colType = (string)$this->db->query(
                        "SELECT COLUMN_TYPE FROM information_schema.COLUMNS
                         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ".$this->db->quote($table)."
                           AND COLUMN_NAME = 'status' LIMIT 1"
                    )->fetchColumn();
                    $voidStatusOk = $colType === ''
                        || stripos($colType, 'void') !== false
                        || stripos($colType, 'varchar') !== false
                        || stripos($colType, 'char') !== false
                        || stripos($colType, 'text') !== false;
                } catch (\Exception $e) {
                    $voidStatusOk = false;
                }
            }
            $ok = $hasVoidReason || ($hasStatus && $voidStatusOk);
            $parts = [];
            $parts[] = $hasVoidReason ? 'void_reason present' : 'void_reason absent';
            $parts[] = $hasStatus
                ? ($voidStatusOk ? 'status supports void' : 'status present but void not evident')
                : 'status column absent';
            $add(
                'GDP Integrity',
                $table.' SoftLifecycle markers',
                $ok ? 'pass' : 'fail',
                implode('; ', $parts),
                $ok ? '' : 'Ensure SoftLifecycle void columns (void_reason / status void) via Phase 0 migrations.'
            );
        }

        // 2b) Line-item tables — warn if status column missing
        foreach (self::LINE_ITEM_STATUS_SAMPLE_TABLES as $table) {
            if (!$this->tableExists($table)) {
                $add('GDP Integrity', $table.' status column', 'warn', 'Table missing', 'Re-import install.sql / commercial line-item migrations.');
                continue;
            }
            $hasStatus = $this->columnExists($table, 'status');
            $add(
                'GDP Integrity',
                $table.' status column',
                $hasStatus ? 'pass' : 'warn',
                $hasStatus ? 'status column present' : 'status column not present',
                $hasStatus ? '' : 'Add status on line items if soft-void / line lifecycle is required.'
            );
        }

        // 3) Latest schema_migrations_applied max key vs expected floor
        try {
            if (!$this->tableExists('schema_migrations_applied')) {
                $add('GDP Integrity', 'Schema migrations applied', 'fail', 'schema_migrations_applied missing', 'Apply foundation migrations.');
            } else {
                $keys = $this->db->query('SELECT migration_key FROM schema_migrations_applied')->fetchAll(\PDO::FETCH_COLUMN);
                $maxKey = 0;
                $maxLabel = '';
                foreach ($keys as $k) {
                    if (preg_match('/^(\d+)/', (string)$k, $m)) {
                        $n = (int)$m[1];
                        if ($n >= $maxKey) {
                            $maxKey = $n;
                            $maxLabel = (string)$k;
                        }
                    }
                }
                $floor = self::EXPECTED_MIGRATION_FLOOR;
                $status = $maxKey >= $floor ? 'pass' : ($maxKey >= $floor - 5 ? 'warn' : 'fail');
                $add(
                    'GDP Integrity',
                    'Schema migrations recent',
                    $status,
                    $maxKey > 0
                        ? 'max key '.$maxKey.($maxLabel ? ' ('.$maxLabel.')' : '').'; — expected '.$floor.'+'
                        : 'no migration keys found — expected '.$floor.'+',
                    $maxKey >= $floor ? '' : 'Run start-portal.sh / apply migrations through '.$floor.'+.'
                );
            }
        } catch (\Exception $e) {
            $add('GDP Integrity', 'Schema migrations recent', 'fail', $e->getMessage(), 'Check schema_migrations_applied.');
        }

        // 6) Release identity — warn if product version still looks like legacy v15.x
        if (class_exists(\App\Services\OrganisationConfig::class)) {
            try {
                $identity = \App\Services\OrganisationConfig::releaseIdentity();
                $version = (string)($identity['product_version'] ?? '');
                $installId = (string)($identity['installation_id'] ?? '');
                $looksLegacy = $version !== '' && preg_match('/(?:^|\b)v?15\./i', $version);
                $detail = 'product_version=' . ($version !== '' ? $version : 'unknown');
                if ($installId !== '') {
                    $detail .= '; installation_id=' . $installId;
                }
                $add(
                    'GDP Integrity',
                    'Release identity (Commercial Pilot)',
                    $looksLegacy ? 'warn' : 'pass',
                    $detail,
                    $looksLegacy ? 'Upgrade to Commercial Pilot 1.0.0-pilot+ and run migrations through floor 287.' : ''
                );
            } catch (\Throwable $e) {
                $add(
                    'GDP Integrity',
                    'Release identity (Commercial Pilot)',
                    'warn',
                    'Could not read release identity: ' . $e->getMessage(),
                    'Apply migration 287 and configure organisation/installation records.'
                );
            }
        }

        // 4) search_index stock_batches with site_id NULL — warn
        try {
            if (!$this->tableExists('search_index')) {
                $add('GDP Integrity', 'Search index stock_batches site_id', 'warn', 'search_index missing', 'Rebuild search after install.');
            } elseif (!$this->columnExists('search_index', 'site_id')) {
                $add('GDP Integrity', 'Search index stock_batches site_id', 'warn', 'search_index.site_id column missing', 'Apply migration 151_phase3as_search_index_site_id.');
            } else {
                $nullSearch = (int)$this->db->query(
                    "SELECT COUNT(*) FROM search_index WHERE module = 'stock_batches' AND site_id IS NULL"
                )->fetchColumn();
                $add(
                    'GDP Integrity',
                    'Search index stock_batches site_id',
                    $nullSearch === 0 ? 'pass' : 'warn',
                    $nullSearch === 0
                        ? '0 stock_batches search rows with site_id NULL'
                        : $nullSearch.' stock_batches search row(s) with site_id NULL',
                    $nullSearch === 0 ? '' : 'Rebuild search index to backfill site_id from stock_batches.'
                );
            }
        } catch (\Exception $e) {
            $add('GDP Integrity', 'Search index stock_batches site_id', 'warn', $e->getMessage(), 'Check search_index schema.');
        }

        // 5) site_profiles pest/fire free-text columns must NOT exist
        $legacyCols = ['pest_control_contractor', 'fire_safety_contractor'];
        if (!$this->tableExists('site_profiles')) {
            $add('GDP Integrity', 'site_profiles pest/fire free-text DROP', 'fail', 'site_profiles missing', 'Re-import install.sql.');
        } else {
            $present = [];
            foreach ($legacyCols as $col) {
                if ($this->columnExists('site_profiles', $col)) {
                    $present[] = $col;
                }
            }
            $add(
                'GDP Integrity',
                'site_profiles pest/fire free-text DROP',
                $present === [] ? 'pass' : 'fail',
                $present === []
                    ? 'pest_control_contractor / fire_safety_contractor absent (assignments are source of truth)'
                    : 'Legacy column(s) still present: '.implode(', ', $present),
                $present === [] ? '' : 'Apply migration 150_phase1as_drop_site_pest_fire_freetext.'
            );
        }
    }

    private function tableExists(string $table): bool
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
            );
            $stmt->execute([$table]);
            return (int)$stmt->fetchColumn() > 0;
        } catch (\Exception $e) {
            return false;
        }
    }

    private function columnExists(string $table, string $column): bool
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
            );
            $stmt->execute([$table, $column]);
            return (int)$stmt->fetchColumn() > 0;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function summary(array $checks): array
    {
        $out=['pass'=>0,'warn'=>0,'fail'=>0]; foreach($checks as $c){$out[$c['status']]++;} return $out;
    }
    public function regressionChecklist(): array
    {
        return [
            'Run php -l on all changed PHP files.',
            'Fresh import latest install.sql into disposable database.',
            'Login as admin and open every sidebar module list page.',
            'Run create/edit/view smoke test for every new module from Recalls onward.',
            'Verify permissions matrix exposes all module slugs and admin has access.',
            'Verify uploads folders are writable on cPanel/shared hosting.',
            'Run installer end-to-end against disposable database and confirm install.lock.',
            'Change default admin password after deployment.',
            'Set production app URL and database credentials in app/config.php or installer.',
            'Confirm .htaccess blocks app/, logs/, .sql, .md, and .log direct access.',
            'Open /system-health and confirm GDP Integrity area has no unexpected fails (site_id NULL, SoftLifecycle, migrations '.self::EXPECTED_MIGRATION_FLOOR.'+, pest/fire DROP).',
        ];
    }
}
