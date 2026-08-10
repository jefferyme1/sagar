<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Historic Document Register — past paperwork loaded with business dates,
 * PDF/scan evidence, and optional product/batch/expiry lines for traceability.
 */
class HistoricDocument extends Model
{
    /** Types that normally carry product/batch/expiry lines. */
    public const BATCH_TYPES = [
        'supplier_invoice',
        'customer_invoice',
        'purchase_order',
        'goods_receiving',
        'consignment_note',
        'sales_order',
        'stock_reconciliation',
        'recall_notice',
        'defective_stock',
        'returns',
        'other_batch',
    ];

    public const DOCUMENT_TYPES = [
        'supplier_invoice' => 'Supplier invoice',
        'customer_invoice' => 'Customer / proforma invoice',
        'purchase_order' => 'Purchase order',
        'goods_receiving' => 'Goods receiving / GRN',
        'consignment_note' => 'Consignment / delivery note',
        'sales_order' => 'Sales order',
        'stock_reconciliation' => 'Stock reconciliation',
        'technical_agreement' => 'Technical agreement',
        'sop' => 'SOP / procedure',
        'audit_report' => 'Audit report',
        'training_matrix' => 'Training matrix / record pack',
        'temperature_log' => 'Temperature log / mapping',
        'calibration_cert' => 'Calibration certificate',
        'qualification' => 'Partner qualification dossier',
        'wda_licence' => 'WDA / licence document',
        'recall_notice' => 'Recall notice',
        'capa' => 'CAPA / deviation pack',
        'returns' => 'Returns paperwork',
        'defective_stock' => 'Defective / falsified pack',
        'change_control' => 'Change control',
        'other_batch' => 'Other (with batch lines)',
        'other' => 'Other (meta + PDF only)',
    ];

    public const RETENTION_CLASSES = [
        '1y' => '1 year',
        '2y' => '2 years',
        '3y' => '3 years',
        '5y' => '5 years',
        '10y' => '10 years',
        'lifetime' => 'Lifetime / permanent',
        'expiry_plus_1y' => 'Product expiry + 1 year (guide)',
    ];

    public const PARTY_TYPES = [
        'none' => 'None / N/A',
        'customer' => 'Customer',
        'supplier' => 'Supplier',
        'contractor' => 'Contractor',
        'other' => 'Other party (name only)',
    ];

    public static function supportsBatchLines(string $type): bool
    {
        return in_array($type, self::BATCH_TYPES, true);
    }

    public static function computeRetainUntil(string $retentionClass, string $documentDate, ?string $latestExpiry = null): ?string
    {
        if ($retentionClass === 'lifetime') {
            return null;
        }
        if ($retentionClass === 'expiry_plus_1y') {
            $base = $latestExpiry && $latestExpiry !== '0000-00-00' ? $latestExpiry : $documentDate;
            return date('Y-m-d', strtotime($base . ' +1 year'));
        }
        $map = ['1y' => '+1 year', '2y' => '+2 years', '3y' => '+3 years', '5y' => '+5 years', '10y' => '+10 years'];
        $interval = $map[$retentionClass] ?? '+5 years';
        return date('Y-m-d', strtotime($documentDate . ' ' . $interval));
    }

    public function nextNumber(): string
    {
        $n = (int)$this->db->query(
            "SELECT COUNT(*)+1 FROM historic_documents WHERE document_number LIKE 'HIST-%'"
        )->fetchColumn();
        return 'HIST-' . date('Y') . '-' . str_pad((string)$n, 5, '0', STR_PAD_LEFT);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT hd.*, u.name AS created_by_name, sp.site_name
             FROM historic_documents hd
             LEFT JOIN users u ON u.id = hd.created_by
             LEFT JOIN site_profiles sp ON sp.id = hd.site_id
             WHERE hd.id = ?"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function lines(int $documentId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM historic_document_lines WHERE historic_document_id=? ORDER BY line_no ASC, id ASC'
        );
        $stmt->execute([$documentId]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    /** @return list<array> */
    public function rows(array $f = []): array
    {
        $w = ['1=1'];
        $p = [];
        if (empty($f['include_void'])) {
            $w[] = "hd.status='active'";
        }
        if (!empty($f['q'])) {
            $w[] = '(hd.document_number LIKE ? OR hd.title LIKE ? OR hd.reference_number LIKE ? OR hd.party_name LIKE ? OR EXISTS (
                SELECT 1 FROM historic_document_lines l WHERE l.historic_document_id=hd.id AND (l.batch_number LIKE ? OR l.product_name LIKE ?)
            ))';
            $q = '%' . $f['q'] . '%';
            array_push($p, $q, $q, $q, $q, $q, $q);
        }
        if (!empty($f['document_type'])) {
            $w[] = 'hd.document_type=?';
            $p[] = $f['document_type'];
        }
        if (!empty($f['site_id'])) {
            $w[] = 'hd.site_id=?';
            $p[] = (int)$f['site_id'];
        } elseif (empty($f['all_sites'])) {
            // Default safety: if neither site nor all_sites, still apply membership scope only
        }
        $scope = \App\Helpers\Auth::siteScopeSql('hd.site_id');
        $w[] = $scope['sql'];
        $p = array_merge($p, $scope['params']);
        if (!empty($f['batch'])) {
            $w[] = 'EXISTS (SELECT 1 FROM historic_document_lines l WHERE l.historic_document_id=hd.id AND l.batch_number LIKE ?)';
            $p[] = '%' . $f['batch'] . '%';
        }
        $sql = 'SELECT hd.*, u.name AS created_by_name,
                       (SELECT COUNT(*) FROM historic_document_lines l WHERE l.historic_document_id=hd.id) AS line_count
                FROM historic_documents hd
                LEFT JOIN users u ON u.id=hd.created_by
                WHERE ' . implode(' AND ', $w) . '
                ORDER BY hd.document_date DESC, hd.id DESC
                LIMIT 300';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($p);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    /** Find historic docs that mention a batch (for recall / traceability). */
    public function findByBatch(string $batchNumber, int $limit = 50): array
    {
        $batchNumber = trim($batchNumber);
        if ($batchNumber === '') {
            return [];
        }
        $stmt = $this->db->prepare(
            "SELECT hd.id, hd.document_number, hd.document_type, hd.title, hd.document_date, hd.reference_number,
                    hd.party_name, hd.site_id, l.batch_number, l.expiry_date, l.product_name, l.quantity
             FROM historic_document_lines l
             JOIN historic_documents hd ON hd.id = l.historic_document_id
             WHERE hd.status='active' AND l.batch_number = ?
               AND " . \App\Helpers\Auth::siteScopeSql('hd.site_id')['sql'] . "
             ORDER BY hd.document_date DESC
             LIMIT " . (int)$limit
        );
        $params = array_merge([$batchNumber], \App\Helpers\Auth::siteScopeSql('hd.site_id')['params']);
        $stmt->execute($params);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @param array<string,mixed> $data
     * @param list<array<string,mixed>> $lines
     */
    public function create(array $data, array $lines, int $userId): int
    {
        $type = (string)$data['document_type'];
        $docDate = (string)$data['document_date'];
        $latestExpiry = null;
        foreach ($lines as $ln) {
            $ex = $ln['expiry_date'] ?? null;
            if ($ex && ($latestExpiry === null || $ex > $latestExpiry)) {
                $latestExpiry = $ex;
            }
        }
        $retainClass = (string)($data['retention_class'] ?? '5y');
        $retainUntil = self::computeRetainUntil($retainClass, $docDate, $latestExpiry);

        $number = $data['document_number'] ?? $this->nextNumber();
        $cols = 'document_number, document_type, title, reference_number, document_date,
               party_type, party_id, party_name, site_id, retention_class, retain_until,
               summary, source_note, file_path, original_filename, mime_type, sha256, file_size,
               status, created_by';
        $vals = '?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, \'active\', ?';
        $params = [
            $number,
            $type,
            $data['title'],
            $data['reference_number'] ?: null,
            $docDate,
            $data['party_type'] ?? 'none',
            !empty($data['party_id']) ? (int)$data['party_id'] : null,
            $data['party_name'] ?: null,
            !empty($data['site_id']) ? (int)$data['site_id'] : null,
            $retainClass,
            $retainUntil,
            $data['summary'] ?: null,
            $data['source_note'] ?: null,
            $data['file_path'] ?: null,
            $data['original_filename'] ?: null,
            $data['mime_type'] ?: null,
            $data['sha256'] ?: null,
            $data['file_size'] ?? null,
            $userId ?: null,
        ];
        // Optional amount column (migration 297)
        try {
            $hasAmt = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='historic_documents' AND COLUMN_NAME='gross_amount'"
            )->fetchColumn();
            if ($hasAmt > 0) {
                $cols = 'document_number, document_type, title, reference_number, gross_amount, document_date,
               party_type, party_id, party_name, site_id, retention_class, retain_until,
               summary, source_note, file_path, original_filename, mime_type, sha256, file_size,
               status, created_by';
                $vals = '?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, \'active\', ?';
                array_splice($params, 4, 0, [
                    ($data['gross_amount'] ?? '') !== '' && $data['gross_amount'] !== null
                        ? (float)$data['gross_amount'] : null,
                ]);
            }
        } catch (\Throwable $e) {
        }
        $stmt = $this->db->prepare("INSERT INTO historic_documents ({$cols}) VALUES ({$vals})");
        $stmt->execute($params);
        $id = (int)$this->db->lastInsertId();
        $this->replaceLines($id, $lines);
        return $id;
    }

    /** @param list<array<string,mixed>> $lines */
    public function replaceLines(int $documentId, array $lines): void
    {
        $this->db->prepare('DELETE FROM historic_document_lines WHERE historic_document_id=?')->execute([$documentId]);
        $ins = $this->db->prepare(
            "INSERT INTO historic_document_lines
              (historic_document_id, line_no, product_id, product_name, batch_number, expiry_date, quantity, unit, notes)
             VALUES (?,?,?,?,?,?,?,?,?)"
        );
        $n = 0;
        foreach ($lines as $ln) {
            $batch = trim((string)($ln['batch_number'] ?? ''));
            $pname = trim((string)($ln['product_name'] ?? ''));
            $pid = (int)($ln['product_id'] ?? 0);
            if ($batch === '' && $pname === '' && $pid <= 0) {
                continue;
            }
            if ($pname === '' && $pid > 0) {
                $ps = $this->db->prepare('SELECT name FROM products WHERE id=? LIMIT 1');
                $ps->execute([$pid]);
                $pname = (string)($ps->fetchColumn() ?: '');
            }
            $n++;
            $ins->execute([
                $documentId,
                $n,
                $pid > 0 ? $pid : null,
                $pname !== '' ? $pname : null,
                $batch !== '' ? $batch : null,
                !empty($ln['expiry_date']) ? $ln['expiry_date'] : null,
                isset($ln['quantity']) && $ln['quantity'] !== '' ? (float)$ln['quantity'] : null,
                !empty($ln['unit']) ? $ln['unit'] : null,
                !empty($ln['notes']) ? $ln['notes'] : null,
            ]);
        }
    }

    public function void(int $id, string $reason, int $userId = 0): array
    {
        return SoftLifecycle::void(
            'historic_documents',
            $id,
            $reason,
            'Historic Documents',
            'historic_document'
        );
    }

    /**
     * Update metadata / lines / optional replacement PDF. Active records only.
     *
     * @param array<string,mixed> $data
     * @param list<array<string,mixed>> $lines
     */
    public function update(int $id, array $data, array $lines, int $userId = 0): bool
    {
        $existing = $this->find($id);
        if (!$existing || ($existing['status'] ?? '') !== 'active') {
            return false;
        }

        $type = (string)$data['document_type'];
        $docDate = (string)$data['document_date'];
        $latestExpiry = null;
        foreach ($lines as $ln) {
            $ex = $ln['expiry_date'] ?? null;
            if ($ex && ($latestExpiry === null || $ex > $latestExpiry)) {
                $latestExpiry = $ex;
            }
        }
        $retainClass = (string)($data['retention_class'] ?? '5y');
        $retainUntil = self::computeRetainUntil($retainClass, $docDate, $latestExpiry);

        $hasAmt = false;
        try {
            $hasAmt = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='historic_documents' AND COLUMN_NAME='gross_amount'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
        }

        $sets = [
            'document_type=?',
            'title=?',
            'reference_number=?',
            'document_date=?',
            'party_type=?',
            'party_id=?',
            'party_name=?',
            'site_id=?',
            'retention_class=?',
            'retain_until=?',
            'summary=?',
            'source_note=?',
            'updated_at=NOW()',
        ];
        $params = [
            $type,
            $data['title'],
            $data['reference_number'] ?: null,
            $docDate,
            $data['party_type'] ?? 'none',
            !empty($data['party_id']) ? (int)$data['party_id'] : null,
            $data['party_name'] ?: null,
            !empty($data['site_id']) ? (int)$data['site_id'] : null,
            $retainClass,
            $retainUntil,
            $data['summary'] ?: null,
            $data['source_note'] ?: null,
        ];

        if ($hasAmt) {
            array_splice($sets, 3, 0, ['gross_amount=?']);
            array_splice($params, 3, 0, [
                ($data['gross_amount'] ?? '') !== '' && $data['gross_amount'] !== null
                    ? (float)$data['gross_amount'] : null,
            ]);
        }

        if (!empty($data['file_path'])) {
            $sets[] = 'file_path=?';
            $sets[] = 'original_filename=?';
            $sets[] = 'mime_type=?';
            $sets[] = 'sha256=?';
            $sets[] = 'file_size=?';
            $params[] = $data['file_path'];
            $params[] = $data['original_filename'] ?? null;
            $params[] = $data['mime_type'] ?? null;
            $params[] = $data['sha256'] ?? null;
            $params[] = $data['file_size'] ?? null;
        }

        $params[] = $id;
        $sql = 'UPDATE historic_documents SET ' . implode(', ', $sets) . ' WHERE id=? AND status=\'active\'';
        $this->db->prepare($sql)->execute($params);
        $this->replaceLines($id, $lines);
        return true;
    }
}
