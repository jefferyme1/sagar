<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Historic Trade Pack — archive one customer deal with supplier docs + batch/qty split.
 * Does not post stock, payments, or live invoices.
 */
class TradePack extends Model
{
    public const PAYMENT_STATUSES = [
        'unknown' => 'Unknown',
        'unpaid' => 'Unpaid',
        'part_paid' => 'Part paid',
        'paid' => 'Paid',
        'credited' => 'Credited',
        'written_off' => 'Written off',
    ];

    public const SUPPLIER_DOC_TYPES = [
        'supplier_invoice' => 'Supplier invoice',
        'credit_note' => 'Credit note',
        'consignment_note' => 'Consignment / delivery note',
        'other' => 'Other',
    ];

    public function nextNumber(): string
    {
        $n = (int)$this->db->query(
            "SELECT COUNT(*)+1 FROM trade_packs WHERE pack_number LIKE 'TP-%'"
        )->fetchColumn();
        return 'TP-' . date('Y') . '-' . str_pad((string)$n, 5, '0', STR_PAD_LEFT);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT tp.*, c.customer_name AS linked_customer_name, sp.site_name
             FROM trade_packs tp
             LEFT JOIN customers c ON c.id = tp.customer_id
             LEFT JOIN site_profiles sp ON sp.id = tp.site_id
             WHERE tp.id = ?"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * @param array{q?:string,customer_id?:?int,status?:string} $f
     * @return list<array<string,mixed>>
     */
    public function rows(array $f = []): array
    {
        $w = ['1=1'];
        $p = [];
        if (!empty($f['q'])) {
            $w[] = '(tp.pack_number LIKE ? OR tp.title LIKE ? OR tp.customer_name LIKE ? OR tp.customer_invoice_number LIKE ?
                    OR EXISTS (SELECT 1 FROM trade_pack_supplier_docs d WHERE d.trade_pack_id=tp.id AND (d.invoice_number LIKE ? OR d.supplier_name LIKE ?))
                    OR EXISTS (SELECT 1 FROM trade_pack_lines l WHERE l.trade_pack_id=tp.id AND l.batch_number LIKE ?))';
            $like = '%' . $f['q'] . '%';
            array_push($p, $like, $like, $like, $like, $like, $like, $like);
        }
        if (!empty($f['customer_id'])) {
            $w[] = 'tp.customer_id=?';
            $p[] = (int)$f['customer_id'];
        }
        if (!empty($f['status'])) {
            $w[] = 'tp.status=?';
            $p[] = $f['status'];
        } else {
            $w[] = "tp.status='active'";
        }
        if (!empty($f['site_id'])) {
            $w[] = 'tp.site_id=?';
            $p[] = (int)$f['site_id'];
        }
        $scope = \App\Helpers\Auth::siteScopeSql('tp.site_id');
        $w[] = $scope['sql'];
        $p = array_merge($p, $scope['params']);
        $sql = "SELECT tp.*,
                       (SELECT COUNT(*) FROM trade_pack_supplier_docs d WHERE d.trade_pack_id=tp.id) AS supplier_doc_count,
                       (SELECT COUNT(*) FROM trade_pack_lines l WHERE l.trade_pack_id=tp.id) AS line_count
                FROM trade_packs tp
                WHERE " . implode(' AND ', $w) . "
                ORDER BY COALESCE(tp.customer_invoice_date, tp.created_at) DESC, tp.id DESC
                LIMIT 500";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($p);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    /** @return list<array<string,mixed>> */
    public function supplierDocs(int $packId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM trade_pack_supplier_docs WHERE trade_pack_id=? ORDER BY sort_order, id'
        );
        $stmt->execute([$packId]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    /** @return list<array<string,mixed>> */
    public function lines(int $packId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM trade_pack_lines WHERE trade_pack_id=? ORDER BY line_no, id'
        );
        $stmt->execute([$packId]);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        foreach ($rows as &$r) {
            $qty = (float)($r['quantity'] ?? 0);
            $ph = (float)($r['pharmacy_use_qty'] ?? 0);
            if ($ph < 0) {
                $ph = 0;
            }
            if ($ph > $qty && $qty > 0) {
                $ph = $qty;
            }
            $r['pharmacy_use_qty'] = $ph;
            $r['wholesale_qty'] = max(0, $qty - $ph);
        }
        unset($r);
        return $rows;
    }

    /**
     * @param array<string,mixed> $data
     * @param list<array<string,mixed>> $supplierDocs
     * @param list<array<string,mixed>> $lines
     */
    public function create(array $data, array $supplierDocs, array $lines, int $userId): int
    {
        $number = $data['pack_number'] ?? $this->nextNumber();
        $stmt = $this->db->prepare(
            "INSERT INTO trade_packs
              (pack_number, title, customer_id, customer_name,
               customer_invoice_number, customer_invoice_date, customer_invoice_amount,
               payment_status, payment_date, payment_note,
               collection_date, collected_by, collection_ref, collection_note,
               site_id, customer_invoice_file, customer_invoice_filename,
               pod_file, pod_filename, summary, source_note, status, created_by)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'active',?)"
        );
        $stmt->execute([
            $number,
            $data['title'],
            !empty($data['customer_id']) ? (int)$data['customer_id'] : null,
            $data['customer_name'] ?: null,
            $data['customer_invoice_number'] ?: null,
            $data['customer_invoice_date'] ?: null,
            $data['customer_invoice_amount'] !== '' && $data['customer_invoice_amount'] !== null
                ? (float)$data['customer_invoice_amount'] : null,
            $data['payment_status'] ?? 'unknown',
            $data['payment_date'] ?: null,
            $data['payment_note'] ?: null,
            $data['collection_date'] ?: null,
            $data['collected_by'] ?: null,
            $data['collection_ref'] ?: null,
            $data['collection_note'] ?: null,
            !empty($data['site_id']) ? (int)$data['site_id'] : null,
            $data['customer_invoice_file'] ?: null,
            $data['customer_invoice_filename'] ?: null,
            $data['pod_file'] ?: null,
            $data['pod_filename'] ?: null,
            $data['summary'] ?: null,
            $data['source_note'] ?: null,
            $userId ?: null,
        ]);
        $id = (int)$this->db->lastInsertId();
        $this->replaceSupplierDocs($id, $supplierDocs);
        $this->replaceLines($id, $lines);
        return $id;
    }

    /** @param list<array<string,mixed>> $docs */
    public function replaceSupplierDocs(int $packId, array $docs): void
    {
        $this->db->prepare('DELETE FROM trade_pack_supplier_docs WHERE trade_pack_id=?')->execute([$packId]);
        $ins = $this->db->prepare(
            "INSERT INTO trade_pack_supplier_docs
              (trade_pack_id, sort_order, doc_type, supplier_id, supplier_name,
               invoice_number, invoice_date, amount, payment_status, payment_date,
               file_path, original_filename, notes)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)"
        );
        $n = 0;
        foreach ($docs as $d) {
            $hasContent = trim((string)($d['supplier_name'] ?? '')) !== ''
                || trim((string)($d['invoice_number'] ?? '')) !== ''
                || !empty($d['supplier_id'])
                || !empty($d['file_path'])
                || ($d['amount'] ?? '') !== ''
                || !empty($d['_sort']);
            if (!$hasContent) {
                continue;
            }
            $n++;
            $ins->execute([
                $packId,
                $n,
                $d['doc_type'] ?? 'supplier_invoice',
                !empty($d['supplier_id']) ? (int)$d['supplier_id'] : null,
                $d['supplier_name'] ?: null,
                $d['invoice_number'] ?: null,
                $d['invoice_date'] ?: null,
                $d['amount'] !== '' && $d['amount'] !== null ? (float)$d['amount'] : null,
                $d['payment_status'] ?? 'unknown',
                $d['payment_date'] ?: null,
                $d['file_path'] ?: null,
                $d['original_filename'] ?: null,
                $d['notes'] ?: null,
            ]);
        }
    }

    /** @param list<array<string,mixed>> $lines */
    public function replaceLines(int $packId, array $lines): void
    {
        $this->db->prepare('DELETE FROM trade_pack_lines WHERE trade_pack_id=?')->execute([$packId]);
        $hasSupSort = false;
        try {
            $hasSupSort = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='trade_pack_lines' AND COLUMN_NAME='supplier_sort_order'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
        }

        if ($hasSupSort) {
            $ins = $this->db->prepare(
                "INSERT INTO trade_pack_lines
                  (trade_pack_id, line_no, supplier_sort_order, product_id, product_name, batch_number, expiry_date,
                   quantity, pharmacy_use_qty, unit, notes)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?)"
            );
        } else {
            $ins = $this->db->prepare(
                "INSERT INTO trade_pack_lines
                  (trade_pack_id, line_no, product_id, product_name, batch_number, expiry_date,
                   quantity, pharmacy_use_qty, unit, notes)
                 VALUES (?,?,?,?,?,?,?,?,?,?)"
            );
        }
        $n = 0;
        foreach ($lines as $ln) {
            $has = trim((string)($ln['product_name'] ?? '')) !== ''
                || trim((string)($ln['batch_number'] ?? '')) !== ''
                || !empty($ln['product_id'])
                || ($ln['quantity'] ?? '') !== '';
            if (!$has) {
                continue;
            }
            if (empty($ln['product_name']) && !empty($ln['product_id'])) {
                $ps = $this->db->prepare('SELECT name FROM products WHERE id=? LIMIT 1');
                $ps->execute([(int)$ln['product_id']]);
                $ln['product_name'] = (string)($ps->fetchColumn() ?: '');
            }
            $n++;
            $qty = $ln['quantity'] !== '' && $ln['quantity'] !== null ? (float)$ln['quantity'] : null;
            $ph = (float)($ln['pharmacy_use_qty'] ?? 0);
            if ($ph < 0) {
                $ph = 0;
            }
            if ($qty !== null && $ph > $qty) {
                $ph = $qty;
            }
            $expiry = $ln['expiry_date'] ?? null;
            if (is_string($expiry) && function_exists('parseFlexibleDate')) {
                $expiry = parseFlexibleDate($expiry);
            }
            $supSort = isset($ln['supplier_sort_order']) && $ln['supplier_sort_order'] !== '' && $ln['supplier_sort_order'] !== null
                ? (int)$ln['supplier_sort_order'] : null;
            if ($hasSupSort) {
                $ins->execute([
                    $packId,
                    $n,
                    $supSort,
                    !empty($ln['product_id']) ? (int)$ln['product_id'] : null,
                    $ln['product_name'] ?: null,
                    $ln['batch_number'] ?: null,
                    $expiry,
                    $qty,
                    $ph,
                    $ln['unit'] ?: null,
                    $ln['notes'] ?: null,
                ]);
            } else {
                $ins->execute([
                    $packId,
                    $n,
                    !empty($ln['product_id']) ? (int)$ln['product_id'] : null,
                    $ln['product_name'] ?: null,
                    $ln['batch_number'] ?: null,
                    $expiry,
                    $qty,
                    $ph,
                    $ln['unit'] ?: null,
                    $ln['notes'] ?: null,
                ]);
            }
        }
    }

    /** @return list<array<string,mixed>> */
    public function findByBatch(string $batch): array
    {
        $batch = trim($batch);
        if ($batch === '') {
            return [];
        }
        $stmt = $this->db->prepare(
            "SELECT tp.id, tp.pack_number, tp.title, tp.customer_name, tp.customer_invoice_number,
                    tp.customer_invoice_date, l.product_name, l.batch_number, l.expiry_date,
                    l.quantity, l.pharmacy_use_qty
             FROM trade_pack_lines l
             JOIN trade_packs tp ON tp.id = l.trade_pack_id
             WHERE tp.status='active' AND l.batch_number LIKE ?
             ORDER BY tp.customer_invoice_date DESC, tp.id DESC
             LIMIT 100"
        );
        $stmt->execute(['%' . $batch . '%']);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    public function void(int $id, string $reason, int $userId = 0): array
    {
        return SoftLifecycle::void(
            'trade_packs',
            $id,
            $reason,
            'Trade Packs',
            'trade_pack'
        );
    }
}
