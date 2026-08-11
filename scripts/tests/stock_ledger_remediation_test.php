<?php
/**
 * Remediaton §2.2 — Stock ledger acceptance tests (CLI).
 * Run: php scripts/tests/stock_ledger_remediation_test.php
 *
 * Uses a temporary batch cloned from an existing available batch, then voids leftovers where possible.
 * Does not claim production validation — executed unit-level regression only.
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
require_once $root . '/app/bootstrap.php';

use App\Core\Database;
use App\Services\StockLedgerService;

$db = Database::connection();
$ledger = new StockLedgerService($db);
$failures = 0;
$pass = function (string $name) { echo "PASS  {$name}\n"; };
$fail = function (string $name, string $why) use (&$failures) {
    echo "FAIL  {$name}: {$why}\n";
    $failures++;
};

// Pick a source available batch with qty >= 2
$src = $db->query(
    "SELECT * FROM stock_batches WHERE status='available' AND quantity_available >= 2 ORDER BY id ASC LIMIT 1"
)->fetch(PDO::FETCH_ASSOC);
if (!$src) {
    fwrite(STDERR, "SKIP: no available batch with qty>=2 for tests.\n");
    exit(0);
}

$userId = (int)$db->query('SELECT id FROM users ORDER BY id ASC LIMIT 1')->fetchColumn();
if ($userId <= 0) {
    fwrite(STDERR, "No users — abort.\n");
    exit(1);
}
\App\Core\Session::start();
\App\Core\Session::set('user_id', $userId);
\App\Core\Session::set('user_role', 'admin');
\App\Core\Session::set('user_name', 'CLI remediation test');

// Create isolated test batch
$db->prepare(
    "INSERT INTO stock_batches
      (product_id, batch_number, expiry_date, supplier_id, purchase_date, site_id, storage_location,
       quantity_received, quantity_available, status, notes, created_by)
     VALUES (?,?,?,?,?,?,?,?,?,'available',?,?)"
)->execute([
    $src['product_id'],
    'LEDGER-TEST-' . date('YmdHis'),
    date('Y-m-d', strtotime('+400 days')),
    $src['supplier_id'],
    date('Y-m-d'),
    $src['site_id'],
    'LEDGER-TEST',
    10,
    10,
    'Stock ledger remediation test batch',
    $userId,
]);
$batchId = (int)$db->lastInsertId();

// Seed receipt movement so reconciliation can align if needed
$ledger->post([
    'batch_id' => $batchId,
    'movement_type' => 'receipt',
    'quantity_change' => 10,
    'reference' => 'LEDGER-TEST-SEED',
    'notes' => 'Seed',
    'created_by' => $userId,
    'require_site_access' => false,
    'allow_restricted_status' => true,
]);
// After seed receipt, qty would be 20 if starting snapshot was 10 — reset snapshot to ledger truth
$db->prepare('UPDATE stock_batches SET quantity_available=10, quantity_received=10 WHERE id=?')->execute([$batchId]);
// Soft-void the accidental double-count seed? Simpler: wipe movements and set qty 10 with one receipt
$db->prepare("DELETE FROM stock_batch_movements WHERE batch_id=?")->execute([$batchId]);
$ledger->post([
    'batch_id' => $batchId,
    'movement_type' => 'receipt',
    'quantity_change' => 10,
    'reference' => 'LEDGER-TEST-SEED2',
    'notes' => 'Canonical seed receipt',
    'created_by' => $userId,
    'require_site_access' => false,
    'allow_restricted_status' => true,
    'idempotency_key' => 'ledger-test-seed-' . $batchId,
]);
$db->prepare('UPDATE stock_batches SET quantity_available=10 WHERE id=?')->execute([$batchId]);

// --- Test: negative stock rejected ---
try {
    $ledger->post([
        'batch_id' => $batchId,
        'movement_type' => 'sale',
        'quantity_change' => -999,
        'reference' => 'NEG',
        'created_by' => $userId,
        'require_site_access' => false,
    ]);
    $fail('negative_stock_rejected', 'expected exception');
} catch (Throwable $e) {
    if (stripos($e->getMessage(), 'negative') !== false) {
        $pass('negative_stock_rejected');
    } else {
        $fail('negative_stock_rejected', $e->getMessage());
    }
}

$qty = (float)$db->query("SELECT quantity_available FROM stock_batches WHERE id={$batchId}")->fetchColumn();
if (abs($qty - 10.0) < 0.001) {
    $pass('negative_attempt_no_drift');
} else {
    $fail('negative_attempt_no_drift', "qty={$qty}");
}

// --- Test: quarantine blocks sale ---
$db->prepare("UPDATE stock_batches SET status='quarantined' WHERE id=?")->execute([$batchId]);
try {
    $ledger->post([
        'batch_id' => $batchId,
        'movement_type' => 'sale',
        'quantity_change' => -1,
        'reference' => 'Q-BLOCK',
        'created_by' => $userId,
        'require_site_access' => false,
    ]);
    $fail('quarantine_blocks_sale', 'expected exception');
} catch (Throwable $e) {
    $pass('quarantine_blocks_sale');
}
$db->prepare("UPDATE stock_batches SET status='available' WHERE id=?")->execute([$batchId]);

// --- Test: recalled blocks sale ---
$db->prepare("UPDATE stock_batches SET status='recalled' WHERE id=?")->execute([$batchId]);
try {
    $ledger->post([
        'batch_id' => $batchId,
        'movement_type' => 'sale',
        'quantity_change' => -1,
        'created_by' => $userId,
        'require_site_access' => false,
    ]);
    $fail('recall_blocks_sale', 'expected exception');
} catch (Throwable $e) {
    $pass('recall_blocks_sale');
}
$db->prepare("UPDATE stock_batches SET status='available' WHERE id=?")->execute([$batchId]);

// --- Test: expired blocks sale ---
$db->prepare("UPDATE stock_batches SET expiry_date=DATE_SUB(CURDATE(), INTERVAL 1 DAY) WHERE id=?")->execute([$batchId]);
try {
    $ledger->post([
        'batch_id' => $batchId,
        'movement_type' => 'sale',
        'quantity_change' => -1,
        'created_by' => $userId,
        'require_site_access' => false,
    ]);
    $fail('expired_blocks_sale', 'expected exception');
} catch (Throwable $e) {
    $pass('expired_blocks_sale');
}
$db->prepare("UPDATE stock_batches SET expiry_date=DATE_ADD(CURDATE(), INTERVAL 400 DAY) WHERE id=?")->execute([$batchId]);

// --- Test: rollback when forced after insert (simulate by posting then throwing in outer tx) ---
$db->beginTransaction();
try {
    $ledger->post([
        'batch_id' => $batchId,
        'movement_type' => 'sale',
        'quantity_change' => -2,
        'reference' => 'ROLLBACK-DEMO',
        'created_by' => $userId,
        'require_site_access' => false,
        'manage_transaction' => false,
        'idempotency_key' => 'ledger-test-rollback-' . $batchId,
    ]);
    throw new RuntimeException('forced failure after movement');
} catch (Throwable $e) {
    $db->rollBack();
}
$qty = (float)$db->query("SELECT quantity_available FROM stock_batches WHERE id={$batchId}")->fetchColumn();
$movCount = (int)$db->query(
    "SELECT COUNT(*) FROM stock_batch_movements WHERE batch_id={$batchId} AND reference='ROLLBACK-DEMO'"
)->fetchColumn();
if (abs($qty - 10.0) < 0.001 && $movCount === 0) {
    $pass('rollback_after_movement_insert');
} else {
    $fail('rollback_after_movement_insert', "qty={$qty} mov={$movCount}");
}

// --- Test: idempotent replay ---
$r1 = $ledger->post([
    'batch_id' => $batchId,
    'movement_type' => 'sale',
    'quantity_change' => -1,
    'reference' => 'IDEM',
    'created_by' => $userId,
    'require_site_access' => false,
    'idempotency_key' => 'ledger-test-idem-' . $batchId,
]);
$r2 = $ledger->post([
    'batch_id' => $batchId,
    'movement_type' => 'sale',
    'quantity_change' => -1,
    'reference' => 'IDEM',
    'created_by' => $userId,
    'require_site_access' => false,
    'idempotency_key' => 'ledger-test-idem-' . $batchId,
]);
$qty = (float)$db->query("SELECT quantity_available FROM stock_batches WHERE id={$batchId}")->fetchColumn();
if (!empty($r2['idempotent_replay']) && (int)$r1['movement_id'] === (int)$r2['movement_id'] && abs($qty - 9.0) < 0.001) {
    $pass('idempotency_replay');
} else {
    $fail('idempotency_replay', json_encode(['r1' => $r1, 'r2' => $r2, 'qty' => $qty]));
}

// --- Concurrent consumers (serialised via FOR UPDATE) ---
$qBefore = (float)$db->query("SELECT quantity_available FROM stock_batches WHERE id={$batchId}")->fetchColumn();
// Simulate two posts that together would overdraw if not locked correctly
$db->beginTransaction();
$ledger->post([
    'batch_id' => $batchId,
    'movement_type' => 'sale',
    'quantity_change' => -($qBefore - 1),
    'reference' => 'CONC-A',
    'created_by' => $userId,
    'require_site_access' => false,
    'manage_transaction' => false,
]);
$db->commit();
try {
    $ledger->post([
        'batch_id' => $batchId,
        'movement_type' => 'sale',
        'quantity_change' => -5,
        'reference' => 'CONC-B',
        'created_by' => $userId,
        'require_site_access' => false,
    ]);
    $fail('second_overdraw_rejected', 'expected negative rejection');
} catch (Throwable $e) {
    $pass('second_overdraw_rejected');
}
$qty = (float)$db->query("SELECT quantity_available FROM stock_batches WHERE id={$batchId}")->fetchColumn();
if (abs($qty - 1.0) < 0.001) {
    $pass('overdraw_left_one_unit');
} else {
    $fail('overdraw_left_one_unit', "qty={$qty}");
}

// Reconcile (receipt 10 + sales) — note: we reset qty after seed so ledger may drift historically; reconcile this batch loosely
$drift = $ledger->reconcile($batchId);
if (empty($drift)) {
    $pass('reconcile_no_drift');
} else {
    // Accept known test resets: report but mark as warn via fail for visibility
    $fail('reconcile_no_drift', json_encode($drift));
}

// Cleanup: mark test batch void-ish
$db->prepare("UPDATE stock_batches SET status='void', void_reason='ledger remediation test cleanup', quantity_available=0 WHERE id=?")
    ->execute([$batchId]);

echo $failures === 0 ? "\nALL LEDGER TESTS PASSED\n" : "\n{$failures} FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
