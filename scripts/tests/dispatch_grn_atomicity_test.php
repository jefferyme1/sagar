<?php
/**
 * Remediaton §2.3 / §2.4 — Dispatch release + GRN accept atomicity tests.
 * Run: php scripts/tests/dispatch_grn_atomicity_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
require_once $root . '/app/bootstrap.php';

use App\Core\Database;
use App\Models\Dispatch;
use App\Models\GoodsReceiving;
use App\Services\EsignService;

$db = Database::connection();
$failures = 0;
$pass = static function (string $n) { echo "PASS  {$n}\n"; };
$fail = static function (string $n, string $why) use (&$failures) {
    echo "FAIL  {$n}: {$why}\n";
    $failures++;
};

$userId = (int)$db->query('SELECT id FROM users ORDER BY id ASC LIMIT 1')->fetchColumn();
$customerId = (int)$db->query('SELECT id FROM customers ORDER BY id ASC LIMIT 1')->fetchColumn();
$supplierId = (int)$db->query('SELECT id FROM suppliers ORDER BY id ASC LIMIT 1')->fetchColumn();
$productId = (int)$db->query('SELECT id FROM products ORDER BY id ASC LIMIT 1')->fetchColumn();
$siteId = (int)$db->query('SELECT id FROM site_profiles ORDER BY id ASC LIMIT 1')->fetchColumn();
if ($userId <= 0 || $customerId <= 0 || $supplierId <= 0 || $productId <= 0) {
    fwrite(STDERR, "Missing seed data — abort.\n");
    exit(1);
}
\App\Core\Session::start();
\App\Core\Session::set('user_id', $userId);
\App\Core\Session::set('user_role', 'admin');
\App\Core\Session::set('user_name', 'CLI remediation test');

/** @return array bound_esign deferred blob for Dispatch::advanceStatus */
$dispatchBound = static function (Dispatch $disp, int $dispatchId) use ($db, $userId): array {
    $row = $db->prepare('SELECT * FROM dispatches WHERE id=?');
    $row->execute([$dispatchId]);
    $d = $row->fetch(PDO::FETCH_ASSOC) ?: [];
    $items = $disp->itemsRaw($dispatchId);
    $payload = Dispatch::releaseCanonicalPayload($dispatchId, $d, $items);
    $sigId = (int)$db->query("SELECT id FROM electronic_signatures WHERE user_id={$userId} AND status='active' ORDER BY id ASC LIMIT 1")->fetchColumn();
    if ($sigId <= 0) {
        $db->prepare(
            "INSERT INTO electronic_signatures (user_id, signature_label, signature_hash, purpose, status, created_at)
             VALUES (?,?,?,?, 'active', NOW())"
        )->execute([$userId, 'CLI bind test', password_hash('phrase-atom', PASSWORD_DEFAULT), 'approval']);
        $sigId = (int)$db->lastInsertId();
    }
    return [
        'ok' => true,
        'deferred' => true,
        'signature_id' => $sigId,
        'meaning_code' => 'released',
        'content_hash' => EsignService::hashCanonicalPayload($payload),
        'record_type' => 'dispatch',
        'record_id' => $dispatchId,
        'approval_context' => 'CLI atomicity bind ' . ($d['dispatch_number'] ?? $dispatchId),
        'notes' => '',
    ];
};
// --- Prepare available batch for dispatch release ---
$db->prepare(
    "INSERT INTO stock_batches
      (product_id, batch_number, expiry_date, supplier_id, purchase_date, site_id,
       quantity_received, quantity_available, status, notes, created_by)
     VALUES (?,?,?,?,?,?,0,0,'available',?,?)"
)->execute([
    $productId, 'ATOM-DISP-' . date('YmdHis'), date('Y-m-d', strtotime('+365 days')),
    $supplierId, date('Y-m-d'), $siteId ?: null,
    'Atomic dispatch test', $userId,
]);
$batchId = (int)$db->lastInsertId();
$sb = new \App\Models\StockBatch();
$sb->recordMovement($batchId, 'receipt', 5, 'ATOM-SEED', 'seed', $userId, null, null, [
    'require_site_access' => false,
    'manage_transaction' => true,
]);

// Create draft/ready dispatch
$disp = new Dispatch();
$dispatchId = $disp->create([
    'sales_order_id' => null,
    'customer_id' => $customerId,
    'dispatch_date' => date('Y-m-d'),
    'dispatch_time' => null,
    'picked_by' => $userId,
    'checked_by' => $userId, // same user — release must fail SoD when advancing to dispatched
    'consignment_note' => 'ATOM-TEST',
    'consignment_type' => 'manual',
    'number_of_boxes' => 1,
    'number_of_pallets' => 0,
    'transport_company' => 'Test',
    'driver_name' => 'Driver',
    'driver_company' => null,
    'vehicle_registration' => null,
    'collection_date' => null,
    'collection_reference' => null,
    'logger_details' => null,
    'handover_temperature' => null,
    'temperature_unit' => 'C',
    'seal_condition' => null,
    'signed_by_name' => null,
    'signed_at' => null,
    'status' => 'ready',
    'collection_evidence_file' => null,
    'signed_consignment_file' => null,
    'temperature_evidence_file' => null,
    'notes' => 'atomicity test',
    'site_id' => $siteId ?: null,
], [[
    'sales_order_item_id' => null,
    'product_id' => $productId,
    'product_name' => 'Atom Test Product',
    'batch_id' => $batchId,
    'batch_number' => 'ATOM-DISP',
    'expiry_date' => date('Y-m-d', strtotime('+365 days')),
    'quantity_dispatched' => 2,
    'notes' => null,
]], $userId);

$sod = $disp->advanceStatus($dispatchId, 'dispatched', $userId);
if (!$sod['ok'] && stripos($sod['message'], 'Picked-by') !== false) {
    $pass('dispatch_sod_picked_checked');
} else {
    $fail('dispatch_sod_picked_checked', json_encode($sod));
}

// Fix SoD: set different checked_by (mandatory dual control)
$otherUser = (int)$db->query("SELECT id FROM users WHERE id<>{$userId} ORDER BY id ASC LIMIT 1")->fetchColumn();
if ($otherUser <= 0) {
    $db->prepare("INSERT INTO users (name,email,password,role,status) VALUES (?,?,?,?,'active')")
        ->execute(['Checker User', 'checker-atom@pharma.test', password_hash('TempLogin!2026', PASSWORD_BCRYPT), 'warehouse']);
    $otherUser = (int)$db->lastInsertId();
}
$db->prepare('UPDATE dispatches SET picked_by=?, checked_by=? WHERE id=?')->execute([$userId, $otherUser, $dispatchId]);

// Overdraw attempt: ask for more than available after reducing available
$db->prepare('UPDATE stock_batches SET quantity_available=1 WHERE id=?')->execute([$batchId]);
// also need movements consistent? leave drift for this negative path; ledger uses FOR UPDATE on available
$over = $disp->advanceStatus($dispatchId, 'dispatched', $userId, ['bound_esign' => $dispatchBound($disp, $dispatchId)]);
$statusAfter = (string)$db->query("SELECT status FROM dispatches WHERE id={$dispatchId}")->fetchColumn();
$movAfter = (int)$db->query(
    "SELECT COUNT(*) FROM stock_batch_movements WHERE reference=(SELECT dispatch_number FROM dispatches WHERE id={$dispatchId}) AND movement_type='sale' AND status='active'"
)->fetchColumn();
if (!$over['ok'] && $statusAfter === 'ready' && $movAfter === 0) {
    $pass('dispatch_overdraw_rolls_back_status');
} else {
    $fail('dispatch_overdraw_rolls_back_status', json_encode(['res' => $over, 'status' => $statusAfter, 'mov' => $movAfter]));
}

// Restore qty and release successfully
$db->prepare('UPDATE stock_batches SET quantity_available=5 WHERE id=?')->execute([$batchId]);
$ok = $disp->advanceStatus($dispatchId, 'dispatched', $userId, ['bound_esign' => $dispatchBound($disp, $dispatchId)]);
$statusOk = (string)$db->query("SELECT status FROM dispatches WHERE id={$dispatchId}")->fetchColumn();
$qtyOk = (float)$db->query("SELECT quantity_available FROM stock_batches WHERE id={$batchId}")->fetchColumn();
$movOk = (int)$db->query(
    "SELECT COUNT(*) FROM stock_batch_movements WHERE reference=(SELECT dispatch_number FROM dispatches WHERE id={$dispatchId}) AND movement_type='sale' AND COALESCE(status,'active')='active'"
)->fetchColumn();
if ($ok['ok'] && $statusOk === 'dispatched' && abs($qtyOk - 3.0) < 0.001 && $movOk === 1) {
    $pass('dispatch_release_status_after_stock');
} else {
    $fail('dispatch_release_status_after_stock', json_encode(['res' => $ok, 'status' => $statusOk, 'qty' => $qtyOk, 'mov' => $movOk]));
}

// Idempotent re-advance blocked (already dispatched)
$again = $disp->advanceStatus($dispatchId, 'dispatched', $userId);
if (!$again['ok']) {
    $pass('dispatch_cannot_re_release');
} else {
    $fail('dispatch_cannot_re_release', json_encode($again));
}

$prId = (int)$db->query("SELECT id FROM purchase_requests WHERE status IN ('draft','ordered','part_received') ORDER BY id DESC LIMIT 1")->fetchColumn();
$prSupplier = (int)$db->query("SELECT supplier_id FROM purchase_requests WHERE id={$prId}")->fetchColumn();
if ($prId <= 0) {
    fwrite(STDERR, "No open purchase request — abort GRN tests.\n");
    exit(1);
}
if ($prSupplier > 0) {
    $supplierId = $prSupplier;
}

// --- GRN forced failure rolls back ---
$grn = new GoodsReceiving();
$grnId = $grn->create([
    'purchase_request_id' => $prId,
    'supplier_id' => $supplierId,
    'received_date' => date('Y-m-d'),
    'received_by' => $userId,
    'supplier_invoice_reference' => 'ATOM-GRN',
    'status' => 'draft',
    'discrepancy_notes' => null,
    'notes' => 'atomicity',
    'site_id' => $siteId ?: null,
], [[
    'purchase_request_item_id' => null,
    'product_id' => $productId,
    'product_name' => 'GRN Atom Product',
    'batch_number' => 'ATOM-GRN-' . date('His'),
    'expiry_date' => date('Y-m-d', strtotime('+200 days')),
    'quantity_ordered' => 4,
    'quantity_received' => 4,
    'quantity_accepted' => 4,
    'quantity_rejected' => 0,
    'rejection_reason' => null,
    'storage_location' => 'TEST',
    'notes' => null,
]], $userId);

// Advance draft -> inspected first if required by transitions
$toInspect = $grn->advanceStatus($grnId, 'inspected', $userId);
// inspected creates stock in new logic! TRANSITIONS draft->inspected creates stock. That means inspected is stock path.
// So create a fresh GRN and poison product before inspect/accept.

if ($toInspect['ok']) {
    $pass('grn_draft_to_inspected_stocked');
    $batchCnt = (int)$db->query("SELECT COUNT(*) FROM stock_batches WHERE goods_receiving_id={$grnId} AND status<>'void'")->fetchColumn();
    if ($batchCnt === 1) {
        $pass('grn_inspected_has_batch');
    } else {
        $fail('grn_inspected_has_batch', "count={$batchCnt}");
    }
} else {
    $fail('grn_draft_to_inspected_stocked', json_encode($toInspect));
}

// New GRN for rollback: corrupt product_id after insert
$grnId2 = $grn->create([
    'purchase_request_id' => $prId,
    'supplier_id' => $supplierId,
    'received_date' => date('Y-m-d'),
    'received_by' => $userId,
    'supplier_invoice_reference' => 'ATOM-GRN-FAIL',
    'status' => 'draft',
    'discrepancy_notes' => null,
    'notes' => 'fail path',
    'site_id' => $siteId ?: null,
], [[
    'purchase_request_item_id' => null,
    'product_id' => $productId,
    'product_name' => 'Will Fail',
    'batch_number' => 'ATOM-FAIL-' . date('His'),
    'expiry_date' => date('Y-m-d', strtotime('+200 days')),
    'quantity_ordered' => 2,
    'quantity_received' => 2,
    'quantity_accepted' => 2,
    'quantity_rejected' => 0,
    'rejection_reason' => null,
    'storage_location' => 'TEST',
    'notes' => null,
]], $userId);
$db->prepare('UPDATE goods_receiving_items SET product_id=NULL WHERE goods_receiving_id=?')->execute([$grnId2]);
$beforeBatches = (int)$db->query('SELECT COUNT(*) FROM stock_batches')->fetchColumn();
$failRes = $grn->advanceStatus($grnId2, 'inspected', $userId);
$afterBatches = (int)$db->query('SELECT COUNT(*) FROM stock_batches')->fetchColumn();
$status2 = (string)$db->query("SELECT status FROM goods_receivings WHERE id={$grnId2}")->fetchColumn();
if (!$failRes['ok'] && $status2 === 'draft' && $afterBatches === $beforeBatches && stripos($failRes['message'], 'product') !== false) {
    $pass('grn_failed_line_rolls_back');
} else {
    $fail('grn_failed_line_rolls_back', json_encode(['res' => $failRes, 'status' => $status2, 'before' => $beforeBatches, 'after' => $afterBatches]));
}

// Quarantined batch cannot be used on new dispatch
$db->prepare("UPDATE stock_batches SET status='quarantined' WHERE id=?")->execute([$batchId]);
// new ready dispatch against quarantined batch
$dispatchId2 = $disp->create([
    'sales_order_id' => null,
    'customer_id' => $customerId,
    'dispatch_date' => date('Y-m-d'),
    'dispatch_time' => null,
    'picked_by' => $userId,
    'checked_by' => $otherUser,
    'status' => 'ready',
    'consignment_note' => 'Q-BLOCK',
    'consignment_type' => 'manual',
    'number_of_boxes' => 1,
    'number_of_pallets' => 0,
    'transport_company' => 'Test',
    'driver_name' => 'Driver',
    'driver_company' => null,
    'vehicle_registration' => null,
    'collection_date' => null,
    'collection_reference' => null,
    'logger_details' => null,
    'handover_temperature' => null,
    'temperature_unit' => 'C',
    'seal_condition' => null,
    'signed_by_name' => null,
    'signed_at' => null,
    'status' => 'ready',
    'collection_evidence_file' => null,
    'signed_consignment_file' => null,
    'temperature_evidence_file' => null,
    'notes' => 'quarantine block',
    'site_id' => $siteId ?: null,
], [[
    'sales_order_item_id' => null,
    'product_id' => $productId,
    'product_name' => 'Q',
    'batch_id' => $batchId,
    'batch_number' => 'Q',
    'expiry_date' => date('Y-m-d', strtotime('+365 days')),
    'quantity_dispatched' => 1,
    'notes' => null,
]], $userId);
$boundQ = $dispatchBound($disp, (int)$dispatchId2);
$qBlock = $disp->advanceStatus((int)$dispatchId2, 'dispatched', $userId, ['bound_esign' => $boundQ]);
$stQ = (string)$db->query("SELECT status FROM dispatches WHERE id={$dispatchId2}")->fetchColumn();
if (!$qBlock['ok'] && $stQ === 'ready' && (stripos($qBlock['message'], 'available') !== false || stripos($qBlock['message'], 'quarantine') !== false)) {
    $pass('dispatch_quarantine_block_no_status');
} else {
    $fail('dispatch_quarantine_block_no_status', json_encode(['res' => $qBlock, 'status' => $stQ, 'bound_ok' => $boundQ['ok'] ?? null, 'id2' => $dispatchId2]));
}

echo $failures === 0 ? "\nALL DISPATCH/GRN ATOMICITY TESTS PASSED\n" : "\n{$failures} FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
