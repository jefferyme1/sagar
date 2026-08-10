<?php
namespace App\Services;

use App\Core\Config;

/**
 * Feature flags — experimental / stub modules stay OFF in production.
 */
class FeatureFlags
{
    public static function enabled(string $flag): bool
    {
        $features = Config::get('features') ?? [];
        if (!is_array($features)) {
            return false;
        }
        return !empty($features[$flag]);
    }

    public static function experimentalAi(): bool
    {
        return self::enabled('experimental_ai');
    }

    public static function experimentalAccounting(): bool
    {
        return self::enabled('experimental_accounting');
    }

    public static function experimentalQrLabels(): bool
    {
        return self::enabled('experimental_qr_labels');
    }

    public static function experimentalColdChainImports(): bool
    {
        return self::enabled('experimental_cold_chain_imports');
    }

    public static function isDemoMode(): bool
    {
        $env = (string)(Config::get('app.env') ?? 'local');
        return $env === 'demo' || !empty(Config::get('app.demo_mode'));
    }

    /**
     * Module lifecycle for Commercial Pilot nav / support.
     * Values: active | optional | experimental | legacy | deprecated
     * @return array<string,string>
     */
    public static function moduleLifecycle(): array
    {
        return [
            'dashboard' => 'active',
            'customers' => 'active',
            'suppliers' => 'active',
            'products' => 'active',
            'stock_batches' => 'active',
            'purchase_requests' => 'active',
            'goods_receivings' => 'active',
            'sales_orders' => 'active',
            'dispatches' => 'active',
            'capas' => 'active',
            'deviations' => 'active',
            'sops' => 'active',
            'document_controls' => 'active',
            'training_records' => 'active',
            'qualifications' => 'active',
            'recalls' => 'active',
            'evidence_attachments' => 'active',
            'historic_documents' => 'active',
            'organisation_config' => 'active',
            'system_health' => 'active',
            'ai_report_drafts' => 'experimental',
            'accounting_integrations' => 'experimental',
            'cold_chain_imports' => 'experimental',
            'module_directory' => 'deprecated',
        ];
    }

    public static function moduleStatus(string $module): string
    {
        $map = self::moduleLifecycle();
        return $map[$module] ?? 'legacy';
    }

    public static function moduleIsNavigable(string $module): bool
    {
        $status = self::moduleStatus($module);
        if ($status === 'deprecated') {
            return false;
        }
        if ($status === 'experimental') {
            return match ($module) {
                'ai_report_drafts' => self::experimentalAi(),
                'accounting_integrations' => self::experimentalAccounting(),
                'cold_chain_imports' => self::experimentalColdChainImports(),
                default => false,
            };
        }
        return true;
    }
}
