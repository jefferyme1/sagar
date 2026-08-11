<?php
/**
 * Phase 1.3 — Universal Stock Ledger (no direct movement INSERTs outside ledger).
 * Run: php scripts/tests/phase13_universal_ledger_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
require_once $root . '/app/bootstrap.php';

use App\Core\Database;
use App\Core\Session;
use App\Models\Recall;
use App\Models\StockBatch;

$db = Database::connection();
$failures = 0;
$pass = static function (string $n): void { echo "PASS  {$n}\n"; };
$fail = static function (string $n, string $why) use (&$failures): void {
    echo "FAIL  {$n}: {$why}\n";
    $failures++;
};

Session::start();
$userId = (int)$db->query('SELECT id FROM users ORDER BY id ASC LIMIT 1')->fetchColumn();
$productId = (int)$db->query('SELECT id FROM products ORDER BY id ASC LIMIT 1')->fetchColumn();
$supplierId = (int)$db->query('SELECT id FROM suppliers ORDER BY id ASC LIMIT 1')->fetchColumn();
$siteId = (int)$db->query('SELECT id FROM site_profiles ORDER BY id ASC LIMIT 1')->fetchColumn();
Session::set('user_id', $userId);
Session::set('user_role', 'rp');

// Static scan: app Models (except StockLedgerService) must not INSERT movements
$rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/app'));
$bypass = [];
foreach ($rii as $f) {
    if (!$f->isFile() || $f->getExtension() !== 'php') {
        continue;
    }
    $path = $f->getPathname();
    if (str_contains($path, 'StockLedgerService.php')) {
        continue;
    }
    $src = file_get_contents($path);
    if (preg_match('/INSERT\s+INTO\s+stock_batch_movements/i', $src)) {
        $bypass[] = str_replace($root . '/', '', $path);
    }
}
if ($bypass === []) {
    $pass('no_direct_movement_inserts_outside_ledger');
} else {
    $fail('no_direct_movement_inserts_outside_ledger', implode(', ', $bypass));
}

// Seed available batch
$db->prepare(
    "INSERT INTO stock_batches
      (product_id, batch_number, expiry_date, supplier_id, purchase_date, site_id,
       quantity_received, quantity_available, status, notes, created_by)
     VALUES (?,?,?,?,?,?,0,0,'available',?,?)"
)->execute([
    $productId, 'LEDGER-UNI-' . date('YmdHis'), date('Y-m-d', strtotime('+400 days')),
    $supplierId, date('Y-m-d'), $siteId ?: null,
    'universal ledger test', $userId,
]);
$batchId = (int)$db->lastInsertId();
$sb = new StockBatch();
$sb->recordMovement($batchId, 'receipt', 10, 'UNI-SEED', 'seed', $userId, null, null, [
    'require_site_access' => false,
]);

// Recall via model private path — use Reflection
$recall = new Recall();
$ref = new ReflectionClass($recall);
$m = $ref->getMethod('markBatchRecalled');
$m->setAccessible(true);
$m->invoke($recall, $batchId, 'REC-TEST-UNI', 'ledger path', $userId);
$status = (string)$db->query("SELECT status FROM stock_batches WHERE id={$batchId}")->fetchColumn();
$mov = (int)$db->query(
    "SELECT COUNT(*) FROM stock_batch_movements WHERE batch_id={$batchId} AND movement_type='recall' AND COALESCE(status,'active')='active'"
)->fetchColumn();
if ($status === 'recalled' && $mov === 1) {
    $pass('recall_via_ledger');
} else {
    $fail('recall_via_ledger', "status={$status} mov={$mov}");
}

// Idempotent recall
$m->invoke($recall, $batchId, 'REC-TEST-UNI', 'ledger path', $userId);
$mov2 = (int)$db->query(
    "SELECT COUNT(*) FROM stock_batch_movements WHERE batch_id={$batchId} AND movement_type='recall' AND COALESCE(status,'active')='active'"
)->fetchColumn();
if ($mov2 === 1) {
    $pass('recall_idempotent');
} else {
    $fail('recall_idempotent', "mov={$mov2}");
}

// Fresh batch → quarantine via DefectiveStock path
$db->prepare(
    "INSERT INTO stock_batches
      (product_id, batch_number, expiry_date, supplier_id, purchase_date, site_id,
       quantity_received, quantity_available, status, notes, created_by)
     VALUES (?,?,?,?,?,?,5,5,'available',?,?)"
)->execute([
    $productId, 'LEDGER-DEF-' . date('YmdHis'), date('Y-m-d', strtotime('+400 days')),
    $supplierId, date('Y-m-d'), $siteId ?: null,
    'defective path', $userId,
]);
$batch2 = (int)$db->lastInsertId();
$def = new \App\Models\DefectiveStock();
$dr = new ReflectionClass($def);
$dq = $dr->getMethod('quarantineBatch');
$dq->setAccessible(true);
$dq->invoke($def, $batch2, 'DEF-UNI', 'damage', $userId);
$st2 = (string)$db->query("SELECT status FROM stock_batches WHERE id={$batch2}")->fetchColumn();
if ($st2 === 'quarantined') {
    $pass('defective_quarantine_via_ledger');
} else {
    $fail('defective_quarantine_via_ledger', $st2);
}

// Write-off from quarantine
$dw = $dr->getMethod('markWriteOff');
$dw->setAccessible(true);
$dw->invoke($def, $batch2, 'DEF-UNI', 'dispose', $userId);
$st3 = (string)$db->query("SELECT status FROM stock_batches WHERE id={$batch2}")->fetchColumn();
if ($st3 === 'damaged') {
    $pass('defective_writeoff_via_ledger');
} else {
    $fail('defective_writeoff_via_ledger', $st3);
}

// Recalled batch cannot sale
try {
    $sb->recordMovement($batchId, 'sale', -1, 'BAD', 'should fail', $userId, null, null, [
        'require_site_access' => false,
    ]);
    $fail('recalled_blocks_sale', 'sale allowed');
} catch (Throwable $e) {
    if (stripos($e->getMessage(), 'available') !== false || stripos($e->getMessage(), 'eligible') !== false || stripos($e->getMessage(), 'recalled') !== false) {
        $pass('recalled_blocks_sale');
    } else {
        $fail('recalled_blocks_sale', $e->getMessage());
    }
}

echo $failures === 0 ? "\nALL PASSED\n" : "\n{$failures} FAILED\n";
exit($failures === 0 ? 0 : 1);
