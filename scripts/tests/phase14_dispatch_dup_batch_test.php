<?php
/**
 * Phase 1.4 — Dispatch duplicate-batch aggregation.
 * Run: php scripts/tests/phase14_dispatch_dup_batch_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
require_once $root . '/app/bootstrap.php';

use App\Core\Database;
use App\Core\Session;
use App\Models\Dispatch;
use App\Models\StockBatch;
use App\Services\EsignService;

$db = Database::connection();
$failures = 0;
$pass = static function (string $n): void { echo "PASS  {$n}\n"; };
$fail = static function (string $n, string $why) use (&$failures): void {
    echo "FAIL  {$n}: {$why}\n";
    $failures++;
};

Session::start();
$userId = (int)$db->query('SELECT id FROM users ORDER BY id ASC LIMIT 1')->fetchColumn();
$otherUser = (int)$db->query("SELECT id FROM users WHERE id<>{$userId} ORDER BY id ASC LIMIT 1")->fetchColumn();
if ($otherUser <= 0) {
    $db->prepare("INSERT INTO users (name,email,password,role,status) VALUES (?,?,?,?,'active')")
        ->execute(['Dup Checker', 'dup-check@pharma.test', password_hash('TempLogin!2026', PASSWORD_BCRYPT), 'warehouse']);
    $otherUser = (int)$db->lastInsertId();
}
$customerId = (int)$db->query('SELECT id FROM customers ORDER BY id ASC LIMIT 1')->fetchColumn();
$productId = (int)$db->query('SELECT id FROM products ORDER BY id ASC LIMIT 1')->fetchColumn();
$supplierId = (int)$db->query('SELECT id FROM suppliers ORDER BY id ASC LIMIT 1')->fetchColumn();
$siteId = (int)$db->query('SELECT id FROM site_profiles ORDER BY id ASC LIMIT 1')->fetchColumn();
Session::set('user_id', $userId);
Session::set('user_role', 'admin');

$db->prepare(
    "INSERT INTO stock_batches
      (product_id, batch_number, expiry_date, supplier_id, purchase_date, site_id,
       quantity_received, quantity_available, status, notes, created_by)
     VALUES (?,?,?,?,?,?,0,0,'available',?,?)"
)->execute([
    $productId, 'DUP-BATCH-' . date('YmdHis'), date('Y-m-d', strtotime('+300 days')),
    $supplierId, date('Y-m-d'), $siteId ?: null,
    'dup batch test', $userId,
]);
$batchId = (int)$db->lastInsertId();
$sb = new StockBatch();
$sb->recordMovement($batchId, 'receipt', 10, 'DUP-SEED', 'seed', $userId, null, null, [
    'require_site_access' => false,
]);

$disp = new Dispatch();
$dispatchId = $disp->create([
    'sales_order_id' => null,
    'customer_id' => $customerId,
    'dispatch_date' => date('Y-m-d'),
    'picked_by' => $userId,
    'checked_by' => $otherUser,
    'consignment_note' => 'DUP-TEST',
    'consignment_type' => 'manual',
    'number_of_boxes' => 1,
    'number_of_pallets' => 0,
    'transport_company' => 'Test',
    'driver_name' => 'Driver',
    'temperature_unit' => 'C',
    'status' => 'ready',
    'notes' => 'duplicate batch lines',
    'site_id' => $siteId ?: null,
], [
    [
        'product_id' => $productId,
        'product_name' => 'Dup A',
        'batch_id' => $batchId,
        'batch_number' => 'DUP',
        'expiry_date' => date('Y-m-d', strtotime('+300 days')),
        'quantity_dispatched' => 3,
    ],
    [
        'product_id' => $productId,
        'product_name' => 'Dup B',
        'batch_id' => $batchId,
        'batch_number' => 'DUP',
        'expiry_date' => date('Y-m-d', strtotime('+300 days')),
        'quantity_dispatched' => 4,
    ],
], $userId);

$row = $db->prepare('SELECT * FROM dispatches WHERE id=?');
$row->execute([$dispatchId]);
$d = $row->fetch(PDO::FETCH_ASSOC);
$items = $disp->itemsRaw($dispatchId);
$payload = Dispatch::releaseCanonicalPayload($dispatchId, $d, $items);
$sigId = (int)$db->query("SELECT id FROM electronic_signatures WHERE user_id={$userId} AND status='active' ORDER BY id ASC LIMIT 1")->fetchColumn();
if ($sigId <= 0) {
    $db->prepare(
        "INSERT INTO electronic_signatures (user_id, signature_label, signature_hash, purpose, status, created_at)
         VALUES (?,?,?,?, 'active', NOW())"
    )->execute([$userId, 'dup test', password_hash('x', PASSWORD_DEFAULT), 'approval']);
    $sigId = (int)$db->lastInsertId();
}
$bound = [
    'ok' => true,
    'deferred' => true,
    'signature_id' => $sigId,
    'meaning_code' => 'released',
    'content_hash' => EsignService::hashCanonicalPayload($payload),
    'record_type' => 'dispatch',
    'record_id' => $dispatchId,
    'approval_context' => 'dup test',
    'notes' => '',
];

$res = $disp->advanceStatus($dispatchId, 'dispatched', $userId, ['bound_esign' => $bound]);
$qty = (float)$db->query("SELECT quantity_available FROM stock_batches WHERE id={$batchId}")->fetchColumn();
$saleMov = (int)$db->query(
    "SELECT COUNT(*) FROM stock_batch_movements WHERE batch_id={$batchId} AND movement_type='sale' AND COALESCE(status,'active')='active'
     AND reference=(SELECT dispatch_number FROM dispatches WHERE id={$dispatchId})"
)->fetchColumn();
$saleQty = (float)$db->query(
    "SELECT COALESCE(SUM(quantity_change),0) FROM stock_batch_movements WHERE batch_id={$batchId} AND movement_type='sale' AND COALESCE(status,'active')='active'
     AND reference=(SELECT dispatch_number FROM dispatches WHERE id={$dispatchId})"
)->fetchColumn();

if ($res['ok'] && abs($qty - 3.0) < 0.001 && $saleMov === 1 && abs($saleQty + 7.0) < 0.001) {
    $pass('duplicate_lines_aggregate_total_seven');
} else {
    $fail('duplicate_lines_aggregate_total_seven', json_encode([
        'res' => $res, 'qty' => $qty, 'saleMov' => $saleMov, 'saleQty' => $saleQty,
    ]));
}

// Over-request with split lines (6+5=11 > 10 remaining from another batch)
$db->prepare(
    "INSERT INTO stock_batches
      (product_id, batch_number, expiry_date, supplier_id, purchase_date, site_id,
       quantity_received, quantity_available, status, notes, created_by)
     VALUES (?,?,?,?,?,?,0,0,'available',?,?)"
)->execute([
    $productId, 'DUP-OVER-' . date('YmdHis'), date('Y-m-d', strtotime('+300 days')),
    $supplierId, date('Y-m-d'), $siteId ?: null,
    'over', $userId,
]);
$batch2 = (int)$db->lastInsertId();
$sb->recordMovement($batch2, 'receipt', 10, 'DUP-OVER', 'seed', $userId, null, null, [
    'require_site_access' => false,
]);
$dispatchId2 = $disp->create([
    'sales_order_id' => null,
    'customer_id' => $customerId,
    'dispatch_date' => date('Y-m-d'),
    'picked_by' => $userId,
    'checked_by' => $otherUser,
    'consignment_note' => 'DUP-OVER',
    'consignment_type' => 'manual',
    'number_of_boxes' => 1,
    'number_of_pallets' => 0,
    'transport_company' => 'Test',
    'driver_name' => 'Driver',
    'temperature_unit' => 'C',
    'status' => 'ready',
    'notes' => 'over aggregate',
    'site_id' => $siteId ?: null,
], [
    ['product_id' => $productId, 'product_name' => 'O1', 'batch_id' => $batch2, 'batch_number' => 'O',
        'expiry_date' => date('Y-m-d', strtotime('+300 days')), 'quantity_dispatched' => 6],
    ['product_id' => $productId, 'product_name' => 'O2', 'batch_id' => $batch2, 'batch_number' => 'O',
        'expiry_date' => date('Y-m-d', strtotime('+300 days')), 'quantity_dispatched' => 5],
], $userId);
$row2 = $db->prepare('SELECT * FROM dispatches WHERE id=?');
$row2->execute([$dispatchId2]);
$d2 = $row2->fetch(PDO::FETCH_ASSOC);
$items2 = $disp->itemsRaw($dispatchId2);
$bound2 = [
    'ok' => true,
    'deferred' => true,
    'signature_id' => $sigId,
    'meaning_code' => 'released',
    'content_hash' => EsignService::hashCanonicalPayload(Dispatch::releaseCanonicalPayload($dispatchId2, $d2, $items2)),
    'record_type' => 'dispatch',
    'record_id' => $dispatchId2,
    'approval_context' => 'dup over',
    'notes' => '',
];
$over = $disp->advanceStatus($dispatchId2, 'dispatched', $userId, ['bound_esign' => $bound2]);
$st = (string)$db->query("SELECT status FROM dispatches WHERE id={$dispatchId2}")->fetchColumn();
$q2 = (float)$db->query("SELECT quantity_available FROM stock_batches WHERE id={$batch2}")->fetchColumn();
if (!$over['ok'] && $st === 'ready' && abs($q2 - 10.0) < 0.001 && stripos($over['message'], 'insufficient') !== false) {
    $pass('aggregate_overdraw_rejected');
} else {
    $fail('aggregate_overdraw_rejected', json_encode(['res' => $over, 'status' => $st, 'qty' => $q2]));
}

echo $failures === 0 ? "\nALL PASSED\n" : "\n{$failures} FAILED\n";
exit($failures === 0 ? 0 : 1);
