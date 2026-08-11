<?php
/**
 * Phase 1.11 / 1.12 — Trade conditions + concurrency (serial locked stock).
 * Run: php scripts/tests/phase16_trade_concurrency_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
require_once $root . '/app/bootstrap.php';

use App\Core\Database;
use App\Core\Session;
use App\Models\StockBatch;
use App\Services\TradeGateService;

$db = Database::connection();
$failures = 0;
$pass = static function (string $n): void { echo "PASS  {$n}\n"; };
$fail = static function (string $n, string $why) use (&$failures): void {
    echo "FAIL  {$n}: {$why}\n";
    $failures++;
};

Session::start();
$userId = (int)$db->query('SELECT id FROM users ORDER BY id ASC LIMIT 1')->fetchColumn();
Session::set('user_id', $userId);
Session::set('user_role', 'admin');

$customerId = (int)$db->query('SELECT id FROM customers ORDER BY id ASC LIMIT 1')->fetchColumn();
$hasTpc = false;
try {
    $db->query('SELECT 1 FROM trade_partner_conditions LIMIT 1');
    $hasTpc = true;
} catch (Throwable $e) {
}

if (!$hasTpc) {
    $fail('trade_partner_conditions table', 'run migration 287');
} else {
    $pass('trade_partner_conditions table');
    // Clear prior test rows
    $db->prepare("DELETE FROM trade_partner_conditions WHERE notes='phase16-test'")->execute();
    // Insert restrictive active condition for a non-matching site
    $db->prepare(
        "INSERT INTO trade_partner_conditions
          (party_type, party_id, permitted_site_id, max_value, status, notes)
         VALUES ('customer', ?, 999999, 1.00, 'active', 'phase16-test')"
    )->execute([$customerId]);
    $err = TradeGateService::evaluatePartnerConditions('customer', $customerId, [
        'site_id' => 1,
        'order_value' => 5000.0,
    ]);
    if ($err !== null) {
        $pass('evaluatePartnerConditions blocks mismatched site/value');
    } else {
        $fail('evaluatePartnerConditions blocks mismatched site/value', 'expected block');
    }
    $db->prepare("DELETE FROM trade_partner_conditions WHERE notes='phase16-test'")->execute();
    $ok = TradeGateService::evaluatePartnerConditions('customer', $customerId, ['site_id' => 1]);
    if ($ok === null) {
        $pass('evaluatePartnerConditions allows when no rows');
    } else {
        $fail('evaluatePartnerConditions allows when no rows', (string)$ok);
    }
}

// Concurrency: overdraw under FOR UPDATE (serial nested attempts must not go negative)
$productId = (int)$db->query('SELECT id FROM products ORDER BY id ASC LIMIT 1')->fetchColumn();
$supplierId = (int)$db->query('SELECT id FROM suppliers ORDER BY id ASC LIMIT 1')->fetchColumn();
$siteId = (int)$db->query('SELECT id FROM site_profiles ORDER BY id ASC LIMIT 1')->fetchColumn();
$db->prepare(
    "INSERT INTO stock_batches
      (product_id, batch_number, expiry_date, supplier_id, purchase_date, site_id,
       quantity_received, quantity_available, status, notes, created_by)
     VALUES (?,?,?,?,?,?,0,0,'available',?,?)"
)->execute([
    $productId, 'CONC-' . date('YmdHis'), date('Y-m-d', strtotime('+200 days')),
    $supplierId, date('Y-m-d'), $siteId ?: null, 'phase16 conc', $userId,
]);
$batchId = (int)$db->lastInsertId();
$sb = new StockBatch();
$sb->recordMovement($batchId, 'receipt', 5, 'CONC-SEED', 'seed', $userId, null, null, [
    'require_site_access' => false,
]);

$r1Ok = true;
try {
    $sb->recordMovement($batchId, 'sale', -4, 'CONC-A', 'sale A', $userId, null, null, [
        'require_site_access' => false,
    ]);
} catch (Throwable $e) {
    $r1Ok = false;
}
$r2Ok = true;
try {
    $sb->recordMovement($batchId, 'sale', -4, 'CONC-B', 'sale B', $userId, null, null, [
        'require_site_access' => false,
    ]);
} catch (Throwable $e) {
    $r2Ok = false;
}
$avail = (float)$db->query("SELECT quantity_available FROM stock_batches WHERE id={$batchId}")->fetchColumn();
if ($r1Ok && !$r2Ok && $avail >= 0 && $avail <= 1.0001) {
    $pass('serial concurrency blocks second overdraw (qty=' . $avail . ')');
} else {
    $fail(
        'serial concurrency blocks second overdraw',
        'r1Ok=' . ($r1Ok ? '1' : '0') . ' r2Ok=' . ($r2Ok ? '1' : '0') . ' avail=' . $avail
    );
}

// No CREATE TABLE in TradeGateService source
$src = (string)file_get_contents($root . '/app/Services/TradeGateService.php');
if (stripos($src, 'CREATE TABLE') === false) {
    $pass('TradeGateService has no runtime CREATE TABLE');
} else {
    $fail('TradeGateService has no runtime CREATE TABLE', 'CREATE TABLE found');
}

echo $failures === 0 ? "\nALL PASSED\n" : "\n{$failures} FAILED\n";
exit($failures === 0 ? 0 : 1);
