<?php
namespace App\Services;

use App\Core\Database;
use App\Helpers\Auth;
use App\Models\StockBatch;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Authoritative stock ledger poster.
 *
 * Contract (directive §2.2):
 * - One DB transaction (or join an open transaction) for lock → validate → insert movement → update snapshot → audit.
 * - Row lock via SELECT … FOR UPDATE.
 * - Reject negative closing quantity.
 * - Reject restricted batch statuses for outbound consumptions.
 * - Optional idempotency_key prevents duplicate submissions.
 * - Failures throw; callers must not swallow critical exceptions.
 */
class StockLedgerService
{
    /** Statuses that may not leave site as available sale stock. */
    private const RESTRICTED_OUTBOUND = [
        'quarantined', 'recalled', 'expired', 'damaged', 'dead_stock', 'void', 'sold', 'transferred',
    ];

    private PDO $db;
    private StockBatch $batches;
    private bool $ownTransaction = false;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?: Database::connection();
        $this->batches = new StockBatch();
    }

    /**
     * Post a single movement against one batch.
     *
     * @param array{
     *   batch_id:int,
     *   movement_type:string,
     *   quantity_change:float|int|string,
     *   reference?:?string,
     *   notes?:?string,
     *   created_by:int,
     *   new_status?:?string,
     *   extra?:?array,
     *   idempotency_key?:?string,
     *   external_transaction_ref?:?string,
     *   require_site_access?:bool,
     *   allow_restricted_status?:bool,
     *   manage_transaction?:bool
     * } $input
     * @return array{ok:bool,movement_id:int,batch_id:int,quantity_before:float,quantity_after:float,message:string,idempotent_replay?:bool}
     */
    public function post(array $input): array
    {
        $batchId = (int)($input['batch_id'] ?? 0);
        $type = (string)($input['movement_type'] ?? '');
        $qtyChange = (float)($input['quantity_change'] ?? 0);
        $createdBy = (int)($input['created_by'] ?? 0);
        $reference = isset($input['reference']) ? (string)$input['reference'] : null;
        $notes = isset($input['notes']) ? (string)$input['notes'] : null;
        $newStatus = array_key_exists('new_status', $input) ? $input['new_status'] : null;
        $extra = $input['extra'] ?? null;
        $idempotencyKey = trim((string)($input['idempotency_key'] ?? ''));
        $externalRef = trim((string)($input['external_transaction_ref'] ?? ''));
        $requireSite = (bool)($input['require_site_access'] ?? true);
        $allowRestricted = (bool)($input['allow_restricted_status'] ?? false);
        $manageTx = (bool)($input['manage_transaction'] ?? true);

        if ($batchId <= 0) {
            throw new RuntimeException('Stock ledger: batch_id is required.');
        }
        if ($type === '') {
            throw new RuntimeException('Stock ledger: movement_type is required.');
        }
        if ($createdBy <= 0) {
            throw new RuntimeException('Stock ledger: created_by is required.');
        }

        $this->beginIfNeeded($manageTx);
        try {
            if ($idempotencyKey !== '') {
                $replay = $this->findByIdempotency($idempotencyKey);
                if ($replay) {
                    $this->commitIfOwned();
                    return [
                        'ok' => true,
                        'movement_id' => (int)$replay['id'],
                        'batch_id' => (int)$replay['batch_id'],
                        'quantity_before' => 0.0,
                        'quantity_after' => 0.0,
                        'message' => 'Idempotent replay — existing movement returned.',
                        'idempotent_replay' => true,
                    ];
                }
            }

            $batch = $this->lockBatch($batchId);
            if (!$batch) {
                throw new RuntimeException("Stock ledger: batch {$batchId} not found.");
            }

            $siteId = isset($batch['site_id']) && $batch['site_id'] !== null && $batch['site_id'] !== ''
                ? (int)$batch['site_id']
                : null;
            // Fail closed when a logged-in user lacks the batch site. CLI / nested system posts may set require_site_access=false.
            if ($requireSite && $siteId !== null && $siteId > 0 && !Auth::canAccessSite($siteId)) {
                AuditService::record('PERMISSION_DENIED', 'Batch/Stock', 'Stock ledger site access denied', [
                    'severity' => 'critical',
                    'record_id' => $batchId,
                    'record_type' => 'stock_batch',
                    'new_values' => ['site_id' => $siteId, 'movement_type' => $type],
                ]);
                throw new RuntimeException('Stock ledger: site access denied for this batch.');
            }

            $fromStatus = (string)($batch['status'] ?? '');
            if ($fromStatus === 'void') {
                throw new RuntimeException('Stock ledger: cannot post against a void batch.');
            }

            // Outbound quantity reductions require eligible status unless explicitly allowed (e.g. write-off of quarantined).
            if ($qtyChange < 0 && !$allowRestricted && in_array($fromStatus, self::RESTRICTED_OUTBOUND, true)) {
                throw new RuntimeException("Stock ledger: batch status '{$fromStatus}' is not eligible for outbound quantity change.");
            }
            if ($qtyChange < 0 && $type === 'sale' && $fromStatus !== 'available') {
                throw new RuntimeException("Stock ledger: sale requires available stock (current: {$fromStatus}).");
            }
            if ($qtyChange < 0 && !empty($batch['expiry_date']) && $batch['expiry_date'] < date('Y-m-d') && $type === 'sale') {
                throw new RuntimeException('Stock ledger: cannot dispatch from an expired batch.');
            }

            $qtyBefore = (float)$batch['quantity_available'];
            $qtyAfter = round($qtyBefore + $qtyChange, 2);
            if ($qtyAfter < -0.00001) {
                throw new RuntimeException(
                    "Stock ledger: negative stock rejected (batch {$batchId}: {$qtyBefore} + ({$qtyChange}) = {$qtyAfter})."
                );
            }
            $qtyAfter = max(0.0, $qtyAfter);

            if ($newStatus !== null && $newStatus !== '' && $fromStatus !== $newStatus) {
                if (!$this->batches->isMovementStatusAllowed($fromStatus, (string)$newStatus, $type)) {
                    throw new RuntimeException("Stock ledger: illegal status transition {$fromStatus} → {$newStatus} ({$type}).");
                }
            }

            $movementId = $this->insertMovement(
                $batchId,
                $type,
                $qtyChange,
                $reference,
                $notes,
                $createdBy,
                $idempotencyKey !== '' ? $idempotencyKey : null,
                $externalRef !== '' ? $externalRef : null
            );

            // Snapshot update with server-side non-negative guard under the same lock.
            if (abs($qtyChange) > 0.00001) {
                $upd = $this->db->prepare(
                    'UPDATE stock_batches
                     SET quantity_available = quantity_available + ?
                     WHERE id = ? AND quantity_available + ? >= 0'
                );
                $upd->execute([$qtyChange, $batchId, $qtyChange]);
                if ($upd->rowCount() !== 1) {
                    throw new RuntimeException('Stock ledger: concurrent quantity conflict or negative stock race.');
                }
            }

            if ($newStatus !== null && $newStatus !== '' && $fromStatus !== $newStatus) {
                $this->applyStatus($batchId, (string)$newStatus);
            }

            if (is_array($extra) && $type === 'sale') {
                $this->db->prepare(
                    'UPDATE stock_batches SET sold_to_customer=?, sale_date=?, linked_sales_invoice=?, linked_dispatch_reference=? WHERE id=?'
                )->execute([
                    $extra['sold_to_customer'] ?? null,
                    $extra['sale_date'] ?? date('Y-m-d'),
                    $extra['linked_sales_invoice'] ?? null,
                    $extra['linked_dispatch_reference'] ?? null,
                    $batchId,
                ]);
            }

            try {
                AuditService::record('STOCK_MOVEMENT', 'Batch/Stock', "Ledger {$type} qty {$qtyChange} on batch #{$batchId}", [
                    'record_id' => $movementId,
                    'record_type' => 'stock_batch_movement',
                    'new_values' => [
                        'batch_id' => $batchId,
                        'movement_type' => $type,
                        'quantity_change' => $qtyChange,
                        'quantity_before' => $qtyBefore,
                        'quantity_after' => $qtyAfter,
                        'reference' => $reference,
                        'idempotency_key' => $idempotencyKey ?: null,
                        'new_status' => $newStatus,
                    ],
                ]);
            } catch (Throwable $auditEx) {
                throw new RuntimeException('Stock ledger: audit write failed — transaction aborted. ' . $auditEx->getMessage(), 0, $auditEx);
            }

            $this->commitIfOwned();

            return [
                'ok' => true,
                'movement_id' => $movementId,
                'batch_id' => $batchId,
                'quantity_before' => $qtyBefore,
                'quantity_after' => $qtyAfter,
                'message' => 'Stock movement posted.',
            ];
        } catch (Throwable $e) {
            $this->rollBackIfOwned();
            throw $e;
        }
    }

    /**
     * Post several movements in one transaction with deterministic lock order.
     *
     * @param list<array> $posts Same shape as post() input minus manage_transaction
     * @return list<array>
     */
    public function postMany(array $posts, bool $manageTransaction = true): array
    {
        // Deterministic batch lock order when caller did not lock yet.
        usort($posts, static function ($a, $b) {
            return ((int)($a['batch_id'] ?? 0)) <=> ((int)($b['batch_id'] ?? 0));
        });

        $this->beginIfNeeded($manageTransaction);
        $results = [];
        try {
            foreach ($posts as $p) {
                $p['manage_transaction'] = false;
                $results[] = $this->post($p);
            }
            $this->commitIfOwned();
            return $results;
        } catch (Throwable $e) {
            $this->rollBackIfOwned();
            throw $e;
        }
    }

    /**
     * Reconcile snapshot vs sum of active movements (since receipt baseline).
     * Returns drift rows where abs(diff) > epsilon.
     *
     * @return list<array{batch_id:int,quantity_available:float,ledger_sum:float,drift:float}>
     */
    public function reconcile(?int $batchId = null): array
    {
        $sql = "SELECT b.id AS batch_id, b.quantity_available,
                       COALESCE(SUM(CASE WHEN m.status='active' THEN m.quantity_change ELSE 0 END),0) AS ledger_sum
                FROM stock_batches b
                LEFT JOIN stock_batch_movements m ON m.batch_id = b.id
                WHERE b.status <> 'void'";
        $params = [];
        if ($batchId !== null) {
            $sql .= ' AND b.id = ?';
            $params[] = $batchId;
        }
        $sql .= ' GROUP BY b.id, b.quantity_available HAVING ABS(b.quantity_available - ledger_sum) > 0.009';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $avail = (float)$r['quantity_available'];
            $sum = (float)$r['ledger_sum'];
            $rows[] = [
                'batch_id' => (int)$r['batch_id'],
                'quantity_available' => $avail,
                'ledger_sum' => $sum,
                'drift' => round($avail - $sum, 2),
            ];
        }
        return $rows;
    }

    private function beginIfNeeded(bool $manage): void
    {
        if (!$manage) {
            return;
        }
        if (!$this->db->inTransaction()) {
            $this->db->beginTransaction();
            $this->ownTransaction = true;
        }
    }

    private function commitIfOwned(): void
    {
        if ($this->ownTransaction && $this->db->inTransaction()) {
            $this->db->commit();
        }
        $this->ownTransaction = false;
    }

    private function rollBackIfOwned(): void
    {
        if ($this->ownTransaction && $this->db->inTransaction()) {
            $this->db->rollBack();
        }
        $this->ownTransaction = false;
    }

    private function lockBatch(int $batchId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM stock_batches WHERE id = ? FOR UPDATE');
        $stmt->execute([$batchId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function findByIdempotency(string $key): ?array
    {
        try {
            $stmt = $this->db->prepare('SELECT * FROM stock_batch_movements WHERE idempotency_key = ? LIMIT 1');
            $stmt->execute([$key]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            // Column may not exist pre-migration — treat as no replay.
            return null;
        }
    }

    private function insertMovement(
        int $batchId,
        string $type,
        float $qtyChange,
        ?string $reference,
        ?string $notes,
        int $createdBy,
        ?string $idempotencyKey,
        ?string $externalRef
    ): int {
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO stock_batch_movements
                    (batch_id, movement_type, quantity_change, reference, idempotency_key, external_transaction_ref, notes, status, created_by)
                 VALUES (?,?,?,?,?,?,?,'active',?)"
            );
            $stmt->execute([
                $batchId, $type, $qtyChange, $reference ?: null, $idempotencyKey, $externalRef, $notes ?: null, $createdBy,
            ]);
        } catch (Throwable $e) {
            // Pre-migration fallback without idempotency columns.
            $stmt = $this->db->prepare(
                "INSERT INTO stock_batch_movements
                    (batch_id, movement_type, quantity_change, reference, notes, status, created_by)
                 VALUES (?,?,?,?,?,'active',?)"
            );
            $stmt->execute([$batchId, $type, $qtyChange, $reference ?: null, $notes ?: null, $createdBy]);
        }
        return (int)$this->db->lastInsertId();
    }

    private function applyStatus(int $batchId, string $newStatus): void
    {
        $sets = ['status = ?'];
        $params = [$newStatus];
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'stock_batches' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (Throwable $e) {
            // optional column
        }
        $params[] = $batchId;
        $this->db->prepare('UPDATE stock_batches SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($params);
    }
}
