<?php
/**
 * Foundation Item 1 — SoftLifecycle void transaction + audit atomicity.
 * Run: php scripts/tests/softlifecycle_void_atomicity_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
require_once $root . '/app/bootstrap.php';

use App\Core\Database;
use App\Core\Session;
use App\Services\SoftLifecycle;

$failures = 0;
$pass = static function (string $n): void {
    echo "PASS  {$n}\n";
};
$fail = static function (string $n, string $why) use (&$failures): void {
    echo "FAIL  {$n}: {$why}\n";
    $failures++;
};

$stableOwnedFailureMessage = 'Unable to complete the lifecycle transition. No changes were saved.';

// --- 0a. setTestHooks rejected when AARJAY_TEST_MODE is absent ---
if (defined('AARJAY_TEST_MODE')) {
    $fail('set_test_hooks_rejected_when_constant_absent', 'AARJAY_TEST_MODE was already defined before this suite');
} else {
    $rejectedAbsent = false;
    try {
        SoftLifecycle::setTestHooks(static function (): void {
        }, null);
    } catch (LogicException $e) {
        $rejectedAbsent = true;
    }
    if ($rejectedAbsent) {
        $pass('set_test_hooks_rejected_when_constant_absent');
    } else {
        $fail('set_test_hooks_rejected_when_constant_absent', 'expected LogicException when AARJAY_TEST_MODE is undefined');
    }
}

// --- 0b. setTestHooks rejected when AARJAY_TEST_MODE === false (isolated process) ---
$cmdFalse = escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg(
    'require ' . var_export($root . '/app/bootstrap.php', true) . ';'
    . 'define(\'AARJAY_TEST_MODE\', false);'
    . 'try {'
    . '  App\\Services\\SoftLifecycle::setTestHooks(null, null);'
    . '  fwrite(STDERR, "unexpected success\n");'
    . '  exit(2);'
    . '} catch (LogicException $e) {'
    . '  echo "rejected\n";'
    . '  exit(0);'
    . '}'
);
exec($cmdFalse, $outFalse, $codeFalse);
if ($codeFalse === 0 && isset($outFalse[0]) && trim($outFalse[0]) === 'rejected') {
    $pass('set_test_hooks_rejected_when_constant_false');
} else {
    $fail(
        'set_test_hooks_rejected_when_constant_false',
        'exit=' . $codeFalse . ' out=' . json_encode($outFalse)
    );
}

// Explicit test-only constant — defined only in this CLI harness (not request/config/env).
define('AARJAY_TEST_MODE', true);

$db = Database::connection();

$userId = (int)$db->query('SELECT id FROM users ORDER BY id ASC LIMIT 1')->fetchColumn();
$productId = (int)$db->query('SELECT id FROM products ORDER BY id ASC LIMIT 1')->fetchColumn();
$supplierId = (int)$db->query('SELECT id FROM suppliers ORDER BY id ASC LIMIT 1')->fetchColumn();
if ($userId <= 0) {
    fwrite(STDERR, "Missing users — abort.\n");
    exit(1);
}
if ($productId <= 0) {
    $db->exec("INSERT INTO products (name, sku, status, created_by) VALUES ('SL-ATOM Product', 'SL-ATOM-SKU', 'active', {$userId})");
    $productId = (int)$db->lastInsertId();
}
if ($supplierId <= 0) {
    $db->exec(
        "INSERT INTO suppliers (company_name, contact_name, email, city, postcode, country, status)
         VALUES ('SL-ATOM Supplier', 'Tester', 'sl-atom@example.local', 'London', 'E1 1AA', 'United Kingdom', 'active')"
    );
    $supplierId = (int)$db->lastInsertId();
}

Session::start();
Session::set('user_id', $userId);
Session::set('user_role', 'admin');
Session::set('user_name', 'CLI SoftLifecycle atomicity');

$stamp = date('YmdHis');

$makeBatch = static function (string $tag) use ($db, $productId, $supplierId, $userId, $stamp): int {
    $db->prepare(
        "INSERT INTO stock_batches
          (product_id, batch_number, expiry_date, supplier_id, purchase_date,
           quantity_received, quantity_available, status, notes, created_by)
         VALUES (?,?,?,?,?, 5, 5, 'available', ?, ?)"
    )->execute([
        $productId,
        'SL-ATOM-' . $tag . '-' . $stamp,
        date('Y-m-d', strtotime('+365 days')),
        $supplierId,
        date('Y-m-d'),
        'SoftLifecycle atomicity ' . $tag,
        $userId,
    ]);
    return (int)$db->lastInsertId();
};

$snapshot = static function (int $batchId) use ($db): array {
    $st = $db->prepare('SELECT status, COALESCE(void_reason,\'\') AS void_reason FROM stock_batches WHERE id=?');
    $st->execute([$batchId]);
    $row = $st->fetch(PDO::FETCH_ASSOC) ?: [];
    $lc = (int)$db->query(
        "SELECT COUNT(*) FROM record_lifecycle_events
         WHERE record_type='stock_batch' AND record_id={$batchId} AND action='void'"
    )->fetchColumn();
    $al = (int)$db->query(
        "SELECT COUNT(*) FROM activity_log
         WHERE action='VOID' AND record_type='stock_batch' AND record_id={$batchId}"
    )->fetchColumn();
    return [
        'status' => (string)($row['status'] ?? ''),
        'void_reason' => (string)($row['void_reason'] ?? ''),
        'lifecycle' => $lc,
        'audit' => $al,
    ];
};

$cleanupHooks = static function (): void {
    SoftLifecycle::setTestHooks(null, null);
};

// --- 1. Successful owned void ---
$cleanupHooks();
$okId = $makeBatch('ok');
$beforeOk = $snapshot($okId);
$okRes = SoftLifecycle::void(
    'stock_batches',
    $okId,
    'CLI SoftLifecycle success void',
    'Batch/Stock',
    'stock_batch',
    'SL-ATOM-ok'
);
$afterOk = $snapshot($okId);
if (
    !empty($okRes['ok'])
    && $beforeOk['status'] === 'available'
    && $afterOk['status'] === 'void'
    && $afterOk['void_reason'] !== ''
    && $afterOk['lifecycle'] === $beforeOk['lifecycle'] + 1
    && $afterOk['audit'] === $beforeOk['audit'] + 1
    && !$db->inTransaction()
) {
    $pass('owned_void_success_atomic');
} else {
    $fail('owned_void_success_atomic', json_encode(['res' => $okRes, 'before' => $beforeOk, 'after' => $afterOk]));
}

// --- 2. Forced lifecycle failure (owned TX) — controlled failure, no mutation ---
$cleanupHooks();
$lcFailId = $makeBatch('lcfail');
$beforeLc = $snapshot($lcFailId);
SoftLifecycle::setTestHooks(static function (): void {
    throw new RuntimeException('Forced lifecycle write failure');
}, null);
$lcRes = SoftLifecycle::void(
    'stock_batches',
    $lcFailId,
    'CLI SoftLifecycle lifecycle fail',
    'Batch/Stock',
    'stock_batch',
    'SL-ATOM-lcfail'
);
$afterLc = $snapshot($lcFailId);
$cleanupHooks();
$lcMsg = (string)($lcRes['message'] ?? '');
if (
    empty($lcRes['ok'])
    && $lcMsg === $stableOwnedFailureMessage
    && stripos($lcMsg, 'Forced') === false
    && stripos($lcMsg, 'stock_batches') === false
    && $afterLc === $beforeLc
    && !$db->inTransaction()
) {
    $pass('owned_lifecycle_failure_rolls_back');
} else {
    $fail('owned_lifecycle_failure_rolls_back', json_encode(['res' => $lcRes, 'before' => $beforeLc, 'after' => $afterLc]));
}

// --- 3. Forced audit failure (owned TX) — controlled failure, no mutation ---
$cleanupHooks();
$auFailId = $makeBatch('aufail');
$beforeAu = $snapshot($auFailId);
SoftLifecycle::setTestHooks(null, static function (): void {
    throw new RuntimeException('Forced audit write failure');
});
$auRes = SoftLifecycle::void(
    'stock_batches',
    $auFailId,
    'CLI SoftLifecycle audit fail',
    'Batch/Stock',
    'stock_batch',
    'SL-ATOM-aufail'
);
$afterAu = $snapshot($auFailId);
$cleanupHooks();
$auMsg = (string)($auRes['message'] ?? '');
if (
    empty($auRes['ok'])
    && $auMsg === $stableOwnedFailureMessage
    && stripos($auMsg, 'Forced') === false
    && stripos($auMsg, 'stock_batches') === false
    && $afterAu === $beforeAu
    && !$db->inTransaction()
) {
    $pass('owned_audit_failure_rolls_back');
} else {
    $fail('owned_audit_failure_rolls_back', json_encode(['res' => $auRes, 'before' => $beforeAu, 'after' => $afterAu]));
}

// --- 4. Nested TX: success remains pending until caller commits ---
$cleanupHooks();
$nestOkId = $makeBatch('nestok');
$beforeNestOk = $snapshot($nestOkId);
$db->beginTransaction();
$nestOkRes = SoftLifecycle::void(
    'stock_batches',
    $nestOkId,
    'CLI SoftLifecycle nested success',
    'Batch/Stock',
    'stock_batch',
    'SL-ATOM-nestok'
);
$stillInTx = $db->inTransaction();
// Uncommitted visibility: within same connection the row looks void, but outer TX still open.
$midSnap = $snapshot($nestOkId);
$db->rollBack();
$afterNestRollback = $snapshot($nestOkId);
if (
    !empty($nestOkRes['ok'])
    && $stillInTx === true
    && $midSnap['status'] === 'void'
    && $afterNestRollback === $beforeNestOk
    && !$db->inTransaction()
) {
    $pass('nested_success_pending_until_caller_commits');
} else {
    $fail('nested_success_pending_until_caller_commits', json_encode([
        'res' => $nestOkRes,
        'still_in_tx' => $stillInTx,
        'mid' => $midSnap,
        'before' => $beforeNestOk,
        'after_rollback' => $afterNestRollback,
    ]));
}

// Prove SoftLifecycle does not commit outer TX on success (caller commit path)
$cleanupHooks();
$nestCommitId = $makeBatch('nestcommit');
$db->beginTransaction();
$nestCommitRes = SoftLifecycle::void(
    'stock_batches',
    $nestCommitId,
    'CLI SoftLifecycle nested commit by caller',
    'Batch/Stock',
    'stock_batch',
    'SL-ATOM-nestcommit'
);
$outerStillOpen = $db->inTransaction();
$db->commit();
$afterCallerCommit = $snapshot($nestCommitId);
if (
    !empty($nestCommitRes['ok'])
    && $outerStillOpen === true
    && $afterCallerCommit['status'] === 'void'
    && $afterCallerCommit['lifecycle'] >= 1
    && $afterCallerCommit['audit'] >= 1
    && !$db->inTransaction()
) {
    $pass('nested_success_outer_not_committed_by_softlifecycle');
} else {
    $fail('nested_success_outer_not_committed_by_softlifecycle', json_encode([
        'res' => $nestCommitRes,
        'outer_still_open' => $outerStillOpen,
        'after' => $afterCallerCommit,
    ]));
}

// --- 5. Nested TX: forced lifecycle failure propagates; caller rollback leaves all unchanged ---
$cleanupHooks();
$nestLcId = $makeBatch('nestlc');
$beforeNestLc = $snapshot($nestLcId);
// Simulate a prior stock change inside the caller TX that must also roll back.
$db->beginTransaction();
$db->prepare('UPDATE stock_batches SET quantity_available = quantity_available - 1 WHERE id = ?')->execute([$nestLcId]);
$qtyDuring = (float)$db->query("SELECT quantity_available FROM stock_batches WHERE id={$nestLcId}")->fetchColumn();
SoftLifecycle::setTestHooks(static function (): void {
    throw new RuntimeException('Forced nested lifecycle failure');
}, null);
$threwLc = false;
$thrownLcMsg = '';
try {
    SoftLifecycle::void(
        'stock_batches',
        $nestLcId,
        'CLI SoftLifecycle nested lifecycle fail',
        'Batch/Stock',
        'stock_batch',
        'SL-ATOM-nestlc'
    );
} catch (Throwable $e) {
    $threwLc = true;
    $thrownLcMsg = $e->getMessage();
}
$outerOpenAfterLcFail = $db->inTransaction();
$db->rollBack();
$cleanupHooks();
$afterNestLc = $snapshot($nestLcId);
$qtyAfter = (float)$db->query("SELECT quantity_available FROM stock_batches WHERE id={$nestLcId}")->fetchColumn();
if (
    $threwLc
    && stripos($thrownLcMsg, 'Forced nested lifecycle') !== false
    && $outerOpenAfterLcFail === true
    && abs($qtyDuring - 4.0) < 0.00001
    && abs($qtyAfter - 5.0) < 0.00001
    && $afterNestLc === $beforeNestLc
    && !$db->inTransaction()
) {
    $pass('nested_lifecycle_failure_propagates_and_caller_rollback_restores');
} else {
    $fail('nested_lifecycle_failure_propagates_and_caller_rollback_restores', json_encode([
        'threw' => $threwLc,
        'msg' => $thrownLcMsg,
        'outer_open' => $outerOpenAfterLcFail,
        'qty_during' => $qtyDuring,
        'qty_after' => $qtyAfter,
        'before' => $beforeNestLc,
        'after' => $afterNestLc,
    ]));
}

// --- 6. Nested TX: forced audit failure propagates; caller rollback restores ---
$cleanupHooks();
$nestAuId = $makeBatch('nestau');
$beforeNestAu = $snapshot($nestAuId);
$db->beginTransaction();
$db->prepare('UPDATE stock_batches SET quantity_available = quantity_available - 1 WHERE id = ?')->execute([$nestAuId]);
SoftLifecycle::setTestHooks(null, static function (): void {
    throw new RuntimeException('Forced nested audit failure');
});
$threwAu = false;
$thrownAuMsg = '';
try {
    SoftLifecycle::void(
        'stock_batches',
        $nestAuId,
        'CLI SoftLifecycle nested audit fail',
        'Batch/Stock',
        'stock_batch',
        'SL-ATOM-nestau'
    );
} catch (Throwable $e) {
    $threwAu = true;
    $thrownAuMsg = $e->getMessage();
}
$outerOpenAfterAuFail = $db->inTransaction();
$db->rollBack();
$cleanupHooks();
$afterNestAu = $snapshot($nestAuId);
$qtyAuAfter = (float)$db->query("SELECT quantity_available FROM stock_batches WHERE id={$nestAuId}")->fetchColumn();
if (
    $threwAu
    && stripos($thrownAuMsg, 'Forced nested audit') !== false
    && $outerOpenAfterAuFail === true
    && abs($qtyAuAfter - 5.0) < 0.00001
    && $afterNestAu === $beforeNestAu
    && !$db->inTransaction()
) {
    $pass('nested_audit_failure_propagates_and_caller_rollback_restores');
} else {
    $fail('nested_audit_failure_propagates_and_caller_rollback_restores', json_encode([
        'threw' => $threwAu,
        'msg' => $thrownAuMsg,
        'outer_open' => $outerOpenAfterAuFail,
        'qty_after' => $qtyAuAfter,
        'before' => $beforeNestAu,
        'after' => $afterNestAu,
    ]));
}

$cleanupHooks();

echo $failures === 0
    ? "\nALL SOFTLIFECYCLE VOID ATOMICITY TESTS PASSED\n"
    : "\n{$failures} FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
