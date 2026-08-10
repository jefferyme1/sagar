<?php
namespace App\Helpers;

class LineItemHelper
{
    /**
     * Parse the simplified invoice grid used on customer and supplier invoices.
     * Rate is the pre-discount unit rate; discount/rebate is a per-unit amount.
     * Customer-facing documents display the resulting effective rate.
     */
    public static function parseInvoiceLines(array $post): array
    {
        $names = $post['product_name'] ?? [];
        $rows = [];
        for ($i = 0, $count = count($names); $i < $count; $i++) {
            $name = trim((string)($names[$i] ?? ''));
            $qty = (float)($post['quantity'][$i] ?? 0);
            if ($name === '' || $qty <= 0) {
                continue;
            }
            $rate = max(0, (float)($post['rate'][$i] ?? 0));
            $discount = max(0, min(100, (float)($post['discount_percent'][$i] ?? 0)));
            $adjustment = max(0, (float)($post['discount_rebate_per_unit'][$i] ?? 0));
            $effectiveRate = max(0, $rate * (1 - $discount / 100) - $adjustment);
            $net = round($qty * $effectiveRate, 2);
            $vatRate = max(0, (float)($post['vat_rate'][$i] ?? 0));
            $vatAmount = round($net * $vatRate / 100, 2);
            $batchMode = (string)($post['batch_mode'][$i] ?? 'pending');
            if (!in_array($batchMode, ['stock', 'manual', 'pending'], true)) {
                $batchMode = 'pending';
            }
            $batchId = $batchMode === 'stock' ? (int)($post['stock_batch_id'][$i] ?? 0) : 0;
            $batchNumber = $batchMode === 'pending' ? '' : trim((string)($post['batch_number'][$i] ?? ''));
            $expiry = $batchMode === 'pending' ? '' : trim((string)($post['expiry_date'][$i] ?? ''));
            $purpose = (string)($post['line_purpose'][$i] ?? 'wholesale');
            if (!in_array($purpose, ['wholesale', 'pharmacy_use', 'quality_sample', 'other'], true)) {
                $purpose = 'wholesale';
            }
            $pharmacyQty = max(0, min($qty, (float)($post['pharmacy_use_qty'][$i] ?? 0)));
            // Qty split drives purpose: default wholesale (pharmacy qty 0).
            if ($pharmacyQty <= 0) {
                $purpose = ($purpose === 'quality_sample' || $purpose === 'other') ? $purpose : 'wholesale';
            } elseif ($pharmacyQty + 0.0001 >= $qty) {
                $purpose = 'pharmacy_use';
            } else {
                // Partial pharmacy — keep wholesale as commercial default; pharmacy qty holds the split.
                $purpose = 'wholesale';
            }
            $recvQty = max(0, (float)($post['quantity_received'][$i] ?? 0));
            $shortReason = trim((string)($post['shortfall_reason'][$i] ?? ''));
            $rows[] = [
                'product_id' => (int)($post['product_id'][$i] ?? 0),
                'product_name' => $name,
                'batch_mode' => $batchMode,
                'stock_batch_id' => $batchId,
                'batch_number' => $batchNumber,
                'expiry_date' => $expiry,
                'quantity' => $qty,
                'quantity_received' => round($recvQty, 2),
                'rate' => $rate,
                'discount_percent' => $discount,
                'discount_rebate_per_unit' => $adjustment,
                'effective_rate' => round($effectiveRate, 4),
                'vat_rate' => $vatRate,
                'vat_amount' => $vatAmount,
                'line_total' => $net,
                'gross_amount' => round($net + $vatAmount, 2),
                'notes' => trim((string)($post['item_notes'][$i] ?? '')),
                'line_purpose' => $purpose,
                'pharmacy_use_qty' => round($pharmacyQty, 2),
                'shortfall_reason' => $shortReason,
            ];
        }
        return $rows;
    }

    public static function netUnitCost(float $unitPrice, float $discountPercent, float $rebatePerUnit): float
    {
        $afterDiscount = $unitPrice * (1 - max(0, min(100, $discountPercent)) / 100);
        return round(max(0, $afterDiscount - max(0, $rebatePerUnit)), 4);
    }

    public static function marginPerUnit(float $sellPrice, float $discountPercent, float $costBasis, float $rebatePerUnit = 0): float
    {
        $netSell = $sellPrice * (1 - max(0, min(100, $discountPercent)) / 100);
        $netCost = self::netUnitCost($costBasis, 0, $rebatePerUnit);
        return round($netSell - $netCost, 4);
    }

    /** @return array<int, array<string, mixed>> */
    public static function parsePricedBuyLines(array $post, bool $qtyReceivedReadonly = false): array
    {
        $productIds = $post['product_id'] ?? [];
        $productNames = $post['product_name'] ?? [];
        $qtyOrdered = $post['quantity_ordered'] ?? [];
        $qtyReceived = $post['quantity_received'] ?? [];
        $listPrices = $post['list_price'] ?? [];
        $unitPrices = $post['unit_price'] ?? [];
        $discounts = $post['discount_percent'] ?? [];
        $rebates = $post['rebate_per_unit'] ?? [];
        $vatRates = $post['vat_rate'] ?? [];
        $itemNotes = $post['item_notes'] ?? [];

        $rows = [];
        $count = max(
            count($productNames),
            count($qtyOrdered),
            count($unitPrices)
        );

        for ($i = 0; $i < $count; $i++) {
            $pn = trim((string)($productNames[$i] ?? ''));
            $qo = (float)($qtyOrdered[$i] ?? 0);
            $qr = (float)($qtyReceived[$i] ?? 0);
            if ($pn === '' && $qo <= 0) {
                continue;
            }

            $list = (float)($listPrices[$i] ?? 0);
            $up = (float)($unitPrices[$i] ?? 0);
            $disc = (float)($discounts[$i] ?? 0);
            $rebate = (float)($rebates[$i] ?? 0);
            $vr = (float)($vatRates[$i] ?? 20);
            $net = self::netUnitCost($up, $disc, $rebate);
            // The invoice line reflects the immediate discount. A later
            // rebate reduces effective cost but not the supplier invoice.
            $lt = round($qo * $up * (1 - max(0, min(100, $disc)) / 100), 2);

            $rows[] = [
                'product_id' => (int)($productIds[$i] ?? 0),
                'product_name' => $pn,
                'quantity_ordered' => $qo,
                'quantity_received' => $qtyReceivedReadonly ? 0 : $qr,
                'list_price' => $list,
                'unit_price' => $up,
                'discount_percent' => $disc,
                'rebate_per_unit' => $rebate,
                'net_unit_cost' => $net,
                'vat_rate' => $vr,
                'line_total' => $lt,
                'notes' => trim((string)($itemNotes[$i] ?? '')),
                'pn' => $pn,
                'qty_ordered' => $qo,
                'qty_received' => $qtyReceivedReadonly ? 0 : $qr,
                'up' => $up,
                'vr' => $vr,
                'lt' => $lt,
            ];
        }

        return $rows;
    }

    /** @return array<int, array<string, mixed>> */
    public static function parsePricedSellLines(array $post): array
    {
        $productIds = $post['product_id'] ?? [];
        $batchIds = $post['batch_id'] ?? [];
        $productNames = $post['product_name'] ?? [];
        $qtys = $post['quantity_requested'] ?? [];
        $qtyReserved = $post['quantity_reserved'] ?? [];
        $qtyDispatched = $post['quantity_dispatched'] ?? [];
        $listPrices = $post['list_price'] ?? [];
        $unitPrices = $post['unit_price'] ?? [];
        $discounts = $post['discount_percent'] ?? [];
        $rebates = $post['rebate_per_unit'] ?? [];
        $costBasis = $post['cost_basis'] ?? [];
        $vatRates = $post['vat_rate'] ?? [];
        $itemNotes = $post['item_notes'] ?? [];

        $rows = [];
        $count = max(count($productNames), count($qtys), count($unitPrices));

        for ($i = 0; $i < $count; $i++) {
            $pn = trim((string)($productNames[$i] ?? ''));
            $qty = (float)($qtys[$i] ?? 0);
            if ($pn === '' && $qty <= 0) {
                continue;
            }

            $list = (float)($listPrices[$i] ?? 0);
            $up = (float)($unitPrices[$i] ?? 0);
            $disc = (float)($discounts[$i] ?? 0);
            $rebate = (float)($rebates[$i] ?? 0);
            $cost = (float)($costBasis[$i] ?? 0);
            $vr = (float)($vatRates[$i] ?? 20);
            $net = self::marginPerUnit($up, $disc, $cost, $rebate);
            // Customer is charged the discounted selling price. Buy-side
            // rebate only affects margin and must not reduce invoice value.
            $lt = round($qty * $up * (1 - max(0, min(100, $disc)) / 100), 2);

            $rows[] = [
                'product_id' => (int)($productIds[$i] ?? 0),
                'batch_id' => (int)($batchIds[$i] ?? 0),
                'product_name' => $pn,
                'quantity_requested' => $qty,
                'quantity_reserved' => (float)($qtyReserved[$i] ?? 0),
                'quantity_dispatched' => (float)($qtyDispatched[$i] ?? 0),
                'list_price' => $list,
                'unit_price' => $up,
                'discount_percent' => $disc,
                'rebate_per_unit' => $rebate,
                'cost_basis' => $cost,
                'net_unit_cost' => $net,
                'vat_rate' => $vr,
                'line_total' => $lt,
                'notes' => trim((string)($itemNotes[$i] ?? '')),
                'pn' => $pn,
                'qty' => $qty,
                'qty_reserved' => (float)($qtyReserved[$i] ?? 0),
                'qty_dispatched' => (float)($qtyDispatched[$i] ?? 0),
                'up' => $up,
                'vr' => $vr,
                'lt' => $lt,
            ];
        }

        return $rows;
    }
}
