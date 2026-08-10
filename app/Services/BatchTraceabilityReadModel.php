<?php
namespace App\Services;

use App\Core\Database;
use App\Helpers\Auth;
use PDO;

/**
 * GET-only traceability read model.
 *
 * Source-proof rules used by every returned relationship:
 * - VERIFIED_FK: a declared/stable database key joins the records.
 * - VERIFIED_TRANSACTION_REFERENCE: an exact unique transaction reference joins the records.
 * - TEXT_REFERENCE_ONLY: text is displayed as evidence but is never promoted to a relational join.
 * - SOURCE_LINK_NOT_AVAILABLE: the current schema has no stable key.
 *
 * INFERRED_NOT_DISPLAYED relationships are deliberately absent. In particular, this service
 * never joins a GRN line to a stock lot by product name, batch text, or approximate reference.
 */
final class BatchTraceabilityReadModel
{
    public const VERIFIED_FK = 'VERIFIED_FK';
    public const VERIFIED_TRANSACTION_REFERENCE = 'VERIFIED_TRANSACTION_REFERENCE';
    public const TEXT_REFERENCE_ONLY = 'TEXT_REFERENCE_ONLY';
    public const SOURCE_LINK_NOT_AVAILABLE = 'SOURCE_LINK_NOT_AVAILABLE';

    public const STATUS_RECONCILED = 'RECONCILED FROM AVAILABLE DATA';
    public const STATUS_PARTIAL = 'PARTIALLY RECONCILED';
    public const STATUS_INVESTIGATE = 'INVESTIGATION REQUIRED';

    /**
     * Proven portal write semantics (verified against StockLedgerService::post,
     * StockBatch::voidMovement and Dispatch::revertStockMovements):
     *
     * - Every inserted movement row changes stock_batches.quantity_available immediately.
     * - Voiding a movement only sets status='void'; it never reverses the stored quantity.
     * - A compensating 'adjustment' row of -original_qty performs the actual reversal and
     *   is linked by reference 'VOID-MOV-{original_id}' plus original.voided_by_movement_id.
     * - A dispatch revert leaves the original sale ACTIVE and posts a positive 'adjustment'
     *   with the generated idempotency key 'dispatch-{dispatch_id}-batch-{batch_id}-revert'.
     *
     * Therefore the stored balance is reproduced by summing EVERY movement row (active and
     * void). Void and compensation are kept as a pair that nets to zero; neither side is
     * dropped and no pair is neutralised separately.
     */
    public const ROLE_NORMAL = 'NORMAL MOVEMENT';
    public const ROLE_VOIDED_ORIGINAL = 'ORIGINAL MOVEMENT VOIDED';
    public const ROLE_VOID_COMPENSATION = 'COMPENSATING MOVEMENT';
    public const ROLE_DISPATCH_REVERSAL = 'DISPATCH REVERSED';
    public const ROLE_REVERSAL_INCOMPLETE = 'REVERSAL LINK INCOMPLETE';

    public const DISPATCH_REVERSAL_UNPROVEN = 'DISPATCH REVERSAL NOT FULLY RECONCILED';

    /**
     * Ledger-coverage classification.
     *
     * Opening-event proof is structural, not date-based: StockBatch::create() inserts a lot
     * with quantity_available = 0 and immediately posts a 'receipt' movement for
     * quantity_received. Every lot the current write architecture creates — GRN acceptance,
     * stock-transfer destination and manual batch entry — therefore owns a receipt movement.
     * A lot carrying a ledger-era source key (goods_receiving_id / goods_receiving_item_id, or
     * being a stock_transfers.destination_batch_id) but no receipt movement is a real gap.
     * A lot with neither an opening movement nor such a source key never had its opening
     * ledgered, which is a historical baseline limitation rather than an integrity failure.
     */
    public const COVERAGE_COMPLETE = 'COMPLETE_LEDGER';
    public const COVERAGE_LEGACY = 'LEGACY_BASELINE_INCOMPLETE';
    public const COVERAGE_MODERN_GAP = 'MODERN_LEDGER_GAP';
    public const COVERAGE_CONFLICT = 'CONFLICTING_EVIDENCE';

    public const LEGACY_BASELINE_NOTICE = 'LEGACY MOVEMENT BASELINE INCOMPLETE';
    public const LEGACY_BASELINE_DETAIL =
        'Current stock is recorded, but the complete historical opening movement is not available.';
    public const DERIVED_BASELINE_LABEL = 'SNAPSHOT-DERIVED LEGACY OPENING BALANCE — NOT LEDGER EVIDENCE';
    public const TIMELINE_BASELINE_ROW = 'Legacy opening baseline not represented in movement ledger';
    public const TRANSFER_COUNTER_MOVEMENT_UNVERIFIED = 'TRANSFER COUNTER-MOVEMENT NOT VERIFIED';

    /**
     * Downstream rows and the reconciliation panel share one quantity model, so all three
     * figures are compared: a coincidental net match must not hide a gross or reversal gap.
     */
    public const DOWNSTREAM_GROSS_MISMATCH = 'DOWNSTREAM GROSS DOES NOT MATCH LEDGER GROSS';
    public const DOWNSTREAM_REVERSAL_MISMATCH = 'DOWNSTREAM REVERSALS DO NOT MATCH LEDGER REVERSALS';
    public const DOWNSTREAM_LEDGER_MISMATCH = 'DOWNSTREAM NET DOES NOT MATCH LEDGER NET DISPATCH';

    public const AMBIGUOUS_DISPATCH_REFERENCE = 'AMBIGUOUS DISPATCH REFERENCE — PHYSICAL DISPATCH NOT PROVEN';
    public const AMBIGUOUS_DISPATCH_DETAIL =
        'The movement reference matches more than one dispatch record. Physical attribution cannot be proven.';
    public const MULTIPLE_REVERSAL_METHODS = 'MULTIPLE REVERSAL METHODS CLAIM THE SAME DISPATCH MOVEMENT';

    /** Physical distribution classifications for downstream dispatch rows. */
    public const DISPATCH_ACTIVE = 'ACTIVE DISPATCH';
    public const DISPATCH_REVERSED = 'DISPATCH REVERSED';
    public const DISPATCH_PARTIALLY_REVERSED = 'DISPATCH PARTIALLY REVERSED';
    public const DISPATCH_INCONSISTENT = 'DISPATCH STATUS INCONSISTENT';
    public const DISPATCH_COMMERCIAL_ONLY = 'COMMERCIAL RECORD — PHYSICAL DISPATCH NOT PROVEN';
    public const DISPATCH_CANCELLED_BEFORE = 'CANCELLED BEFORE PHYSICAL DISPATCH';
    public const DISPATCH_VOIDED_ITEM_UNPROVEN = 'VOIDED DISPATCH ITEM — PHYSICAL DISPATCH NOT PROVEN';

    public const DUPLICATE_COMPENSATION = 'Multiple compensation movements claim the same voided movement.';
    public const REUSED_COMPENSATION = 'One compensation movement is linked to more than one original movement.';

    /** Compensating reversals are always posted as adjustments by StockBatch::voidMovement. */
    private const COMPENSATION_TYPE = 'adjustment';

    private const EPSILON = 0.009;

    /** @var list<string> */
    public const SEARCH_MODES = [
        'product', 'sku', 'exact_batch', 'partial_batch', 'supplier', 'customer',
        'supplier_invoice', 'grn', 'sales_order', 'customer_invoice', 'dispatch', 'site',
    ];

    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?: Database::connection();
    }

    /**
     * Search returns stock-lot candidates only. A complete trace is loaded only after selection.
     *
     * @param array{mode:string,q:string,site_id:int,date_from:string,date_to:string} $filters
     * @return list<array<string,mixed>>
     */
    public function search(array $filters, int $limit = 40): array
    {
        $mode = in_array($filters['mode'] ?? '', self::SEARCH_MODES, true)
            ? (string)$filters['mode']
            : 'exact_batch';
        $q = trim((string)($filters['q'] ?? ''));
        $siteId = (int)($filters['site_id'] ?? 0);
        $dateFrom = (string)($filters['date_from'] ?? '');
        $dateTo = (string)($filters['date_to'] ?? '');
        $limit = max(1, min(50, $limit));

        if ($q === '' && $siteId <= 0 && $dateFrom === '' && $dateTo === '') {
            return [];
        }

        $where = ["sb.status <> 'void'"];
        $params = [];
        $lotScope = Auth::siteScopeSql('sb.site_id');
        $where[] = $lotScope['sql'];
        $params = array_merge($params, $lotScope['params']);

        if ($siteId > 0) {
            $where[] = 'sb.site_id = ?';
            $params[] = $siteId;
        }

        $matchConfidence = "'" . self::VERIFIED_FK . "'";
        $selectParams = [];
        $literalLike = '%' . self::escapeLike($q) . '%';

        if ($q !== '') {
            switch ($mode) {
                case 'product':
                    $where[] = "p.name LIKE ? ESCAPE '\\\\'";
                    $params[] = $literalLike;
                    break;
                case 'sku':
                    $where[] = "p.sku LIKE ? ESCAPE '\\\\'";
                    $params[] = $literalLike;
                    break;
                case 'exact_batch':
                    $where[] = 'sb.batch_number = ?';
                    $params[] = $q;
                    break;
                case 'partial_batch':
                    $where[] = "sb.batch_number LIKE ? ESCAPE '\\\\'";
                    $params[] = $literalLike;
                    break;
                case 'supplier':
                    $where[] = "(s.company_name LIKE ? ESCAPE '\\\\' OR s.trading_name LIKE ? ESCAPE '\\\\')";
                    array_push($params, $literalLike, $literalLike);
                    break;
                case 'customer':
                    $dispatchScope = Auth::siteScopeSql('d_search.site_id');
                    $where[] = "EXISTS (
                        SELECT 1
                        FROM dispatch_items di_search
                        JOIN dispatches d_search ON d_search.id = di_search.dispatch_id
                        JOIN customers c_search ON c_search.id = d_search.customer_id
                        WHERE di_search.batch_id = sb.id
                          AND COALESCE(di_search.status,'active') <> 'void'
                          AND d_search.status NOT IN ('cancelled','void')
                          AND {$dispatchScope['sql']}
                          AND (c_search.customer_name LIKE ? ESCAPE '\\\\' OR c_search.trading_name LIKE ? ESCAPE '\\\\')
                    )";
                    $params = array_merge($params, $dispatchScope['params'], [$literalLike, $literalLike]);
                    break;
                case 'supplier_invoice':
                    $invoiceScope = Auth::siteScopeSql('si_search.site_id');
                    $confidenceInvoiceScope = Auth::siteScopeSql('si_conf.site_id');
                    $where[] = "(
                        EXISTS (
                            SELECT 1
                            FROM supplier_invoices si_search
                            LEFT JOIN supplier_invoice_items sii_search
                              ON sii_search.supplier_invoice_id = si_search.id
                             AND COALESCE(sii_search.status,'active') <> 'void'
                            WHERE COALESCE(si_search.payment_status,'') <> 'void'
                              AND {$invoiceScope['sql']}
                              AND (si_search.goods_receiving_id = sb.goods_receiving_id OR sii_search.stock_batch_id = sb.id)
                              AND (si_search.invoice_number LIKE ? ESCAPE '\\\\' OR si_search.supplier_invoice_number LIKE ? ESCAPE '\\\\')
                        )
                        OR sb.linked_purchase_invoice LIKE ? ESCAPE '\\\\'
                        OR gr.supplier_invoice_reference LIKE ? ESCAPE '\\\\'
                    )";
                    $params = array_merge(
                        $params,
                        $invoiceScope['params'],
                        [$literalLike, $literalLike, $literalLike, $literalLike]
                    );
                    $matchConfidence = "CASE
                        WHEN EXISTS (
                            SELECT 1 FROM supplier_invoices si_conf
                            LEFT JOIN supplier_invoice_items sii_conf
                              ON sii_conf.supplier_invoice_id = si_conf.id
                             AND COALESCE(sii_conf.status,'active') <> 'void'
                            WHERE (si_conf.goods_receiving_id = sb.goods_receiving_id OR sii_conf.stock_batch_id = sb.id)
                              AND {$confidenceInvoiceScope['sql']}
                              AND (si_conf.invoice_number LIKE ? ESCAPE '\\\\'
                                   OR si_conf.supplier_invoice_number LIKE ? ESCAPE '\\\\')
                        ) THEN '" . self::VERIFIED_FK . "'
                        ELSE '" . self::TEXT_REFERENCE_ONLY . "'
                    END";
                    $selectParams = array_merge(
                        $confidenceInvoiceScope['params'],
                        [$literalLike, $literalLike]
                    );
                    break;
                case 'grn':
                    $where[] = "gr.receiving_number LIKE ? ESCAPE '\\\\'";
                    $params[] = $literalLike;
                    break;
                case 'sales_order':
                    $dispatchScope = Auth::siteScopeSql('d_search.site_id');
                    $where[] = "EXISTS (
                        SELECT 1 FROM dispatch_items di_search
                        JOIN dispatches d_search ON d_search.id = di_search.dispatch_id
                        JOIN sales_orders so_search ON so_search.id = d_search.sales_order_id
                        WHERE di_search.batch_id = sb.id
                          AND COALESCE(di_search.status,'active') <> 'void'
                          AND d_search.status NOT IN ('cancelled','void')
                          AND {$dispatchScope['sql']}
                          AND so_search.order_number LIKE ? ESCAPE '\\\\'
                    )";
                    $params = array_merge($params, $dispatchScope['params'], [$literalLike]);
                    break;
                case 'customer_invoice':
                    $invoiceScope = Auth::siteScopeSql('ci_search.site_id');
                    $dispatchScope = Auth::siteScopeSql('d_search.site_id');
                    $where[] = "EXISTS (
                        SELECT 1 FROM customer_invoices ci_search
                        LEFT JOIN customer_invoice_items cii_search
                          ON cii_search.customer_invoice_id = ci_search.id
                         AND COALESCE(cii_search.status,'active') <> 'void'
                        LEFT JOIN dispatches d_search ON d_search.sales_order_id = ci_search.sales_order_id
                        LEFT JOIN dispatch_items di_search
                          ON di_search.dispatch_id = d_search.id
                         AND COALESCE(di_search.status,'active') <> 'void'
                        WHERE COALESCE(ci_search.payment_status,'') <> 'void'
                          AND {$invoiceScope['sql']}
                          AND (d_search.id IS NULL OR {$dispatchScope['sql']})
                          AND (cii_search.stock_batch_id = sb.id OR di_search.batch_id = sb.id)
                          AND ci_search.invoice_number LIKE ? ESCAPE '\\\\'
                    )";
                    $params = array_merge(
                        $params,
                        $invoiceScope['params'],
                        $dispatchScope['params'],
                        [$literalLike]
                    );
                    break;
                case 'dispatch':
                    $dispatchScope = Auth::siteScopeSql('d_search.site_id');
                    $where[] = "EXISTS (
                        SELECT 1 FROM dispatch_items di_search
                        JOIN dispatches d_search ON d_search.id = di_search.dispatch_id
                        WHERE di_search.batch_id = sb.id
                          AND COALESCE(di_search.status,'active') <> 'void'
                          AND d_search.status NOT IN ('cancelled','void')
                          AND {$dispatchScope['sql']}
                          AND (d_search.dispatch_number LIKE ? ESCAPE '\\\\'
                               OR d_search.consignment_note LIKE ? ESCAPE '\\\\')
                    )";
                    $params = array_merge($params, $dispatchScope['params'], [$literalLike, $literalLike]);
                    break;
                case 'site':
                    $where[] = "(sp.site_name LIKE ? ESCAPE '\\\\' OR sp.site_code LIKE ? ESCAPE '\\\\')";
                    array_push($params, $literalLike, $literalLike);
                    break;
            }
        }

        if ($dateFrom !== '' || $dateTo !== '') {
            $eventDateParts = [];
            $eventParams = [];
            if ($dateFrom !== '') {
                $eventDateParts[] = 'DATE(sb.created_at) >= ?';
                $eventParams[] = $dateFrom;
            }
            if ($dateTo !== '') {
                $eventDateParts[] = 'DATE(sb.created_at) <= ?';
                $eventParams[] = $dateTo;
            }
            $where[] = '(' . implode(' AND ', $eventDateParts) . ')';
            $params = array_merge($params, $eventParams);
        }

        $sql = "SELECT DISTINCT
                    sb.id AS lot_id, sb.product_id, sb.batch_number, sb.expiry_date,
                    sb.quantity_received, sb.quantity_available, sb.status,
                    p.name AS product_name, p.generic_name, p.brand, p.strength, p.form, p.unit, p.sku,
                    s.company_name AS supplier_name, sp.site_name, sp.site_code,
                    gr.receiving_number, {$matchConfidence} AS match_confidence
                FROM stock_batches sb
                JOIN products p ON p.id = sb.product_id
                LEFT JOIN suppliers s ON s.id = sb.supplier_id
                LEFT JOIN site_profiles sp ON sp.id = sb.site_id
                LEFT JOIN goods_receivings gr ON gr.id = sb.goods_receiving_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY p.name, sb.batch_number, sb.expiry_date, sb.id
                LIMIT {$limit}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(array_merge($selectParams, $params));
        return $stmt->fetchAll();
    }

    /**
     * Load one selected product + exact batch string. This is an aggregate of existing stock
     * lots, not an authoritative manufacturer-batch entity.
     *
     * @return array<string,mixed>
     */
    public function trace(
        int $productId,
        string $batchNumber,
        bool $canViewSupplierInvoices,
        bool $canViewCustomerInvoices
    ): array {
        $lotScope = Auth::siteScopeSql('sb.site_id');
        $stmt = $this->db->prepare(
            "SELECT sb.id AS lot_id, sb.*, p.name AS product_name, p.generic_name, p.brand,
                    p.manufacturer, p.strength, p.form, p.unit, p.sku,
                    s.company_name AS supplier_name, sp.site_name, sp.site_code
             FROM stock_batches sb
             JOIN products p ON p.id = sb.product_id
             LEFT JOIN suppliers s ON s.id = sb.supplier_id
             LEFT JOIN site_profiles sp ON sp.id = sb.site_id
             WHERE sb.product_id = ? AND sb.batch_number = ?
               AND sb.status <> 'void' AND {$lotScope['sql']}
             ORDER BY sb.created_at, sb.id"
        );
        $stmt->execute(array_merge([$productId, $batchNumber], $lotScope['params']));
        $lots = $stmt->fetchAll();
        if (!$lots) {
            return [];
        }

        $lotIds = array_map(static fn(array $r): int => (int)$r['lot_id'], $lots);
        $receipts = $this->loadReceipts($lotIds);
        $transfers = $this->loadTransfers($lotIds);
        $dispatches = $this->loadDispatches($lotIds);
        $returns = $this->loadReturns($lotIds);
        $movements = $this->loadMovements($lotIds);
        $movements = $this->annotateMovementSources(
            $movements,
            $receipts,
            $transfers,
            $dispatches,
            $returns
        );
        $evidence = $this->loadEvidence($lotIds, array_column($dispatches, 'dispatch_id'));
        $supplierInvoices = $canViewSupplierInvoices
            ? $this->loadSupplierInvoices($lotIds, array_column($receipts, 'goods_receiving_id'))
            : [];
        $customerInvoices = $canViewCustomerInvoices
            ? $this->loadCustomerInvoices($lotIds, array_column($dispatches, 'sales_order_id'))
            : [];

        $movementByLot = $this->groupByIntKey($movements, 'batch_id');
        $receiptByLot = $this->indexByIntKey($receipts, 'lot_id');
        $returnsByLot = $this->groupByIntKey($returns, 'batch_id');
        $transferDestinationIds = [];
        foreach ($transfers as $transfer) {
            if (!empty($transfer['destination_batch_id'])) {
                $transferDestinationIds[(int)$transfer['destination_batch_id']] = true;
            }
        }

        $dispatchContext = ['by_id' => [], 'transfer_numbers' => []];
        foreach ($dispatches as $dispatch) {
            $dispatchContext['by_id'][(int)$dispatch['dispatch_id']] = (string)$dispatch['dispatch_number'];
        }
        foreach ($transfers as $transfer) {
            $dispatchContext['transfer_numbers'][] = (string)$transfer['transfer_number'];
        }

        $lotReconciliation = [];
        $analysedMovements = [];
        $dispatchLedgerByLot = [];
        foreach ($lots as $lot) {
            $lotId = (int)$lot['lot_id'];
            $lotMovements = $movementByLot[$lotId] ?? [];
            $coverage = self::classifyLedgerCoverage(
                $lot,
                $lotMovements,
                isset($transferDestinationIds[$lotId])
            );
            $analysis = self::analyseLotMovements(
                $lotMovements,
                $dispatchContext,
                $returnsByLot[$lotId] ?? [],
                isset($transferDestinationIds[$lotId]),
                (float)$coverage['opening_baseline']
            );
            foreach ($analysis['movements'] as $annotated) {
                $analysedMovements[] = $annotated;
            }
            $dispatchLedgerByLot[$lotId] = $analysis['dispatch_ledger'];
            $lotReconciliation[$lotId] = self::reconcileLot(
                $lot,
                $lotMovements,
                $receiptByLot[$lotId] ?? null,
                $returnsByLot[$lotId] ?? [],
                isset($transferDestinationIds[$lotId]),
                $dispatchContext,
                $analysis,
                $coverage
            );
        }
        $movements = $analysedMovements;

        // Physical distribution history. Ledger quantities belong to the lot-and-dispatch
        // group, never to an individual item line, so split or duplicated lines cannot
        // multiply gross, reversed or net. Item quantities are totalled per group and per
        // item id so a repeated display row cannot inflate the supporting warning either.
        $dispatches = self::annotateDispatchHistory($dispatches, $dispatchLedgerByLot);
        $downstreamTotals = self::downstreamGroupTotals($dispatches);

        $summary = self::aggregateSummary(
            $lots,
            $receipts,
            $dispatches,
            $returns,
            $lotReconciliation,
            $downstreamTotals
        );

        return [
            'lots' => $lots,
            'receipts' => $receipts,
            'movements' => $movements,
            'transfers' => $transfers,
            'dispatches' => $dispatches,
            'returns' => $returns,
            'evidence' => $evidence,
            'supplier_invoices' => $supplierInvoices,
            'customer_invoices' => $customerInvoices,
            'lot_reconciliation' => $lotReconciliation,
            'summary' => $summary,
            'manufacturer_batch_notice' =>
                'AGGREGATED FROM EXISTING STOCK LOTS — MANUFACTURER BATCH IDENTITY NOT YET IMPLEMENTED',
        ];
    }

    /** @return list<array{id:int,site_code:?string,site_name:string}> */
    public function accessibleSites(): array
    {
        $scope = Auth::siteScopeSql('sp.id');
        $stmt = $this->db->prepare(
            "SELECT sp.id, sp.site_code, sp.site_name
             FROM site_profiles sp
             WHERE sp.status IN ('active','under_review') AND {$scope['sql']}
             ORDER BY sp.site_name"
        );
        $stmt->execute($scope['params']);
        return $stmt->fetchAll();
    }

    /** @param list<int> $lotIds @return list<array<string,mixed>> */
    private function loadReceipts(array $lotIds): array
    {
        [$in, $params] = self::inClause($lotIds);
        $lotScope = Auth::siteScopeSql('sb.site_id');
        $receiptScope = Auth::siteScopeSql('gr.site_id');
        $sql = "SELECT sb.id AS lot_id, sb.goods_receiving_id, sb.goods_receiving_item_id,
                       sb.linked_purchase_invoice, sb.purchase_order_id,
                       s.company_name AS supplier_name,
                       gr.receiving_number, gr.received_date, gr.supplier_invoice_reference,
                       gr.purchase_request_id, gr.site_id AS receiving_site_id,
                       gri.quantity_ordered, gri.quantity_received, gri.quantity_accepted,
                       gri.quantity_rejected, gri.rejection_reason,
                       pr.request_number, pr.supplier_confirmation_file, pr.supplier_invoice_file,
                       po.po_number, sp.site_name, sp.site_code,
                       CASE WHEN s.id IS NOT NULL THEN '" . self::VERIFIED_FK . "'
                            ELSE '" . self::SOURCE_LINK_NOT_AVAILABLE . "' END AS supplier_confidence,
                       CASE WHEN pr.id IS NOT NULL THEN '" . self::VERIFIED_FK . "'
                            ELSE '" . self::SOURCE_LINK_NOT_AVAILABLE . "' END AS purchase_request_confidence,
                       CASE WHEN po.id IS NOT NULL THEN '" . self::VERIFIED_FK . "'
                            ELSE '" . self::SOURCE_LINK_NOT_AVAILABLE . "' END AS purchase_order_confidence,
                       CASE WHEN sp.id IS NOT NULL THEN '" . self::VERIFIED_FK . "'
                            ELSE '" . self::SOURCE_LINK_NOT_AVAILABLE . "' END AS receiving_site_confidence,
                       CASE WHEN sb.linked_purchase_invoice IS NOT NULL OR gr.supplier_invoice_reference IS NOT NULL
                            THEN '" . self::TEXT_REFERENCE_ONLY . "'
                            ELSE '" . self::SOURCE_LINK_NOT_AVAILABLE . "' END AS supplier_invoice_text_confidence,
                       CASE WHEN gri.id IS NOT NULL THEN '" . self::VERIFIED_FK . "'
                            ELSE '" . self::SOURCE_LINK_NOT_AVAILABLE . "' END AS grn_line_confidence,
                       CASE WHEN gr.id IS NOT NULL THEN '" . self::VERIFIED_FK . "'
                            ELSE '" . self::SOURCE_LINK_NOT_AVAILABLE . "' END AS grn_confidence
                FROM stock_batches sb
                LEFT JOIN suppliers s ON s.id = sb.supplier_id
                LEFT JOIN goods_receivings gr
                  ON gr.id = sb.goods_receiving_id
                 AND gr.status <> 'void'
                 AND {$receiptScope['sql']}
                LEFT JOIN goods_receiving_items gri
                  ON gri.id = sb.goods_receiving_item_id
                 AND gri.goods_receiving_id = gr.id
                 AND COALESCE(gri.status,'active') <> 'void'
                LEFT JOIN purchase_requests pr ON pr.id = gr.purchase_request_id
                LEFT JOIN purchase_orders po ON po.id = sb.purchase_order_id
                LEFT JOIN site_profiles sp ON sp.id = gr.site_id
                WHERE sb.id IN ({$in}) AND {$lotScope['sql']}
                ORDER BY gr.received_date, sb.id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(array_merge($receiptScope['params'], $params, $lotScope['params']));
        return $stmt->fetchAll();
    }

    /** @param list<int> $lotIds @return list<array<string,mixed>> */
    private function loadMovements(array $lotIds): array
    {
        [$in, $params] = self::inClause($lotIds);
        $scope = Auth::siteScopeSql('sb.site_id');
        $stmt = $this->db->prepare(
            "SELECT sbm.id AS movement_id, sbm.batch_id, sbm.movement_type,
                    sbm.quantity_change, sbm.reference, sbm.idempotency_key, sbm.notes, sbm.status,
                    sbm.void_reason, sbm.voided_by_movement_id, sbm.created_at,
                    u.name AS actor_name, sp.site_name, sp.site_code,
                    rev.id AS reversal_movement_id,
                    '" . self::VERIFIED_FK . "' AS lot_confidence
             FROM stock_batch_movements sbm
             JOIN stock_batches sb ON sb.id = sbm.batch_id
             LEFT JOIN users u ON u.id = sbm.created_by
             LEFT JOIN site_profiles sp ON sp.id = sb.site_id
             LEFT JOIN stock_batch_movements rev ON rev.id = sbm.voided_by_movement_id
             WHERE sbm.batch_id IN ({$in}) AND {$scope['sql']}
             ORDER BY sbm.batch_id, sbm.created_at, sbm.id"
        );
        $stmt->execute(array_merge($params, $scope['params']));
        $rows = $stmt->fetchAll();

        // Running balances are assigned by analyseLotMovements() so the timeline and the
        // reconciliation panel always share one balance strategy.
        foreach ($rows as &$row) {
            $row['direction'] = (float)$row['quantity_change'] > 0
                ? 'IN'
                : ((float)$row['quantity_change'] < 0 ? 'OUT' : 'STATUS / NO QUANTITY');
        }
        unset($row);
        return $rows;
    }

    /** @param list<int> $lotIds @return list<array<string,mixed>> */
    private function loadTransfers(array $lotIds): array
    {
        [$inA, $paramsA] = self::inClause($lotIds);
        [$inB, $paramsB] = self::inClause($lotIds);
        $fromScope = Auth::siteScopeSql('st.from_site_id');
        $toScope = Auth::siteScopeSql('st.to_site_id');
        $stmt = $this->db->prepare(
            "SELECT st.*, fs.site_name AS from_site_name, ts.site_name AS to_site_name,
                    '" . self::VERIFIED_FK . "' AS confidence
             FROM stock_transfers st
             LEFT JOIN site_profiles fs ON fs.id = st.from_site_id
             LEFT JOIN site_profiles ts ON ts.id = st.to_site_id
             WHERE (st.batch_id IN ({$inA}) OR st.destination_batch_id IN ({$inB}))
               AND st.status <> 'void'
               AND ({$fromScope['sql']} OR {$toScope['sql']})
             ORDER BY COALESCE(st.received_at, st.sent_at, st.created_at), st.id"
        );
        $stmt->execute(array_merge(
            $paramsA,
            $paramsB,
            $fromScope['params'],
            $toScope['params']
        ));
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            // A user who can see one end may classify the selected lot's transfer, but must not
            // learn the other site's name unless that site is also in their authorised scope.
            if (!Auth::canAccessSite((int)($row['from_site_id'] ?? 0))) {
                $row['from_site_name'] = 'RESTRICTED SITE';
            }
            if (!Auth::canAccessSite((int)($row['to_site_id'] ?? 0))) {
                $row['to_site_name'] = 'RESTRICTED SITE';
            }
        }
        unset($row);
        return $rows;
    }

    /** @param list<int> $lotIds @return list<array<string,mixed>> */
    private function loadDispatches(array $lotIds): array
    {
        [$in, $params] = self::inClause($lotIds);
        $lotScope = Auth::siteScopeSql('sb.site_id');
        $dispatchScope = Auth::siteScopeSql('d.site_id');
        $stmt = $this->db->prepare(
            "SELECT di.id AS dispatch_item_id, di.batch_id, di.quantity_dispatched,
                    di.batch_number AS dispatch_batch_snapshot, di.expiry_date AS dispatch_expiry_snapshot,
                    COALESCE(di.status, 'active') AS dispatch_item_status,
                    d.id AS dispatch_id, d.dispatch_number, d.dispatch_date, d.status AS dispatch_status,
                    d.status_changed_at AS dispatch_status_changed_at,
                    d.sales_order_id, d.customer_id, d.consignment_note, d.transport_company,
                    d.collection_reference, d.signed_consignment_file,
                    c.customer_name, c.trading_name, c.address, c.trading_address, c.city, c.postcode,
                    d.void_reason AS dispatch_void_reason,
                    so.order_number AS sales_order_number,
                    sp.site_name AS dispatch_site_name, sp.site_code AS dispatch_site_code,
                    '" . self::VERIFIED_FK . "' AS dispatch_item_confidence,
                    CASE WHEN c.id IS NOT NULL THEN '" . self::VERIFIED_FK . "'
                         ELSE '" . self::SOURCE_LINK_NOT_AVAILABLE . "' END AS customer_confidence,
                    CASE WHEN so.id IS NOT NULL THEN '" . self::VERIFIED_FK . "'
                         ELSE '" . self::SOURCE_LINK_NOT_AVAILABLE . "' END AS sales_order_confidence,
                    CASE WHEN sp.id IS NOT NULL THEN '" . self::VERIFIED_FK . "'
                         ELSE '" . self::SOURCE_LINK_NOT_AVAILABLE . "' END AS dispatch_site_confidence
             FROM dispatch_items di
             JOIN stock_batches sb ON sb.id = di.batch_id
             JOIN dispatches d ON d.id = di.dispatch_id
             JOIN customers c ON c.id = d.customer_id
             LEFT JOIN sales_orders so ON so.id = d.sales_order_id
             LEFT JOIN site_profiles sp ON sp.id = d.site_id
             WHERE di.batch_id IN ({$in})
               AND {$lotScope['sql']} AND {$dispatchScope['sql']}
             ORDER BY d.dispatch_date, d.id, di.id"
        );
        $stmt->execute(array_merge($params, $lotScope['params'], $dispatchScope['params']));
        return $stmt->fetchAll();
    }

    /**
     * Exact-key source annotation. Raw movement.reference text is never treated as verified
     * unless it uniquely equals a keyed transaction reference in the selected, scoped data.
     *
     * @param list<array<string,mixed>> $movements
     * @param list<array<string,mixed>> $receipts
     * @param list<array<string,mixed>> $transfers
     * @param list<array<string,mixed>> $dispatches
     * @param list<array<string,mixed>> $returns
     * @return list<array<string,mixed>>
     */
    private function annotateMovementSources(
        array $movements,
        array $receipts,
        array $transfers,
        array $dispatches,
        array $returns
    ): array {
        $receiptByLot = $this->indexByIntKey($receipts, 'lot_id');
        $transactionRefs = [];
        foreach ($transfers as $row) {
            $transactionRefs[(string)$row['transfer_number']]['transfer:' . (int)$row['id']] = [
                'module' => 'Stock Transfer',
                'record_id' => (int)$row['id'],
                'route' => trim(($row['from_site_name'] ?? 'Source unavailable') . ' → ' . ($row['to_site_name'] ?? 'Destination unavailable')),
            ];
        }
        foreach ($dispatches as $row) {
            $transactionRefs[(string)$row['dispatch_number']]['dispatch:' . (int)$row['dispatch_id']] = [
                'module' => 'Dispatch',
                'record_id' => (int)$row['dispatch_id'],
                'route' => null,
            ];
        }
        foreach ($returns as $row) {
            $transactionRefs[(string)$row['return_number']]['return:' . (int)$row['return_id']] = [
                'module' => 'Return',
                'record_id' => (int)$row['return_id'],
                'route' => null,
            ];
        }

        foreach ($movements as &$movement) {
            $movement['source_module'] = 'Stock ledger';
            $movement['source_record_id'] = null;
            $movement['source_route'] = null;
            $movement['source_confidence'] = self::SOURCE_LINK_NOT_AVAILABLE;

            $lotId = (int)$movement['batch_id'];
            if ($movement['movement_type'] === 'receipt'
                && !empty($receiptByLot[$lotId]['goods_receiving_id'])) {
                $movement['source_module'] = 'Goods Receiving';
                $movement['source_record_id'] = (int)$receiptByLot[$lotId]['goods_receiving_id'];
                $movement['source_confidence'] = self::VERIFIED_FK;
                continue;
            }

            $reference = trim((string)($movement['reference'] ?? ''));
            if ($reference !== '' && count($transactionRefs[$reference] ?? []) === 1) {
                $source = array_values($transactionRefs[$reference])[0];
                $movement['source_module'] = $source['module'];
                $movement['source_record_id'] = $source['record_id'];
                $movement['source_route'] = $source['route'];
                $movement['source_confidence'] = self::VERIFIED_TRANSACTION_REFERENCE;
                continue;
            }

            if (!empty($movement['voided_by_movement_id'])
                || !empty($movement['reversal_movement_id'])) {
                $movement['source_module'] = 'Ledger reversal';
                $movement['source_confidence'] = self::VERIFIED_FK;
                continue;
            }

            if ($reference !== '') {
                $movement['source_confidence'] = self::TEXT_REFERENCE_ONLY;
            }
        }
        unset($movement);
        return $movements;
    }

    /** @param list<int> $lotIds @return list<array<string,mixed>> */
    private function loadReturns(array $lotIds): array
    {
        [$in, $params] = self::inClause($lotIds);
        $lotScope = Auth::siteScopeSql('sb.site_id');
        $returnScope = Auth::siteScopeSql('r.site_id');
        $stmt = $this->db->prepare(
            "SELECT r.id AS return_id, r.return_number, r.return_type, r.customer_id,
                    r.supplier_id, r.product_id, r.batch_id, r.return_date, r.quantity,
                    r.quarantine_decision, r.status, r.return_reason,
                    c.customer_name, s.company_name AS supplier_name,
                    sp.site_name AS return_site_name,
                    '" . self::VERIFIED_FK . "' AS confidence
             FROM returns r
             JOIN stock_batches sb ON sb.id = r.batch_id
             LEFT JOIN customers c ON c.id = r.customer_id
             LEFT JOIN suppliers s ON s.id = r.supplier_id
             LEFT JOIN site_profiles sp ON sp.id = r.site_id
             WHERE r.batch_id IN ({$in}) AND r.status <> 'void'
               AND {$lotScope['sql']} AND {$returnScope['sql']}
             ORDER BY r.return_date, r.id"
        );
        $stmt->execute(array_merge($params, $lotScope['params'], $returnScope['params']));
        return $stmt->fetchAll();
    }

    /**
     * Evidence uses only supported stable record keys. Goods-receiving evidence is not joined
     * here because the current EvidenceAttachment::RECORD_TYPES catalogue has no GRN type.
     *
     * @param list<int> $lotIds
     * @param list<int|string|null> $dispatchIds
     * @return list<array<string,mixed>>
     */
    private function loadEvidence(array $lotIds, array $dispatchIds): array
    {
        $dispatchIds = array_values(array_unique(array_filter(array_map('intval', $dispatchIds))));
        [$lotIn, $lotParams] = self::inClause($lotIds);
        $parts = ["(ea.record_type = 'batch' AND ea.record_id IN ({$lotIn}))"];
        $params = $lotParams;
        if ($dispatchIds) {
            [$dispatchIn, $dispatchParams] = self::inClause($dispatchIds);
            $parts[] = "(ea.record_type = 'dispatch' AND ea.record_id IN ({$dispatchIn}))";
            $params = array_merge($params, $dispatchParams);
        }
        $scope = Auth::siteScopeSql('ea.site_id');
        $stmt = $this->db->prepare(
            "SELECT ea.id, ea.record_type, ea.record_id, ea.title, ea.category,
                    ea.original_filename, ea.file_size, ea.file_extension, ea.created_at,
                    '" . self::VERIFIED_TRANSACTION_REFERENCE . "' AS confidence
             FROM evidence_attachments ea
             WHERE ea.status <> 'void' AND (" . implode(' OR ', $parts) . ")
               AND {$scope['sql']}
             ORDER BY ea.created_at, ea.id"
        );
        $stmt->execute(array_merge($params, $scope['params']));
        return $stmt->fetchAll();
    }

    /**
     * No invoice-number text matching occurs. Only supplier_invoices.goods_receiving_id and
     * supplier_invoice_items.stock_batch_id are accepted as verified links.
     *
     * @param list<int> $lotIds
     * @param list<int|string|null> $grnIds
     * @return list<array<string,mixed>>
     */
    private function loadSupplierInvoices(array $lotIds, array $grnIds): array
    {
        $grnIds = array_values(array_unique(array_filter(array_map('intval', $grnIds))));
        [$lotIn, $lotParams] = self::inClause($lotIds);
        $parts = ["sii.stock_batch_id IN ({$lotIn})"];
        $params = $lotParams;
        if ($grnIds) {
            [$grnIn, $grnParams] = self::inClause($grnIds);
            $parts[] = "si.goods_receiving_id IN ({$grnIn})";
            $params = array_merge($params, $grnParams);
        }
        $scope = Auth::siteScopeSql('si.site_id');
        $stmt = $this->db->prepare(
            "SELECT DISTINCT si.id AS supplier_invoice_id, si.invoice_number,
                    si.supplier_invoice_number, si.goods_receiving_id, sii.stock_batch_id,
                    '" . self::VERIFIED_FK . "' AS confidence
             FROM supplier_invoices si
             LEFT JOIN supplier_invoice_items sii
               ON sii.supplier_invoice_id = si.id
              AND COALESCE(sii.status,'active') <> 'void'
             WHERE (" . implode(' OR ', $parts) . ")
               AND COALESCE(si.payment_status,'') <> 'void'
               AND {$scope['sql']}
             ORDER BY si.id"
        );
        $stmt->execute(array_merge($params, $scope['params']));
        return $stmt->fetchAll();
    }

    /**
     * Customer invoices are commercial evidence only, never physical-dispatch evidence.
     *
     * @param list<int> $lotIds
     * @param list<int|string|null> $salesOrderIds
     * @return list<array<string,mixed>>
     */
    private function loadCustomerInvoices(array $lotIds, array $salesOrderIds): array
    {
        $salesOrderIds = array_values(array_unique(array_filter(array_map('intval', $salesOrderIds))));
        [$lotIn, $lotParams] = self::inClause($lotIds);
        $parts = ["cii.stock_batch_id IN ({$lotIn})"];
        $params = $lotParams;
        if ($salesOrderIds) {
            [$soIn, $soParams] = self::inClause($salesOrderIds);
            $parts[] = "ci.sales_order_id IN ({$soIn})";
            $params = array_merge($params, $soParams);
        }
        $scope = Auth::siteScopeSql('ci.site_id');
        $stmt = $this->db->prepare(
            "SELECT DISTINCT ci.id AS customer_invoice_id, ci.invoice_number, ci.invoice_type,
                    ci.sales_order_id, cii.stock_batch_id,
                    '" . self::VERIFIED_FK . "' AS confidence
             FROM customer_invoices ci
             LEFT JOIN customer_invoice_items cii
               ON cii.customer_invoice_id = ci.id
              AND COALESCE(cii.status,'active') <> 'void'
             WHERE (" . implode(' OR ', $parts) . ")
               AND COALESCE(ci.payment_status,'') <> 'void'
               AND {$scope['sql']}
             ORDER BY ci.id"
        );
        $stmt->execute(array_merge($params, $scope['params']));
        return $stmt->fetchAll();
    }

    /**
     * Classify one lot's ledger rows into audit roles and effective quantities.
     *
     * Effective balance strategy (single, consistent): every row is summed, including
     * voided originals and their compensating rows, because voiding never reversed the
     * stored quantity — the compensation did. A pair therefore nets to zero exactly once.
     *
     * @param list<array<string,mixed>> $movements
     * @param array{by_id?:array<int,string>} $dispatchContext dispatch id => dispatch number
     * @param list<array<string,mixed>> $returns
     * @return array<string,mixed>
     */
    public static function analyseLotMovements(
        array $movements,
        array $dispatchContext = [],
        array $returns = [],
        bool $isTransferDestination = false,
        float $openingBaseline = 0.0
    ): array {
        usort($movements, static function (array $a, array $b): int {
            return [($a['created_at'] ?? ''), (int)($a['movement_id'] ?? $a['id'] ?? 0)]
                <=> [($b['created_at'] ?? ''), (int)($b['movement_id'] ?? $b['id'] ?? 0)];
        });

        $movementId = static fn(array $m): int => (int)($m['movement_id'] ?? $m['id'] ?? 0);
        $indexById = [];
        foreach ($movements as $i => $m) {
            $indexById[$movementId($m)] = $i;
        }

        // A dispatch number may only prove physical attribution when it resolves to exactly
        // one dispatch. The map is built as number → list of ids so imported, damaged or
        // synthetic data cannot silently win a last-wins attribution.
        $dispatchIdsByNumber = [];
        foreach (($dispatchContext['by_id'] ?? []) as $dispatchId => $number) {
            if ((string)$number !== '') {
                $dispatchIdsByNumber[(string)$number][(int)$dispatchId] = (int)$dispatchId;
            }
        }
        $dispatchNumberToId = [];
        $ambiguousDispatchNumbers = [];
        foreach ($dispatchIdsByNumber as $number => $ids) {
            if (count($ids) === 1) {
                $dispatchNumberToId[(string)$number] = (int)reset($ids);
            } else {
                $ambiguousDispatchNumbers[(string)$number] = count($ids);
            }
        }
        $returnRefs = [];
        foreach ($returns as $return) {
            if (!empty($return['return_number'])) {
                $returnRefs[(string)$return['return_number']] = true;
            }
        }

        $roles = [];
        $partners = [];
        $reversalDispatchId = [];
        $conflicts = [];
        $gaps = [];

        foreach ($movements as $i => $m) {
            $roles[$i] = self::ROLE_NORMAL;
            $partners[$i] = null;
            $key = trim((string)($m['idempotency_key'] ?? ''));
            if (preg_match('/^dispatch-(\d+)-batch-(\d+)-revert$/', $key, $matched)) {
                $roles[$i] = self::ROLE_DISPATCH_REVERSAL;
                $reversalDispatchId[$i] = (int)$matched[1];
            }
        }

        // Compensation candidates are identified only by the generated reference the write
        // path emits. A text reference alone never proves a pair — it must also cancel the
        // original exactly and win a strict one-to-one claim.
        $candidatesByOriginal = [];
        foreach ($movements as $i => $m) {
            $reference = trim((string)($m['reference'] ?? ''));
            if (preg_match('/^VOID-MOV-(\d+)$/', $reference, $matched)) {
                $candidatesByOriginal[(int)$matched[1]][] = $i;
            }
        }

        $compensationClaimedBy = [];
        $originalPairedWith = [];
        $pairFailure = static function (int $index, string $message) use (&$roles, &$conflicts): void {
            $roles[$index] = self::ROLE_REVERSAL_INCOMPLETE;
            $conflicts[] = $message;
        };
        $isCompensationShaped = static function (array $candidate, array $original): bool {
            return (string)($candidate['movement_type'] ?? '') === self::COMPENSATION_TYPE
                && abs((float)($candidate['quantity_change'] ?? 0) + (float)($original['quantity_change'] ?? 0))
                    <= self::EPSILON
                && ((float)($candidate['quantity_change'] ?? 0) <=> 0.0)
                    === -((float)($original['quantity_change'] ?? 0) <=> 0.0);
        };
        $occursAfter = static function (array $candidate, array $original) use ($movementId): bool {
            $candidateAt = (string)($candidate['created_at'] ?? '');
            $originalAt = (string)($original['created_at'] ?? '');
            if ($candidateAt !== $originalAt) {
                return $candidateAt > $originalAt;
            }
            return $movementId($candidate) > $movementId($original);
        };

        // Preferred proof — the original carries voided_by_movement_id.
        foreach ($movements as $i => $m) {
            if (($m['status'] ?? 'active') !== 'void' || empty($m['voided_by_movement_id'])) {
                continue;
            }
            $originalId = $movementId($m);
            $compensationId = (int)$m['voided_by_movement_id'];
            $compensationIndex = $indexById[$compensationId] ?? null;
            if ($compensationIndex === null) {
                $pairFailure($i, 'Voided movement #' . $originalId . ' links to compensating movement #'
                    . $compensationId . ', which is not present in this lot.');
                continue;
            }
            if (isset($compensationClaimedBy[$compensationId])) {
                $pairFailure($i, self::REUSED_COMPENSATION . ' Movement #' . $compensationId
                    . ' is claimed by movements #' . $compensationClaimedBy[$compensationId]
                    . ' and #' . $originalId . '.');
                $roles[$compensationIndex] = self::ROLE_REVERSAL_INCOMPLETE;
                continue;
            }
            $candidate = $movements[$compensationIndex];
            $candidateReference = trim((string)($candidate['reference'] ?? ''));
            if (preg_match('/^VOID-MOV-(\d+)$/', $candidateReference, $matched)
                && (int)$matched[1] !== $originalId) {
                $pairFailure($i, 'Compensating movement #' . $compensationId
                    . ' identifies a different original movement (#' . (int)$matched[1] . ').');
                continue;
            }
            if (!$isCompensationShaped($candidate, $m)) {
                $pairFailure($i, 'Compensating movement #' . $compensationId
                    . ' does not exactly cancel voided movement #' . $originalId . '.');
                $roles[$compensationIndex] = self::ROLE_REVERSAL_INCOMPLETE;
                continue;
            }
            if (!$occursAfter($candidate, $m)) {
                $pairFailure($i, 'Compensating movement #' . $compensationId
                    . ' is recorded before voided movement #' . $originalId . '.');
                $roles[$compensationIndex] = self::ROLE_REVERSAL_INCOMPLETE;
                continue;
            }
            $compensationClaimedBy[$compensationId] = $originalId;
            $originalPairedWith[$originalId] = $compensationId;
            $roles[$i] = self::ROLE_VOIDED_ORIGINAL;
            $partners[$i] = $compensationId;
            $roles[$compensationIndex] = self::ROLE_VOID_COMPENSATION;
            $partners[$compensationIndex] = $originalId;
        }

        // Controlled fallback — only when the back-link is absent, and only when exactly one
        // unclaimed exact candidate exists.
        foreach ($movements as $i => $m) {
            if (($m['status'] ?? 'active') !== 'void'
                || !empty($m['voided_by_movement_id'])
                || isset($originalPairedWith[$movementId($m)])
                || abs((float)($m['quantity_change'] ?? 0)) <= self::EPSILON) {
                continue;
            }
            $originalId = $movementId($m);
            $candidates = $candidatesByOriginal[$originalId] ?? [];
            $unclaimed = array_values(array_filter(
                $candidates,
                static fn(int $index): bool => !isset($compensationClaimedBy[$movementId($movements[$index])])
            ));
            if (count($unclaimed) > 1) {
                $pairFailure($i, self::DUPLICATE_COMPENSATION . ' Voided movement #' . $originalId
                    . ' has ' . count($unclaimed) . ' candidate compensating movements.');
                foreach ($unclaimed as $index) {
                    $roles[$index] = self::ROLE_REVERSAL_INCOMPLETE;
                }
                continue;
            }
            if ($unclaimed === []) {
                $pairFailure($i, 'Voided movement #' . $originalId
                    . ' has no matching compensating movement — reversal link incomplete.');
                continue;
            }
            $candidateIndex = $unclaimed[0];
            $candidate = $movements[$candidateIndex];
            $candidateId = $movementId($candidate);
            if (!$isCompensationShaped($candidate, $m)) {
                $pairFailure($i, 'Compensating movement #' . $candidateId
                    . ' does not exactly cancel voided movement #' . $originalId . '.');
                $roles[$candidateIndex] = self::ROLE_REVERSAL_INCOMPLETE;
                continue;
            }
            if (!$occursAfter($candidate, $m)) {
                $pairFailure($i, 'Compensating movement #' . $candidateId
                    . ' is recorded before voided movement #' . $originalId . '.');
                $roles[$candidateIndex] = self::ROLE_REVERSAL_INCOMPLETE;
                continue;
            }
            $compensationClaimedBy[$candidateId] = $originalId;
            $originalPairedWith[$originalId] = $candidateId;
            $roles[$i] = self::ROLE_VOIDED_ORIGINAL;
            $partners[$i] = $candidateId;
            $roles[$candidateIndex] = self::ROLE_VOID_COMPENSATION;
            $partners[$candidateIndex] = $originalId;
        }

        // Any remaining compensation-shaped row belongs to nothing provable.
        foreach ($candidatesByOriginal as $originalId => $indexes) {
            foreach ($indexes as $index) {
                $candidateId = $movementId($movements[$index]);
                if (isset($compensationClaimedBy[$candidateId]) || $roles[$index] === self::ROLE_REVERSAL_INCOMPLETE) {
                    continue;
                }
                $roles[$index] = self::ROLE_REVERSAL_INCOMPLETE;
                $conflicts[] = 'Compensating movement #' . $candidateId
                    . ' has no provable voided original movement (claims #' . (int)$originalId . ').';
            }
        }

        // Remaining voided rows: zero-quantity voids need no compensation.
        foreach ($movements as $i => $m) {
            if (($m['status'] ?? 'active') !== 'void'
                || $roles[$i] === self::ROLE_VOIDED_ORIGINAL
                || $roles[$i] === self::ROLE_REVERSAL_INCOMPLETE) {
                continue;
            }
            if (abs((float)($m['quantity_change'] ?? 0)) <= self::EPSILON) {
                $roles[$i] = self::ROLE_VOIDED_ORIGINAL;
                continue;
            }
            $roles[$i] = self::ROLE_REVERSAL_INCOMPLETE;
            $conflicts[] = 'Voided movement #' . $movementId($m)
                . ' has no matching compensating movement — reversal link incomplete.';
        }

        // Duplicate ledger events: a repeated non-empty idempotency key is never one movement.
        $keyOwners = [];
        foreach ($movements as $m) {
            $key = trim((string)($m['idempotency_key'] ?? ''));
            if ($key !== '') {
                $keyOwners[$key][] = $movementId($m);
            }
        }
        foreach ($keyOwners as $key => $owners) {
            if (count($owners) > 1) {
                $conflicts[] = 'Duplicate ledger event: idempotency key "' . $key
                    . '" appears on movements #' . implode(', #', $owners) . '.';
            }
        }

        $totals = [
            'transfer_in' => 0.0,
            'transfer_out' => 0.0,
            'gross_dispatched' => 0.0,
            'reversed_dispatch' => 0.0,
            'voided_dispatch_quantity' => 0.0,
            'dispatched' => 0.0,
            'net_dispatched_raw' => 0.0,
            'recorded_return_movements' => 0.0,
            'positive_adjustments' => 0.0,
            'negative_adjustments' => 0.0,
            'void_compensations' => 0.0,
            'unmatched_reversal_quantity' => 0.0,
            'other_movement_net' => 0.0,
        ];
        $rawBalance = 0.0;
        $effectiveBalance = round($openingBaseline, 4);
        $negativeBreak = null;
        $receiptMovement = 0.0;
        $salesByDispatch = [];
        $reversalsByDispatch = [];
        $unprovenReversal = false;
        $annotated = [];
        $dispatchLedger = [];
        $ambiguousReferences = [];
        $ledgerSlot = static function (int $dispatchId) use (&$dispatchLedger): void {
            $dispatchLedger[$dispatchId] ??= [
                'dispatch_id' => $dispatchId,
                'gross_active' => 0.0,
                'gross_voided' => 0.0,
                'reversed_revert' => 0.0,
                'reversed_compensation' => 0.0,
                'unproven_reversal' => 0.0,
                'sale_movement_ids' => [],
                'reversal_movement_ids' => [],
                'reversal_dates' => [],
                'sale_reference' => null,
            ];
        };
        // Generated key first; an exact dispatch number is accepted only when unique.
        $resolveDispatchId = static function (array $movement) use (
            $dispatchNumberToId,
            $ambiguousDispatchNumbers,
            &$ambiguousReferences
        ): int {
            $key = trim((string)($movement['idempotency_key'] ?? ''));
            if (preg_match('/^dispatch-(\d+)-batch-(\d+)-(sale|revert)$/', $key, $matched)) {
                return (int)$matched[1];
            }
            $reference = trim((string)($movement['reference'] ?? ''));
            if ($reference !== '' && isset($ambiguousDispatchNumbers[$reference])) {
                $ambiguousReferences[$reference] = $ambiguousDispatchNumbers[$reference];
                return 0;
            }
            return $dispatchNumberToId[$reference] ?? 0;
        };

        foreach ($movements as $i => $m) {
            $qty = (float)($m['quantity_change'] ?? 0);
            $type = (string)($m['movement_type'] ?? '');
            $reference = trim((string)($m['reference'] ?? ''));
            $idempotencyKey = trim((string)($m['idempotency_key'] ?? ''));
            $role = $roles[$i];

            // Every row moved the stored snapshot when it was posted.
            $rawBalance = round($rawBalance + $qty, 4);
            $effectiveBalance = round($effectiveBalance + $qty, 4);
            if ($effectiveBalance < -self::EPSILON && $negativeBreak === null) {
                $negativeBreak = $movementId($m);
            }

            if ($role === self::ROLE_VOID_COMPENSATION) {
                // A compensation that neutralises a voided sale is a proven dispatch reversal;
                // any other compensation stays in the general void bucket.
                $originalIndex = isset($partners[$i]) ? ($indexById[$partners[$i]] ?? null) : null;
                $original = $originalIndex !== null ? $movements[$originalIndex] : null;
                $compensatesSale = $original !== null
                    && (string)($original['movement_type'] ?? '') === 'sale'
                    && (float)($original['quantity_change'] ?? 0) < 0;
                if ($compensatesSale) {
                    $totals['reversed_dispatch'] += $qty;
                    $compensatedDispatchId = $resolveDispatchId($original);
                    if ($compensatedDispatchId > 0) {
                        $ledgerSlot($compensatedDispatchId);
                        $dispatchLedger[$compensatedDispatchId]['reversed_compensation'] += $qty;
                        $dispatchLedger[$compensatedDispatchId]['reversal_movement_ids'][] = $movementId($m);
                        $dispatchLedger[$compensatedDispatchId]['reversal_dates'][] = (string)($m['created_at'] ?? '');
                    }
                } else {
                    $totals['void_compensations'] += $qty;
                }
            } elseif ($role === self::ROLE_REVERSAL_INCOMPLETE) {
                $totals['unmatched_reversal_quantity'] += $qty;
            } elseif ($role === self::ROLE_VOIDED_ORIGINAL) {
                if ($type === 'sale' && $qty < 0) {
                    // Historical gross keeps the original sale; the void is an informational subset.
                    $totals['gross_dispatched'] += abs($qty);
                    $totals['voided_dispatch_quantity'] += abs($qty);
                    $voidedDispatchId = $resolveDispatchId($m);
                    if ($voidedDispatchId > 0) {
                        $ledgerSlot($voidedDispatchId);
                        $dispatchLedger[$voidedDispatchId]['gross_voided'] += abs($qty);
                        $dispatchLedger[$voidedDispatchId]['sale_movement_ids'][] = $movementId($m);
                        $dispatchLedger[$voidedDispatchId]['sale_reference'] ??= $reference ?: null;
                    }
                }
            } elseif ($role === self::ROLE_DISPATCH_REVERSAL) {
                $totals['reversed_dispatch'] += $qty;
                $dispatchId = $reversalDispatchId[$i] ?? 0;
                $reversalsByDispatch[$dispatchId] = round(($reversalsByDispatch[$dispatchId] ?? 0.0) + $qty, 2);
                $ledgerSlot($dispatchId);
                $dispatchLedger[$dispatchId]['reversed_revert'] += $qty;
                $dispatchLedger[$dispatchId]['reversal_movement_ids'][] = $movementId($m);
                $dispatchLedger[$dispatchId]['reversal_dates'][] = (string)($m['created_at'] ?? '');
            } elseif ($reference !== '' && isset($returnRefs[$reference])) {
                $totals['recorded_return_movements'] += $qty;
            } elseif ($type === 'receipt' && $qty > 0) {
                $receiptMovement += $qty;
                if ($isTransferDestination) {
                    $totals['transfer_in'] += $qty;
                }
            } elseif ($type === 'transfer' && $qty < 0) {
                $totals['transfer_out'] += abs($qty);
            } elseif ($type === 'sale' && $qty < 0) {
                $totals['gross_dispatched'] += abs($qty);
                $dispatchId = $resolveDispatchId($m);
                if ($dispatchId > 0) {
                    $salesByDispatch[$dispatchId] = round(($salesByDispatch[$dispatchId] ?? 0.0) + abs($qty), 2);
                    $ledgerSlot($dispatchId);
                    $dispatchLedger[$dispatchId]['gross_active'] += abs($qty);
                    $dispatchLedger[$dispatchId]['sale_movement_ids'][] = $movementId($m);
                    $dispatchLedger[$dispatchId]['sale_reference'] ??= $reference ?: null;
                }
            } elseif ($type === 'adjustment' && $qty > 0) {
                $totals['positive_adjustments'] += $qty;
                // A positive adjustment carrying a dispatch reference without the generated
                // revert key cannot be proven as a reversal, so it is never netted silently.
                if ($reference !== '' && isset($ambiguousDispatchNumbers[$reference])) {
                    $ambiguousReferences[$reference] = $ambiguousDispatchNumbers[$reference];
                    $unprovenReversal = true;
                } elseif ($reference !== '' && isset($dispatchNumberToId[$reference])) {
                    $unprovenReversal = true;
                    $unprovenDispatchId = $dispatchNumberToId[$reference];
                    $ledgerSlot($unprovenDispatchId);
                    $dispatchLedger[$unprovenDispatchId]['unproven_reversal'] += $qty;
                }
            } elseif ($type === 'adjustment' && $qty < 0) {
                $totals['negative_adjustments'] += abs($qty);
            } else {
                $totals['other_movement_net'] += $qty;
            }

            $row = $m;
            $row['raw_signed_quantity'] = round($qty, 2);
            $row['running_balance'] = round($effectiveBalance, 2);
            $row['pair_role'] = $role;
            $row['pair_partner_movement_id'] = $partners[$i];
            $row['is_effective_quantity'] = $role !== self::ROLE_REVERSAL_INCOMPLETE;
            if ($role === self::ROLE_VOID_COMPENSATION || $role === self::ROLE_DISPATCH_REVERSAL) {
                $row['source_module'] = $role === self::ROLE_VOID_COMPENSATION
                    ? 'Ledger void compensation'
                    : 'Dispatch reversal';
                $row['source_confidence'] = self::VERIFIED_FK;
            }
            $annotated[] = $row;
        }

        if ($unprovenReversal) {
            $gaps[] = self::DISPATCH_REVERSAL_UNPROVEN;
            $conflicts[] = self::DISPATCH_REVERSAL_UNPROVEN
                . ' — a positive adjustment quotes a dispatch reference without the generated revert key.';
        }
        // Transfer legs are only trusted when the movement reference matches a scoped
        // stock_transfers record exactly. Reference text alone never proves the counter-leg.
        $transferNumbers = [];
        foreach (($dispatchContext['transfer_numbers'] ?? []) as $number) {
            if ((string)$number !== '') {
                $transferNumbers[(string)$number] = true;
            }
        }
        foreach ($movements as $m) {
            if ((string)($m['movement_type'] ?? '') !== 'transfer') {
                continue;
            }
            if (!isset($transferNumbers[trim((string)($m['reference'] ?? ''))])) {
                $gaps[] = self::TRANSFER_COUNTER_MOVEMENT_UNVERIFIED;
                break;
            }
        }
        foreach ($ambiguousReferences as $reference => $matches) {
            $conflicts[] = self::AMBIGUOUS_DISPATCH_REFERENCE . ' ' . self::AMBIGUOUS_DISPATCH_DETAIL
                . ' Reference "' . $reference . '" matches ' . (int)$matches . ' dispatch records.';
        }
        foreach ($dispatchLedger as $dispatchId => $slot) {
            $grossHistorical = round($slot['gross_active'] + $slot['gross_voided'], 2);
            $reversedProven = round($slot['reversed_revert'] + $slot['reversed_compensation'], 2);
            if ($slot['reversed_revert'] > self::EPSILON && $slot['reversed_compensation'] > self::EPSILON) {
                $conflicts[] = self::MULTIPLE_REVERSAL_METHODS . ' Dispatch #' . $dispatchId
                    . ' carries both a void compensation and a dispatch revert.';
            }
            if ($reversedProven <= self::EPSILON) {
                continue;
            }
            if ($grossHistorical <= self::EPSILON) {
                $conflicts[] = 'Dispatch reversal for dispatch #' . $dispatchId
                    . ' has no matching dispatch sale movement on this lot.';
                continue;
            }
            if ($reversedProven > $grossHistorical + self::EPSILON) {
                $conflicts[] = 'Reversal quantity for dispatch #' . $dispatchId . ' (' . $reversedProven
                    . ') exceeds historical gross dispatched (' . $grossHistorical . ').';
            } elseif ($reversedProven + self::EPSILON < $grossHistorical) {
                $conflicts[] = 'Partial dispatch reversal on dispatch #' . $dispatchId
                    . ' (' . $reversedProven . ' of ' . $grossHistorical
                    . ') is not produced by existing dispatch logic.';
            }
        }
        if ($totals['reversed_dispatch'] > $totals['gross_dispatched'] + self::EPSILON) {
            $conflicts[] = 'Recorded dispatch reversal quantity exceeds dispatched quantity.';
        }
        $totals['net_dispatched_raw'] = round($totals['gross_dispatched'] - $totals['reversed_dispatch'], 2);
        $totals['dispatched'] = max(0.0, $totals['net_dispatched_raw']);

        return [
            'movements' => $annotated,
            'totals' => $totals,
            'conflicts' => $conflicts,
            'gaps' => $gaps,
            'effective_balance' => round($effectiveBalance, 2),
            'raw_movement_balance' => round($rawBalance, 2),
            'opening_baseline' => round($openingBaseline, 2),
            'receipt_movement_quantity' => round($receiptMovement, 2),
            'first_negative_movement_id' => $negativeBreak,
            'dispatch_reversal_unproven' => $unprovenReversal,
            'ambiguous_dispatch_references' => $ambiguousReferences,
            'dispatch_ledger' => array_map(
                static function (array $slot): array {
                    $slot['gross_active'] = round($slot['gross_active'], 2);
                    $slot['gross_voided'] = round($slot['gross_voided'], 2);
                    $slot['reversed_revert'] = round($slot['reversed_revert'], 2);
                    $slot['reversed_compensation'] = round($slot['reversed_compensation'], 2);
                    $slot['unproven_reversal'] = round($slot['unproven_reversal'], 2);
                    // One model: historical gross keeps active and voided original sales.
                    $slot['gross_dispatched'] = round($slot['gross_active'] + $slot['gross_voided'], 2);
                    $slot['reversed_proven'] = round($slot['reversed_revert'] + $slot['reversed_compensation'], 2);
                    $slot['reversed_quantity'] = $slot['reversed_proven'];
                    $slot['net_dispatched_raw'] = round($slot['gross_dispatched'] - $slot['reversed_proven'], 2);
                    $slot['net_dispatched'] = max(0.0, $slot['net_dispatched_raw']);
                    $slot['net_inconsistent'] = $slot['net_dispatched_raw'] < -self::EPSILON;
                    return $slot;
                },
                $dispatchLedger
            ),
        ];
    }

    /**
     * Attach ledger-proven history to dispatch item rows.
     *
     * The grouping key is lot id + dispatch id, and the deterministic leader is the lowest
     * dispatch item id inside the group, so the ledger figures never depend on row order.
     *
     * @param list<array<string,mixed>> $dispatches
     * @param array<int,array<int,array<string,mixed>>> $dispatchLedgerByLot
     * @return list<array<string,mixed>>
     */
    public static function annotateDispatchHistory(array $dispatches, array $dispatchLedgerByLot): array
    {
        $leaderItemId = [];
        foreach ($dispatches as $row) {
            $groupKey = (int)$row['batch_id'] . ':' . (int)$row['dispatch_id'];
            $itemId = (int)($row['dispatch_item_id'] ?? 0);
            if (!isset($leaderItemId[$groupKey]) || $itemId < $leaderItemId[$groupKey]) {
                $leaderItemId[$groupKey] = $itemId;
            }
        }

        $seenLeader = [];
        foreach ($dispatches as &$row) {
            $lotId = (int)$row['batch_id'];
            $dispatchId = (int)$row['dispatch_id'];
            $groupKey = $lotId . ':' . $dispatchId;
            $itemStatus = (string)($row['dispatch_item_status'] ?? 'active');
            $history = self::classifyDispatchHistory(
                (string)$row['dispatch_status'],
                $dispatchLedgerByLot[$lotId][$dispatchId] ?? null,
                $itemStatus
            );
            $row = array_merge($row, $history);
            $row['group_key'] = $groupKey;
            $isLeader = (int)($row['dispatch_item_id'] ?? 0) === ($leaderItemId[$groupKey] ?? 0)
                && !isset($seenLeader[$groupKey]);
            if ($isLeader) {
                $seenLeader[$groupKey] = true;
            }
            $row['is_group_leader'] = $isLeader;
        }
        unset($row);
        return $dispatches;
    }

    /**
     * Downstream totals counted once per lot-and-dispatch group and once per dispatch item.
     *
     * @param list<array<string,mixed>> $dispatches
     * @return array<string,float>
     */
    public static function downstreamGroupTotals(array $dispatches): array
    {
        $gross = 0.0;
        $reversed = 0.0;
        $net = 0.0;
        $activeItemQuantity = 0.0;
        $voidItemQuantity = 0.0;
        $countedItems = [];
        foreach ($dispatches as $row) {
            if (!empty($row['is_group_leader'])) {
                $gross = round($gross + (float)($row['gross_dispatched'] ?? 0), 2);
                $reversed = round($reversed + (float)($row['reversed_quantity'] ?? 0), 2);
                $net = round($net + (float)($row['net_dispatched'] ?? 0), 2);
            }
            $itemKey = (string)$row['group_key'] . ':' . (int)($row['dispatch_item_id'] ?? 0);
            if (isset($countedItems[$itemKey]) || empty($row['counts_as_physical'])) {
                continue;
            }
            $countedItems[$itemKey] = true;
            $quantity = (float)($row['quantity_dispatched'] ?? 0);
            if ((string)($row['dispatch_item_status'] ?? 'active') === 'void') {
                $voidItemQuantity = round($voidItemQuantity + $quantity, 2);
            } else {
                $activeItemQuantity = round($activeItemQuantity + $quantity, 2);
            }
        }
        return [
            'gross_dispatched' => $gross,
            'reversed_quantity' => $reversed,
            'net_dispatched' => $net,
            'active_item_quantity' => $activeItemQuantity,
            'void_item_quantity' => $voidItemQuantity,
        ];
    }

    /**
     * Classify one dispatch's physical distribution history for a single stock lot.
     *
     * Header status never proves or erases physical movement: the ledger decides whether
     * dispatched quantity is still effective, and the header only exposes inconsistency.
     *
     * @param array<string,mixed>|null $ledger dispatch_ledger slot for this dispatch
     * @return array<string,mixed>
     */
    public static function classifyDispatchHistory(
        string $headerStatus,
        ?array $ledger,
        string $itemStatus = 'active'
    ): array {
        $gross = (float)($ledger['gross_dispatched'] ?? 0);
        $reversed = (float)($ledger['reversed_quantity'] ?? 0);
        $netRaw = (float)($ledger['net_dispatched_raw'] ?? ($gross - $reversed));
        $net = max(0.0, $netRaw);
        $unproven = (float)($ledger['unproven_reversal'] ?? 0) > self::EPSILON;
        $cancelledHeader = in_array($headerStatus, ['cancelled', 'void'], true);
        $preDispatchHeader = in_array($headerStatus, ['draft', 'ready'], true);
        $reversalDates = array_values(array_filter($ledger['reversal_dates'] ?? []));
        $evidence = [
            'sale_reference' => $ledger['sale_reference'] ?? null,
            'sale_movement_ids' => $ledger['sale_movement_ids'] ?? [],
            'reversal_movement_ids' => $ledger['reversal_movement_ids'] ?? [],
            'reversal_date' => $reversalDates ? max($reversalDates) : null,
        ];

        if ($gross <= self::EPSILON) {
            // No proven physical movement: never counted as distribution quantity.
            if ($itemStatus === 'void') {
                $state = self::DISPATCH_VOIDED_ITEM_UNPROVEN;
                $note = 'This dispatch item is retained as a workflow record, but physical dispatch is'
                    . ' not proven by the stock ledger.';
            } elseif ($cancelledHeader) {
                $state = self::DISPATCH_CANCELLED_BEFORE;
                $note = null;
            } elseif ($preDispatchHeader) {
                $state = self::DISPATCH_COMMERCIAL_ONLY;
                $note = null;
            } else {
                $state = self::DISPATCH_INCONSISTENT;
                $note = 'Dispatch header reports fulfilment but no stock movement proves it.';
            }
            return array_merge($evidence, [
                'physical_state' => $state,
                'gross_dispatched' => 0.0,
                'reversed_quantity' => 0.0,
                'net_dispatched' => 0.0,
                'net_dispatched_raw' => 0.0,
                'net_inconsistent' => false,
                'counts_as_physical' => false,
                'unproven_reversal' => $unproven,
                'note' => $note,
            ]);
        }

        if ($net <= self::EPSILON) {
            $state = self::DISPATCH_REVERSED;
        } elseif ($reversed > self::EPSILON) {
            $state = self::DISPATCH_PARTIALLY_REVERSED;
        } elseif ($cancelledHeader) {
            $state = self::DISPATCH_INCONSISTENT;
        } else {
            $state = self::DISPATCH_ACTIVE;
        }

        $compensated = (float)($ledger['reversed_compensation'] ?? 0) > self::EPSILON;
        if ($state === self::DISPATCH_INCONSISTENT) {
            $note = 'Dispatch header is cancelled or void but the stock ledger still shows effective dispatched quantity.';
        } elseif ($state === self::DISPATCH_REVERSED && $compensated) {
            $note = 'This original dispatch movement was retained as historical physical distribution'
                . ' evidence and was fully compensated in the stock ledger.';
        } elseif ($state === self::DISPATCH_REVERSED) {
            $note = 'This dispatch is retained as physical distribution evidence but has been fully'
                . ' reversed in the stock ledger.';
        } else {
            $note = null;
        }

        return array_merge($evidence, [
            'physical_state' => $state,
            'gross_dispatched' => round($gross, 2),
            'reversed_quantity' => round($reversed, 2),
            'net_dispatched' => round($net, 2),
            'net_dispatched_raw' => round($netRaw, 2),
            'net_inconsistent' => $netRaw < -self::EPSILON,
            'counts_as_physical' => true,
            'unproven_reversal' => $unproven,
            'note' => $note,
        ]);
    }

    /**
     * Classify how completely the movement ledger covers one stock lot.
     *
     * A lot with zero movements is not automatically corrupt, and a lot with movements is
     * not automatically complete: the discriminator is a provable opening event plus the
     * lot's own source keys. See the COVERAGE_* constants for the proven reasoning.
     *
     * @param array<string,mixed> $lot
     * @param list<array<string,mixed>> $movements
     * @return array<string,mixed>
     */
    public static function classifyLedgerCoverage(
        array $lot,
        array $movements,
        bool $isTransferDestination = false
    ): array {
        $rawBalance = 0.0;
        $hasOpeningMovement = false;
        foreach ($movements as $movement) {
            $rawBalance = round($rawBalance + (float)($movement['quantity_change'] ?? 0), 4);
            if ((string)($movement['movement_type'] ?? '') === 'receipt') {
                $hasOpeningMovement = true;
            }
        }
        $recorded = (float)($lot['quantity_available'] ?? 0);
        $declaredReceived = (float)($lot['quantity_received'] ?? 0);
        $hasLedgerEraSource = !empty($lot['goods_receiving_id'])
            || !empty($lot['goods_receiving_item_id'])
            || $isTransferDestination;

        $result = [
            'coverage' => self::COVERAGE_COMPLETE,
            'has_opening_movement' => $hasOpeningMovement,
            'raw_movement_balance' => round($rawBalance, 2),
            'authoritative_opening' => null,
            'authoritative_opening_source' => null,
            'derived_opening_baseline' => null,
            'opening_baseline' => 0.0,
            'conflicts' => [],
            'gaps' => [],
        ];

        if ($hasOpeningMovement) {
            return $result;
        }

        if ($hasLedgerEraSource) {
            $result['coverage'] = self::COVERAGE_MODERN_GAP;
            $result['conflicts'][] = 'Lot carries a ledger-era source record but has no opening receipt movement.';
            return $result;
        }

        if ($declaredReceived > self::EPSILON) {
            $result['coverage'] = self::COVERAGE_LEGACY;
            $result['authoritative_opening'] = round($declaredReceived, 2);
            $result['authoritative_opening_source'] = 'stock_batches.quantity_received';
            $result['opening_baseline'] = round($declaredReceived, 2);
            $result['gaps'][] = self::LEGACY_BASELINE_NOTICE;
            return $result;
        }

        $derived = round($recorded - $rawBalance, 2);
        if ($derived < -self::EPSILON) {
            $result['coverage'] = self::COVERAGE_CONFLICT;
            $result['conflicts'][] = 'Snapshot-derived legacy opening baseline would be negative ('
                . $derived . '); the movement history cannot be reconciled with the recorded quantity.';
            return $result;
        }

        $result['coverage'] = self::COVERAGE_LEGACY;
        $result['derived_opening_baseline'] = $derived;
        $result['opening_baseline'] = $derived;
        $result['gaps'][] = self::LEGACY_BASELINE_NOTICE;
        $result['gaps'][] = self::DERIVED_BASELINE_LABEL;
        return $result;
    }

    /**
     * Pure reconciliation function, intentionally fixture-testable without a database.
     *
     * @param array<string,mixed> $lot
     * @param list<array<string,mixed>> $movements deterministic created_at/id order
     * @param array<string,mixed>|null $receipt
     * @param list<array<string,mixed>> $returns
     * @param array{by_id?:array<int,string>} $dispatchContext
     * @param array<string,mixed>|null $analysis precomputed analyseLotMovements() result
     * @return array<string,mixed>
     */
    public static function reconcileLot(
        array $lot,
        array $movements,
        ?array $receipt,
        array $returns,
        bool $isTransferDestination,
        array $dispatchContext = [],
        ?array $analysis = null,
        ?array $coverage = null
    ): array {
        $coverage ??= self::classifyLedgerCoverage($lot, $movements, $isTransferDestination);
        $analysis ??= self::analyseLotMovements(
            $movements,
            $dispatchContext,
            $returns,
            $isTransferDestination,
            (float)$coverage['opening_baseline']
        );

        $totals = $analysis['totals'];
        $totals['accepted_receipt'] = $receipt && $receipt['quantity_accepted'] !== null
            ? (float)$receipt['quantity_accepted']
            : 0.0;
        $ledgerSum = (float)$analysis['effective_balance'];
        $receiptMovement = (float)$analysis['receipt_movement_quantity'];
        $negativeBreak = $analysis['first_negative_movement_id'];

        $current = (float)($lot['quantity_available'] ?? 0);
        $difference = round($current - $ledgerSum, 2);
        $gaps = array_merge(
            ['Manufacturer-batch identity is not separately implemented.'],
            $coverage['gaps'],
            $analysis['gaps']
        );
        $conflicts = array_merge($analysis['conflicts'], $coverage['conflicts']);

        $hasStableGrnLine = $receipt
            && !empty($receipt['goods_receiving_item_id'])
            && ($receipt['grn_line_confidence'] ?? null) === self::VERIFIED_FK;
        if (!$hasStableGrnLine && !$isTransferDestination) {
            $gaps[] = 'GRN line source link not available.';
        }

        if (!empty($lot['linked_purchase_invoice'])
            || ($receipt && !empty($receipt['supplier_invoice_reference']))) {
            $gaps[] = 'Supplier invoice includes a text-reference-only value.';
        }

        $incompleteReturn = false;
        if ($returns) {
            $returnRefs = [];
            foreach ($returns as $return) {
                if (!empty($return['return_number'])) {
                    $returnRefs[(string)$return['return_number']] = true;
                }
            }
            $returnMovementCount = 0;
            $returnMovementQty = 0.0;
            foreach ($movements as $movement) {
                $ref = (string)($movement['reference'] ?? '');
                if ($ref !== '' && isset($returnRefs[$ref]) && ($movement['status'] ?? 'active') !== 'void') {
                    $returnMovementCount++;
                    $returnMovementQty += abs((float)($movement['quantity_change'] ?? 0));
                }
            }
            if ($returnMovementCount === 0 || $returnMovementQty < 0.009) {
                $incompleteReturn = true;
                $gaps[] = 'RETURN RECORD EXISTS — QUANTITY NOT FULLY RECONCILED';
            }
        }

        if ($hasStableGrnLine && !$isTransferDestination
            && abs((float)$receipt['quantity_accepted'] - $receiptMovement) > self::EPSILON) {
            $conflicts[] = 'Accepted GRN quantity conflicts with effective receipt movements.';
        }
        if (abs($difference) > self::EPSILON) {
            $conflicts[] = 'Recorded available quantity differs from the expected balance after'
                . ' applying the permitted opening baseline treatment.';
        }
        if ($negativeBreak !== null) {
            $conflicts[] = "Running balance first became negative at movement #{$negativeBreak}.";
        }

        $status = $conflicts
            ? self::STATUS_INVESTIGATE
            : ($gaps ? self::STATUS_PARTIAL : self::STATUS_RECONCILED);

        return [
            'lot_id' => (int)($lot['lot_id'] ?? $lot['id'] ?? 0),
            'totals' => array_map(static fn(float $v): float => round($v, 2), $totals),
            'receipt_movement_quantity' => round($receiptMovement, 2),
            'recorded_available' => round($current, 2),
            'raw_movement_balance' => round((float)$analysis['raw_movement_balance'], 2),
            'ledger_coverage' => $coverage['coverage'],
            'has_opening_movement' => (bool)$coverage['has_opening_movement'],
            'authoritative_opening' => $coverage['authoritative_opening'],
            'authoritative_opening_source' => $coverage['authoritative_opening_source'],
            'derived_opening_baseline' => $coverage['derived_opening_baseline'],
            'opening_baseline' => round((float)$coverage['opening_baseline'], 2),
            'calculated_expected' => round($ledgerSum, 2),
            'difference' => $difference,
            'status' => $status,
            'status_reason' => self::primaryStatusReason($status, $conflicts, $gaps, $coverage),
            'gaps' => array_values(array_unique($gaps)),
            'conflicts' => array_values(array_unique($conflicts)),
            'incomplete_return' => $incompleteReturn,
            'first_negative_movement_id' => $negativeBreak,
        ];
    }

    /**
     * Status decision order: pairing/movement conflict, impossible balance or source conflict,
     * modern coverage gap, unexplained difference, legacy baseline, then other evidence gaps.
     *
     * @param list<string> $conflicts
     * @param list<string> $gaps
     * @param array<string,mixed> $coverage
     */
    private static function primaryStatusReason(
        string $status,
        array $conflicts,
        array $gaps,
        array $coverage
    ): string {
        if ($status === self::STATUS_INVESTIGATE) {
            foreach ([
                'compensation',
                'Duplicate ledger event',
                'reversal',
                'negative',
                'opening receipt movement',
                'differs from the expected balance',
            ] as $priority) {
                foreach ($conflicts as $conflict) {
                    if (stripos($conflict, $priority) !== false) {
                        return $conflict;
                    }
                }
            }
            return $conflicts[0] ?? self::STATUS_INVESTIGATE;
        }
        if ($status === self::STATUS_PARTIAL) {
            if ($coverage['coverage'] === self::COVERAGE_LEGACY) {
                return self::LEGACY_BASELINE_NOTICE . ' — ' . self::LEGACY_BASELINE_DETAIL;
            }
            return $gaps[0] ?? self::STATUS_PARTIAL;
        }
        return self::STATUS_RECONCILED;
    }

    /**
     * Aggregate only after each stock lot has been reconciled independently.
     *
     * @param list<array<string,mixed>> $lots
     * @param list<array<string,mixed>> $receipts
     * @param list<array<string,mixed>> $dispatches
     * @param list<array<string,mixed>> $returns
     * @param array<int,array<string,mixed>> $lotReconciliation
     * @return array<string,mixed>
     */
    private static function aggregateSummary(
        array $lots,
        array $receipts,
        array $dispatches,
        array $returns,
        array $lotReconciliation,
        ?array $downstreamTotals = null
    ): array {
        $accepted = 0.0;
        foreach ($receipts as $receipt) {
            if (($receipt['grn_line_confidence'] ?? '') === self::VERIFIED_FK) {
                $accepted += (float)($receipt['quantity_accepted'] ?? 0);
            }
        }
        // Item-quantity evidence is grouped, deduplicated and limited to rows with proven
        // physical movement, so duplicated display rows and workflow-only records count zero.
        $dispatched = $downstreamTotals !== null
            ? (float)($downstreamTotals['active_item_quantity'] ?? 0)
            : (float)(self::downstreamGroupTotals($dispatches)['active_item_quantity'] ?? 0);
        $voidItemQuantity = $downstreamTotals !== null
            ? (float)($downstreamTotals['void_item_quantity'] ?? 0)
            : 0.0;
        $current = array_sum(array_map(
            static fn(array $r): float => (float)($r['quantity_available'] ?? 0),
            $lots
        ));

        $reconTotals = [
            'accepted_receipt' => 0.0,
            'transfer_in' => 0.0,
            'transfer_out' => 0.0,
            'gross_dispatched' => 0.0,
            'reversed_dispatch' => 0.0,
            'voided_dispatch_quantity' => 0.0,
            'dispatched' => 0.0,
            'net_dispatched_raw' => 0.0,
            'recorded_return_movements' => 0.0,
            'positive_adjustments' => 0.0,
            'negative_adjustments' => 0.0,
            'void_compensations' => 0.0,
            'unmatched_reversal_quantity' => 0.0,
            'other_movement_net' => 0.0,
        ];
        $calculated = 0.0;
        $difference = 0.0;
        $statuses = [];
        $rawMovementBalance = 0.0;
        $authoritativeOpening = 0.0;
        $derivedOpening = 0.0;
        $coverageCounts = [
            self::COVERAGE_COMPLETE => 0,
            self::COVERAGE_LEGACY => 0,
            self::COVERAGE_MODERN_GAP => 0,
            self::COVERAGE_CONFLICT => 0,
        ];
        foreach ($lotReconciliation as $recon) {
            foreach ($reconTotals as $key => $_) {
                $reconTotals[$key] += (float)($recon['totals'][$key] ?? 0);
            }
            $calculated += (float)$recon['calculated_expected'];
            $difference += (float)$recon['difference'];
            $statuses[] = $recon['status'];
            $rawMovementBalance += (float)($recon['raw_movement_balance'] ?? 0);
            $authoritativeOpening += (float)($recon['authoritative_opening'] ?? 0);
            $derivedOpening += (float)($recon['derived_opening_baseline'] ?? 0);
            $coverageKey = (string)($recon['ledger_coverage'] ?? self::COVERAGE_COMPLETE);
            if (isset($coverageCounts[$coverageKey])) {
                $coverageCounts[$coverageKey]++;
            }
        }
        $worstCoverage = self::COVERAGE_COMPLETE;
        foreach ([self::COVERAGE_CONFLICT, self::COVERAGE_MODERN_GAP, self::COVERAGE_LEGACY] as $candidate) {
            if ($coverageCounts[$candidate] > 0) {
                $worstCoverage = $candidate;
                break;
            }
        }
        $status = in_array(self::STATUS_INVESTIGATE, $statuses, true)
            ? self::STATUS_INVESTIGATE
            : (in_array(self::STATUS_PARTIAL, $statuses, true)
                ? self::STATUS_PARTIAL
                : self::STATUS_RECONCILED);

        $sites = [];
        $expiries = [];
        $restricted = false;
        foreach ($lots as $lot) {
            $label = trim((string)(($lot['site_code'] ?? '') !== ''
                ? $lot['site_code'] . ' — ' . ($lot['site_name'] ?? '')
                : ($lot['site_name'] ?? '')));
            if ($label !== '') {
                $sites[$label] = true;
            }
            if (!empty($lot['expiry_date'])) {
                $expiries[(string)$lot['expiry_date']] = true;
            }
            if (in_array($lot['status'] ?? '', ['quarantined', 'recalled', 'expired', 'damaged', 'dead_stock'], true)) {
                $restricted = true;
            }
        }
        if (count($expiries) > 1) {
            $status = self::STATUS_INVESTIGATE;
        }

        $netDispatched = round($reconTotals['dispatched'], 2);
        $reversedDispatch = round($reconTotals['reversed_dispatch'], 2);
        $grossDispatched = round($reconTotals['gross_dispatched'], 2);
        // Gross, reversed and net are each compared: a coincidental net match must not hide
        // a disagreement about how much was historically dispatched or proven reversed.
        $downstreamMismatches = [];
        if ($downstreamTotals !== null) {
            $comparisons = [
                [self::DOWNSTREAM_GROSS_MISMATCH, (float)($downstreamTotals['gross_dispatched'] ?? 0), $grossDispatched],
                [self::DOWNSTREAM_REVERSAL_MISMATCH, (float)($downstreamTotals['reversed_quantity'] ?? 0), $reversedDispatch],
                [self::DOWNSTREAM_LEDGER_MISMATCH, (float)($downstreamTotals['net_dispatched'] ?? 0), $netDispatched],
            ];
            foreach ($comparisons as [$message, $downstreamValue, $ledgerValue]) {
                if (abs(round($downstreamValue, 2) - $ledgerValue) > self::EPSILON) {
                    $downstreamMismatches[] = $message;
                }
            }
        }
        if ($downstreamMismatches) {
            $status = self::STATUS_INVESTIGATE;
        }

        return [
            'accepted_receipts' => round($accepted, 2),
            'dispatched_from_items' => round($dispatched, 2),
            'void_item_quantity' => round($voidItemQuantity, 2),
            'gross_dispatched_ledger' => $grossDispatched,
            'reversed_dispatch_ledger' => $reversedDispatch,
            'voided_original_sale_quantity' => round($reconTotals['voided_dispatch_quantity'], 2),
            'net_dispatched' => $netDispatched,
            'net_dispatched_raw' => round($reconTotals['net_dispatched_raw'] ?? $netDispatched, 2),
            'downstream_gross_dispatched' => $downstreamTotals === null
                ? null
                : round((float)($downstreamTotals['gross_dispatched'] ?? 0), 2),
            'downstream_reversed_quantity' => $downstreamTotals === null
                ? null
                : round((float)($downstreamTotals['reversed_quantity'] ?? 0), 2),
            'downstream_net_dispatched' => $downstreamTotals === null
                ? null
                : round((float)($downstreamTotals['net_dispatched'] ?? 0), 2),
            'downstream_ledger_mismatch' => $downstreamMismatches !== [],
            'downstream_ledger_mismatch_message' => $downstreamMismatches[0] ?? null,
            'downstream_mismatches' => $downstreamMismatches,
            'dispatch_item_vs_ledger_gap' => round($dispatched, 2) > $grossDispatched + self::EPSILON,
            'recorded_current_stock' => round($current, 2),
            'recorded_return_records' => round(array_sum(array_map(
                static fn(array $r): float => (float)($r['quantity'] ?? 0),
                $returns
            )), 2),
            'calculated_expected' => round($calculated, 2),
            'raw_movement_balance' => round($rawMovementBalance, 2),
            'authoritative_opening' => round($authoritativeOpening, 2),
            'derived_opening_baseline' => round($derivedOpening, 2),
            'ledger_coverage' => $worstCoverage,
            'ledger_coverage_counts' => $coverageCounts,
            'difference' => round($difference, 2),
            'reconciliation_status' => $status,
            'reconciliation_totals' => array_map(
                static fn(float $v): float => round($v, 2),
                $reconTotals
            ),
            'sites' => array_keys($sites),
            'expiries' => array_keys($expiries),
            'expiry_conflict' => count($expiries) > 1,
            'restricted' => $restricted,
        ];
    }

    private static function escapeLike(string $value): string
    {
        return strtr($value, ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']);
    }

    /** @param list<int> $ids @return array{0:string,1:list<int>} */
    private static function inClause(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0)));
        if (!$ids) {
            return ['0', []];
        }
        return [implode(',', array_fill(0, count($ids), '?')), $ids];
    }

    /** @param list<array<string,mixed>> $rows @return array<int,list<array<string,mixed>>> */
    private function groupByIntKey(array $rows, string $key): array
    {
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int)$row[$key]][] = $row;
        }
        return $grouped;
    }

    /** @param list<array<string,mixed>> $rows @return array<int,array<string,mixed>> */
    private function indexByIntKey(array $rows, string $key): array
    {
        $indexed = [];
        foreach ($rows as $row) {
            $indexed[(int)$row[$key]] = $row;
        }
        return $indexed;
    }
}
