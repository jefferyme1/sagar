<?php
/**
 * CLI test: Partner Category create/edit/filter (Master Spec §5.3).
 * Run: php scripts/tests/partner_category_test.php
 * Exit 0 = pass.
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
require $root . '/app/bootstrap.php';

use App\Core\Database;
use App\Models\Supplier;
use App\Models\Customer;
use App\Models\PartyCategory;

$db = Database::connection();
$failures = [];

function assert_true(bool $cond, string $msg, array &$failures): void
{
    if (!$cond) {
        $failures[] = $msg;
        echo "FAIL: {$msg}\n";
    } else {
        echo "PASS: {$msg}\n";
    }
}

$pc = new PartyCategory();
$cats = $pc->all(true);
assert_true(count($cats) > 0, 'party_categories has active rows', $failures);

$partyIds = array_map('intval', array_column($cats, 'id'));
$pick = array_slice($partyIds, 0, 2);
assert_true(count($pick) >= 1, 'at least one category to assign', $failures);

// Find any supplier
$suppId = (int)$db->query('SELECT id FROM suppliers ORDER BY id LIMIT 1')->fetchColumn();
assert_true($suppId > 0, 'supplier exists for test', $failures);

if ($suppId > 0 && $pick) {
    $model = new Supplier();
    // Reflect private sync via update path: call sync through reflection
    $ref = new ReflectionClass($model);
    $m = $ref->getMethod('syncCategories');
    $m->setAccessible(true);
    $m->invoke($model, $suppId, $pick);

    $saved = $model->currentCategoryIds($suppId);
    sort($saved);
    $expect = $pick;
    sort($expect);
    assert_true($saved === $expect, 'supplier categories persist after sync (party map)', $failures);

    // Invalid ID rejected
    $m->invoke($model, $suppId, [999999]);
    $saved2 = $model->currentCategoryIds($suppId);
    assert_true($saved2 === [] || !in_array(999999, $saved2, true), 'invalid category ID rejected', $failures);

    // Restore
    $m->invoke($model, $suppId, $pick);
    $after = $model->currentCategoryIds($suppId);
    assert_true(count($after) === count($pick), 'categories restored after invalid attempt', $failures);

    // Filter path uses party map
    $st = $db->prepare(
        "SELECT COUNT(*) FROM supplier_party_category_map
         WHERE supplier_id=? AND category_id=? AND COALESCE(status,'active')<>'void'"
    );
    $st->execute([$suppId, $pick[0]]);
    assert_true((int)$st->fetchColumn() === 1, 'party map row exists for filter JOIN', $failures);
}

// Customer map sanity
$custId = (int)$db->query('SELECT id FROM customers ORDER BY id LIMIT 1')->fetchColumn();
if ($custId > 0 && $pick) {
    $cm = new Customer();
    $cm->syncCategories($custId, [$pick[0]]);
    $st = $db->prepare(
        "SELECT category_id FROM customer_category_map
         WHERE customer_id=? AND COALESCE(status,'active')<>'void'"
    );
    $st->execute([$custId]);
    $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    assert_true(in_array($pick[0], $ids, true), 'customer category saved and reloadable', $failures);
}

// Migration remap: party map should not be empty if legacy had rows
$legacy = (int)$db->query(
    "SELECT COUNT(*) FROM supplier_category_map WHERE COALESCE(status,'active')<>'void'"
)->fetchColumn();
$partyMap = (int)$db->query(
    "SELECT COUNT(*) FROM supplier_party_category_map WHERE COALESCE(status,'active')<>'void'"
)->fetchColumn();
if ($legacy > 0) {
    assert_true($partyMap > 0, 'legacy supplier categories remapped into party map', $failures);
}

echo "\n";
if ($failures) {
    echo count($failures) . " failure(s)\n";
    exit(1);
}
echo "All partner category tests passed.\n";
exit(0);
