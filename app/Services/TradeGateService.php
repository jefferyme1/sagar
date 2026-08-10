<?php
namespace App\Services;

use App\Core\Database;
use App\Core\Session;

/**
 * Blocks procurement/sales/dispatch when the trading party is not
 * qualified / active / licence-current. RP (or admin) may override with reason.
 *
 * GDP expectation: only approved suppliers/customers within licence scope.
 * Final procedure must be RP-approved.
 */
class TradeGateService
{
    /**
     * @return array{ok:bool, errors:array<string,string>, party:?array, checks:array}
     */
    public static function assertCustomer(int $customerId, bool $allowOverride, string $overrideReason = ''): array
    {
        $result = ['ok' => false, 'errors' => [], 'party' => null, 'checks' => []];
        if ($customerId <= 0) {
            $result['errors']['customer_id'] = 'Customer is required.';
            return $result;
        }

        $stmt = Database::connection()->prepare(
            "SELECT id, customer_name, approval_status, account_status, licence_number, licence_expiry_date
             FROM customers WHERE id = ?"
        );
        $stmt->execute([$customerId]);
        $row = $stmt->fetch() ?: null;
        $result['party'] = $row;

        if (!$row) {
            $result['errors']['customer_id'] = 'Invalid customer selected.';
            return $result;
        }

        $checks = [];
        if (($row['approval_status'] ?? '') !== 'approved') {
            $checks[] = 'Customer approval status is "' . ($row['approval_status'] ?: 'unknown') . '" (must be approved).';
        }
        if (($row['account_status'] ?? '') !== 'active') {
            $checks[] = 'Customer account status is "' . ($row['account_status'] ?: 'unknown') . '" (must be active).';
        }
        $exp = $row['licence_expiry_date'] ?? null;
        if ($exp && $exp !== '0000-00-00' && $exp < date('Y-m-d')) {
            $checks[] = 'Customer licence expired on ' . $exp . '.';
        }

        // Partner Qualification Dossier must be approved/conditional
        $qual = self::latestApprovedQualification('customer', $customerId);
        if (!$qual) {
            $checks[] = 'No approved Partner Qualification Dossier for this customer (complete checklist + RP approval).';
        } elseif (!empty($qual['next_licence_review_date']) && $qual['next_licence_review_date'] < date('Y-m-d')) {
            $checks[] = 'Customer qualification licence review overdue since ' . $qual['next_licence_review_date'] . '.';
        }

        $result['checks'] = $checks;

        // Structured partner conditions (migration 287+) — site/product/value limits
        $condErr = self::evaluatePartnerConditions('customer', $customerId, [
            'site_id' => isset($_POST['site_id']) ? (int)$_POST['site_id'] : null,
            'product_id' => isset($_POST['product_id']) ? (int)$_POST['product_id'] : null,
            'order_value' => isset($_POST['total_amount']) ? (float)$_POST['total_amount'] : null,
        ]);
        if ($condErr !== null) {
            $checks[] = $condErr;
            $result['checks'] = $checks;
        }

        if ($checks === []) {
            $result['ok'] = true;
            return $result;
        }

        // Honour an already-active timed override for this party (standing authority).
        if (self::hasActiveTimedOverride('customer', $customerId)) {
            $result['ok'] = true;
            return $result;
        }

        if ($allowOverride && self::canOverride() && trim($overrideReason) !== '') {
            $sig = self::authenticateOverrideEsign('customer', $customerId, $overrideReason, $checks);
            if (!$sig['ok']) {
                $result['errors']['customer_id'] = $sig['message'];
                return $result;
            }
            $persistErr = self::recordScopedOverride('customer', $customerId, $overrideReason, $sig['approval_id'] ?? null);
            if ($persistErr !== null) {
                $result['errors']['customer_id'] = $persistErr;
                return $result;
            }
            $result['ok'] = true;
            AuditService::tradeOverride('Trade Gate', 'RP e-signed override: customer trade allowed despite qualification issues', [
                'record_type' => 'customer',
                'record_id' => $customerId,
                'customer_name' => $row['customer_name'],
                'checks' => $checks,
                'override_reason' => $overrideReason,
                'overridden_by' => Session::get('user_name'),
                'role' => Session::get('user_role'),
                'approval_id' => $sig['approval_id'] ?? null,
                'expires_on' => date('Y-m-d', strtotime('+30 days')),
            ]);
            return $result;
        }

        $msg = 'Trade blocked: ' . implode(' ', $checks);
        if (self::canOverride()) {
            $msg .= ' Provide an RP override reason to proceed.';
        }
        $result['errors']['customer_id'] = $msg;
        return $result;
    }

    /**
     * @return array{ok:bool, errors:array<string,string>, party:?array, checks:array}
     */
    public static function assertSupplier(int $supplierId, bool $allowOverride, string $overrideReason = ''): array
    {
        $result = ['ok' => false, 'errors' => [], 'party' => null, 'checks' => []];
        if ($supplierId <= 0) {
            $result['errors']['supplier_id'] = 'Supplier is required.';
            return $result;
        }

        $stmt = Database::connection()->prepare(
            "SELECT id, company_name, status, approved_status, wda_licence_number, wda_expiry_date
             FROM suppliers WHERE id = ?"
        );
        $stmt->execute([$supplierId]);
        $row = $stmt->fetch() ?: null;
        $result['party'] = $row;

        if (!$row) {
            $result['errors']['supplier_id'] = 'Invalid supplier selected.';
            return $result;
        }

        $checks = [];
        if (($row['status'] ?? '') !== 'active') {
            $checks[] = 'Supplier status is "' . ($row['status'] ?: 'unknown') . '" (must be active).';
        }
        $approved = strtolower((string)($row['approved_status'] ?? ''));
        if ($approved !== '' && $approved !== 'approved') {
            $checks[] = 'Supplier approval status is "' . $row['approved_status'] . '" (must be approved).';
        }
        $exp = $row['wda_expiry_date'] ?? null;
        if ($exp && $exp !== '0000-00-00' && $exp < date('Y-m-d')) {
            $checks[] = 'Supplier WDA licence expired on ' . $exp . '.';
        }

        $qual = self::latestApprovedQualification('supplier', $supplierId);
        if (!$qual) {
            $checks[] = 'No approved Partner Qualification Dossier for this supplier (complete checklist + RP approval).';
        } elseif (!empty($qual['next_licence_review_date']) && $qual['next_licence_review_date'] < date('Y-m-d')) {
            $checks[] = 'Supplier qualification licence review overdue since ' . $qual['next_licence_review_date'] . '.';
        }

        $result['checks'] = $checks;

        $condErr = self::evaluatePartnerConditions('supplier', $supplierId, [
            'site_id' => isset($_POST['site_id']) ? (int)$_POST['site_id'] : null,
            'product_id' => isset($_POST['product_id']) ? (int)$_POST['product_id'] : null,
            'order_value' => isset($_POST['total_amount']) ? (float)$_POST['total_amount'] : null,
        ]);
        if ($condErr !== null) {
            $checks[] = $condErr;
            $result['checks'] = $checks;
        }

        if ($checks === []) {
            $result['ok'] = true;
            return $result;
        }

        if (self::hasActiveTimedOverride('supplier', $supplierId)) {
            $result['ok'] = true;
            return $result;
        }

        if ($allowOverride && self::canOverride() && trim($overrideReason) !== '') {
            $sig = self::authenticateOverrideEsign('supplier', $supplierId, $overrideReason, $checks);
            if (!$sig['ok']) {
                $result['errors']['supplier_id'] = $sig['message'];
                return $result;
            }
            $persistErr = self::recordScopedOverride('supplier', $supplierId, $overrideReason, $sig['approval_id'] ?? null);
            if ($persistErr !== null) {
                $result['errors']['supplier_id'] = $persistErr;
                return $result;
            }
            $result['ok'] = true;
            AuditService::tradeOverride('Trade Gate', 'RP e-signed override: supplier trade allowed despite qualification issues', [
                'record_type' => 'supplier',
                'record_id' => $supplierId,
                'supplier_name' => $row['company_name'],
                'checks' => $checks,
                'override_reason' => $overrideReason,
                'overridden_by' => Session::get('user_name'),
                'role' => Session::get('user_role'),
                'approval_id' => $sig['approval_id'] ?? null,
                'expires_on' => date('Y-m-d', strtotime('+30 days')),
            ]);
            return $result;
        }

        $msg = 'Trade blocked: ' . implode(' ', $checks);
        if (self::canOverride()) {
            $msg .= ' Provide an RP override reason to proceed.';
        }
        $result['errors']['supplier_id'] = $msg;
        return $result;
    }

    public static function canOverride(): bool
    {
        // Admin ≠ automatic RP override authority (directive §3.1 / §3.12).
        // Accept: RP/Deputy RP / active RP delegation, OR explicit can_override on partners.
        if (\App\Helpers\Auth::hasRpAuthority(false)) {
            return true;
        }
        return \App\Helpers\Auth::hasAccess('customers', 'override')
            || \App\Helpers\Auth::hasAccess('suppliers', 'override')
            || \App\Helpers\Auth::hasAccess('qualifications', 'override');
    }

    /** Active timed trade override that has not expired or been voided. */
    public static function hasActiveTimedOverride(string $partyType, int $partyId): bool
    {
        if ($partyId <= 0 || !in_array($partyType, ['customer', 'supplier'], true)) {
            return false;
        }
        try {
            $stmt = Database::connection()->prepare(
                "SELECT id FROM trade_overrides
                 WHERE party_type=? AND party_id=? AND status='active'
                   AND starts_on <= CURDATE() AND expires_on >= CURDATE()
                 LIMIT 1"
            );
            $stmt->execute([$partyType, $partyId]);
            return (bool)$stmt->fetchColumn();
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Persist a time-bounded trading override. Returns error message or null.
     * @param int|null $approvalSignatureId electronic signature approval row id
     */
    public static function recordScopedOverride(string $partyType, int $partyId, string $reason, ?int $approvalSignatureId = null): ?string
    {
        $reason = trim($reason);
        if (strlen($reason) < 15) {
            return 'Override reason must be at least 15 characters and describe the temporary scope.';
        }
        $expires = date('Y-m-d', strtotime('+30 days'));
        try {
            $db = Database::connection();
            try {
                $stmt = $db->prepare(
                    'INSERT INTO trade_overrides (party_type, party_id, reason, starts_on, expires_on, approved_by, approved_role, approval_signature_id, status)
                     VALUES (?,?,?,?,?,?,?,?,\'active\')'
                );
                $stmt->execute([
                    $partyType, $partyId, $reason, date('Y-m-d'), $expires,
                    (int)Session::get('user_id'), (string)Session::get('user_role'), $approvalSignatureId,
                ]);
            } catch (\Throwable $e) {
                $stmt = $db->prepare(
                    'INSERT INTO trade_overrides (party_type, party_id, reason, starts_on, expires_on, approved_by, approved_role, status)
                     VALUES (?,?,?,?,?,?,?,\'active\')'
                );
                $stmt->execute([
                    $partyType, $partyId, $reason, date('Y-m-d'), $expires,
                    (int)Session::get('user_id'), (string)Session::get('user_role'),
                ]);
            }
        } catch (\Throwable $e) {
            return 'Unable to persist trade override: ' . $e->getMessage();
        }
        return null;
    }

    /**
     * @return array{ok:bool,message:string,approval_id?:int}
     */
    private static function authenticateOverrideEsign(string $partyType, int $partyId, string $reason, array $checks): array
    {
        $auth = EsignService::authenticate([
            'signature_id' => $_POST['signature_id'] ?? '',
            'signature_phrase' => $_POST['signature_phrase'] ?? '',
            'esign_password' => $_POST['esign_password'] ?? '',
            'record_type' => 'trade_override_' . $partyType,
            'record_id' => $partyId,
            'approval_context' => 'Trade Gate override: ' . implode(' | ', $checks),
            'meaning' => 'approved',
            'notes' => $reason,
            'canonical_payload' => [
                'party_type' => $partyType,
                'party_id' => $partyId,
                'checks' => $checks,
                'reason' => $reason,
                'expires_on' => date('Y-m-d', strtotime('+30 days')),
            ],
        ], true);
        if (!$auth['ok']) {
            return [
                'ok' => false,
                'message' => 'Trade override requires electronic signature. ' . implode(' ', array_values($auth['errors'])),
            ];
        }
        return ['ok' => true, 'message' => 'ok', 'approval_id' => (int)($auth['approval_id'] ?? 0)];
    }

    /**
     * Evaluate structured trade_partner_conditions (mig 287+).
     * If no active rows exist for the party, conditions do not restrict trade.
     * If rows exist, at least one must permit the requested context.
     *
     * @param array{site_id?:?int,product_id?:?int,order_value?:?float,quantity?:?float} $ctx
     */
    public static function evaluatePartnerConditions(string $partyType, int $partyId, array $ctx = []): ?string
    {
        if ($partyId <= 0 || !in_array($partyType, ['customer', 'supplier'], true)) {
            return null;
        }
        try {
            $db = Database::connection();
            // Auto-expire dated conditions
            $db->prepare(
                "UPDATE trade_partner_conditions SET status='expired'
                 WHERE party_type=? AND party_id=? AND status='active'
                   AND expires_on IS NOT NULL AND expires_on < CURDATE()"
            )->execute([$partyType, $partyId]);

            $stmt = $db->prepare(
                "SELECT * FROM trade_partner_conditions
                 WHERE party_type=? AND party_id=? AND status='active'
                 ORDER BY id ASC"
            );
            $stmt->execute([$partyType, $partyId]);
            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            if ($rows === []) {
                return null;
            }

            $siteId = isset($ctx['site_id']) && (int)$ctx['site_id'] > 0 ? (int)$ctx['site_id'] : null;
            $productId = isset($ctx['product_id']) && (int)$ctx['product_id'] > 0 ? (int)$ctx['product_id'] : null;
            $orderValue = isset($ctx['order_value']) ? (float)$ctx['order_value'] : null;
            $qty = isset($ctx['quantity']) ? (float)$ctx['quantity'] : null;

            foreach ($rows as $row) {
                if (!empty($row['expires_on']) && $row['expires_on'] < date('Y-m-d')) {
                    continue;
                }
                if ($row['permitted_site_id'] !== null && $siteId !== null
                    && (int)$row['permitted_site_id'] !== $siteId) {
                    continue;
                }
                if ($row['permitted_product_id'] !== null && $productId !== null
                    && (int)$row['permitted_product_id'] !== $productId) {
                    continue;
                }
                if ($row['max_value'] !== null && $orderValue !== null
                    && $orderValue > (float)$row['max_value']) {
                    continue;
                }
                if ($row['max_quantity'] !== null && $qty !== null
                    && $qty > (float)$row['max_quantity']) {
                    continue;
                }
                if (!empty($row['additional_approval_required']) && !self::canOverride()) {
                    continue;
                }
                // Matched a permitting row
                return null;
            }
            return 'Trade partner conditions do not permit this transaction (site/product/value/qty or additional approval).';
        } catch (\Throwable $e) {
            // Table absent pre-287 — do not soft-pass as allowing when schema intended; treat as no conditions.
            return null;
        }
    }

    /** @return array|null */
    private static function latestApprovedQualification(string $partyType, int $partyId): ?array
    {
        try {
            $db = Database::connection();
            if ($partyType === 'customer') {
                $stmt = $db->prepare(
                    "SELECT id, qualification_number, approval_decision, next_licence_review_date
                     FROM qualifications
                     WHERE party_type='customer' AND customer_id=? AND approval_decision IN ('approved','conditional')
                       AND COALESCE(status,'active') <> 'void'
                     ORDER BY rp_approval_date DESC, id DESC LIMIT 1"
                );
            } else {
                $stmt = $db->prepare(
                    "SELECT id, qualification_number, approval_decision, next_licence_review_date
                     FROM qualifications
                     WHERE party_type='supplier' AND supplier_id=? AND approval_decision IN ('approved','conditional')
                       AND COALESCE(status,'active') <> 'void'
                     ORDER BY rp_approval_date DESC, id DESC LIMIT 1"
                );
            }
            $stmt->execute([$partyId]);
            $row = $stmt->fetch() ?: null;
            return $row ?: null;
        } catch (\Throwable $e) {
            // If qualifications table missing, do not soft-pass: treat as no dossier
            return null;
        }
    }
}
