<?php
namespace App\Models;

use App\Core\Model;
use App\Helpers\Auth;
use App\Services\AuditService;
use App\Services\Gs1Parser;
use App\Services\SoftLifecycle;

/**
 * Staged data import jobs with live write for products + stock_batches on validated→imported.
 * Other targets remain validate/stage-only. SoftLifecycle void; no hard delete.
 */
class DataImport extends Model
{
    public const TARGETS = [
        'suppliers' => 'Suppliers',
        'customers' => 'Customers',
        'products' => 'Products',
        'stock_batches' => 'Batch / Stock',
        'training_matrix' => 'Training Matrix',
        'equipment_assets' => 'Equipment Assets',
    ];

    /** Targets that write live entities when advanced to imported. */
    public const LIVE_TARGETS = ['products', 'stock_batches'];

    public const STATUS = [
        'draft' => 'Draft',
        'validated' => 'Validated',
        'failed' => 'Failed',
        'imported' => 'Imported',
        'void' => 'Void',
    ];

    /** Forward path. Create/validate may set validated|failed directly. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'draft' => ['validated', 'failed'],
        'validated' => ['imported', 'failed'],
        'failed' => [],
        'imported' => [],
    ];

    public function jobs(): array
    {
        return $this->db->query(
            'SELECT j.*,u.name created_by_name FROM data_import_jobs j
             LEFT JOIN users u ON u.id=j.created_by
             ORDER BY j.created_at DESC,j.id DESC LIMIT 100'
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM data_import_jobs WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function rows(int $id): array
    {
        $s = $this->db->prepare(
            "SELECT * FROM data_import_rows
             WHERE job_id=? AND COALESCE(status,'active')<>'void'
             ORDER BY `row_number`,id"
        );
        $s->execute([$id]);
        return $s->fetchAll();
    }

    public function create(array $d, int $by): int
    {
        @set_time_limit(300);
        $this->db->beginTransaction();
        try {
            $hasChangedAt = $this->hasStatusChangedAt();
            if ($hasChangedAt) {
                $s = $this->db->prepare(
                    'INSERT INTO data_import_jobs (job_number,target_entity,source_filename,raw_payload,status,status_changed_at,created_by) VALUES (?,?,?,?,?,NOW(),?)'
                );
                $s->execute([$this->nextNumber(), $d['target_entity'], $d['source_filename'] ?: null, $d['raw_payload'], 'draft', $by]);
            } else {
                $s = $this->db->prepare(
                    'INSERT INTO data_import_jobs (job_number,target_entity,source_filename,raw_payload,status,created_by) VALUES (?,?,?,?,?,?)'
                );
                $s->execute([$this->nextNumber(), $d['target_entity'], $d['source_filename'] ?: null, $d['raw_payload'], 'draft', $by]);
            }
            $id = (int)$this->db->lastInsertId();
            [$total, $valid, $invalid] = $this->validateRows($id, $d['target_entity'], $d['raw_payload']);
            $final = $invalid ? 'failed' : 'validated';
            if ($hasChangedAt) {
                $this->db->prepare(
                    'UPDATE data_import_jobs SET row_count=?,valid_count=?,invalid_count=?,status=?,status_changed_at=NOW() WHERE id=?'
                )->execute([$total, $valid, $invalid, $final, $id]);
            } else {
                $this->db->prepare(
                    'UPDATE data_import_jobs SET row_count=?,valid_count=?,invalid_count=?,status=? WHERE id=?'
                )->execute([$total, $valid, $invalid, $final, $id]);
            }
            $this->db->commit();
            return $id;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Start a batched Products CSV import (shared-hosting safe).
     * Saves the CSV under storage/private/data_imports/ and returns a job that continueProductStreamImport() advances.
     *
     * @return array{ok:bool,message:string,job_id?:int}
     */
    public function beginProductStreamImport(string $absoluteCsvPath, string $sourceFilename, int $by): array
    {
        @set_time_limit(60);
        @ini_set('memory_limit', '256M');

        $gate = $this->liveImportPermissionGate('products');
        if ($gate !== null) {
            return ['ok' => false, 'message' => $gate];
        }
        if (!is_readable($absoluteCsvPath)) {
            return ['ok' => false, 'message' => 'Could not read uploaded CSV.'];
        }

        $fh = fopen($absoluteCsvPath, 'rb');
        if ($fh === false) {
            return ['ok' => false, 'message' => 'Could not open CSV file.'];
        }
        $headers = fgetcsv($fh, 0, ',', '"', '\\');
        fclose($fh);
        if ($headers === false) {
            return ['ok' => false, 'message' => 'CSV has no header row.'];
        }
        $headers = array_map(static fn($h) => trim((string)$h), $headers);
        foreach ($this->requiredHeaders('products') as $r) {
            if (!in_array($r, $headers, true)) {
                return ['ok' => false, 'message' => 'Missing CSV column: ' . $r];
            }
        }

        $root = dirname(__DIR__, 2);
        $dir = $root . '/storage/private/data_imports';
        if (!is_dir($dir) && !@mkdir($dir, 0750, true)) {
            return ['ok' => false, 'message' => 'Could not create private data_imports folder on server.'];
        }

        $state = [
            'v' => 1,
            'rel' => '',
            'source' => $sourceFilename,
            'headers' => $headers,
            'offset' => 0,
            'byte_pos' => 0,
            'created' => 0,
            'skipped' => 0,
            'invalid' => 0,
            'done' => 0,
            'by' => $by,
        ];
        $payload = $this->encodeStreamState($state);

        $hasChangedAt = $this->hasStatusChangedAt();
        if ($hasChangedAt) {
            $this->db->prepare(
                'INSERT INTO data_import_jobs (job_number,target_entity,source_filename,raw_payload,status,status_changed_at,created_by) VALUES (?,?,?,?,?,NOW(),?)'
            )->execute([$this->nextNumber(), 'products', $sourceFilename ?: null, $payload, 'validated', $by]);
        } else {
            $this->db->prepare(
                'INSERT INTO data_import_jobs (job_number,target_entity,source_filename,raw_payload,status,created_by) VALUES (?,?,?,?,?,?)'
            )->execute([$this->nextNumber(), 'products', $sourceFilename ?: null, $payload, 'validated', $by]);
        }
        $jobId = (int)$this->db->lastInsertId();

        $rel = 'storage/private/data_imports/job_' . $jobId . '.csv';
        $dest = $root . '/' . $rel;
        if (!@copy($absoluteCsvPath, $dest)) {
            $this->db->prepare('UPDATE data_import_jobs SET status=? WHERE id=?')->execute(['failed', $jobId]);
            return ['ok' => false, 'message' => 'Could not store CSV for batched import.', 'job_id' => $jobId];
        }
        @chmod($dest, 0640);

        $state['rel'] = $rel;
        $this->saveStreamState($jobId, $state, 0, 0, 0, 'validated');

        return [
            'ok' => true,
            'job_id' => $jobId,
            'message' => 'Product CSV stored. Import will continue in small batches (avoids server timeout).',
        ];
    }

    /**
     * Process the next batch of a product stream import.
     *
     * @return array{ok:bool,done:bool,message:string,job_id:int,created?:int,skipped?:int,invalid?:int,offset?:int}
     */
    public function continueProductStreamImport(int $jobId, int $batchSize = 120): array
    {
        @set_time_limit(90);
        @ini_set('memory_limit', '256M');

        $gate = $this->liveImportPermissionGate('products');
        if ($gate !== null) {
            return ['ok' => false, 'done' => true, 'message' => $gate, 'job_id' => $jobId];
        }

        $job = $this->find($jobId);
        if (!$job || (string)($job['target_entity'] ?? '') !== 'products') {
            return ['ok' => false, 'done' => true, 'message' => 'Import job not found.', 'job_id' => $jobId];
        }
        if ((string)$job['status'] === 'void') {
            return ['ok' => false, 'done' => true, 'message' => 'Import job is void.', 'job_id' => $jobId];
        }
        if ((string)$job['status'] === 'imported') {
            return ['ok' => true, 'done' => true, 'message' => 'Import already finished.', 'job_id' => $jobId];
        }

        $state = $this->decodeStreamState((string)($job['raw_payload'] ?? ''));
        if ($state === null) {
            return ['ok' => false, 'done' => true, 'message' => 'This job is not a batched product stream import.', 'job_id' => $jobId];
        }
        if (!empty($state['done'])) {
            return [
                'ok' => true,
                'done' => true,
                'job_id' => $jobId,
                'created' => (int)$state['created'],
                'skipped' => (int)$state['skipped'],
                'invalid' => (int)$state['invalid'],
                'offset' => (int)$state['offset'],
                'message' => 'Import already finished.',
            ];
        }

        $root = dirname(__DIR__, 2);
        $path = $root . '/' . ltrim((string)$state['rel'], '/');
        if (!is_readable($path)) {
            $this->saveStreamState($jobId, $state, (int)$state['offset'], (int)$state['created'], (int)$state['skipped'] + (int)$state['invalid'], 'failed');
            return ['ok' => false, 'done' => true, 'message' => 'Stored CSV missing on server. Re-upload the file.', 'job_id' => $jobId];
        }

        $headers = $state['headers'];
        $required = $this->requiredHeaders('products');
        $by = (int)($state['by'] ?: ($job['created_by'] ?? 0));
        $offset = (int)$state['offset'];
        $created = (int)$state['created'];
        $skipped = (int)$state['skipped'];
        $invalid = (int)$state['invalid'];
        $profileId = $this->defaultStorageProfileId();
        if ($profileId <= 0) {
            return ['ok' => false, 'done' => true, 'message' => 'No storage profile available for product import.', 'job_id' => $jobId];
        }

        $fh = fopen($path, 'rb');
        if ($fh === false) {
            return ['ok' => false, 'done' => true, 'message' => 'Could not open stored CSV.', 'job_id' => $jobId];
        }

        $bytePos = (int)($state['byte_pos'] ?? 0);
        if ($bytePos > 0) {
            fseek($fh, $bytePos);
        } else {
            // First batch: skip header, then remember position for resume.
            fgetcsv($fh, 0, ',', '"', '\\');
        }

        $product = new Product();
        $batchProcessed = 0;
        $batchCreated = 0;
        $eof = false;

        try {
            while ($batchProcessed < $batchSize) {
                $cols = fgetcsv($fh, 0, ',', '"', '\\');
                if ($cols === false) {
                    $eof = true;
                    break;
                }
                if ($cols === [null] || (count($cols) === 1 && trim((string)($cols[0] ?? '')) === '')) {
                    continue;
                }
                $batchProcessed++;
                $offset++;

                $data = [];
                foreach ($headers as $i => $h) {
                    if ($h === '') {
                        continue;
                    }
                    $data[$h] = trim((string)($cols[$i] ?? ''));
                }
                if (!empty($data['barcode'])) {
                    $digits = preg_replace('/\D+/', '', (string)$data['barcode']) ?? '';
                    if (preg_match('/^\d{8,14}$/', $digits)) {
                        $data['barcode'] = Gs1Parser::normalizeGtin($digits);
                    }
                }

                $missing = false;
                foreach ($required as $r) {
                    if (($data[$r] ?? '') === '') {
                        $missing = true;
                        break;
                    }
                }
                if ($missing) {
                    $invalid++;
                    continue;
                }

                $sku = (string)$data['sku'];
                if ($product->skuExists($sku)) {
                    $skipped++;
                    continue;
                }
                $barcode = (string)($data['barcode'] ?? '');
                if ($barcode !== '' && $product->barcodeExists($barcode)) {
                    $skipped++;
                    continue;
                }

                try {
                    $this->importProductRowFast($data, $by, $profileId);
                    $created++;
                    $batchCreated++;
                } catch (\Throwable $e) {
                    $invalid++;
                }
            }
            $bytePos = (int)ftell($fh);
            fclose($fh);
        } catch (\Throwable $e) {
            if (is_resource($fh)) {
                fclose($fh);
            }
            $state['offset'] = $offset;
            $state['byte_pos'] = $bytePos;
            $state['created'] = $created;
            $state['skipped'] = $skipped;
            $state['invalid'] = $invalid;
            $this->saveStreamState($jobId, $state, $offset, $created, $invalid + $skipped, 'failed');
            return ['ok' => false, 'done' => true, 'message' => 'Batch failed: ' . $e->getMessage(), 'job_id' => $jobId];
        }

        $state['offset'] = $offset;
        $state['byte_pos'] = $bytePos;
        $state['created'] = $created;
        $state['skipped'] = $skipped;
        $state['invalid'] = $invalid;

        if ($eof || $batchProcessed === 0) {
            $state['done'] = 1;
            $final = $created > 0 ? 'imported' : 'failed';
            $this->saveStreamState($jobId, $state, $offset, $created, $invalid + $skipped, $final);
            AuditService::created(
                'Data Imports',
                "Batched product import finished: {$created} created, {$skipped} skipped, {$invalid} invalid from {$state['source']}",
                $jobId,
                'data_import',
                ['created' => $created, 'skipped' => $skipped, 'invalid' => $invalid]
            );
            return [
                'ok' => $created > 0,
                'done' => true,
                'job_id' => $jobId,
                'created' => $created,
                'skipped' => $skipped,
                'invalid' => $invalid,
                'offset' => $offset,
                'message' => "Finished: {$created} created, {$skipped} skipped (duplicates), {$invalid} invalid, of {$offset} rows.",
            ];
        }

        $this->saveStreamState($jobId, $state, $offset, $created, $invalid + $skipped, 'validated');
        AuditService::updated(
            'Data Imports',
            "Batched product import progress: +{$batchCreated} this batch; total created {$created} / processed {$offset}",
            $jobId,
            'data_import',
            [],
            ['created' => $created, 'offset' => $offset]
        );

        return [
            'ok' => true,
            'done' => false,
            'job_id' => $jobId,
            'created' => $created,
            'skipped' => $skipped,
            'invalid' => $invalid,
            'offset' => $offset,
            'message' => "Progress: {$created} created, {$skipped} skipped, {$invalid} invalid — processed {$offset} rows. Continuing…",
        ];
    }

    public function isProductStreamPending(?array $job): bool
    {
        if (!$job || (string)($job['target_entity'] ?? '') !== 'products') {
            return false;
        }
        if (!in_array((string)$job['status'], ['validated', 'draft'], true)) {
            return false;
        }
        $state = $this->decodeStreamState((string)($job['raw_payload'] ?? ''));
        return $state !== null && empty($state['done']);
    }

    /** @return array<string,mixed>|null */
    private function decodeStreamState(string $payload): ?array
    {
        if (!str_starts_with($payload, "STREAM_BATCH_V1\n")) {
            return null;
        }
        $json = trim(substr($payload, strlen("STREAM_BATCH_V1\n")));
        $data = json_decode($json, true);
        return is_array($data) ? $data : null;
    }

    /** @param array<string,mixed> $state */
    private function encodeStreamState(array $state): string
    {
        return "STREAM_BATCH_V1\n" . json_encode($state, JSON_UNESCAPED_SLASHES);
    }

    /** @param array<string,mixed> $state */
    private function saveStreamState(int $jobId, array $state, int $rowCount, int $validCount, int $invalidCount, string $status): void
    {
        $payload = $this->encodeStreamState($state);
        if ($this->hasStatusChangedAt()) {
            $this->db->prepare(
                'UPDATE data_import_jobs SET raw_payload=?, row_count=?, valid_count=?, invalid_count=?, status=?, status_changed_at=NOW() WHERE id=?'
            )->execute([$payload, $rowCount, $validCount, $invalidCount, $status, $jobId]);
        } else {
            $this->db->prepare(
                'UPDATE data_import_jobs SET raw_payload=?, row_count=?, valid_count=?, invalid_count=?, status=? WHERE id=?'
            )->execute([$payload, $rowCount, $validCount, $invalidCount, $status, $jobId]);
        }
    }

    /**
     * Fast path for batched dm+d import: no per-row audit; existence already checked by caller.
     */
    private function importProductRowFast(array $data, int $by, int $profileId): int
    {
        $sku = trim((string)($data['sku'] ?? ''));
        $barcode = trim((string)($data['barcode'] ?? ''));
        if ($barcode !== '' && preg_match('/^\d{8,14}$/', preg_replace('/\D+/', '', $barcode) ?? '')) {
            $barcode = Gs1Parser::normalizeGtin($barcode);
        }

        $d = [
            'name' => trim((string)$data['name']),
            'generic_name' => trim((string)($data['generic_name'] ?? '')),
            'brand' => trim((string)($data['brand'] ?? '')),
            'manufacturer' => trim((string)($data['manufacturer'] ?? '')),
            'category' => trim((string)$data['category']),
            'form' => trim((string)($data['form'] ?? '')),
            'strength' => trim((string)($data['strength'] ?? '')),
            'unit' => trim((string)($data['unit'] ?? '')) ?: 'each',
            'pack_size' => trim((string)($data['pack_size'] ?? '')),
            'sku' => $sku,
            'barcode' => $barcode,
            'supplier_id' => '',
            'reorder_level' => 0,
            'reorder_quantity' => 0,
            'max_stock' => '',
            'cost_price' => 0,
            'selling_price' => 0,
            'vat_rate' => 20,
            'licence_number' => '',
            'controlled_drug_schedule' => 'none',
            'refrigeration_required' => 0,
            'cold_chain_required' => 0,
            'storage_profile_id' => $profileId,
            'min_temp_celsius' => '',
            'max_temp_celsius' => '',
            'status' => 'active',
            'last_batch_number' => '',
            'last_expiry_date' => '',
        ];

        return (new Product())->create($d, $by);
    }

    /**
     * Legacy helper: payload → temp file → begin (then caller must continue).
     *
     * @return array{ok:bool,message:string,job_id?:int}
     */
    public function streamImportProducts(string $payload, string $sourceFilename, int $by): array
    {
        $tmp = tempnam(sys_get_temp_dir(), 'prodcsv_');
        if ($tmp === false) {
            return ['ok' => false, 'message' => 'Could not create temp file for import.'];
        }
        file_put_contents($tmp, $payload);
        try {
            return $this->beginProductStreamImport($tmp, $sourceFilename, $by);
        } finally {
            @unlink($tmp);
        }
    }

    /**
     * @return array{ok:bool,message:string,job_id?:int}
     */
    public function streamImportProductsFromFile(string $path, string $sourceFilename, int $by): array
    {
        return $this->beginProductStreamImport($path, $sourceFilename, $by);
    }

    private function validateRows(int $jobId, string $target, string $payload): array
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($payload));
        if (!$lines) {
            return [0, 0, 0];
        }
        $headers = str_getcsv(array_shift($lines));
        $headers = array_map(static fn($h) => trim((string)$h), $headers);
        $required = $this->requiredHeaders($target);
        $total = 0;
        $valid = 0;
        $invalid = 0;
        $seenSku = [];
        $seenBarcode = [];
        $seenBatch = [];

        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $total++;
            $cols = str_getcsv($line);
            $data = [];
            foreach ($headers as $i => $h) {
                if ($h === '') {
                    continue;
                }
                $data[$h] = trim((string)($cols[$i] ?? ''));
            }
            if ($target === 'products' && !empty($data['barcode'])) {
                $digits = preg_replace('/\D+/', '', (string)$data['barcode']) ?? '';
                if (preg_match('/^\d{8,14}$/', $digits)) {
                    $data['barcode'] = Gs1Parser::normalizeGtin($digits);
                }
            }
            $missing = [];
            foreach ($required as $r) {
                if (!array_key_exists($r, $data) || $data[$r] === '') {
                    $missing[] = $r;
                }
            }
            $extraMsg = '';
            if (!$missing) {
                $extraMsg = $this->validateRowSemantics($target, $data, $seenSku, $seenBarcode, $seenBatch);
            }
            if ($missing) {
                $status = 'invalid';
                $msg = 'Missing required: ' . implode(', ', $missing);
                $invalid++;
            } elseif ($extraMsg !== '') {
                $status = 'invalid';
                $msg = $extraMsg;
                $invalid++;
            } else {
                $status = 'valid';
                $msg = in_array($target, self::LIVE_TARGETS, true)
                    ? 'Ready for live import'
                    : 'Ready for staged import';
                $valid++;
            }
            try {
                $this->db->prepare(
                    'INSERT INTO data_import_rows (job_id, `row_number`, row_json, validation_status, validation_message, status) VALUES (?,?,?,?,?,\'active\')'
                )->execute([$jobId, $total, json_encode($data), $status, $msg]);
            } catch (\Throwable $e) {
                $this->db->prepare(
                    'INSERT INTO data_import_rows (job_id, `row_number`, row_json, validation_status, validation_message) VALUES (?,?,?,?,?)'
                )->execute([$jobId, $total, json_encode($data), $status, $msg]);
            }
        }
        return [$total, $valid, $invalid];
    }

    /**
     * Semantic checks for live-capable targets (duplicates, dates, FKs).
     * @param array<string,bool> $seenSku
     * @param array<string,bool> $seenBarcode
     * @param array<string,bool> $seenBatch
     */
    private function validateRowSemantics(string $target, array $data, array &$seenSku, array &$seenBarcode, array &$seenBatch): string
    {
        if ($target === 'products') {
            $sku = (string)$data['sku'];
            $skuKey = strtolower($sku);
            if (isset($seenSku[$skuKey])) {
                return 'Duplicate SKU in this file.';
            }
            $seenSku[$skuKey] = true;
            $product = new Product();
            if ($product->skuExists($sku)) {
                return 'SKU already exists in Product Master (skip/update not performed).';
            }
            $barcode = (string)($data['barcode'] ?? '');
            if ($barcode !== '') {
                $bcKey = strtolower($barcode); // already GTIN-normalized in validateRows when numeric
                if (isset($seenBarcode[$bcKey])) {
                    return 'Duplicate barcode in this file.';
                }
                $seenBarcode[$bcKey] = true;
                if ($product->barcodeExists($barcode)) {
                    return 'Barcode already exists on another product.';
                }
            }
            $profileCode = (string)($data['storage_profile_code'] ?? '');
            if ($profileCode !== '') {
                $sp = (new StorageProfile())->findByCode($profileCode);
                if (!$sp || ($sp['status'] ?? '') !== 'active') {
                    return 'Unknown or inactive storage_profile_code.';
                }
            } elseif (!$this->defaultStorageProfileId()) {
                return 'No default storage profile (ambient) available; set storage_profile_code.';
            }
            $pack = (string)($data['pack_size'] ?? '');
            if ($pack !== '') {
                $packErr = Product::validatePackSize($pack);
                if ($packErr !== null) {
                    return $packErr;
                }
            }
            return '';
        }

        if ($target === 'stock_batches') {
            $sku = (string)$data['product_sku'];
            $product = (new Product())->findBySku($sku);
            if (!$product) {
                return 'product_sku not found in Product Master.';
            }
            if (($product['status'] ?? '') !== 'active') {
                return 'Product is not active; cannot import batch.';
            }
            $batchNo = (string)$data['batch_number'];
            $batchKey = strtolower($sku . '|' . $batchNo);
            if (isset($seenBatch[$batchKey])) {
                return 'Duplicate product_sku + batch_number in this file.';
            }
            $seenBatch[$batchKey] = true;
            $sb = new StockBatch();
            if ($sb->batchNumberExistsForProduct((int)$product['id'], $batchNo)) {
                return 'Batch number already exists for this product.';
            }
            $exp = (string)$data['expiry_date'];
            if (!$this->validDate($exp)) {
                return 'expiry_date must be YYYY-MM-DD.';
            }
            $qty = (float)$data['quantity_available'];
            if ($qty <= 0) {
                return 'quantity_available must be greater than zero.';
            }
            $siteCode = (string)($data['site_code'] ?? '');
            if ($siteCode === '') {
                return 'site_code is required for live batch import.';
            }
            if (!$this->findSiteIdByCode($siteCode)) {
                return 'Unknown site_code.';
            }
            return '';
        }

        return '';
    }

    private function requiredHeaders(string $target): array
    {
        return [
            'suppliers' => ['company_name', 'contact_name', 'email'],
            'customers' => ['customer_name', 'licence_number'],
            'products' => ['name', 'sku', 'category'],
            'stock_batches' => ['product_sku', 'batch_number', 'expiry_date', 'quantity_available', 'site_code'],
            'training_matrix' => ['user_email', 'training_title', 'due_date'],
            'equipment_assets' => ['asset_name', 'asset_type', 'site'],
        ][$target] ?? [];
    }

    /** Optional columns included in downloadable templates. */
    private function optionalHeaders(string $target): array
    {
        return [
            'products' => [
                'barcode', 'manufacturer', 'generic_name', 'brand', 'form', 'strength',
                'pack_size', 'unit', 'storage_profile_code', 'notes',
            ],
            'stock_batches' => ['notes'],
            'suppliers' => ['notes'],
            'customers' => ['notes'],
            'training_matrix' => ['notes'],
            'equipment_assets' => ['notes'],
        ][$target] ?? ['notes'];
    }

    public function template(string $target): string
    {
        $headers = array_merge($this->requiredHeaders($target), $this->optionalHeaders($target));
        return implode(',', $headers) . "\n";
    }

    public function kpis(): array
    {
        return [
            'jobs' => (int)$this->db->query('SELECT COUNT(*) FROM data_import_jobs WHERE status<>"void"')->fetchColumn(),
            'failed' => (int)$this->db->query("SELECT COUNT(*) FROM data_import_jobs WHERE status='failed'")->fetchColumn(),
            'valid_rows' => (int)$this->db->query('SELECT COALESCE(SUM(valid_count),0) FROM data_import_jobs WHERE status<>"void"')->fetchColumn(),
            'invalid_rows' => (int)$this->db->query('SELECT COALESCE(SUM(invalid_count),0) FROM data_import_jobs WHERE status<>"void"')->fetchColumn(),
        ];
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

    /**
     * validated→imported performs live writes for products / stock_batches.
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Import job not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['imported', 'void'], true)) {
            return ['ok' => false, 'message' => "Import job is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }
        if ($to === 'imported' && (int)($row['invalid_count'] ?? 0) > 0) {
            return ['ok' => false, 'message' => 'Cannot mark imported while invalid rows remain.', 'from' => $from, 'to' => $to];
        }
        if ($to === 'validated' && (int)($row['invalid_count'] ?? 0) > 0) {
            return ['ok' => false, 'message' => 'Cannot mark validated while invalid rows remain.', 'from' => $from, 'to' => $to];
        }

        $target = (string)$row['target_entity'];
        if ($to === 'imported' && in_array($target, self::LIVE_TARGETS, true)) {
            $perm = $this->liveImportPermissionGate($target);
            if ($perm !== null) {
                return ['ok' => false, 'message' => $perm, 'from' => $from, 'to' => $to];
            }
            return $this->commitLiveImportAndMark($id, $target, $by, $from);
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($this->hasStatusChangedAt()) {
            $sets[] = 'status_changed_at=NOW()';
        }
        $params[] = $id;
        $this->db->prepare('UPDATE data_import_jobs SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        $msg = $to === 'imported'
            ? 'Marked imported (staged complete; live entity write not performed for this target).'
            : 'Status advanced from ' . $from . ' to ' . $to . '.';
        return ['ok' => true, 'message' => $msg, 'from' => $from, 'to' => $to];
    }

    /** Require matching module create rights for live Product / Batch import. */
    private function liveImportPermissionGate(string $target): ?string
    {
        if ($target === 'products' && !Auth::hasAccess('products', 'create')) {
            return 'Live product import requires Products create permission.';
        }
        if ($target === 'stock_batches' && !Auth::hasAccess('stock_batches', 'create')) {
            return 'Live batch import requires Batch / Stock create permission.';
        }
        return null;
    }

    /**
     * Live rows + job status→imported in one transaction (no orphan writes).
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    private function commitLiveImportAndMark(int $jobId, string $target, int $by, string $from): array
    {
        $rows = $this->rows($jobId);
        $created = 0;
        $this->db->beginTransaction();
        try {
            foreach ($rows as $row) {
                if (($row['validation_status'] ?? '') !== 'valid') {
                    continue;
                }
                $data = json_decode((string)$row['row_json'], true);
                if (!is_array($data)) {
                    throw new \RuntimeException('Invalid row JSON at row ' . $row['row_number']);
                }
                if ($target === 'products') {
                    $this->importProductRow($data, $by);
                } elseif ($target === 'stock_batches') {
                    $this->importBatchRow($data, $by);
                }
                $created++;
                $this->db->prepare(
                    "UPDATE data_import_rows SET validation_message=? WHERE id=?"
                )->execute(['Imported live', $row['id']]);
            }

            $sets = ['status=?'];
            $params = ['imported'];
            if ($this->hasStatusChangedAt()) {
                $sets[] = 'status_changed_at=NOW()';
            }
            $params[] = $jobId;
            $this->db->prepare('UPDATE data_import_jobs SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            return [
                'ok' => false,
                'message' => 'Live import failed: ' . $e->getMessage(),
                'from' => $from,
                'to' => 'imported',
            ];
        }

        AuditService::created(
            'Data Imports',
            "Live imported {$created} {$target} row(s) from job #{$jobId}",
            $jobId,
            'data_import',
            ['target' => $target, 'created' => $created]
        );

        return [
            'ok' => true,
            'message' => "Live import complete: {$created} {$target} row(s) written.",
            'from' => $from,
            'to' => 'imported',
        ];
    }

    private function importProductRow(array $data, int $by): int
    {
        $product = new Product();
        $sku = trim((string)($data['sku'] ?? ''));
        if ($product->skuExists($sku)) {
            throw new \RuntimeException("SKU '{$sku}' already exists (re-validate required).");
        }
        $barcode = trim((string)($data['barcode'] ?? ''));
        if ($barcode !== '') {
            // Store digits as GTIN-14 when the value is numeric (matches pack-scan lookup).
            if (preg_match('/^\d{8,14}$/', preg_replace('/\D+/', '', $barcode) ?? '')) {
                $barcode = Gs1Parser::normalizeGtin($barcode);
            }
            if ($product->barcodeExists($barcode)) {
                throw new \RuntimeException("Barcode '{$barcode}' already exists (re-validate required).");
            }
        }

        $profileId = 0;
        $profileCode = trim((string)($data['storage_profile_code'] ?? ''));
        if ($profileCode !== '') {
            $sp = (new StorageProfile())->findByCode($profileCode);
            $profileId = $sp ? (int)$sp['id'] : 0;
        }
        if ($profileId <= 0) {
            $profileId = $this->defaultStorageProfileId();
        }
        if ($profileId <= 0) {
            throw new \RuntimeException('No storage profile available for product import.');
        }

        $d = [
            'name' => trim((string)$data['name']),
            'generic_name' => trim((string)($data['generic_name'] ?? '')),
            'brand' => trim((string)($data['brand'] ?? '')),
            'manufacturer' => trim((string)($data['manufacturer'] ?? '')),
            'category' => trim((string)$data['category']),
            'form' => trim((string)($data['form'] ?? '')),
            'strength' => trim((string)($data['strength'] ?? '')),
            'unit' => trim((string)($data['unit'] ?? '')) ?: 'each',
            'pack_size' => trim((string)($data['pack_size'] ?? '')),
            'sku' => $sku,
            'barcode' => $barcode,
            'supplier_id' => '',
            'reorder_level' => 0,
            'reorder_quantity' => 0,
            'max_stock' => '',
            'cost_price' => 0,
            'selling_price' => 0,
            'vat_rate' => 20,
            'licence_number' => '',
            'controlled_drug_schedule' => 'none',
            'refrigeration_required' => 0,
            'cold_chain_required' => 0,
            'storage_profile_id' => $profileId,
            'min_temp_celsius' => '',
            'max_temp_celsius' => '',
            'status' => 'active',
            'last_batch_number' => '',
            'last_expiry_date' => '',
        ];
        $notes = trim((string)($data['notes'] ?? ''));
        // notes column may not exist on products — ignore for create payload

        $id = $product->create($d, $by);
        AuditService::created(
            'Products',
            "Imported product {$d['name']} (SKU {$sku})" . ($notes !== '' ? "; notes: {$notes}" : ''),
            $id,
            'product',
            $d
        );
        return $id;
    }

    private function importBatchRow(array $data, int $by): int
    {
        $sku = trim((string)$data['product_sku']);
        $product = (new Product())->findBySku($sku);
        if (!$product) {
            throw new \RuntimeException("product_sku '{$sku}' not found.");
        }
        if (($product['status'] ?? '') !== 'active') {
            throw new \RuntimeException("Product '{$sku}' is not active.");
        }
        $batchNo = trim((string)$data['batch_number']);
        $sb = new StockBatch();
        if ($sb->batchNumberExistsForProduct((int)$product['id'], $batchNo)) {
            throw new \RuntimeException("Batch {$batchNo} already exists for {$sku}.");
        }
        $siteId = $this->findSiteIdByCode((string)$data['site_code']);
        if (!$siteId) {
            throw new \RuntimeException('Unknown site_code.');
        }
        $qty = (float)$data['quantity_available'];
        $d = [
            'product_id' => (int)$product['id'],
            'batch_number' => $batchNo,
            'expiry_date' => (string)$data['expiry_date'],
            'supplier_id' => '',
            'purchase_order_id' => '',
            'delivery_id' => '',
            'purchase_date' => '',
            'site_id' => $siteId,
            'storage_location' => '',
            'quantity_received' => $qty,
            'status' => 'available',
            'status_reason' => '',
            'linked_purchase_invoice' => '',
            'notes' => trim((string)($data['notes'] ?? 'Imported via Data Import')),
        ];
        $id = $sb->create($d, $by);
        AuditService::created(
            'Batch/Stock',
            "Imported batch {$batchNo} for {$sku}, qty {$qty}",
            $id,
            'stock_batch',
            $d
        );
        return $id;
    }

    private function defaultStorageProfileId(): int
    {
        $sp = (new StorageProfile())->findByCode('ambient');
        if ($sp && ($sp['status'] ?? '') === 'active') {
            return (int)$sp['id'];
        }
        try {
            $id = (int)$this->db->query(
                "SELECT id FROM storage_profiles WHERE status='active' ORDER BY sort_order, id LIMIT 1"
            )->fetchColumn();
            return $id;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    private function findSiteIdByCode(string $code): int
    {
        $code = trim($code);
        if ($code === '') {
            return 0;
        }
        try {
            $s = $this->db->prepare(
                "SELECT id FROM site_profiles WHERE site_code=? AND status IN ('active','under_review') LIMIT 1"
            );
            $s->execute([$code]);
            return (int)$s->fetchColumn();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    private function validDate(string $d): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
            return false;
        }
        $p = explode('-', $d);
        return checkdate((int)$p[1], (int)$p[2], (int)$p[0]);
    }

    public function voidRecord(int $id, string $reason): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Import job not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Import job is already void.'];
        }
        $result = SoftLifecycle::void(
            'data_import_jobs',
            $id,
            $reason,
            'Data Imports',
            'data_import',
            $row['job_number'] ?? ('#' . $id)
        );
        if ($result['ok']) {
            $this->voidRows($id, $reason);
        }
        return $result;
    }

    /** Soft-void child rows with parent job (never hard DELETE). */
    private function voidRows(int $jobId, string $reason): void
    {
        try {
            $hasTs = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='data_import_rows' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
            $ts = $hasTs ? ', status_changed_at=NOW()' : '';
            $this->db->prepare(
                "UPDATE data_import_rows SET status='void', void_reason=?{$ts}
                 WHERE job_id=? AND COALESCE(status,'active')<>'void'"
            )->execute([$reason ?: 'Parent data import job voided', $jobId]);
        } catch (\Throwable $e) {
        }
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for data import jobs. Use SoftLifecycle::void() with a mandatory reason.');
    }

    private function nextNumber(): string
    {
        $y = date('Y');
        $s = $this->db->prepare('SELECT job_number FROM data_import_jobs WHERE job_number LIKE ? ORDER BY id DESC LIMIT 1');
        $s->execute(["IMP-$y-%"]);
        $last = $s->fetchColumn();
        $n = ($last && preg_match('/(\d+)$/', $last, $m)) ? ((int)$m[1] + 1) : 1;
        return sprintf('IMP-%s-%04d', $y, $n);
    }

    private function hasStatusChangedAt(): bool
    {
        static $has = null;
        if ($has !== null) {
            return $has;
        }
        try {
            $has = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='data_import_jobs' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            $has = false;
        }
        return $has;
    }
}
