<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

class RecallFinder extends Model
{
    public const STATUSES = [
        'active' => 'Active',
        'void' => 'Void',
    ];

    /** No forward advances. Create=active only; void via SoftLifecycle. */
    public const TRANSITIONS = [];

    public const CREATE_STATUSES = [
        'active' => 'Active',
    ];

    public function products(): array
    {
        return $this->db->query('SELECT id, name, sku FROM products ORDER BY name')->fetchAll();
    }

    public function search(array $f): array
    {
        $where = ['1=1'];
        $p = [];
        if (!empty($f['product_id'])) {
            $where[] = 'sb.product_id=?';
            $p[] = $f['product_id'];
        }
        if (!empty($f['batch_number'])) {
            $where[] = 'sb.batch_number LIKE ?';
            $p[] = '%' . $f['batch_number'] . '%';
        }
        if (!empty($f['expiry_from'])) {
            $where[] = 'sb.expiry_date>=?';
            $p[] = $f['expiry_from'];
        }
        if (!empty($f['expiry_to'])) {
            $where[] = 'sb.expiry_date<=?';
            $p[] = $f['expiry_to'];
        }
        $sql = "SELECT sb.*, p.name product_name, p.sku, s.company_name supplier_name
                FROM stock_batches sb
                LEFT JOIN products p ON p.id=sb.product_id
                LEFT JOIN suppliers s ON s.id=sb.supplier_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY sb.expiry_date ASC, sb.batch_number";
        $st = $this->db->prepare($sql);
        $st->execute($p);
        $batches = $st->fetchAll();
        $recall = new Recall();
        foreach ($batches as &$b) {
            // Same filtered/grouped dispatch set used when seeding recall customer contacts
            $b['dispatches'] = $recall->customerRowsForBatch((int)$b['id']);
            $b['receipts'] = $this->receipts((int)$b['product_id'], $b['batch_number']);
            $b['open_recall'] = $this->openRecallForBatch((int)$b['id']);
        }
        unset($b);
        return $batches;
    }

    public function receipts(int $productId, string $batch): array
    {
        try {
            $s = $this->db->prepare(
                "SELECT gr.receiving_number, gr.received_date, gr.supplier_invoice_reference, s.company_name
                 FROM goods_receiving_items gri
                 JOIN goods_receivings gr ON gr.id=gri.goods_receiving_id
                 LEFT JOIN suppliers s ON s.id=gr.supplier_id
                 WHERE gri.product_id=? AND gri.batch_number=? AND COALESCE(gri.status,'active')<>'void'
                 ORDER BY gr.received_date ASC"
            );
            $s->execute([$productId, $batch]);
            return $s->fetchAll();
        } catch (\Exception $e) {
            return [];
        }
    }

    /** Non-void open recall already raised for this batch (duplicate guard). */
    public function openRecallForBatch(int $batchId): ?array
    {
        $s = $this->db->prepare(
            "SELECT id, recall_number, status FROM recalls
             WHERE batch_id=? AND status NOT IN ('void')
             ORDER BY id DESC LIMIT 1"
        );
        $s->execute([$batchId]);
        $row = $s->fetch();
        return $row ?: null;
    }

    public function findRun(int $id): ?array
    {
        $s = $this->db->prepare(
            'SELECT r.*, u.name created_by_name, rec.recall_number
             FROM recall_finder_runs r
             LEFT JOIN users u ON u.id=r.created_by
             LEFT JOIN recalls rec ON rec.id=r.recall_id
             WHERE r.id=?'
        );
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function saveRun(array $f, array $results, int $by): int
    {
        $num = $this->nextNumber();
        $count = count($results);
        $customers = 0;
        $summary = [];
        foreach ($results as $b) {
            $customers += count($b['dispatches'] ?? []);
            $summary[] = [
                'batch_id' => (int)$b['id'],
                'product_id' => (int)$b['product_id'],
                'batch_number' => $b['batch_number'],
                'dispatch_count' => count($b['dispatches'] ?? []),
            ];
        }
        try {
            $s = $this->db->prepare(
                'INSERT INTO recall_finder_runs (run_number, search_json, results_json, batch_count, customer_count, status, created_by)
                 VALUES (?,?,?,?,?,?,?)'
            );
            $s->execute([$num, json_encode($f), json_encode($summary), $count, $customers, 'active', $by]);
        } catch (\Throwable $e) {
            $s = $this->db->prepare(
                'INSERT INTO recall_finder_runs (run_number, search_json, results_json, batch_count, customer_count, created_by)
                 VALUES (?,?,?,?,?,?)'
            );
            $s->execute([$num, json_encode($f), json_encode($summary), $count, $customers, $by]);
        }
        return (int)$this->db->lastInsertId();
    }

    public function linkRecall(int $runId, int $recallId): void
    {
        $run = $this->findRun($runId);
        if ($run && ($run['status'] ?? 'active') === 'void') {
            return;
        }
        $this->db->prepare('UPDATE recall_finder_runs SET recall_id=? WHERE id=? AND (recall_id IS NULL OR recall_id=0)')
            ->execute([$recallId, $runId]);
        $this->db->prepare('UPDATE recalls SET finder_run_id=? WHERE id=? AND (finder_run_id IS NULL OR finder_run_id=0)')
            ->execute([$runId, $recallId]);
    }

    /** Active (non-void) finder runs for history list. */
    public function runs(bool $includeVoid = false): array
    {
        $sql = 'SELECT r.*, u.name created_by_name, rec.recall_number
             FROM recall_finder_runs r
             LEFT JOIN users u ON u.id=r.created_by
             LEFT JOIN recalls rec ON rec.id=r.recall_id';
        if (!$includeVoid) {
            $sql .= " WHERE COALESCE(r.status,'active') <> 'void'";
        }
        $sql .= ' ORDER BY r.created_at DESC LIMIT 50';
        try {
            return $this->db->query($sql)->fetchAll();
        } catch (\Throwable $e) {
            return $this->db->query(
                'SELECT r.*, u.name created_by_name, rec.recall_number
                 FROM recall_finder_runs r
                 LEFT JOIN users u ON u.id=r.created_by
                 LEFT JOIN recalls rec ON rec.id=r.recall_id
                 ORDER BY r.created_at DESC LIMIT 50'
            )->fetchAll();
        }
    }

    /** @return list<string> */
    public function allowedNextStatuses(string $from, ?array $row = null): array
    {
        return self::TRANSITIONS[$from] ?? [];
    }

    public function isAllowedStatusChange(string $from, string $to, ?array $row = null): bool
    {
        if ($from === $to) {
            return true;
        }
        return in_array($to, $this->allowedNextStatuses($from, $row), true);
    }

    public function voidRecord(int $id, string $reason): array
    {
        $row = $this->findRun($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Finder run not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Finder run is already void.'];
        }
        return SoftLifecycle::void(
            'recall_finder_runs',
            $id,
            $reason,
            'Recall Finder',
            'recall_finder_run',
            $row['run_number'] ?? ('#' . $id)
        );
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for recall finder runs. Use SoftLifecycle::void() with a mandatory reason.');
    }

    private function nextNumber(): string
    {
        $y = date('Y');
        $s = $this->db->prepare('SELECT run_number FROM recall_finder_runs WHERE run_number LIKE ? ORDER BY id DESC LIMIT 1');
        $s->execute(["RF-{$y}-%"]);
        $last = $s->fetchColumn();
        $n = ($last && preg_match('/(\d+)$/', $last, $m)) ? ((int)$m[1] + 1) : 1;
        return sprintf('RF-%s-%04d', $y, $n);
    }
}
