<?php
namespace App\Models;

use App\Core\Model;

class Supplier extends Model
{
    public const STATUSES = [
        'active' => 'Active',
        'inactive' => 'Inactive',
        'void' => 'Void',
    ];

    /** active↔inactive. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'active' => ['inactive'],
        'inactive' => ['active'],
    ];

    public const CREATE_STATUSES = [
        'active' => 'Active',
        'inactive' => 'Inactive',
    ];

    // ------------------------------------------------------------
    // List / filter helpers (suppliers.php)
    // ------------------------------------------------------------

    private function buildWhere(array $filters): array
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filters['q'])) {
            $like    = "%{$filters['q']}%";
            $where[] = "(s.company_name LIKE ? OR s.contact_name LIKE ? OR s.email LIKE ? OR s.city LIKE ? OR s.wda_licence_number LIKE ?)";
            $params  = array_merge($params, [$like, $like, $like, $like, $like]);
        }
        if (!empty($filters['category'])) {
            $where[]  = "EXISTS (SELECT 1 FROM supplier_party_category_map scm WHERE scm.supplier_id=s.id AND scm.category_id=? AND COALESCE(scm.status,'active')<>'void')";
            $params[] = $filters['category'];
        }
        if (!empty($filters['approved_status']) && in_array($filters['approved_status'], ['pending', 'approved', 'suspended', 'rejected'], true)) {
            $where[] = "s.approved_status = ?";
            $params[] = $filters['approved_status'];
        }
        if (!empty($filters['risk_level']) && in_array($filters['risk_level'], ['low', 'medium', 'high', 'critical'], true)) {
            $where[] = "s.risk_level = ?";
            $params[] = $filters['risk_level'];
        }
        if (!empty($filters['status']) && in_array($filters['status'], ['active', 'inactive', 'void'], true)) {
            $where[] = "s.status = ?";
            $params[] = $filters['status'];
        } elseif (empty($filters['include_void'])) {
            $where[] = "COALESCE(s.status,'active') <> 'void'";
        }

        return [$where, $params];
    }

    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);

        $cnt = $this->db->prepare("SELECT COUNT(*) FROM suppliers s {$wsql}");
        $cnt->execute($params);
        $total = (int)$cnt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->db->prepare(
            "SELECT s.*,
                    GROUP_CONCAT(DISTINCT sc.name ORDER BY sc.sort_order SEPARATOR '|||') AS cat_names,
                    GROUP_CONCAT(DISTINCT sc.color ORDER BY sc.sort_order SEPARATOR '|||') AS cat_colors,
                    GROUP_CONCAT(DISTINCT sc.icon ORDER BY sc.sort_order SEPARATOR '|||') AS cat_icons
             FROM suppliers s
             LEFT JOIN supplier_party_category_map scm ON scm.supplier_id = s.id AND COALESCE(scm.status,'active')<>'void'
             LEFT JOIN party_categories sc ON sc.id = scm.category_id
             {$wsql}
             GROUP BY s.id
             ORDER BY s.company_name ASC
             LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function exportRows(array $filters): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);

        $stmt = $this->db->prepare("SELECT s.* FROM suppliers s {$wsql} ORDER BY s.company_name ASC");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function allCategories(): array
    {
        try {
            return $this->db->query(
                "SELECT * FROM party_categories WHERE status='active' ORDER BY sort_order ASC, name ASC"
            )->fetchAll();
        } catch (\Throwable $e) {
            return $this->db->query(
                "SELECT * FROM supplier_categories ORDER BY sort_order ASC, name ASC"
            )->fetchAll();
        }
    }

    public function categoryFilterList(): array
    {
        try {
            return $this->db->query(
                "SELECT id, name, color FROM party_categories WHERE status='active' ORDER BY sort_order ASC, name ASC"
            )->fetchAll();
        } catch (\Throwable $e) {
            return $this->db->query(
                "SELECT id, name, color FROM supplier_categories ORDER BY sort_order ASC, name ASC"
            )->fetchAll();
        }
    }

    // ------------------------------------------------------------
    // Single record
    // ------------------------------------------------------------

    /** Live typeahead for supplier company / licence / city. */
    public function suggest(string $q, int $limit = 15): array
    {
        $q = trim($q);
        if ($q === '') {
            return [];
        }
        $like = '%' . $q . '%';
        $lim = max(1, min(25, $limit));
        $stmt = $this->db->prepare(
            "SELECT id, company_name, city, wda_licence_number, approved_status, default_payment_terms_code
             FROM suppliers
             WHERE (company_name LIKE ? OR contact_name LIKE ? OR email LIKE ? OR city LIKE ? OR wda_licence_number LIKE ?)
               AND COALESCE(approved_status,'approved') NOT IN ('rejected')
               AND COALESCE(status,'active') <> 'void'
             ORDER BY company_name ASC
             LIMIT {$lim}"
        );
        $stmt->execute([$like, $like, $like, $like, $like]);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM suppliers WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function saveDefaultPaymentTerms(int $id, string $code, string $label): void
    {
        $this->db->prepare('UPDATE suppliers SET default_payment_terms_code=?, payment_terms=? WHERE id=?')
            ->execute([$code, $label, $id]);
    }

    public function savePortalAccess(int $id, array $d): void
    {
        $this->db->prepare('UPDATE suppliers SET portal_url=?,portal_username=?,portal_credential_id=? WHERE id=?')
            ->execute([
                trim((string)($d['portal_url'] ?? '')) ?: null,
                trim((string)($d['portal_username'] ?? '')) ?: null,
                !empty($d['portal_credential_id']) ? (int)$d['portal_credential_id'] : null,
                $id,
            ]);
    }

    public function portalCredentials(): array
    {
        return $this->db->query("SELECT id,credential_name,public_identifier,status FROM secure_credentials WHERE service_type='supplier_portal' AND status NOT IN ('disabled','revoked') ORDER BY credential_name")->fetchAll();
    }

    public function currentCategoryIds(int $supplierId): array
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT category_id FROM supplier_party_category_map
                 WHERE supplier_id = ? AND COALESCE(status,'active')<>'void'"
            );
            $stmt->execute([$supplierId]);
            $ids = array_map('intval', array_column($stmt->fetchAll(), 'category_id'));
            if ($ids) {
                return $ids;
            }
        } catch (\Throwable $e) {
        }
        // Remap legacy supplier_categories IDs → party_categories via slug (never mix ID namespaces)
        try {
            $stmt = $this->db->prepare(
                "SELECT pc.id FROM supplier_category_map scm
                 JOIN supplier_categories sc ON sc.id = scm.category_id
                 JOIN party_categories pc ON pc.slug = sc.slug
                 WHERE scm.supplier_id = ? AND COALESCE(scm.status,'active')<>'void'"
            );
            $stmt->execute([$supplierId]);
            return array_map('intval', array_column($stmt->fetchAll(), 'id'));
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function categoriesForSupplier(int $supplierId): array
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT sc.* FROM party_categories sc
                 JOIN supplier_party_category_map scm ON scm.category_id = sc.id
                 WHERE scm.supplier_id = ? AND COALESCE(scm.status,'active')<>'void'
                 ORDER BY sc.sort_order ASC"
            );
            $stmt->execute([$supplierId]);
            $rows = $stmt->fetchAll();
            if ($rows) {
                return $rows;
            }
        } catch (\Throwable $e) {
        }
        $stmt = $this->db->prepare(
            "SELECT sc.* FROM supplier_categories sc
             JOIN supplier_category_map scm ON scm.category_id = sc.id
             WHERE scm.supplier_id = ? AND COALESCE(scm.status,'active')<>'void'
             ORDER BY sc.sort_order ASC"
        );
        $stmt->execute([$supplierId]);
        return $stmt->fetchAll();
    }

    public function emailExists(string $email, int $excludeId = 0): bool
    {
        if ($excludeId) {
            $chk = $this->db->prepare("SELECT COUNT(*) FROM suppliers WHERE email = ? AND id != ?");
            $chk->execute([$email, $excludeId]);
        } else {
            $chk = $this->db->prepare("SELECT COUNT(*) FROM suppliers WHERE email = ?");
            $chk->execute([$email]);
        }
        return (int)$chk->fetchColumn() > 0;
    }

    public function invoiceCount(int $supplierId): int
    {
        $stmt = $this->db->prepare("SELECT (SELECT COUNT(*) FROM supplier_invoices WHERE supplier_id=?) + (SELECT COUNT(*) FROM invoices WHERE supplier_id=?)");
        $stmt->execute([$supplierId,$supplierId]);
        return (int)$stmt->fetchColumn();
    }

    // ------------------------------------------------------------
    // Create / Update / Delete
    // ------------------------------------------------------------

    public function create(array $d, array $selectedCats): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO suppliers (
                company_name, trading_name, company_reg_number, vat_number,
                contact_name, email, phone, website,
                registered_address, trading_address, city, postcode, country,
                responsible_person_name, responsible_person_email, responsible_person_phone,
                qualified_person_name, qualified_person_email,
                emergency_contact_name, emergency_contact_phone, emergency_contact_email,
                wda_licence_number, wda_expiry_date,
                mhra_registration,
                gmp_certificate_number, gmp_expiry_date,
                gdp_certificate_number, gdp_expiry_date,
                specials_licence_number, import_licence_number, controlled_drugs_licence,
                eudragmdp_number, iso_certifications,
                approved_status, risk_level, risk_notes,
                nhs_supplier, nhs_framework_ref,
                bank_name, bank_account_number, bank_sort_code, payment_terms, credit_limit,
                currency, notes, status, onboarding_date
            ) VALUES (
                ?,?,?,?,
                ?,?,?,?,
                ?,?,?,?,?,
                ?,?,?,
                ?,?,
                ?,?,?,
                ?,?,
                ?,
                ?,?,
                ?,?,
                ?,?,?,
                ?,?,
                ?,?,?,
                ?,?,
                ?,?,?,?,?,
                ?,?,?,?
            )
        ");
        $stmt->execute([
            $d['company_name'],              $d['trading_name'] ?: null,
            $d['company_reg_number'],        $d['vat_number'] ?: null,

            $d['contact_name'],              $d['email'],
            $d['phone'] ?: null,             $d['website'] ?: null,

            $d['registered_address'],
            $d['trading_address'] ?: null,
            $d['city'],                      $d['postcode'],    $d['country'],

            $d['responsible_person_name'],
            $d['responsible_person_email']   ?: null,
            $d['responsible_person_phone']   ?: null,
            $d['qualified_person_name']      ?: null,
            $d['qualified_person_email']     ?: null,

            $d['emergency_contact_name']     ?: null,
            $d['emergency_contact_phone']    ?: null,
            $d['emergency_contact_email']    ?: null,

            $d['wda_licence_number']         ?: null,
            $d['wda_expiry_date']            ?: null,
            $d['mhra_registration']          ?: null,
            $d['gmp_certificate_number']     ?: null,
            $d['gmp_expiry_date']            ?: null,
            $d['gdp_certificate_number']     ?: null,
            $d['gdp_expiry_date']            ?: null,
            $d['specials_licence_number']    ?: null,
            $d['import_licence_number']      ?: null,
            $d['controlled_drugs_licence']   ?: null,
            $d['eudragmdp_number']           ?: null,
            $d['iso_certifications']         ?: null,

            $d['approved_status'],
            $d['risk_level'],
            $d['risk_notes']                 ?: null,
            (int)$d['nhs_supplier'],
            $d['nhs_framework_ref']          ?: null,

            $d['bank_name']                  ?: null,
            $d['bank_account_number']        ?: null,
            $d['bank_sort_code']             ?: null,
            $d['payment_terms']              ?: '30 days',
            $d['credit_limit'] !== ''        ? (float)$d['credit_limit'] : null,

            $d['currency']                   ?: 'GBP',
            $d['notes']                      ?: null,
            $d['status'],
            $d['onboarding_date']            ?: date('Y-m-d'),
        ]);
        $newId = (int)$this->db->lastInsertId();

        $this->syncCategories($newId, $selectedCats);
        $this->syncCashFlowFields($newId, $d);

        return $newId;
    }

    public function update(int $id, array $d, array $selectedCats): void
    {
        $old = $this->find($id);
        $statusChanged = $old && (string)($old['status'] ?? '') !== (string)($d['status'] ?? '');
        $tsSql = '';
        if ($statusChanged) {
            try {
                $col = $this->db->query(
                    "SELECT COUNT(*) FROM information_schema.COLUMNS
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'suppliers' AND COLUMN_NAME = 'status_changed_at'"
                )->fetchColumn();
                if ((int)$col > 0) {
                    $tsSql = ', status_changed_at=NOW()';
                }
            } catch (\Throwable $e) {
            }
        }
        $stmt = $this->db->prepare("
            UPDATE suppliers SET
                company_name=?,             trading_name=?,
                company_reg_number=?,       vat_number=?,
                contact_name=?,             email=?,
                phone=?,                    website=?,
                registered_address=?,       trading_address=?,
                city=?,                     postcode=?,             country=?,
                responsible_person_name=?,  responsible_person_email=?,
                responsible_person_phone=?,
                qualified_person_name=?,    qualified_person_email=?,
                emergency_contact_name=?,   emergency_contact_phone=?,
                emergency_contact_email=?,
                wda_licence_number=?,       wda_expiry_date=?,
                mhra_registration=?,
                gmp_certificate_number=?,   gmp_expiry_date=?,
                gdp_certificate_number=?,   gdp_expiry_date=?,
                specials_licence_number=?,  import_licence_number=?,
                controlled_drugs_licence=?,
                eudragmdp_number=?,         iso_certifications=?,
                approved_status=?,          risk_level=?,           risk_notes=?,
                nhs_supplier=?,             nhs_framework_ref=?,
                bank_name=?,                bank_account_number=?,
                bank_sort_code=?,           payment_terms=?,        credit_limit=?,
                currency=?,                 notes=?,                status=?{$tsSql},
                onboarding_date=?
            WHERE id=?
        ");
        $stmt->execute([
            $d['company_name'],           $d['trading_name']            ?: null,
            $d['company_reg_number']      ?: null, $d['vat_number']     ?: null,
            $d['contact_name'],            $d['email'],
            $d['phone']                   ?: null, $d['website']        ?: null,
            $d['registered_address'],      $d['trading_address']         ?: null,
            $d['city'],                    $d['postcode'],               $d['country'],
            $d['responsible_person_name'],
            $d['responsible_person_email'] ?: null,
            $d['responsible_person_phone'] ?: null,
            $d['qualified_person_name']    ?: null,
            $d['qualified_person_email']   ?: null,
            $d['emergency_contact_name']   ?: null,
            $d['emergency_contact_phone']  ?: null,
            $d['emergency_contact_email']  ?: null,
            $d['wda_licence_number']       ?: null, $d['wda_expiry_date'] ?: null,
            $d['mhra_registration']        ?: null,
            $d['gmp_certificate_number']   ?: null, $d['gmp_expiry_date'] ?: null,
            $d['gdp_certificate_number']   ?: null, $d['gdp_expiry_date'] ?: null,
            $d['specials_licence_number']  ?: null,
            $d['import_licence_number']    ?: null,
            $d['controlled_drugs_licence'] ?: null,
            $d['eudragmdp_number']         ?: null,
            $d['iso_certifications']       ?: null,
            $d['approved_status'],         $d['risk_level'],
            $d['risk_notes']               ?: null,
            (int)$d['nhs_supplier'],
            $d['nhs_framework_ref']        ?: null,
            $d['bank_name']                ?: null,
            $d['bank_account_number']      ?: null,
            $d['bank_sort_code']           ?: null,
            $d['payment_terms']            ?: '30 days',
            $d['credit_limit'] !== ''      ? (float)$d['credit_limit'] : null,
            $d['currency']                 ?: 'GBP',
            $d['notes']                    ?: null,
            $d['status'],
            $d['onboarding_date']          ?: null,
            $id,
        ]);

        $this->syncCategories($id, $selectedCats);
        $this->syncCashFlowFields($id, $d);
    }

    /** Optional cash-flow columns (migration 299). Safe no-op if missing. */
    public function syncCashFlowFields(int $id, array $d): void
    {
        if (!$this->hasSupplierColumn('direct_debit_day') && !$this->hasSupplierColumn('credit_warning_pct')) {
            return;
        }
        $sets = [];
        $params = [];
        if ($this->hasSupplierColumn('direct_debit_day')) {
            $day = trim((string)($d['direct_debit_day'] ?? ''));
            $dayVal = ($day !== '' && ctype_digit($day)) ? (int)$day : null;
            if ($dayVal !== null && ($dayVal < 1 || $dayVal > 28)) {
                $dayVal = null;
            }
            $sets[] = 'direct_debit_day=?';
            $params[] = $dayVal;
        }
        if ($this->hasSupplierColumn('credit_warning_pct')) {
            $pct = (int)($d['credit_warning_pct'] ?? 80);
            if ($pct < 50 || $pct > 95) {
                $pct = 80;
            }
            $sets[] = 'credit_warning_pct=?';
            $params[] = $pct;
        }
        if ($sets === []) {
            return;
        }
        $params[] = $id;
        $this->db->prepare('UPDATE suppliers SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);
    }

    private function hasSupplierColumn(string $column): bool
    {
        static $cache = [];
        if (array_key_exists($column, $cache)) {
            return $cache[$column];
        }
        try {
            $s = $this->db->prepare(
                'SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?'
            );
            $s->execute(['suppliers', $column]);
            $cache[$column] = ((int)$s->fetchColumn()) > 0;
        } catch (\Throwable $e) {
            $cache[$column] = false;
        }
        return $cache[$column];
    }

    public function syncCategories(int $supplierId, array $selectedCats): void
    {
        $wanted = [];
        foreach ($selectedCats as $catId) {
            $catId = (int)$catId;
            if ($catId <= 0) {
                continue;
            }
            $chk = $this->db->prepare("SELECT id FROM party_categories WHERE id = ? AND status = 'active'");
            $chk->execute([$catId]);
            if ($chk->fetchColumn()) {
                $wanted[] = $catId;
            }
        }
        $wanted = array_values(array_unique($wanted));

        try {
            $hasTs = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='supplier_party_category_map' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
            $ts = $hasTs ? ', status_changed_at=NOW()' : '';

            if ($wanted) {
                $placeholders = implode(',', array_fill(0, count($wanted), '?'));
                $this->db->prepare(
                    "UPDATE supplier_party_category_map SET status='void', void_reason=?{$ts}
                     WHERE supplier_id=? AND COALESCE(status,'active')<>'void' AND category_id NOT IN ({$placeholders})"
                )->execute(array_merge(
                    ['Category removed from supplier partner map', $supplierId],
                    $wanted
                ));
            } else {
                $this->db->prepare(
                    "UPDATE supplier_party_category_map SET status='void', void_reason=?{$ts}
                     WHERE supplier_id=? AND COALESCE(status,'active')<>'void'"
                )->execute(['Category removed from supplier partner map', $supplierId]);
            }

            $find = $this->db->prepare('SELECT id FROM supplier_party_category_map WHERE supplier_id=? AND category_id=?');
            $reactivate = $this->db->prepare(
                "UPDATE supplier_party_category_map SET status='active', void_reason=NULL{$ts} WHERE id=?"
            );
            foreach ($wanted as $catId) {
                $find->execute([$supplierId, $catId]);
                $existingId = $find->fetchColumn();
                if ($existingId) {
                    $reactivate->execute([$existingId]);
                } else {
                    try {
                        $this->db->prepare(
                            'INSERT INTO supplier_party_category_map (supplier_id, category_id, status) VALUES (?,?,"active")'
                        )->execute([$supplierId, $catId]);
                    } catch (\Throwable $e) {
                        $this->db->prepare(
                            'INSERT INTO supplier_party_category_map (supplier_id, category_id) VALUES (?,?)'
                        )->execute([$supplierId, $catId]);
                    }
                }
            }
        } catch (\Throwable $e) {
            throw new \RuntimeException(
                'Hard delete disabled for supplier party category maps. Soft-void requires status column (migration 211).'
            );
        }

        // Keep legacy map in sync by slug (best-effort; soft-void, never hard DELETE)
        try {
            $hasTs = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='supplier_category_map' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
            $ts = $hasTs ? ', status_changed_at=NOW()' : '';

            $map = $this->db->prepare(
                "SELECT sc.id FROM supplier_categories sc
                 JOIN party_categories pc ON pc.slug = sc.slug
                 WHERE pc.id = ?"
            );
            $legacyWanted = [];
            foreach ($wanted as $partyCatId) {
                $map->execute([$partyCatId]);
                $legacyId = (int)$map->fetchColumn();
                if ($legacyId > 0) {
                    $legacyWanted[] = $legacyId;
                }
            }
            $legacyWanted = array_values(array_unique($legacyWanted));

            if ($legacyWanted) {
                $placeholders = implode(',', array_fill(0, count($legacyWanted), '?'));
                $this->db->prepare(
                    "UPDATE supplier_category_map SET status='void', void_reason=?{$ts}
                     WHERE supplier_id=? AND COALESCE(status,'active')<>'void' AND category_id NOT IN ({$placeholders})"
                )->execute(array_merge(
                    ['Category removed from legacy supplier category map', $supplierId],
                    $legacyWanted
                ));
            } else {
                $this->db->prepare(
                    "UPDATE supplier_category_map SET status='void', void_reason=?{$ts}
                     WHERE supplier_id=? AND COALESCE(status,'active')<>'void'"
                )->execute(['Category removed from legacy supplier category map', $supplierId]);
            }

            $find = $this->db->prepare('SELECT id FROM supplier_category_map WHERE supplier_id=? AND category_id=?');
            $reactivate = $this->db->prepare(
                "UPDATE supplier_category_map SET status='active', void_reason=NULL{$ts} WHERE id=?"
            );
            foreach ($legacyWanted as $legacyId) {
                $find->execute([$supplierId, $legacyId]);
                $existingId = $find->fetchColumn();
                if ($existingId) {
                    $reactivate->execute([$existingId]);
                } else {
                    try {
                        $this->db->prepare(
                            'INSERT INTO supplier_category_map (supplier_id, category_id, status) VALUES (?,?,"active")'
                        )->execute([$supplierId, $legacyId]);
                    } catch (\Throwable $e) {
                        $this->db->prepare(
                            'INSERT IGNORE INTO supplier_category_map (supplier_id, category_id) VALUES (?,?)'
                        )->execute([$supplierId, $legacyId]);
                    }
                }
            }
        } catch (\Throwable $e) {
            // Legacy table optional after full cutover
        }
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for suppliers. Use SoftLifecycle::void() with a mandatory reason.');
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
     * active↔inactive. Void via SoftLifecycle. Partner category maps untouched.
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Supplier not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if ($from === 'void') {
            return ['ok' => false, 'message' => 'Supplier is void; status cannot advance.', 'from' => $from, 'to' => null];
        }
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        $sets = ['status=?'];
        $params = [$to];
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'suppliers' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE suppliers SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status updated to ' . (self::STATUSES[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    // ------------------------------------------------------------
    // View page (supplier_view.php)
    // ------------------------------------------------------------

    public function licences(int $supplierId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM supplier_licences WHERE supplier_id = ? ORDER BY expiry_date ASC, licence_type ASC"
        );
        $stmt->execute([$supplierId]);
        return $stmt->fetchAll();
    }

    public function audits(int $supplierId): array
    {
        $scope = \App\Helpers\Auth::siteScopeSql('sa.site_id');
        $stmt = $this->db->prepare(
            "SELECT sa.*, u.name AS created_by_name, sp.site_name
             FROM supplier_audits sa
             LEFT JOIN users u ON u.id = sa.created_by
             LEFT JOIN site_profiles sp ON sp.id = sa.site_id
             WHERE sa.supplier_id = ? AND {$scope['sql']}
             ORDER BY sa.audit_date DESC"
        );
        $stmt->execute(array_merge([$supplierId], $scope['params']));
        return $stmt->fetchAll();
    }

    public function invoicesFor(int $supplierId): array
    {
        $stmt = $this->db->prepare(
            "SELECT si.*,si.payment_status status,si.net_amount subtotal,si.gross_amount total_amount FROM supplier_invoices si WHERE supplier_id = ? ORDER BY invoice_date DESC LIMIT 50"
        );
        $stmt->execute([$supplierId]);
        return $stmt->fetchAll();
    }

    public function invoiceStatusSummary(int $supplierId): array
    {
        $stmt = $this->db->prepare(
            "SELECT payment_status status, COUNT(*) AS cnt, COALESCE(SUM(gross_amount),0) AS total
             FROM supplier_invoices WHERE supplier_id = ? GROUP BY payment_status"
        );
        $stmt->execute([$supplierId]);
        $map = [];
        foreach ($stmt->fetchAll() as $r) {
            $map[$r['status']] = $r;
        }
        return $map;
    }

    public function activityLog(int $supplierId): array
    {
        $stmt = $this->db->prepare(
            "SELECT al.*, u.name AS user_name
             FROM activity_log al
             LEFT JOIN users u ON u.id = al.user_id
             WHERE al.record_type = 'supplier' AND al.record_id = ?
             ORDER BY al.created_at DESC
             LIMIT 50"
        );
        $stmt->execute([$supplierId]);
        return $stmt->fetchAll();
    }

    public function allForSelect(): array
    {
        return $this->db->query('SELECT id, company_name FROM suppliers ORDER BY company_name')->fetchAll();
    }

    public function saveTransportMeta(int $id, array $d): void
    {
        try {
            $has = (bool)$this->db->query("SHOW COLUMNS FROM suppliers LIKE 'transport_arrangement'")->fetch();
            if (!$has) {
                return;
            }
        } catch (\Throwable $e) {
            return;
        }
        $arr = $d['transport_arrangement'] ?? 'per_order';
        if (!isset(Customer::TRANSPORT_ARRANGEMENTS[$arr])) {
            $arr = 'per_order';
        }
        $this->db->prepare(
            'UPDATE suppliers SET transport_arrangement=?, preferred_transport_provider_id=?, transport_ta_id=?, transport_notes=? WHERE id=?'
        )->execute([
            $arr,
            !empty($d['preferred_transport_provider_id']) ? (int)$d['preferred_transport_provider_id'] : null,
            !empty($d['transport_ta_id']) ? (int)$d['transport_ta_id'] : null,
            trim((string)($d['transport_notes'] ?? '')) ?: null,
            $id,
        ]);
    }

    public function clearPartnerLink(int $supplierId): void
    {
        try {
            $cur = $this->find($supplierId);
            $custId = (int)($cur['linked_customer_id'] ?? 0);
            $this->db->prepare('UPDATE suppliers SET linked_customer_id=NULL WHERE id=?')->execute([$supplierId]);
            if ($custId > 0) {
                $this->db->prepare('UPDATE customers SET linked_supplier_id=NULL WHERE id=? AND linked_supplier_id=?')
                    ->execute([$custId, $supplierId]);
            }
        } catch (\Throwable $e) {
        }
    }
}
