<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Customer;
use App\Models\Product;
use App\Models\StockBatch;
use App\Models\Supplier;

/**
 * Unified live typeahead for writable FK fields across the portal.
 * GET /lookup/suggest?type=product|batch|customer|supplier&q=…
 */
class LookupController extends Controller
{
    public function suggestAction(): void
    {
        $this->requireLogin();
        $type = strtolower(trim((string)($_GET['type'] ?? '')));
        $q = trim((string)($_GET['q'] ?? ''));
        $limit = max(1, min(25, (int)($_GET['limit'] ?? 15)));

        $out = match ($type) {
            'product' => $this->products($q, $limit),
            'batch' => $this->batches($q, $limit),
            'customer' => $this->customers($q, $limit),
            'supplier' => $this->suppliers($q, $limit),
            default => [],
        };
        $this->json($out);
    }

    private function products(string $q, int $limit): array
    {
        if (!$this->hasAccess('products', 'view')) {
            return [];
        }
        $rows = (new Product())->suggest($q, $limit);
        $out = [];
        foreach ($rows as $r) {
            $label = $r['name'];
            if (!empty($r['sku'])) {
                $label .= ' [' . $r['sku'] . ']';
            }
            $out[] = [
                'id' => (int)$r['id'],
                'label' => $label,
                'sub' => trim(($r['sku'] ?? '') . (!empty($r['brand']) ? ' · ' . $r['brand'] : '')),
                'name' => $r['name'],
                'sku' => $r['sku'] ?? '',
                'value' => (string)(int)$r['id'],
            ];
        }
        return $out;
    }

    private function batches(string $q, int $limit): array
    {
        if (!$this->hasAccess('stock_batches', 'view')) {
            return [];
        }
        $productId = (int)($_GET['product_id'] ?? 0);
        $rows = (new StockBatch())->suggest($q, $productId ?: null, $limit);
        $out = [];
        foreach ($rows as $r) {
            $label = $r['batch_number'];
            $sub = trim(($r['product_name'] ?? '') . (!empty($r['sku']) ? ' [' . $r['sku'] . ']' : '')
                . (!empty($r['expiry_date']) ? ' · exp ' . $r['expiry_date'] : ''));
            $out[] = [
                'id' => (int)$r['id'],
                'label' => $label . (!empty($r['product_name']) ? ' — ' . $r['product_name'] : ''),
                'sub' => $sub,
                'batch_number' => $r['batch_number'],
                'product_id' => (int)$r['product_id'],
                'product_name' => $r['product_name'] ?? '',
                'value' => (string)(int)$r['id'],
            ];
        }
        return $out;
    }

    private function customers(string $q, int $limit): array
    {
        if (!$this->hasAccess('customers', 'view')) {
            return [];
        }
        $rows = (new Customer())->suggest($q, $limit);
        $out = [];
        foreach ($rows as $r) {
            $name = $r['customer_name'] ?? '';
            $out[] = [
                'id' => (int)$r['id'],
                'label' => $name,
                'sub' => trim(($r['trading_name'] ?? '') . (!empty($r['city']) ? ' · ' . $r['city'] : '')),
                'value' => (string)(int)$r['id'],
                'payment_terms_code' => (string)($r['default_payment_terms_code'] ?? 'upfront'),
            ];
        }
        return $out;
    }

    private function suppliers(string $q, int $limit): array
    {
        if (!$this->hasAccess('suppliers', 'view')) {
            return [];
        }
        $rows = (new Supplier())->suggest($q, $limit);
        $out = [];
        foreach ($rows as $r) {
            $name = $r['company_name'] ?? '';
            $out[] = [
                'id' => (int)$r['id'],
                'label' => $name,
                'sub' => trim(($r['city'] ?? '') . (!empty($r['wda_licence_number']) ? ' · ' . $r['wda_licence_number'] : '')),
                'value' => (string)(int)$r['id'],
                'payment_terms_code' => (string)($r['default_payment_terms_code'] ?? 'net_30'),
            ];
        }
        return $out;
    }
}
