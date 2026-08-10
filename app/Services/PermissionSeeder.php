<?php
namespace App\Services;

use App\Core\Database;

/**
 * Seeds role-based permission templates for non-admin users.
 * Regulated actions (approve/release/sign/override) are NOT implied by can_edit.
 * Admin does not receive permission rows; regulated gates require RP authority
 * or explicit can_* flags on the admin user if granted via the permission UI.
 */
class PermissionSeeder
{
    /** GDP + ops modules RP / Deputy RP should fully control. */
    private static array $rpModules = [
        'dashboard', 'search', 'dashboard_analytics', 'company_sites', 'rp_portal',
        'suppliers', 'customers', 'qualifications', 'technical_agreements',
        'contact_directory', 'communication_logs', 'party_contacts', 'account_reopenings',
        'products', 'storage_profiles', 'stock_batches', 'stock_transfers', 'non_saleable_stock',
        'purchase_requests', 'goods_receivings', 'sales_orders', 'dispatches',
        'transport_providers', 'returns',
        'deviations', 'capas', 'change_controls', 'sops', 'document_controls',
        'evidence_attachments', 'historic_documents', 'trade_packs', 'workflow_tasks', 'forms_templates', 'risk_assessments',
        'complaints', 'recalls', 'recall_finder', 'falsified_medicines',
        'defective_stock', 'audits', 'gdp_gap_analysis', 'mhra_inspections',
        'training_matrix', 'sop_signoffs', 'training_records', 'external_certificates',
        'electronic_signatures',
        'premises_equipment', 'temperature_mappings', 'temperature_reviews', 'temperature_excursions',
        'premises_checks', 'cleaning_logs', 'pest_control_logs', 'fire_safety_records',
        'reports', 'inspection_packs', 'validation_packs', 'production_releases', 'export_history', 'activity_log', 'notifications',
    ];

    private static array $managerModules = [
        'dashboard', 'search', 'suppliers', 'customers', 'products', 'storage_profiles',
        'stock_batches', 'purchase_requests', 'goods_receivings', 'sales_orders',
        'dispatches', 'transport_providers', 'returns', 'party_contacts', 'contact_directory',
        'deviations', 'capas', 'complaints', 'recalls', 'workflow_tasks',
        'customer_invoices', 'supplier_invoices', 'reports', 'notifications',
        'temperature_mappings', 'temperature_reviews', 'temperature_excursions', 'premises_equipment',
        'qualifications', 'technical_agreements', 'training_records', 'historic_documents', 'trade_packs',
    ];

    private static array $staffModules = [
        'dashboard', 'search', 'products', 'stock_batches',
        'purchase_requests', 'goods_receivings', 'sales_orders', 'dispatches',
        'returns', 'temperature_reviews', 'temperature_excursions', 'notifications', 'sop_signoffs',
        'training_records', 'workflow_tasks',
    ];

    /** QA — QMS / training / documentation focused. */
    private static array $qaModules = [
        'dashboard', 'search', 'company_sites',
        'deviations', 'capas', 'change_controls', 'sops', 'document_controls',
        'evidence_attachments', 'forms_templates', 'risk_assessments',
        'complaints', 'recalls', 'recall_finder', 'falsified_medicines', 'defective_stock',
        'audits', 'gdp_gap_analysis', 'mhra_inspections', 'inspection_packs', 'validation_packs',
        'training_matrix', 'sop_signoffs', 'training_records', 'external_certificates',
        'electronic_signatures', 'workflow_tasks', 'notifications', 'reports',
        'temperature_excursions', 'temperature_reviews', 'qualifications', 'technical_agreements',
    ];

    /** Warehouse — stock / receiving / dispatch / premises. */
    private static array $warehouseModules = [
        'dashboard', 'search', 'products', 'stock_batches', 'stock_transfers', 'non_saleable_stock',
        'goods_receivings', 'purchase_requests', 'sales_orders', 'dispatches', 'returns',
        'transport_providers', 'premises_equipment', 'temperature_logs', 'temperature_mappings',
        'temperature_reviews', 'temperature_excursions', 'premises_checks', 'cleaning_logs',
        'pest_control_logs', 'fire_safety_records', 'sop_signoffs', 'training_records',
        'workflow_tasks', 'notifications', 'defective_stock',
    ];

    /** Stock modules for warehouse submit-only extended flags. */
    private static array $warehouseStockModules = [
        'products', 'stock_batches', 'stock_transfers', 'non_saleable_stock',
        'goods_receivings', 'purchase_requests', 'sales_orders', 'dispatches', 'returns', 'defective_stock',
    ];

    /** Accounts — finance modules. */
    private static array $accountsModules = [
        'dashboard', 'search', 'customers', 'suppliers', 'contact_directory', 'communication_logs',
        'customer_invoices', 'supplier_invoices', 'contractor_invoices', 'credit_notes',
        'accounts_finance', 'tax_categories', 'account_statements', 'asset_purchases',
        'export_history', 'notifications', 'reports',
    ];

    /**
     * Viewer / Inspector — GDP modules view-only.
     * @return list<string>
     */
    private static function readOnlyGdpModules(): array
    {
        return [
            'dashboard', 'search', 'company_sites', 'inspector_portal',
            'suppliers', 'customers', 'qualifications', 'technical_agreements',
            'products', 'stock_batches', 'purchase_requests', 'goods_receivings',
            'sales_orders', 'dispatches', 'returns',
            'sops', 'document_controls',
            'deviations', 'capas', 'change_controls', 'complaints', 'recalls',
            'falsified_medicines', 'defective_stock', 'audits', 'gdp_gap_analysis',
            'mhra_inspections', 'inspection_packs', 'validation_packs',
            'training_matrix', 'sop_signoffs', 'training_records',
            'temperature_mappings', 'temperature_reviews', 'temperature_excursions',
            'premises_equipment', 'premises_checks', 'cleaning_logs', 'pest_control_logs',
            'fire_safety_records', 'reports', 'notifications',
        ];
    }

    /**
     * @return array{submit:int,approve:int,release:int,sign:int,void:int,export:int,override:int}
     */
    private static function extendedFlags(string $role, string $slug, int $v, int $c, int $e, int $d): array
    {
        if (in_array($role, ['viewer', 'inspector'], true)) {
            return ['submit' => 0, 'approve' => 0, 'release' => 0, 'sign' => 0, 'void' => 0, 'export' => 0, 'override' => 0];
        }

        if (in_array($role, ['rp', 'deputy_rp'], true)) {
            return ['submit' => 1, 'approve' => 1, 'release' => 1, 'sign' => 1, 'void' => 1, 'export' => 1, 'override' => 1];
        }

        if ($role === 'qa') {
            return ['submit' => 1, 'approve' => 1, 'release' => 0, 'sign' => 1, 'void' => 0, 'export' => 1, 'override' => 0];
        }

        if ($role === 'warehouse') {
            // WH may accept GRN (approve+sign) but must never release Dispatch or override Trade Gate.
            if ($slug === 'goods_receivings') {
                return ['submit' => 1, 'approve' => 1, 'release' => 0, 'sign' => 1, 'void' => 0, 'export' => 0, 'override' => 0];
            }
            if (in_array($slug, self::$warehouseStockModules, true)) {
                return ['submit' => 1, 'approve' => 0, 'release' => 0, 'sign' => 0, 'void' => 0, 'export' => 0, 'override' => 0];
            }
            return ['submit' => 0, 'approve' => 0, 'release' => 0, 'sign' => 0, 'void' => 0, 'export' => 0, 'override' => 0];
        }

        if ($role === 'accounts') {
            return ['submit' => 0, 'approve' => 0, 'release' => 0, 'sign' => 0, 'void' => 0, 'export' => 1, 'override' => 0];
        }

        if ($role === 'manager') {
            // Manager may submit/export; regulated release/sign/override remain RP (or explicit grants).
            return ['submit' => 1, 'approve' => 0, 'release' => 0, 'sign' => 0, 'void' => 0, 'export' => 1, 'override' => 0];
        }

        // staff — submit only where create is allowed; never regulate
        return [
            'submit' => $c,
            'approve' => 0,
            'release' => 0,
            'sign' => 0,
            'void' => 0,
            'export' => $v,
            'override' => 0,
        ];
    }

    public static function seedForUser(int $userId, string $role): void
    {
        if ($role === 'admin') {
            return;
        }

        $db = Database::connection();
        $chk = $db->prepare('SELECT id FROM permissions WHERE user_id = ? AND module_slug = ?');

        $writeExtended = function (
            string $slug,
            int $v,
            int $c,
            int $e,
            int $d,
            array $ext
        ) use ($userId, $chk, $db): void {
            $chk->execute([$userId, $slug]);
            $existing = $chk->fetch();
            try {
                if ($existing) {
                    $stmt = $db->prepare(
                        'UPDATE permissions SET can_view=?, can_create=?, can_edit=?, can_delete=?,
                         can_submit=?, can_approve=?, can_release=?, can_sign=?, can_void=?, can_export=?, can_override=?
                         WHERE id=?'
                    );
                    $stmt->execute([
                        $v, $c, $e, $d,
                        $ext['submit'], $ext['approve'], $ext['release'], $ext['sign'],
                        $ext['void'], $ext['export'], $ext['override'],
                        $existing['id'],
                    ]);
                } else {
                    $stmt = $db->prepare(
                        'INSERT INTO permissions
                           (user_id, module_slug, can_view, can_create, can_edit, can_delete,
                            can_submit, can_approve, can_release, can_sign, can_void, can_export, can_override)
                         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)'
                    );
                    $stmt->execute([
                        $userId, $slug, $v, $c, $e, $d,
                        $ext['submit'], $ext['approve'], $ext['release'], $ext['sign'],
                        $ext['void'], $ext['export'], $ext['override'],
                    ]);
                }
            } catch (\Throwable $e) {
                if ($existing) {
                    $stmt = $db->prepare(
                        'UPDATE permissions SET can_view=?, can_create=?, can_edit=?, can_delete=? WHERE id=?'
                    );
                    $stmt->execute([$v, $c, $e, $d, $existing['id']]);
                } else {
                    $stmt = $db->prepare(
                        'INSERT INTO permissions (user_id, module_slug, can_view, can_create, can_edit, can_delete)
                         VALUES (?,?,?,?,?,?)'
                    );
                    $stmt->execute([$userId, $slug, $v, $c, $e, $d]);
                }
            }
        };

        // Read-only presets
        if (in_array($role, ['viewer', 'inspector'], true)) {
            foreach (self::readOnlyGdpModules() as $slug) {
                $ext = self::extendedFlags($role, $slug, 1, 0, 0, 0);
                $writeExtended($slug, 1, 0, 0, 0, $ext);
            }
            return;
        }

        $modules = match ($role) {
            'rp', 'deputy_rp' => self::$rpModules,
            'qa' => self::$qaModules,
            'warehouse' => self::$warehouseModules,
            'accounts' => self::$accountsModules,
            'manager' => self::$managerModules,
            default => self::$staffModules,
        };

        $elevated = in_array($role, ['rp', 'deputy_rp'], true);

        foreach ($modules as $slug) {
            $canCreate = 1;
            $canEdit = 1;
            $canDelete = $elevated ? 1 : 0;

            if ($role === 'staff' && in_array($slug, ['deviations', 'capas', 'recalls', 'falsified_medicines'], true)) {
                $canCreate = 1;
                $canEdit = 0;
                $canDelete = 0;
            }

            $ext = self::extendedFlags($role, $slug, 1, $canCreate, $canEdit, $canDelete);
            $writeExtended($slug, 1, $canCreate, $canEdit, $canDelete, $ext);
        }
    }

    /** Seed all non-admin users that currently have zero permissions. */
    public static function seedMissing(): int
    {
        $db = Database::connection();
        $users = $db->query(
            "SELECT u.id, u.role FROM users u
             WHERE u.role != 'admin' AND u.status = 'active'
               AND NOT EXISTS (SELECT 1 FROM permissions p WHERE p.user_id = u.id LIMIT 1)"
        )->fetchAll();

        $n = 0;
        foreach ($users as $u) {
            self::seedForUser((int)$u['id'], (string)$u['role']);
            $n++;
        }
        return $n;
    }
}
