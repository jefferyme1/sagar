<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Url;
use App\Models\Customer;
use App\Models\Product;
use App\Models\StockBatch;
use App\Models\Supplier;
use App\Services\Gs1Parser;

/**
 * Unified live typeahead for writable FK fields across the portal.
 * GET /lookup/suggest?type=product|batch|customer|supplier&q=…
 * GET /lookup/gs1-pack?q=… — parse pack Data Matrix / barcode and resolve product by GTIN.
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

    /** Parse GS1 pack scan and optionally resolve Product Master by barcode/GTIN. */
    public function gs1PackAction(): void
    {
        $this->requireLogin();
        if (!$this->hasAccess('stock_batches', 'view') && !$this->hasAccess('products', 'view')) {
            $this->json(['ok' => false, 'message' => 'Access denied.']);
            return;
        }

        $q = trim((string)($_GET['q'] ?? ''));
        $rawDigits = preg_replace('/\D+/', '', $q) ?? '';
        $parsed = Gs1Parser::parse($q);
        // Pure dm+d AMPP / SKU paste (15+ digits): allow product match even if not a GTIN
        if (!$parsed['ok'] && strlen($rawDigits) >= 15) {
            $parsed = [
                'ok' => true,
                'raw' => $q,
                'gtin' => null,
                'batch_number' => null,
                'expiry_date' => null,
                'serial' => null,
                'message' => 'Treated as product SKU / dm+d code.',
            ];
        } elseif (!$parsed['ok']) {
            $this->json($parsed);
            return;
        }

        $product = null;
        $productModel = new Product();
        if ($this->hasAccess('products', 'view')) {
            $row = null;
            // Long digit codes are usually dm+d AMPP / SKU (not GTIN)
            if (strlen($rawDigits) >= 15) {
                $row = $productModel->findBySku($rawDigits);
                if (!$row) {
                    $row = $productModel->findBySku($q);
                }
            }
            if (!$row && !empty($parsed['gtin'])) {
                $row = $productModel->findByBarcode((string)$parsed['gtin']);
            }
            // Plain retail barcode paste (8–14 digits) — also try as SKU
            if (!$row && $rawDigits !== '' && strlen($rawDigits) >= 8 && strlen($rawDigits) <= 14) {
                $row = $productModel->findByBarcode($rawDigits);
                if (!$row) {
                    $row = $productModel->findBySku($rawDigits);
                }
            }
            if (!$row && $rawDigits !== '' && strlen($rawDigits) > 14) {
                // Last resort: barcode field sometimes stores AMPP id
                $row = $productModel->findByBarcode($rawDigits);
            }
            if ($row) {
                $label = $row['name'];
                if (!empty($row['sku'])) {
                    $label .= ' [' . $row['sku'] . ']';
                }
                $product = [
                    'id' => (int)$row['id'],
                    'name' => $row['name'],
                    'sku' => $row['sku'] ?? '',
                    'barcode' => $row['barcode'] ?? '',
                    'manufacturer' => $row['manufacturer'] ?? '',
                    'brand' => $row['brand'] ?? '',
                    'generic_name' => $row['generic_name'] ?? '',
                    'strength' => $row['strength'] ?? '',
                    'form' => $row['form'] ?? '',
                    'pack_size' => $row['pack_size'] ?? '',
                    'category' => $row['category'] ?? '',
                    'unit' => $row['unit'] ?? '',
                    'label' => $label,
                ];
            }
        }

        $createUrl = null;
        if (!$product && !empty($parsed['gtin']) && $this->hasAccess('products', 'create')) {
            $createUrl = Url::to('product_add', ['barcode' => (string)$parsed['gtin']]);
        }

        $msg = 'Pack parsed.';
        if ($product) {
            $msg = 'Product matched.';
        } elseif (strlen($rawDigits) >= 15) {
            $msg = 'No product with this SKU / dm+d code. Import the product CSV first, or search Products by this code.';
        } elseif (!empty($parsed['gtin'])) {
            $msg = 'No product for this barcode/GTIN. Use the Barcode from Product Master (not SKU), or import dm+d CSV.';
        }

        $this->json([
            'ok' => true,
            'raw' => $parsed['raw'],
            'gtin' => $parsed['gtin'],
            'batch_number' => $parsed['batch_number'],
            'expiry_date' => $parsed['expiry_date'],
            'serial' => $parsed['serial'],
            'product' => $product,
            'create_product_url' => $createUrl,
            'message' => $msg,
        ]);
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
                'sub' => trim(
                    ($r['sku'] ?? '')
                    . (!empty($r['barcode']) ? ' · BC ' . $r['barcode'] : '')
                    . (!empty($r['brand']) ? ' · ' . $r['brand'] : '')
                ),
                'name' => $r['name'],
                'sku' => $r['sku'] ?? '',
                'barcode' => $r['barcode'] ?? '',
                'manufacturer' => $r['manufacturer'] ?? '',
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
