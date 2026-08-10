<?php
namespace App\Services;

use App\Core\Database;
use App\Models\GoodsReceiving;
use App\Models\PurchaseRequest;
use App\Models\SupplierInvoice;

/**
 * Post SI received qty into a linked Goods Receiving (and lightweight PR if needed).
 * Does not double-enter: SI is source; GRN is created/updated from received lines.
 */
class SupplierInvoiceReceiptPoster
{
    /**
     * @return array{ok:bool,message:string,grn_id:?int,pr_id:?int,status:?string}
     */
    public static function postFromInvoice(int $invoiceId, int $by): array
    {
        $db = Database::connection();
        $siModel = new SupplierInvoice();
        $invoice = $siModel->find($invoiceId);
        if (!$invoice) {
            return ['ok' => false, 'message' => 'Supplier invoice not found.', 'grn_id' => null, 'pr_id' => null, 'status' => null];
        }
        if (($invoice['payment_status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Cannot post receipt from a void invoice.', 'grn_id' => null, 'pr_id' => null, 'status' => null];
        }

        $items = $siModel->items($invoiceId);
        $recvLines = [];
        $shortNotes = [];
        foreach ($items as $it) {
            $invQty = (float)($it['quantity'] ?? 0);
            $recv = (float)($it['quantity_received'] ?? 0);
            if ($recv <= 0) {
                if ($invQty > 0) {
                    $reason = trim((string)($it['shortfall_reason'] ?? ''));
                    $shortNotes[] = ($it['product_name'] ?? 'Line') . ': invoice '
                        . formatQty($invQty) . ' — none received'
                        . ($reason !== '' ? " ({$reason})" : '');
                }
                continue;
            }
            $recvLines[] = $it;
            if ($recv + 0.0001 < $invQty) {
                $short = $invQty - $recv;
                $reason = trim((string)($it['shortfall_reason'] ?? ''));
                $shortNotes[] = ($it['product_name'] ?? 'Line') . ': short '
                    . formatQty($short) . ' of invoice ' . formatQty($invQty)
                    . ($reason !== '' ? " — {$reason}" : ' — shortfall / later delivery');
            } elseif ($recv > $invQty + 0.0001) {
                $shortNotes[] = ($it['product_name'] ?? 'Line') . ': over-receipt '
                    . formatQty($recv - $invQty) . ' (invoice ' . formatQty($invQty) . ')';
            }
        }

        if (!$recvLines) {
            return [
                'ok' => false,
                'message' => 'No received qty on lines. Enter Received qty on the invoice, then post to GRN.',
                'grn_id' => null,
                'pr_id' => null,
                'status' => null,
            ];
        }

        $prId = (int)($invoice['purchase_request_id'] ?? 0);
        if ($prId <= 0) {
            $prId = self::ensurePurchaseRequest($invoice, $items, $by);
            $db->prepare('UPDATE supplier_invoices SET purchase_request_id=? WHERE id=? AND (purchase_request_id IS NULL OR purchase_request_id=0)')
                ->execute([$prId, $invoiceId]);
        }

        $grnId = (int)($invoice['goods_receiving_id'] ?? 0);
        $grnModel = new GoodsReceiving();
        $existing = $grnId ? $grnModel->find($grnId) : null;
        if ($existing && in_array($existing['status'] ?? '', ['accepted', 'void', 'inspected'], true)) {
            return [
                'ok' => false,
                'message' => 'Linked GRN is already ' . $existing['status']
                    . '. Open the GRN to adjust, or unlink and post a new receipt.',
                'grn_id' => $grnId,
                'pr_id' => $prId,
                'status' => $existing['status'],
            ];
        }

        $grnItems = [];
        $canInspect = true;
        foreach ($recvLines as $it) {
            $invQty = (float)$it['quantity'];
            $recv = (float)$it['quantity_received'];
            $batch = trim((string)($it['batch_number'] ?? ''));
            $expiry = trim((string)($it['expiry_date'] ?? ''));
            $mode = (string)($it['batch_mode'] ?? 'pending');
            $pendingBatch = ($mode === 'pending' || $batch === '' || $expiry === '');
            if ($pendingBatch) {
                $canInspect = false;
                $batch = $batch !== '' ? $batch : 'PENDING';
                $expiry = $expiry !== '' ? $expiry : date('Y-m-d', strtotime('+2 years'));
            }
            $grnItems[] = [
                'purchase_request_item_id' => null,
                'product_id' => (int)($it['product_id'] ?? 0) ?: null,
                'product_name' => $it['product_name'],
                'batch_number' => $batch,
                'expiry_date' => $expiry,
                'quantity_ordered' => $invQty,
                'quantity_received' => $recv,
                'quantity_accepted' => $pendingBatch ? 0 : $recv,
                'quantity_rejected' => 0,
                'rejection_reason' => null,
                'storage_location' => null,
                'notes' => trim((string)($it['notes'] ?? '')
                    . ($pendingBatch ? ' Batch/expiry pending confirmation before stock accept.' : '')
                    . (!empty($it['shortfall_reason']) && $recv < $invQty ? ' Shortfall: ' . $it['shortfall_reason'] : '')),
            ];
            if (empty($it['product_id'])) {
                $canInspect = false;
            }
        }

        $status = $canInspect ? 'inspected' : 'draft';
        // Never auto-accept (e-sign). Inspected creates stock when batch complete.
        if ($status === 'inspected') {
            foreach ($grnItems as $gi) {
                if ((float)$gi['quantity_accepted'] <= 0
                    || $gi['batch_number'] === 'PENDING'
                    || empty($gi['product_id'])
                ) {
                    $status = 'draft';
                    break;
                }
            }
        }

        $header = [
            'purchase_request_id' => $prId,
            'supplier_id' => (int)$invoice['supplier_id'],
            'received_date' => substr((string)($invoice['delivery_date'] ?: $invoice['invoice_date'] ?: date('Y-m-d')), 0, 10),
            'received_by' => $by,
            'supplier_invoice_reference' => $invoice['supplier_invoice_number'] ?: $invoice['invoice_number'],
            'status' => $status,
            'discrepancy_notes' => $shortNotes ? implode("\n", $shortNotes) : null,
            'notes' => 'Posted from supplier invoice ' . ($invoice['invoice_number'] ?? ('#' . $invoiceId)),
            'site_id' => (int)($invoice['site_id'] ?? 0) ?: null,
        ];

        try {
            if ($existing && ($existing['status'] ?? '') === 'draft') {
                $grnModel->update($grnId, $header, $grnItems, $by);
            } else {
                $grnId = $grnModel->create($header, $grnItems, $by);
            }
            $db->prepare('UPDATE supplier_invoices SET goods_receiving_id=? WHERE id=?')->execute([$grnId, $invoiceId]);

            // Refresh match when PR+GRN linked
            $net = (float)($invoice['net_amount'] ?? 0);
            $match = 'matched';
            $variance = 0.0;
            if ($prId) {
                try {
                    $pr = (new PurchaseRequest())->find($prId);
                    $expected = (float)($pr['subtotal'] ?? 0);
                    $variance = round($net - $expected, 2);
                    if (abs($variance) > 0.01) {
                        $match = 'variance';
                    }
                } catch (\Throwable $e) {
                    $match = 'variance';
                }
            }
            if ($shortNotes) {
                $match = 'variance';
            }
            try {
                $db->prepare('UPDATE supplier_invoices SET match_status=?, variance_amount=? WHERE id=?')
                    ->execute([$match, $variance, $invoiceId]);
            } catch (\Throwable $e) {
            }

            $grn = $grnModel->find($grnId);
            $msg = 'Goods Receiving ' . ($grn['receiving_number'] ?? ('#' . $grnId))
                . ' ' . ($existing ? 'updated' : 'created')
                . ' as ' . ($grn['status'] ?? $status) . '.';
            if ($status === 'draft') {
                $msg .= ' Add batch/expiry on the GRN, then Inspect to create stock.';
            } elseif ($status === 'inspected') {
                $msg .= ' Stock created from received qty (Inspected).';
            }
            if ($shortNotes) {
                $msg .= ' Shortfall/variance noted on GRN.';
            }
            return [
                'ok' => true,
                'message' => $msg,
                'grn_id' => $grnId,
                'pr_id' => $prId,
                'status' => $grn['status'] ?? $status,
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'message' => 'Could not post to GRN: ' . $e->getMessage(),
                'grn_id' => $grnId ?: null,
                'pr_id' => $prId,
                'status' => null,
            ];
        }
    }

    /** @param list<array<string,mixed>> $items */
    private static function ensurePurchaseRequest(array $invoice, array $items, int $by): int
    {
        $prItems = [];
        foreach ($items as $it) {
            $qty = (float)($it['quantity'] ?? 0);
            if ($qty <= 0 && trim((string)($it['product_name'] ?? '')) === '') {
                continue;
            }
            $up = (float)($it['unit_price'] ?? $it['rate'] ?? 0);
            $disc = (float)($it['discount_percent'] ?? 0);
            $lt = (float)($it['line_total'] ?? round($qty * $up * (1 - $disc / 100), 2));
            $prItems[] = [
                'product_id' => (int)($it['product_id'] ?? 0) ?: null,
                'product_name' => $it['product_name'],
                'quantity_ordered' => $qty,
                'quantity_received' => (float)($it['quantity_received'] ?? 0),
                'list_price' => $up,
                'unit_price' => $up,
                'discount_percent' => $disc,
                'rebate_per_unit' => (float)($it['rebate_per_unit'] ?? $it['discount_rebate_per_unit'] ?? 0),
                'net_unit_cost' => (float)($it['net_unit_cost'] ?? $it['effective_rate'] ?? $up),
                'vat_rate' => (float)($it['vat_rate'] ?? 20),
                'line_total' => $lt,
                'lt' => $lt,
                'vr' => (float)($it['vat_rate'] ?? 20),
                'notes' => 'From SI ' . ($invoice['invoice_number'] ?? ''),
            ];
        }
        if (!$prItems) {
            throw new \RuntimeException('No lines to build purchase request.');
        }

        $pr = new PurchaseRequest();
        return $pr->create([
            'supplier_id' => (int)$invoice['supplier_id'],
            'sales_order_id' => (int)($invoice['sales_order_id'] ?? 0) ?: null,
            'order_method' => 'other',
            'order_date' => substr((string)($invoice['invoice_date'] ?? date('Y-m-d')), 0, 10),
            'expected_delivery_date' => substr((string)($invoice['delivery_date'] ?? ''), 0, 10) ?: null,
            'status' => 'ordered',
            'payment_terms_code' => $invoice['payment_terms_code'] ?? 'net_30',
            'payment_terms_days' => (int)($invoice['payment_terms_days'] ?? 30),
            'payment_terms_label' => $invoice['payment_terms_label'] ?? '30 days',
            'payment_due_date' => substr((string)($invoice['due_date'] ?? ''), 0, 10) ?: null,
            'ordered_by' => $by,
            'supplier_confirmation_file' => null,
            'supplier_invoice_file' => $invoice['attachment_file'] ?? null,
            'notes' => 'Auto-created from supplier invoice ' . ($invoice['invoice_number'] ?? '')
                . ' so Goods Receiving can be posted without a separate PR entry.',
            'site_id' => (int)($invoice['site_id'] ?? 0) ?: null,
        ], $prItems, $by);
    }
}
