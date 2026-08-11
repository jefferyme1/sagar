<?php
/**
 * Problem #1 — GRN void must compensate unused linked stock (fail-closed).
 * Run: php scripts/tests/grn_void_stock_compensation_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
require_once $root . '/app/bootstrap.php';

use App\Core\Database;
use App\Models\GoodsReceiving;

$db = Database::connection();
$failures = 0;
$pass = static function (string $n): void {
    echo "PASS  {$n}\n";
};
$fail = static function (string $n, string $why) use (&$failures): void {
    echo "FAIL  {$n}: {$why}\n";
    $failures++;
};

$userId = (int)$db->query('SELECT id FROM users ORDER BY id ASC LIMIT 1')->fetchColumn();
$siteId = (int)$db->query('SELECT id FROM site_profiles ORDER BY id ASC LIMIT 1')->fetchColumn();
if ($userId <= 0) {
    fwrite(STDERR, "Missing users — abort.\n");
    exit(1);
}

$supplierId = (int)$db->query('SELECT id FROM suppliers ORDER BY id ASC LIMIT 1')->fetchColumn();
if ($supplierId <= 0) {
    try {
        $db->prepare(
            "INSERT INTO suppliers (company_name, contact_name, email, city, postcode, country, status)
             VALUES ('VOID-TEST Supplier', 'Void Tester', 'void-test@example.local', 'London', 'SW1A 1AA', 'United Kingdom', 'active')"
        )->execute();
        $supplierId = (int)$db->lastInsertId();
    } catch (Throwable $e) {
        fwrite(STDERR, "Cannot seed supplier: {$e->getMessage()}\n");
        exit(1);
    }
}

$productId = (int)$db->query('SELECT id FROM products ORDER BY id ASC LIMIT 1')->fetchColumn();
if ($productId <= 0) {
    try {
        $db->prepare(
            "INSERT INTO products (name, sku, status, created_by)
             VALUES ('VOID-TEST Product', 'VOID-TEST-SKU', 'active', ?)"
        )->execute([$userId]);
        $productId = (int)$db->lastInsertId();
    } catch (Throwable $e) {
        fwrite(STDERR, "Cannot seed product: {$e->getMessage()}\n");
        exit(1);
    }
}

$prRow = $db->query(
    "SELECT id, supplier_id FROM purchase_requests
     WHERE status IN ('draft','ordered','part_received')
     ORDER BY id DESC LIMIT 1"
)->fetch(PDO::FETCH_ASSOC);
$prId = (int)($prRow['id'] ?? 0);
if ($prId <= 0) {
    try {
        $db->prepare(
            "INSERT INTO purchase_requests
              (request_number, supplier_id, order_method, order_date, status, ordered_by, created_by, site_id)
             VALUES (?,?, 'email', CURDATE(), 'ordered', ?, ?, ?)"
        )->execute(['PR-VT-' . date('ymdHis'), $supplierId, $userId, $userId, $siteId ?: null]);
        $prId = (int)$db->lastInsertId();
        $db->prepare(
            "INSERT INTO purchase_request_items
              (purchase_request_id, product_id, product_name, quantity_ordered, quantity_received, unit_price, line_total)
             VALUES (?,?, 'VOID-TEST Product', 10, 0, 1.00, 10.00)"
        )->execute([$prId, $productId]);
    } catch (Throwable $e) {
        fwrite(STDERR, "Cannot seed purchase request: {$e->getMessage()}\n");
        exit(1);
    }
} elseif ((int)($prRow['supplier_id'] ?? 0) > 0) {
    $supplierId = (int)$prRow['supplier_id'];
}

\App\Core\Session::start();
\App\Core\Session::set('user_id', $userId);
\App\Core\Session::set('user_role', 'admin');
\App\Core\Session::set('user_name', 'CLI GRN void test');

$grn = new GoodsReceiving();
$stamp = date('YmdHis');

$makeDraft = static function (string $tag, string $batchNo) use ($grn, $prId, $supplierId, $productId, $userId, $siteId): int {
    return $grn->create([
        'purchase_request_id' => $prId,
        'supplier_id' => $supplierId,
        'received_date' => date('Y-m-d'),
        'received_by' => $userId,
        'supplier_invoice_reference' => 'VOID-TEST-' . $tag,
        'status' => 'draft',
        'discrepancy_notes' => null,
        'notes' => 'void compensation test ' . $tag,
        'site_id' => $siteId ?: null,
    ], [[
        'purchase_request_item_id' => null,
        'product_id' => $productId,
        'product_name' => 'Void Test Product',
        'batch_number' => $batchNo,
        'expiry_date' => date('Y-m-d', strtotime('+180 days')),
        'quantity_ordered' => 3,
        'quantity_received' => 3,
        'quantity_accepted' => 3,
        'quantity_rejected' => 0,
        'rejection_reason' => null,
        'storage_location' => 'TEST-VOID',
        'notes' => null,
    ]], $userId);
};

$stockToInspected = static function (int $grnId) use ($grn, $userId): array {
    return $grn->advanceStatus($grnId, 'inspected', $userId);
};

// --- 1. Draft void — no batches ---
$draftId = $makeDraft('draft', 'VOID-DRAFT-' . $stamp);
$draftBefore = (int)$db->query(
    "SELECT COUNT(*) FROM stock_batches WHERE goods_receiving_id={$draftId}"
)->fetchColumn();
$draftVoid = $grn->voidWithStockCompensation($draftId, 'CLI draft void — no stock', $userId);
$draftStatus = (string)$db->query("SELECT status FROM goods_receivings WHERE id={$draftId}")->fetchColumn();
$draftAfter = (int)$db->query(
    "SELECT COUNT(*) FROM stock_batches WHERE goods_receiving_id={$draftId}"
)->fetchColumn();
if ($draftVoid['ok'] && $draftStatus === 'void' && $draftBefore === 0 && $draftAfter === 0) {
    $pass('draft_void_no_batches');
} else {
    $fail('draft_void_no_batches', json_encode([
        'res' => $draftVoid, 'status' => $draftStatus, 'before' => $draftBefore, 'after' => $draftAfter,
    ]));
}

// --- 2. Inspected unused stock — compensate ---
$unusedId = $makeDraft('unused', 'VOID-UNUSED-' . $stamp);
$advUnused = $stockToInspected($unusedId);
if (!$advUnused['ok']) {
    $fail('inspected_unused_setup', json_encode($advUnused));
} else {
    $batchId = (int)$db->query(
        "SELECT id FROM stock_batches WHERE goods_receiving_id={$unusedId} AND status<>'void' ORDER BY id DESC LIMIT 1"
    )->fetchColumn();
    $prBefore = $db->prepare('SELECT status, (SELECT COALESCE(SUM(quantity_received),0) FROM purchase_request_items WHERE purchase_request_id=? AND COALESCE(status,\'active\')<>\'void\') AS qty FROM purchase_requests WHERE id=?');
    $prBefore->execute([$prId, $prId]);
    $prSnap = $prBefore->fetch(PDO::FETCH_ASSOC) ?: [];

    $unusedVoid = $grn->voidWithStockCompensation($unusedId, 'CLI unused stock compensation void', $userId);
    $grnStatus = (string)$db->query("SELECT status FROM goods_receivings WHERE id={$unusedId}")->fetchColumn();
    $batchStatus = $batchId > 0
        ? (string)$db->query("SELECT status FROM stock_batches WHERE id={$batchId}")->fetchColumn()
        : '';
    $sellable = (int)$db->query(
        "SELECT COUNT(*) FROM stock_batches WHERE goods_receiving_id={$unusedId} AND status='available'"
    )->fetchColumn();
    $linkedVoided = (int)$db->query(
        "SELECT COUNT(*) FROM stock_batches WHERE goods_receiving_id={$unusedId} AND status='void'"
    )->fetchColumn();
    $voidReason = (string)$db->query(
        "SELECT COALESCE(void_reason,'') FROM goods_receivings WHERE id={$unusedId}"
    )->fetchColumn();

    $lifecycleGrn = (int)$db->query(
        "SELECT COUNT(*) FROM record_lifecycle_events
         WHERE record_type='goods_receiving' AND record_id={$unusedId} AND action='void'"
    )->fetchColumn();
    $lifecycleBatch = $batchId > 0 ? (int)$db->query(
        "SELECT COUNT(*) FROM record_lifecycle_events
         WHERE record_type='stock_batch' AND record_id={$batchId} AND action='void'"
    )->fetchColumn() : 0;

    if (
        $unusedVoid['ok']
        && $grnStatus === 'void'
        && $batchStatus === 'void'
        && $sellable === 0
        && $linkedVoided >= 1
        && $voidReason !== ''
        && $lifecycleGrn >= 1
        && $lifecycleBatch >= 1
    ) {
        $pass('inspected_unused_compensated_void');
    } else {
        $fail('inspected_unused_compensated_void', json_encode([
            'res' => $unusedVoid,
            'grn' => $grnStatus,
            'batch' => $batchStatus,
            'sellable' => $sellable,
            'linked_voided' => $linkedVoided,
            'void_reason' => $voidReason,
            'lc_grn' => $lifecycleGrn,
            'lc_batch' => $lifecycleBatch,
            'pr_before' => $prSnap,
        ]));
    }

    // Trace: voided linked batches still resolvable by goods_receiving_id
    $trace = (int)$db->query(
        "SELECT COUNT(*) FROM stock_batches WHERE goods_receiving_id={$unusedId}"
    )->fetchColumn();
    if ($trace >= 1 && $linkedVoided === $trace) {
        $pass('trace_voided_batches_by_goods_receiving_id');
    } else {
        $fail('trace_voided_batches_by_goods_receiving_id', "trace={$trace} voided={$linkedVoided}");
    }
}

// --- 3. Accepted/inspected after partial use — block ---
$movedId = $makeDraft('moved', 'VOID-MOVED-' . $stamp);
$advMoved = $stockToInspected($movedId);
if (!$advMoved['ok']) {
    $fail('partial_use_setup', json_encode($advMoved));
} else {
    $movedBatchId = (int)$db->query(
        "SELECT id FROM stock_batches WHERE goods_receiving_id={$movedId} AND status='available' ORDER BY id DESC LIMIT 1"
    )->fetchColumn();
    $db->prepare(
        'UPDATE stock_batches SET quantity_available = GREATEST(quantity_available - 1, 0) WHERE id = ?'
    )->execute([$movedBatchId]);
    $qtyBefore = $db->prepare('SELECT quantity_received, quantity_available, status FROM stock_batches WHERE id=?');
    $qtyBefore->execute([$movedBatchId]);
    $beforeRow = $qtyBefore->fetch(PDO::FETCH_ASSOC) ?: [];

    $movedVoid = $grn->voidWithStockCompensation($movedId, 'CLI should block — stock moved', $userId);
    $grnAfter = (string)$db->query("SELECT status FROM goods_receivings WHERE id={$movedId}")->fetchColumn();
    $qtyAfter = $db->prepare('SELECT quantity_received, quantity_available, status FROM stock_batches WHERE id=?');
    $qtyAfter->execute([$movedBatchId]);
    $afterRow = $qtyAfter->fetch(PDO::FETCH_ASSOC) ?: [];

    $blocked = !$movedVoid['ok']
        && $grnAfter !== 'void'
        && stripos($movedVoid['message'] ?? '', 'moved') !== false
        && (string)($afterRow['status'] ?? '') === (string)($beforeRow['status'] ?? '')
        && abs((float)($afterRow['quantity_available'] ?? -1) - (float)($beforeRow['quantity_available'] ?? -2)) < 0.00001;

    if ($blocked) {
        $pass('partial_use_blocks_void');
    } else {
        $fail('partial_use_blocks_void', json_encode([
            'res' => $movedVoid, 'grn' => $grnAfter, 'before' => $beforeRow, 'after' => $afterRow,
        ]));
    }
}

// --- 4. Legacy notes-only orphan — block, do not auto-void ---
$legacyGrnId = $makeDraft('legacy', 'VOID-LEGACY-GRN-' . $stamp);
$legacyNum = (string)$db->query(
    "SELECT receiving_number FROM goods_receivings WHERE id={$legacyGrnId}"
)->fetchColumn();
$db->prepare(
    "INSERT INTO stock_batches
      (product_id, batch_number, expiry_date, supplier_id, purchase_date, site_id,
       quantity_received, quantity_available, status, notes, created_by, goods_receiving_id)
     VALUES (?,?,?,?,?,?,0,0,'available',?,?,NULL)"
)->execute([
    $productId,
    'VOID-LEGACY-BATCH-' . $stamp,
    date('Y-m-d', strtotime('+200 days')),
    $supplierId,
    date('Y-m-d'),
    $siteId ?: null,
    "Created via Goods Receiving {$legacyNum} for PR ID {$prId} (legacy notes-only)",
    $userId,
]);
$legacyBatchId = (int)$db->lastInsertId();
$sb = new \App\Models\StockBatch();
$sb->recordMovement($legacyBatchId, 'receipt', 2, 'LEGACY-SEED', 'legacy orphan seed', $userId, null, null, [
    'require_site_access' => false,
    'manage_transaction' => true,
]);

$legacyVoid = $grn->voidWithStockCompensation($legacyGrnId, 'CLI should block — legacy notes orphan', $userId);
$legacyGrnStatus = (string)$db->query("SELECT status FROM goods_receivings WHERE id={$legacyGrnId}")->fetchColumn();
$legacyBatchStatus = (string)$db->query("SELECT status FROM stock_batches WHERE id={$legacyBatchId}")->fetchColumn();
$msg = (string)($legacyVoid['message'] ?? '');
$legacyBlocked = !$legacyVoid['ok']
    && $legacyGrnStatus !== 'void'
    && $legacyBatchStatus === 'available'
    && (stripos($msg, 'manual review') !== false || stripos($msg, 'goods_receiving_id') !== false);

if ($legacyBlocked) {
    $pass('legacy_notes_orphan_blocks_void');
} else {
    $fail('legacy_notes_orphan_blocks_void', json_encode([
        'res' => $legacyVoid, 'grn' => $legacyGrnStatus, 'batch' => $legacyBatchStatus,
    ]));
}

// --- 5. Longer GRN ref in notes must not block shorter exact GRN (GRN-…-0001 vs …-00010) ---
$prefixGrnId = $makeDraft('prefix', 'VOID-PREFIX-GRN-' . $stamp);
$prefixNum = (string)$db->query(
    "SELECT receiving_number FROM goods_receivings WHERE id={$prefixGrnId}"
)->fetchColumn();
// Synthesize a longer sibling ref that would false-match under plain LIKE %prefixNum%
if (preg_match('/^(.*-)(\d+)$/', $prefixNum, $m)) {
    $longerNum = $m[1] . $m[2] . '0';
} else {
    $longerNum = $prefixNum . '0';
}
$db->prepare(
    "INSERT INTO stock_batches
      (product_id, batch_number, expiry_date, supplier_id, purchase_date, site_id,
       quantity_received, quantity_available, status, notes, created_by, goods_receiving_id)
     VALUES (?,?,?,?,?,?,0,0,'available',?,?,NULL)"
)->execute([
    $productId,
    'VOID-LONGER-REF-' . $stamp,
    date('Y-m-d', strtotime('+200 days')),
    $supplierId,
    date('Y-m-d'),
    $siteId ?: null,
    "Created via Goods Receiving {$longerNum} for PR ID {$prId} (longer sibling ref only)",
    $userId,
]);
$longerBatchId = (int)$db->lastInsertId();
$sbLonger = new \App\Models\StockBatch();
$sbLonger->recordMovement($longerBatchId, 'receipt', 1, 'LONGER-SEED', 'longer ref seed', $userId, null, null, [
    'require_site_access' => false,
    'manage_transaction' => true,
]);

$prefixVoid = $grn->voidWithStockCompensation($prefixGrnId, 'CLI should allow — notes only mention longer GRN', $userId);
$prefixGrnStatus = (string)$db->query("SELECT status FROM goods_receivings WHERE id={$prefixGrnId}")->fetchColumn();
$longerBatchStatus = (string)$db->query("SELECT status FROM stock_batches WHERE id={$longerBatchId}")->fetchColumn();
if ($prefixVoid['ok'] && $prefixGrnStatus === 'void' && $longerBatchStatus === 'available') {
    $pass('longer_grn_ref_does_not_block_shorter');
} else {
    $fail('longer_grn_ref_does_not_block_shorter', json_encode([
        'prefix' => $prefixNum,
        'longer' => $longerNum,
        'res' => $prefixVoid,
        'grn' => $prefixGrnStatus,
        'batch' => $longerBatchStatus,
    ]));
}

// --- 6. Linked Purchase Request quantity/status recalculated after successful void ---
try {
    $db->prepare(
        "INSERT INTO purchase_requests
          (request_number, supplier_id, order_method, order_date, status, ordered_by, created_by, site_id)
         VALUES (?,?, 'email', CURDATE(), 'ordered', ?, ?, ?)"
    )->execute(['PR-VTR-' . date('ymdHis'), $supplierId, $userId, $userId, $siteId ?: null]);
    $recalcPrId = (int)$db->lastInsertId();
    $db->prepare(
        "INSERT INTO purchase_request_items
          (purchase_request_id, product_id, product_name, quantity_ordered, quantity_received, unit_price, line_total)
         VALUES (?,?, 'VOID-TEST Product', 10, 0, 1.00, 10.00)"
    )->execute([$recalcPrId, $productId]);
    $recalcPrItemId = (int)$db->lastInsertId();

    $recalcGrnId = $grn->create([
        'purchase_request_id' => $recalcPrId,
        'supplier_id' => $supplierId,
        'received_date' => date('Y-m-d'),
        'received_by' => $userId,
        'supplier_invoice_reference' => 'VOID-TEST-recalc',
        'status' => 'draft',
        'discrepancy_notes' => null,
        'notes' => 'void compensation PR recalc test',
        'site_id' => $siteId ?: null,
    ], [[
        'purchase_request_item_id' => $recalcPrItemId,
        'product_id' => $productId,
        'product_name' => 'Void Test Product',
        'batch_number' => 'VOID-RECALC-' . $stamp,
        'expiry_date' => date('Y-m-d', strtotime('+180 days')),
        'quantity_ordered' => 3,
        'quantity_received' => 3,
        'quantity_accepted' => 3,
        'quantity_rejected' => 0,
        'rejection_reason' => null,
        'storage_location' => 'TEST-VOID',
        'notes' => null,
    ]], $userId);

    $recalcAdv = $stockToInspected($recalcGrnId);
    if (!$recalcAdv['ok']) {
        $fail('pr_recalc_after_void_setup', json_encode($recalcAdv));
    } else {
        $prBefore = $db->prepare(
            'SELECT status,
                    (SELECT COALESCE(SUM(quantity_received),0) FROM purchase_request_items
                     WHERE purchase_request_id=? AND COALESCE(status,\'active\')<>\'void\') AS qty
             FROM purchase_requests WHERE id=?'
        );
        $prBefore->execute([$recalcPrId, $recalcPrId]);
        $beforeSnap = $prBefore->fetch(PDO::FETCH_ASSOC) ?: [];

        $recalcVoid = $grn->voidWithStockCompensation($recalcGrnId, 'CLI PR recalc after void', $userId);
        $recalcGrnStatus = (string)$db->query(
            "SELECT status FROM goods_receivings WHERE id={$recalcGrnId}"
        )->fetchColumn();

        $prAfter = $db->prepare(
            'SELECT status,
                    (SELECT COALESCE(SUM(quantity_received),0) FROM purchase_request_items
                     WHERE purchase_request_id=? AND COALESCE(status,\'active\')<>\'void\') AS qty
             FROM purchase_requests WHERE id=?'
        );
        $prAfter->execute([$recalcPrId, $recalcPrId]);
        $afterSnap = $prAfter->fetch(PDO::FETCH_ASSOC) ?: [];

        $beforeQty = (float)($beforeSnap['qty'] ?? -1);
        $afterQty = (float)($afterSnap['qty'] ?? -1);
        $beforeStatus = (string)($beforeSnap['status'] ?? '');
        $afterStatus = (string)($afterSnap['status'] ?? '');

        $prRecalcOk = $recalcVoid['ok']
            && $recalcGrnStatus === 'void'
            && $beforeQty >= 3
            && abs($afterQty) < 0.00001
            && in_array($beforeStatus, ['part_received', 'fully_received'], true)
            && $afterStatus === 'ordered'
            && $afterStatus !== $beforeStatus;

        if ($prRecalcOk) {
            $pass('pr_quantity_status_recalculated_after_void');
        } else {
            $fail('pr_quantity_status_recalculated_after_void', json_encode([
                'res' => $recalcVoid,
                'grn' => $recalcGrnStatus,
                'before' => $beforeSnap,
                'after' => $afterSnap,
            ]));
        }
    }
} catch (Throwable $e) {
    $fail('pr_quantity_status_recalculated_after_void', $e->getMessage());
}

// --- 6b. fully_received PR → void sole GRN → line quantity_received becomes 0 and status ordered ---
try {
    $db->prepare(
        "INSERT INTO purchase_requests
          (request_number, supplier_id, order_method, order_date, status, ordered_by, created_by, site_id)
         VALUES (?,?, 'email', CURDATE(), 'ordered', ?, ?, ?)"
    )->execute(['PR-VTF-' . date('ymdHis'), $supplierId, $userId, $userId, $siteId ?: null]);
    $fullPrId = (int)$db->lastInsertId();
    $db->prepare(
        "INSERT INTO purchase_request_items
          (purchase_request_id, product_id, product_name, quantity_ordered, quantity_received, unit_price, line_total)
         VALUES (?,?, 'VOID-TEST Product', 3, 0, 1.00, 3.00)"
    )->execute([$fullPrId, $productId]);
    $fullPrItemId = (int)$db->lastInsertId();

    $fullGrnId = $grn->create([
        'purchase_request_id' => $fullPrId,
        'supplier_id' => $supplierId,
        'received_date' => date('Y-m-d'),
        'received_by' => $userId,
        'supplier_invoice_reference' => 'VOID-TEST-full',
        'status' => 'draft',
        'discrepancy_notes' => null,
        'notes' => 'void compensation fully_received PR recalc test',
        'site_id' => $siteId ?: null,
    ], [[
        'purchase_request_item_id' => $fullPrItemId,
        'product_id' => $productId,
        'product_name' => 'Void Test Product',
        'batch_number' => 'VOID-FULL-' . $stamp,
        'expiry_date' => date('Y-m-d', strtotime('+180 days')),
        'quantity_ordered' => 3,
        'quantity_received' => 3,
        'quantity_accepted' => 3,
        'quantity_rejected' => 0,
        'rejection_reason' => null,
        'storage_location' => 'TEST-VOID',
        'notes' => null,
    ]], $userId);

    $fullAdv = $stockToInspected($fullGrnId);
    if (!$fullAdv['ok']) {
        $fail('fully_received_pr_void_recalc_setup', json_encode($fullAdv));
    } else {
        $beforeFull = $db->prepare(
            'SELECT pr.status AS pr_status, pri.quantity_received AS item_qty
             FROM purchase_requests pr
             JOIN purchase_request_items pri ON pri.purchase_request_id = pr.id
             WHERE pr.id = ? AND pri.id = ?'
        );
        $beforeFull->execute([$fullPrId, $fullPrItemId]);
        $beforeFullSnap = $beforeFull->fetch(PDO::FETCH_ASSOC) ?: [];

        $fullVoid = $grn->voidWithStockCompensation(
            $fullGrnId,
            'CLI fully_received PR item qty must zero after void',
            $userId
        );
        $fullGrnStatus = (string)$db->query(
            "SELECT status FROM goods_receivings WHERE id={$fullGrnId}"
        )->fetchColumn();

        $afterFull = $db->prepare(
            'SELECT pr.status AS pr_status, pri.quantity_received AS item_qty
             FROM purchase_requests pr
             JOIN purchase_request_items pri ON pri.purchase_request_id = pr.id
             WHERE pr.id = ? AND pri.id = ?'
        );
        $afterFull->execute([$fullPrId, $fullPrItemId]);
        $afterFullSnap = $afterFull->fetch(PDO::FETCH_ASSOC) ?: [];

        $beforePrStatus = (string)($beforeFullSnap['pr_status'] ?? '');
        $beforeItemQty = (float)($beforeFullSnap['item_qty'] ?? -1);
        $afterPrStatus = (string)($afterFullSnap['pr_status'] ?? '');
        $afterItemQty = (float)($afterFullSnap['item_qty'] ?? -1);

        $fullOk = $fullVoid['ok']
            && $fullGrnStatus === 'void'
            && $beforePrStatus === 'fully_received'
            && abs($beforeItemQty - 3.0) < 0.00001
            && $afterPrStatus === 'ordered'
            && abs($afterItemQty) < 0.00001;

        if ($fullOk) {
            $pass('fully_received_pr_void_zeros_item_quantity_received');
        } else {
            $fail('fully_received_pr_void_zeros_item_quantity_received', json_encode([
                'res' => $fullVoid,
                'grn' => $fullGrnStatus,
                'before' => $beforeFullSnap,
                'after' => $afterFullSnap,
            ]));
        }
    }
} catch (Throwable $e) {
    $fail('fully_received_pr_void_zeros_item_quantity_received', $e->getMessage());
}

// --- 7. Regression — inspect still creates linked stock ---
$regId = $makeDraft('regress', 'VOID-REGRESS-' . $stamp);
$regAdv = $stockToInspected($regId);
$regBatch = (int)$db->query(
    "SELECT COUNT(*) FROM stock_batches WHERE goods_receiving_id={$regId} AND status='available'"
)->fetchColumn();
$regStatus = (string)$db->query("SELECT status FROM goods_receivings WHERE id={$regId}")->fetchColumn();
if ($regAdv['ok'] && $regStatus === 'inspected' && $regBatch === 1) {
    $pass('regression_inspect_still_creates_stock');
} else {
    $fail('regression_inspect_still_creates_stock', json_encode([
        'res' => $regAdv, 'status' => $regStatus, 'batches' => $regBatch,
    ]));
}

echo $failures === 0
    ? "\nALL GRN VOID STOCK COMPENSATION TESTS PASSED\n"
    : "\n{$failures} FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
