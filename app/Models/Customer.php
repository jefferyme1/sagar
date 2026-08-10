<?php
namespace App\Models;

use App\Core\Model;

/**
 * Customer master — field parity with Supplier (Trading Partner role).
 * Account status: active↔inactive; SoftLifecycle void via account_status.
 */
class Customer extends Model
{
    public const STATUSES = [
        'active' => 'Active',
        'inactive' => 'Inactive',
        'suspended' => 'Suspended',
        'reopened' => 'Reopened',
        'closed' => 'Closed',
        'void' => 'Void',
    ];

    /** active↔inactive. Void via SoftLifecycle. Legacy suspended/reopened/closed kept for Account Reopening. */
    public const TRANSITIONS = [
        'active' => ['inactive'],
        'inactive' => ['active'],
    ];

    public const CREATE_STATUSES = [
        'active' => 'Active',
        'inactive' => 'Inactive',
    ];

    private function buildWhere(array $filters, string $alias = ''): array
    {
        $p = $alias !== '' ? $alias . '.' : '';
        $where  = ['1=1'];
        $params = [];

        if (!empty($filters['q'])) {
            $like    = "%{$filters['q']}%";
            $where[] = "({$p}customer_name LIKE ? OR {$p}trading_name LIKE ? OR {$p}licence_number LIKE ? OR {$p}wda_licence_number LIKE ? OR {$p}main_contact_name LIKE ? OR {$p}city LIKE ?)";
            $params  = array_merge($params, [$like, $like, $like, $like, $like, $like]);
        }
        if (!empty($filters['approval_status']) && in_array($filters['approval_status'], ['pending', 'approved', 'suspended', 'rejected'], true)) {
            $where[]  = "{$p}approval_status = ?";
            $params[] = $filters['approval_status'];
        }
        if (!empty($filters['account_status']) && in_array($filters['account_status'], ['active', 'inactive', 'suspended', 'reopened', 'closed', 'void'], true)) {
            $where[]  = "{$p}account_status = ?";
            $params[] = $filters['account_status'];
        } elseif (empty($filters['include_void'])) {
            $where[] = "COALESCE({$p}account_status,'active') <> 'void'";
        }
        if (!empty($filters['risk_rating']) && in_array($filters['risk_rating'], ['low', 'medium', 'high', 'critical'], true)) {
            $where[]  = "{$p}risk_rating = ?";
            $params[] = $filters['risk_rating'];
        }
        if (!empty($filters['category'])) {
            $idCol = $alias !== '' ? "{$alias}.id" : 'id';
            $where[]  = "EXISTS (SELECT 1 FROM customer_category_map ccm WHERE ccm.customer_id={$idCol} AND ccm.category_id=? AND COALESCE(ccm.status,'active')<>'void')";
            $params[] = $filters['category'];
        }

        return [$where, $params];
    }

    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $params] = $this->buildWhere($filters, 'c');
        $wsql = 'WHERE ' . implode(' AND ', $where);

        $cnt = $this->db->prepare("SELECT COUNT(*) FROM customers c {$wsql}");
        $cnt->execute($params);
        $total = (int)$cnt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        try {
            $stmt = $this->db->prepare(
                "SELECT c.*,
                        GROUP_CONCAT(DISTINCT pc.name ORDER BY pc.sort_order SEPARATOR '|||') AS cat_names,
                        GROUP_CONCAT(DISTINCT pc.color ORDER BY pc.sort_order SEPARATOR '|||') AS cat_colors,
                        GROUP_CONCAT(DISTINCT pc.icon ORDER BY pc.sort_order SEPARATOR '|||') AS cat_icons
                 FROM customers c
                 LEFT JOIN customer_category_map ccm ON ccm.customer_id = c.id AND COALESCE(ccm.status,'active')<>'void'
                 LEFT JOIN party_categories pc ON pc.id = ccm.category_id
                 {$wsql}
                 GROUP BY c.id
                 ORDER BY c.customer_name ASC
                 LIMIT {$perPage} OFFSET {$offset}"
            );
            $stmt->execute($params);
            return ['rows' => $stmt->fetchAll(), 'total' => $total];
        } catch (\Throwable $e) {
            [$where2, $params2] = $this->buildWhere($filters, '');
            $wsql2 = 'WHERE ' . implode(' AND ', $where2);
            $stmt = $this->db->prepare(
                "SELECT * FROM customers {$wsql2} ORDER BY customer_name ASC LIMIT {$perPage} OFFSET {$offset}"
            );
            $stmt->execute($params2);
            return ['rows' => $stmt->fetchAll(), 'total' => $total];
        }
    }

    public function exportRows(array $filters): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);
        $stmt = $this->db->prepare("SELECT * FROM customers {$wsql} ORDER BY customer_name ASC");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Live typeahead for customer name / licence / city. */
    public function suggest(string $q, int $limit = 15): array
    {
        $q = trim($q);
        if ($q === '') {
            return [];
        }
        $like = '%' . $q . '%';
        $lim = max(1, min(25, $limit));
        $stmt = $this->db->prepare(
            "SELECT id, customer_name, trading_name, city, account_status, default_payment_terms_code
             FROM customers
             WHERE (customer_name LIKE ? OR trading_name LIKE ? OR licence_number LIKE ? OR wda_licence_number LIKE ? OR city LIKE ?)
               AND COALESCE(account_status,'active') NOT IN ('closed','void','inactive')
             ORDER BY customer_name ASC
             LIMIT {$lim}"
        );
        $stmt->execute([$like, $like, $like, $like, $like]);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM customers WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function nameExists(string $name, int $excludeId = 0): bool
    {
        if ($name === '') {
            return false;
        }
        if ($excludeId) {
            $chk = $this->db->prepare("SELECT id FROM customers WHERE customer_name = ? AND id != ?");
            $chk->execute([$name, $excludeId]);
        } else {
            $chk = $this->db->prepare("SELECT id FROM customers WHERE customer_name = ?");
            $chk->execute([$name]);
        }
        return (bool)$chk->fetchColumn();
    }

    public function approvedActive(): array
    {
        return $this->db->query(
            "SELECT id, customer_name FROM customers
             WHERE approval_status = 'approved' AND account_status = 'active'
             ORDER BY customer_name"
        )->fetchAll();
    }

    public function allForSelect(): array
    {
        return $this->db->query('SELECT id, customer_name FROM customers ORDER BY customer_name')->fetchAll();
    }

    public function invoicesFor(int $customerId): array
    {
        $s=$this->db->prepare('SELECT * FROM customer_invoices WHERE customer_id=? ORDER BY invoice_date DESC,id DESC LIMIT 50');
        $s->execute([$customerId]); return $s->fetchAll();
    }

    public function saveDefaultPaymentTerms(int $id, string $code, string $label): void
    {
        $this->db->prepare('UPDATE customers SET default_payment_terms_code=?, payment_terms=? WHERE id=?')
            ->execute([$code, $label, $id]);
    }

    public function allCategories(): array
    {
        try {
            return $this->db->query(
                "SELECT * FROM party_categories WHERE status='active' ORDER BY sort_order ASC, name ASC"
            )->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function currentCategoryIds(int $customerId): array
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT category_id FROM customer_category_map
                 WHERE customer_id = ? AND COALESCE(status,'active')<>'void'"
            );
            $stmt->execute([$customerId]);
            return array_map('intval', array_column($stmt->fetchAll(), 'category_id'));
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function create(array $d, int $createdBy, array $categoryIds = []): int
    {
        // Keep legacy licence_* in sync with WDA when provided
        if (!empty($d['wda_licence_number']) && empty($d['licence_number'])) {
            $d['licence_number'] = $d['wda_licence_number'];
        }
        if (!empty($d['wda_expiry_date']) && empty($d['licence_expiry_date'])) {
            $d['licence_expiry_date'] = $d['wda_expiry_date'];
        }
        if (!empty($d['registered_address']) && empty($d['address'])) {
            $d['address'] = $d['registered_address'];
        }

        $hasParity = $this->hasParityColumns();
        if ($hasParity) {
            $stmt = $this->db->prepare("
                INSERT INTO customers (
                    customer_name, trading_name, customer_type, company_reg_number, vat_number,
                    licence_details, licence_number, licence_expiry_date,
                    wda_licence_number, wda_expiry_date, mhra_registration,
                    gmp_certificate_number, gmp_expiry_date, gdp_certificate_number, gdp_expiry_date,
                    specials_licence_number, import_licence_number, controlled_drugs_licence,
                    eudragmdp_number, iso_certifications,
                    approval_status, risk_rating, risk_notes,
                    address, registered_address, trading_address, city, postcode, country, currency,
                    main_contact_name, main_contact_phone, order_email, accounts_email, quality_recall_email,
                    responsible_person_name, responsible_person_email, responsible_person_phone,
                    qualified_person_name, qualified_person_email,
                    website, customer_portal_link, delivery_collection_contact,
                    emergency_contact_name, emergency_contact_phone, emergency_contact_email,
                    bank_name, bank_account_number, bank_sort_code, payment_terms, default_payment_terms_code, credit_limit,
                    account_status, next_review_date, onboarding_date, nhs_customer, nhs_framework_ref,
                    notes, created_by
                ) VALUES (
                    ?,?,?,?,?,?,?,?,?,?,
                    ?,?,?,?,?,?,?,?,?,?,
                    ?,?,?,?,?,?,?,?,?,?,
                    ?,?,?,?,?,?,?,?,?,?,
                    ?,?,?,?,?,?,?,?,?,?,
                    ?,?,?,?,?,?,?,?,?
                )
            ");
            $stmt->execute([
                $d['customer_name'], $d['trading_name'] ?: null, $d['customer_type'] ?: null,
                $d['company_reg_number'] ?: null, $d['vat_number'] ?: null,
                $d['licence_details'] ?: null, $d['licence_number'] ?: null, $d['licence_expiry_date'] ?: null,
                $d['wda_licence_number'] ?: null, $d['wda_expiry_date'] ?: null, $d['mhra_registration'] ?: null,
                $d['gmp_certificate_number'] ?: null, $d['gmp_expiry_date'] ?: null,
                $d['gdp_certificate_number'] ?: null, $d['gdp_expiry_date'] ?: null,
                $d['specials_licence_number'] ?: null, $d['import_licence_number'] ?: null,
                $d['controlled_drugs_licence'] ?: null, $d['eudragmdp_number'] ?: null, $d['iso_certifications'] ?: null,
                $d['approval_status'] ?: 'pending', $d['risk_rating'] ?: 'medium', $d['risk_notes'] ?: null,
                $d['address'] ?: null, $d['registered_address'] ?: null, $d['trading_address'] ?: null,
                $d['city'] ?: null, $d['postcode'] ?: null, $d['country'] ?: 'United Kingdom', $d['currency'] ?: 'GBP',
                $d['main_contact_name'] ?: null, $d['main_contact_phone'] ?: null,
                $d['order_email'] ?: null, $d['accounts_email'] ?: null, $d['quality_recall_email'] ?: null,
                $d['responsible_person_name'] ?: null, $d['responsible_person_email'] ?: null, $d['responsible_person_phone'] ?: null,
                $d['qualified_person_name'] ?: null, $d['qualified_person_email'] ?: null,
                $d['website'] ?: null, $d['customer_portal_link'] ?: null, $d['delivery_collection_contact'] ?: null,
                $d['emergency_contact_name'] ?: null, $d['emergency_contact_phone'] ?: null, $d['emergency_contact_email'] ?: null,
                $d['bank_name'] ?: null, $d['bank_account_number'] ?: null, $d['bank_sort_code'] ?: null,
                $d['payment_terms'] ?: null, $d['default_payment_terms_code'] ?: 'net_30', $d['credit_limit'] ?: null,
                $d['account_status'] ?: 'active', $d['next_review_date'] ?: null, $d['onboarding_date'] ?: null,
                (int)($d['nhs_customer'] ?? 0), $d['nhs_framework_ref'] ?: null,
                $d['notes'] ?: null, $createdBy,
            ]);
        } else {
            $stmt = $this->db->prepare("
                INSERT INTO customers (
                    customer_name, customer_type, licence_details, licence_number, licence_expiry_date,
                    approval_status, risk_rating,
                    address, city, postcode, country,
                    main_contact_name, main_contact_phone, order_email, accounts_email, quality_recall_email,
                    website, customer_portal_link, delivery_collection_contact,
                    emergency_contact_name, emergency_contact_phone,
                    account_status, next_review_date, notes, created_by
                ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
            ");
            $stmt->execute([
                $d['customer_name'], $d['customer_type'] ?: null, $d['licence_details'] ?: null,
                $d['licence_number'] ?: null, $d['licence_expiry_date'] ?: null,
                $d['approval_status'], $d['risk_rating'],
                $d['address'] ?: null, $d['city'] ?: null, $d['postcode'] ?: null, $d['country'],
                $d['main_contact_name'] ?: null, $d['main_contact_phone'] ?: null,
                $d['order_email'] ?: null, $d['accounts_email'] ?: null, $d['quality_recall_email'] ?: null,
                $d['website'] ?: null, $d['customer_portal_link'] ?: null, $d['delivery_collection_contact'] ?: null,
                $d['emergency_contact_name'] ?: null, $d['emergency_contact_phone'] ?: null,
                $d['account_status'], $d['next_review_date'] ?: null, $d['notes'] ?: null,
                $createdBy,
            ]);
        }

        $id = (int)$this->db->lastInsertId();
        $this->syncCategories($id, $categoryIds);
        return $id;
    }

    public function update(int $id, array $d, array $categoryIds = []): void
    {
        if (!empty($d['wda_licence_number'])) {
            $d['licence_number'] = $d['wda_licence_number'];
        }
        if (!empty($d['wda_expiry_date'])) {
            $d['licence_expiry_date'] = $d['wda_expiry_date'];
        }
        if (!empty($d['registered_address'])) {
            $d['address'] = $d['registered_address'];
        }

        $old = $this->find($id);
        $statusChanged = $old && (string)($old['account_status'] ?? '') !== (string)($d['account_status'] ?? '');
        $tsSql = '';
        if ($statusChanged && $this->hasStatusChangedAt()) {
            $tsSql = ', status_changed_at=NOW()';
        }

        if ($this->hasParityColumns()) {
            $this->db->prepare("
                UPDATE customers SET
                    customer_name=?, trading_name=?, customer_type=?, company_reg_number=?, vat_number=?,
                    licence_details=?, licence_number=?, licence_expiry_date=?,
                    wda_licence_number=?, wda_expiry_date=?, mhra_registration=?,
                    gmp_certificate_number=?, gmp_expiry_date=?, gdp_certificate_number=?, gdp_expiry_date=?,
                    specials_licence_number=?, import_licence_number=?, controlled_drugs_licence=?,
                    eudragmdp_number=?, iso_certifications=?,
                    approval_status=?, risk_rating=?, risk_notes=?,
                    address=?, registered_address=?, trading_address=?, city=?, postcode=?, country=?, currency=?,
                    main_contact_name=?, main_contact_phone=?, order_email=?, accounts_email=?, quality_recall_email=?,
                    responsible_person_name=?, responsible_person_email=?, responsible_person_phone=?,
                    qualified_person_name=?, qualified_person_email=?,
                    website=?, customer_portal_link=?, delivery_collection_contact=?,
                    emergency_contact_name=?, emergency_contact_phone=?, emergency_contact_email=?,
                    bank_name=?, bank_account_number=?, bank_sort_code=?, payment_terms=?, credit_limit=?,
                    account_status=?{$tsSql}, next_review_date=?, onboarding_date=?, nhs_customer=?, nhs_framework_ref=?,
                    notes=?
                WHERE id=?
            ")->execute([
                $d['customer_name'], $d['trading_name'] ?: null, $d['customer_type'] ?: null,
                $d['company_reg_number'] ?: null, $d['vat_number'] ?: null,
                $d['licence_details'] ?: null, $d['licence_number'] ?: null, $d['licence_expiry_date'] ?: null,
                $d['wda_licence_number'] ?: null, $d['wda_expiry_date'] ?: null, $d['mhra_registration'] ?: null,
                $d['gmp_certificate_number'] ?: null, $d['gmp_expiry_date'] ?: null,
                $d['gdp_certificate_number'] ?: null, $d['gdp_expiry_date'] ?: null,
                $d['specials_licence_number'] ?: null, $d['import_licence_number'] ?: null,
                $d['controlled_drugs_licence'] ?: null, $d['eudragmdp_number'] ?: null, $d['iso_certifications'] ?: null,
                $d['approval_status'], $d['risk_rating'], $d['risk_notes'] ?: null,
                $d['address'] ?: null, $d['registered_address'] ?: null, $d['trading_address'] ?: null,
                $d['city'] ?: null, $d['postcode'] ?: null, $d['country'] ?: 'United Kingdom', $d['currency'] ?: 'GBP',
                $d['main_contact_name'] ?: null, $d['main_contact_phone'] ?: null,
                $d['order_email'] ?: null, $d['accounts_email'] ?: null, $d['quality_recall_email'] ?: null,
                $d['responsible_person_name'] ?: null, $d['responsible_person_email'] ?: null, $d['responsible_person_phone'] ?: null,
                $d['qualified_person_name'] ?: null, $d['qualified_person_email'] ?: null,
                $d['website'] ?: null, $d['customer_portal_link'] ?: null, $d['delivery_collection_contact'] ?: null,
                $d['emergency_contact_name'] ?: null, $d['emergency_contact_phone'] ?: null, $d['emergency_contact_email'] ?: null,
                $d['bank_name'] ?: null, $d['bank_account_number'] ?: null, $d['bank_sort_code'] ?: null,
                $d['payment_terms'] ?: null, $d['credit_limit'] ?: null,
                $d['account_status'], $d['next_review_date'] ?: null, $d['onboarding_date'] ?: null,
                (int)($d['nhs_customer'] ?? 0), $d['nhs_framework_ref'] ?: null,
                $d['notes'] ?: null, $id,
            ]);
        } else {
            $this->db->prepare("
                UPDATE customers SET
                    customer_name=?, customer_type=?, licence_details=?, licence_number=?, licence_expiry_date=?,
                    approval_status=?, risk_rating=?,
                    address=?, city=?, postcode=?, country=?,
                    main_contact_name=?, main_contact_phone=?, order_email=?, accounts_email=?, quality_recall_email=?,
                    website=?, customer_portal_link=?, delivery_collection_contact=?,
                    emergency_contact_name=?, emergency_contact_phone=?,
                    account_status=?{$tsSql}, next_review_date=?, notes=?
                WHERE id=?
            ")->execute([
                $d['customer_name'], $d['customer_type'] ?: null, $d['licence_details'] ?: null,
                $d['licence_number'] ?: null, $d['licence_expiry_date'] ?: null,
                $d['approval_status'], $d['risk_rating'],
                $d['address'] ?: null, $d['city'] ?: null, $d['postcode'] ?: null, $d['country'],
                $d['main_contact_name'] ?: null, $d['main_contact_phone'] ?: null,
                $d['order_email'] ?: null, $d['accounts_email'] ?: null, $d['quality_recall_email'] ?: null,
                $d['website'] ?: null, $d['customer_portal_link'] ?: null, $d['delivery_collection_contact'] ?: null,
                $d['emergency_contact_name'] ?: null, $d['emergency_contact_phone'] ?: null,
                $d['account_status'], $d['next_review_date'] ?: null, $d['notes'] ?: null,
                $id,
            ]);
        }
        $this->syncCategories($id, $categoryIds);
    }

    public function syncCategories(int $customerId, array $categoryIds): void
    {
        $wanted = [];
        foreach ($categoryIds as $cid) {
            $cid = (int)$cid;
            if ($cid <= 0) {
                continue;
            }
            $chk = $this->db->prepare("SELECT id FROM party_categories WHERE id = ? AND status='active'");
            $chk->execute([$cid]);
            if ($chk->fetchColumn()) {
                $wanted[] = $cid;
            }
        }
        $wanted = array_values(array_unique($wanted));

        try {
            $hasTs = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='customer_category_map' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
            $ts = $hasTs ? ', status_changed_at=NOW()' : '';

            if ($wanted) {
                $placeholders = implode(',', array_fill(0, count($wanted), '?'));
                $this->db->prepare(
                    "UPDATE customer_category_map SET status='void', void_reason=?{$ts}
                     WHERE customer_id=? AND COALESCE(status,'active')<>'void' AND category_id NOT IN ({$placeholders})"
                )->execute(array_merge(
                    ['Category removed from customer partner map', $customerId],
                    $wanted
                ));
            } else {
                $this->db->prepare(
                    "UPDATE customer_category_map SET status='void', void_reason=?{$ts}
                     WHERE customer_id=? AND COALESCE(status,'active')<>'void'"
                )->execute(['Category removed from customer partner map', $customerId]);
            }

            $find = $this->db->prepare('SELECT id FROM customer_category_map WHERE customer_id=? AND category_id=?');
            $reactivate = $this->db->prepare(
                "UPDATE customer_category_map SET status='active', void_reason=NULL{$ts} WHERE id=?"
            );
            foreach ($wanted as $cid) {
                $find->execute([$customerId, $cid]);
                $existingId = $find->fetchColumn();
                if ($existingId) {
                    $reactivate->execute([$existingId]);
                } else {
                    try {
                        $this->db->prepare(
                            'INSERT INTO customer_category_map (customer_id, category_id, status) VALUES (?,?,"active")'
                        )->execute([$customerId, $cid]);
                    } catch (\Throwable $e) {
                        $this->db->prepare(
                            'INSERT INTO customer_category_map (customer_id, category_id) VALUES (?,?)'
                        )->execute([$customerId, $cid]);
                    }
                }
            }
        } catch (\Throwable $e) {
            throw new \RuntimeException(
                'Hard delete disabled for customer category maps. Soft-void requires status column (migration 210).'
            );
        }
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for customers. Use SoftLifecycle::void() with a mandatory reason.');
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
     * active↔inactive on account_status. Void via SoftLifecycle. Partner category maps untouched.
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Customer not found.', 'from' => null, 'to' => null];
        }
        $from = (string)($row['account_status'] ?? 'active');
        if ($from === 'void') {
            return ['ok' => false, 'message' => 'Customer is void; status cannot advance.', 'from' => $from, 'to' => null];
        }
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        $sets = ['account_status=?'];
        $params = [$to];
        if ($this->hasStatusChangedAt()) {
            $sets[] = 'status_changed_at=NOW()';
        }
        $params[] = $id;
        $this->db->prepare('UPDATE customers SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Account status updated to ' . (self::STATUSES[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    private function hasStatusChangedAt(): bool
    {
        static $v = null;
        if ($v !== null) {
            return $v;
        }
        try {
            $v = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'customers' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            $v = false;
        }
        return $v;
    }

    public function clearPartnerLink(int $customerId): void
    {
        try {
            $cur = $this->find($customerId);
            $suppId = (int)($cur['linked_supplier_id'] ?? 0);
            $this->db->prepare('UPDATE customers SET linked_supplier_id=NULL WHERE id=?')->execute([$customerId]);
            if ($suppId > 0) {
                $this->db->prepare('UPDATE suppliers SET linked_customer_id=NULL WHERE id=? AND linked_customer_id=?')
                    ->execute([$suppId, $customerId]);
            }
        } catch (\Throwable $e) {
        }
    }

    public const TRANSPORT_ARRANGEMENTS = [
        'customer_own_vehicle' => 'Customer own vehicle / buyer collects',
        'our_nominated_3pl' => 'Our nominated transport / 3PL',
        'customer_nominated_carrier' => 'Customer nominated carrier',
        'per_order' => 'Decide per order',
    ];

    public function saveTransportMeta(int $id, array $d): void
    {
        if (!$this->hasTransportColumns()) {
            return;
        }
        $arr = $d['transport_arrangement'] ?? 'per_order';
        if (!isset(self::TRANSPORT_ARRANGEMENTS[$arr])) {
            $arr = 'per_order';
        }
        $this->db->prepare(
            'UPDATE customers SET transport_arrangement=?, preferred_transport_provider_id=?, transport_ta_id=?, transport_notes=? WHERE id=?'
        )->execute([
            $arr,
            !empty($d['preferred_transport_provider_id']) ? (int)$d['preferred_transport_provider_id'] : null,
            !empty($d['transport_ta_id']) ? (int)$d['transport_ta_id'] : null,
            $d['transport_notes'] ?: null,
            $id,
        ]);
    }

    private function hasTransportColumns(): bool
    {
        static $v = null;
        if ($v !== null) {
            return $v;
        }
        try {
            $v = (bool)$this->db->query("SHOW COLUMNS FROM customers LIKE 'transport_arrangement'")->fetch();
        } catch (\Throwable $e) {
            $v = false;
        }
        return $v;
    }

    private function hasParityColumns(): bool
    {
        static $v = null;
        if ($v !== null) {
            return $v;
        }
        try {
            $v = (bool)$this->db->query("SHOW COLUMNS FROM customers LIKE 'trading_name'")->fetch();
        } catch (\Throwable $e) {
            $v = false;
        }
        return $v;
    }
}
