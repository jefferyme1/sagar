<?php
/**
 * Global helper functions used across Views.
 * Kept as plain functions (not static methods) so every view can call
 * e(), flash(), csrfField() etc. exactly like the original templates did
 * -- this keeps the View layer a very close, low-risk port of the
 * original markup while the business logic moves into Controllers/Models.
 */

use App\Core\Session;
use App\Core\Database;

if (!function_exists('db')) {
    /** Global convenience wrapper around the shared PDO connection (used by Models). */
    function db(): \PDO
    {
        return Database::connection();
    }
}

if (!function_exists('hasAccess')) {
    /** Global convenience wrapper so Views can call hasAccess() exactly like the legacy templates did. */
    function hasAccess(string $moduleSlug, string $action = 'view'): bool
    {
        return \App\Helpers\Auth::hasAccess($moduleSlug, $action);
    }
}

if (!function_exists('csrfToken')) {
    function csrfToken(): string
    {
        if (!Session::has('csrf_token')) {
            Session::set('csrf_token', bin2hex(random_bytes(32)));
        }
        return Session::get('csrf_token');
    }
}

if (!function_exists('csrfField')) {
    function csrfField(): void
    {
        echo '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';
    }
}

if (!function_exists('e')) {
    function e(?string $s): string
    {
        return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('formatQty')) {
    /** Whole numbers as 1, not 1.00; keep decimals only when needed. */
    function formatQty($n): string
    {
        $f = (float)$n;
        if (!is_finite($f)) {
            return '0';
        }
        if (abs($f - round($f)) < 0.00001) {
            return (string)(int)round($f);
        }
        $s = number_format($f, 4, '.', '');
        $s = rtrim(rtrim($s, '0'), '.');
        return $s === '' ? '0' : $s;
    }
}

if (!function_exists('parseFlexibleDate')) {
    /**
     * Accept YYYY-MM-DD, DD/MM/YYYY, or MM/YYYY (stored as last day of that month).
     * Returns Y-m-d or null if blank/unparseable.
     */
    function parseFlexibleDate(?string $raw): ?string
    {
        $raw = trim((string)$raw);
        if ($raw === '') {
            return null;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            return $raw;
        }
        if (preg_match('/^(\d{1,2})[\/\-.](\d{4})$/', $raw, $m)) {
            $month = (int)$m[1];
            $year = (int)$m[2];
            if ($month < 1 || $month > 12 || $year < 1990 || $year > 2100) {
                return null;
            }
            $last = (int)date('t', mktime(0, 0, 0, $month, 1, $year));
            return sprintf('%04d-%02d-%02d', $year, $month, $last);
        }
        if (preg_match('/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})$/', $raw, $m)) {
            $d = (int)$m[1];
            $mo = (int)$m[2];
            $y = (int)$m[3];
            if (!checkdate($mo, $d, $y)) {
                return null;
            }
            return sprintf('%04d-%02d-%02d', $y, $mo, $d);
        }
        return null;
    }
}

if (!function_exists('formatExpiryInput')) {
    /** Display stored DATE as MM/YYYY when it is month-end, else DD/MM/YYYY. */
    function formatExpiryInput(?string $ymd): string
    {
        $ymd = trim((string)$ymd);
        if ($ymd === '' || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $ymd, $m)) {
            return $ymd;
        }
        $last = (int)date('t', mktime(0, 0, 0, (int)$m[2], 1, (int)$m[1]));
        if ((int)$m[3] === $last) {
            return $m[2] . '/' . $m[1];
        }
        return $m[3] . '/' . $m[2] . '/' . $m[1];
    }
}

if (!function_exists('lookupLabelFromList')) {
    /**
     * Resolve display label for a selected FK id from an already-loaded row list
     * (used by lookup_picker.php when editing / redisplaying forms).
     */
    function lookupLabelFromList(?array $rows, $id, string $nameKey, ?string $extraKey = null): string
    {
        $id = (int)$id;
        if ($id <= 0 || empty($rows)) {
            return '';
        }
        foreach ($rows as $row) {
            if ((int)($row['id'] ?? 0) !== $id) {
                continue;
            }
            $label = trim((string)($row[$nameKey] ?? ''));
            if ($extraKey !== null && !empty($row[$extraKey])) {
                $label .= ($label !== '' ? ' (' : '') . $row[$extraKey] . ($label !== '' ? ')' : '');
            }
            return $label;
        }
        return '';
    }
}

if (!function_exists('lookupBatchLabelFromList')) {
    function lookupBatchLabelFromList(?array $rows, $id): string
    {
        $id = (int)$id;
        if ($id <= 0 || empty($rows)) {
            return '';
        }
        foreach ($rows as $row) {
            if ((int)($row['id'] ?? 0) !== $id) {
                continue;
            }
            $bn = (string)($row['batch_number'] ?? '');
            $pn = trim((string)($row['product_name'] ?? ''));
            return $pn !== '' ? ($pn . ' — ' . $bn) : $bn;
        }
        return '';
    }
}

if (!function_exists('fileUrl')) {
    /**
     * Auth-gated URL for a stored upload path (uploads/... or storage/private/...).
     * Never link directly to files — serve via file_download.
     */
    function fileUrl(?string $path): string
    {
        if ($path === null || trim($path) === '') {
            return '#';
        }
        $rel = ltrim(str_replace('\\', '/', $path), '/');
        if (str_contains($rel, '..')) {
            return '#';
        }
        if (!str_starts_with($rel, 'uploads/') && !str_starts_with($rel, 'storage/private/')) {
            $rel = 'uploads/' . $rel;
        }
        return \App\Core\Url::to('file_download', ['path' => $rel]);
    }
}

if (!function_exists('flash')) {
    function flash(string $key = 'flash_success'): void
    {
        $msg = Session::flash($key);
        if ($msg) {
            $type = (strpos($key, 'error') !== false) ? 'danger' : 'success';
            echo "<div class='alert alert-{$type} alert-dismissible fade show' role='alert'>"
               . "<i class='bi bi-" . ($type === 'danger' ? 'exclamation-triangle' : 'check-circle') . "-fill me-2'></i>"
               . htmlspecialchars($msg, ENT_QUOTES)
               . "<button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>"
               . "</div>";
        }
    }
}

if (!function_exists('paginate')) {
    function paginate(int $total, int $perPage, int $currentPage, string $baseUrl = ''): array
    {
        $totalPages = max(1, (int)ceil($total / $perPage));
        $offset     = ($currentPage - 1) * $perPage;
        return [
            'total'       => $total,
            'per_page'    => $perPage,
            'current'     => $currentPage,
            'total_pages' => $totalPages,
            'offset'      => $offset,
        ];
    }
}

if (!function_exists('ukDate')) {
    function ukDate(?string $d): string
    {
        if (!$d || $d === '0000-00-00') return '—';
        try {
            return (new DateTime($d))->format('d/m/Y');
        } catch (Exception $e) {
            return htmlspecialchars($d);
        }
    }
}

if (!function_exists('nextInvoiceNumber')) {
    function nextInvoiceNumber(): string
    {
        $stmt = Database::connection()->query("SELECT invoice_number FROM invoices ORDER BY id DESC LIMIT 1");
        $last = $stmt->fetchColumn();
        $next = ($last && preg_match('/INV-(\d+)/', $last, $m)) ? (int)$m[1] + 1 : 1;
        return 'INV-' . str_pad((string)$next, 4, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('nextPONumber')) {
    function nextPONumber(): string
    {
        $stmt = Database::connection()->query("SELECT po_number FROM purchase_orders ORDER BY id DESC LIMIT 1");
        $last = $stmt->fetchColumn();
        $next = ($last && preg_match('/PO-(\d+)/', $last, $m)) ? (int)$m[1] + 1 : 1;
        return 'PO-' . str_pad((string)$next, 4, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('nextDeliveryNumber')) {
    function nextDeliveryNumber(): string
    {
        $stmt = Database::connection()->query("SELECT delivery_reference FROM deliveries ORDER BY id DESC LIMIT 1");
        $last = $stmt->fetchColumn();
        $next = ($last && preg_match('/DEL-(\d+)/', $last, $m)) ? (int)$m[1] + 1 : 1;
        return 'DEL-' . str_pad((string)$next, 4, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('nextContractNumber')) {
    function nextContractNumber(): string
    {
        $stmt = Database::connection()->query("SELECT contract_number FROM contracts ORDER BY id DESC LIMIT 1");
        $last = $stmt->fetchColumn();
        $next = ($last && preg_match('/CON-(\d+)/', $last, $m)) ? (int)$m[1] + 1 : 1;
        return 'CON-' . str_pad((string)$next, 4, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('getSiteSettings')) {
    /**
     * Global convenience wrapper around App\Models\SiteSetting::get(),
     * cached per-request so the layout (header/footer) and any view
     * can call it repeatedly without extra queries. Falls back to
     * safe defaults if the table is missing (e.g. pre-upgrade DB)
     * so a missing migration never breaks page rendering.
     */
    function getSiteSettings(): array
    {
        static $cached = null;
        if ($cached === null) {
            try {
                $cached = (new \App\Models\SiteSetting())->get();
            } catch (\Throwable $e) {
                $cached = [
                    'site_name' => \App\Core\Config::get('app')['name'] ?? 'PharmaWholesale',
                    'tagline' => null, 'logo_path' => null, 'favicon_path' => null,
                    'website_url' => null, 'contact_email' => null, 'contact_phone' => null,
                    'contact_address' => null, 'support_hours' => null,
                    'facebook_url' => null, 'twitter_url' => null, 'linkedin_url' => null, 'instagram_url' => null,
                    'footer_text' => null, 'copyright_text' => null,
                ];
            }
        }
        return $cached;
    }
}

if (!function_exists('getUnreadNotificationCount')) {
    function getUnreadNotificationCount(): int
    {
        try {
            $uid = (int)(\App\Core\Session::get('user_id') ?? 0);
            if ($uid > 0) {
                $stmt = Database::connection()->prepare(
                    'SELECT COUNT(*) FROM notifications
                     WHERE is_read = 0 AND is_dismissed = 0
                       AND (user_id = ? OR user_id IS NULL)'
                );
                $stmt->execute([$uid]);
                return (int)$stmt->fetchColumn();
            }
            $stmt = Database::connection()->query(
                'SELECT COUNT(*) FROM notifications WHERE is_read = 0 AND is_dismissed = 0'
            );
            return (int)$stmt->fetchColumn();
        } catch (Exception $e) {
            return 0;
        }
    }
}

if (!function_exists('getLicenceExpiryWarnings')) {
    function getLicenceExpiryWarnings(): array
    {
        $warnings = [];
        $soon     = date('Y-m-d', strtotime('+30 days'));
        $today    = date('Y-m-d');
        $db       = Database::connection();

        $stmt = $db->prepare("
            SELECT s.id AS supplier_id, s.company_name,
                   sl.id AS licence_id, sl.licence_type, sl.licence_number, sl.expiry_date
            FROM supplier_licences sl
            JOIN suppliers s ON s.id = sl.supplier_id
            WHERE sl.is_active = 1
              AND sl.expiry_date IS NOT NULL
              AND sl.expiry_date <= ?
            ORDER BY sl.expiry_date ASC
            LIMIT 20
        ");
        $stmt->execute([$soon]);
        foreach ($stmt->fetchAll() as $row) {
            $row['status'] = ($row['expiry_date'] < $today) ? 'expired' : 'expiring_soon';
            $warnings[]    = $row;
        }
        return $warnings;
    }
}

if (!function_exists('generateSystemNotifications')) {
    /**
     * Scans DB and inserts missing notifications. Call once per dashboard load.
     */
    function generateSystemNotifications(): void
    {
        try {
            $db    = Database::connection();
            $today = date('Y-m-d');

            $settings = $db->query("SELECT * FROM notification_settings WHERE id = 1")->fetch();
            if (!$settings) return;

            $licenceDays  = (int)($settings['licence_expiry_days']  ?? 30);
            $contractDays = (int)($settings['contract_expiry_days'] ?? 60);
            $auditDueDays = (int)($settings['audit_due_days']       ?? 14);
            $lowStockOn   = (bool)($settings['low_stock_alerts_enabled'] ?? true);

            $existsCheck = $db->prepare(
                "SELECT id FROM notifications WHERE alert_type = ? AND reference_id = ? AND reference_type = ? AND is_dismissed = 0 AND DATE(created_at) = CURDATE()"
            );

            // 1. Licence Expiry
            $licenceSoon = date('Y-m-d', strtotime("+{$licenceDays} days"));
            $licStmt = $db->prepare("
                SELECT sl.id, sl.licence_type, sl.licence_number, sl.expiry_date, s.company_name, s.id AS supplier_id
                FROM supplier_licences sl
                JOIN suppliers s ON s.id = sl.supplier_id
                WHERE sl.is_active = 1 AND sl.expiry_date IS NOT NULL AND sl.expiry_date <= ?
                ORDER BY sl.expiry_date ASC LIMIT 50
            ");
            $licStmt->execute([$licenceSoon]);
            foreach ($licStmt->fetchAll() as $lic) {
                $existsCheck->execute(['licence_expiry', $lic['id'], 'supplier_licence']);
                if ($existsCheck->fetchColumn()) continue;
                $expired  = ($lic['expiry_date'] < $today);
                $priority = $expired ? 'critical' : ($lic['expiry_date'] <= date('Y-m-d', strtotime('+7 days')) ? 'high' : 'medium');
                $title    = $expired
                    ? "EXPIRED: {$lic['company_name']} — {$lic['licence_type']}"
                    : "Expiring: {$lic['company_name']} — {$lic['licence_type']}";
                $expFmt   = date('d/m/Y', strtotime($lic['expiry_date']));
                $msg      = $expired
                    ? "Licence {$lic['licence_number']} expired on {$expFmt}. Immediate action required."
                    : "Licence {$lic['licence_number']} expires on {$expFmt}. Please renew.";
                $db->prepare("INSERT INTO notifications (alert_type, title, message, link_url, priority, reference_id, reference_type) VALUES (?,?,?,?,?,?,?)")
                   ->execute(['licence_expiry', $title, $msg, \App\Core\Url::to('supplier_view', ['id' => $lic['supplier_id'], 'tab' => 'licences']), $priority, $lic['id'], 'supplier_licence']);
            }

            // 2. CAPA Overdue
            $capaStmt = $db->prepare("
                SELECT sa.id, sa.capa_due_date, s.company_name, s.id AS supplier_id
                FROM supplier_audits sa
                JOIN suppliers s ON s.id = sa.supplier_id
                WHERE sa.capa_required = 1 AND sa.capa_status IN ('open','overdue')
                  AND sa.capa_due_date < CURDATE()
                LIMIT 30
            ");
            $capaStmt->execute();
            foreach ($capaStmt->fetchAll() as $capa) {
                $existsCheck->execute(['capa_overdue', $capa['id'], 'supplier_audit']);
                if ($existsCheck->fetchColumn()) continue;
                $db->prepare("INSERT INTO notifications (alert_type, title, message, link_url, priority, reference_id, reference_type) VALUES (?,?,?,?,?,?,?)")
                   ->execute(['capa_overdue', "CAPA Overdue — {$capa['company_name']}", "Corrective action for {$capa['company_name']} was due " . date('d/m/Y', strtotime($capa['capa_due_date'])) . " and is overdue.", \App\Core\Url::to('supplier_view', ['id' => $capa['supplier_id'], 'tab' => 'audits']), 'high', $capa['id'], 'supplier_audit']);
            }

            // 3. Stock Low / Out
            if ($lowStockOn) {
                $aq = \App\Models\Product::AVAILABLE_QTY_SQL;
                $stockStmt = $db->query("
                    SELECT p.id, p.name, {$aq} AS current_stock, p.reorder_level
                    FROM products p WHERE p.status = 'active'
                      AND ({$aq} <= p.reorder_level OR {$aq} = 0)
                    LIMIT 50
                ");
                foreach ($stockStmt->fetchAll() as $prod) {
                    $type = ($prod['current_stock'] == 0) ? 'stock_out' : 'stock_low';
                    $existsCheck->execute([$type, $prod['id'], 'product']);
                    if ($existsCheck->fetchColumn()) continue;
                    $title = ($prod['current_stock'] == 0)
                        ? "Out of Stock: {$prod['name']}"
                        : "Low Stock: {$prod['name']}";
                    $msg   = ($prod['current_stock'] == 0)
                        ? "Product '{$prod['name']}' has no available batch quantity. Reorder / receive stock."
                        : "Product '{$prod['name']}' available qty ({$prod['current_stock']}) is at or below reorder level ({$prod['reorder_level']}).";
                    $prio  = ($prod['current_stock'] == 0) ? 'high' : 'medium';
                    $db->prepare("INSERT INTO notifications (alert_type, title, message, link_url, priority, reference_id, reference_type) VALUES (?,?,?,?,?,?,?)")
                       ->execute([$type, $title, $msg, \App\Core\Url::to('product_view', ['id' => $prod['id']]), $prio, $prod['id'], 'product']);
                }
            }

            // 4. Contract Expiry
            $contractSoon = date('Y-m-d', strtotime("+{$contractDays} days"));
            $conStmt = $db->prepare("
                SELECT c.id, c.contract_number, c.title, c.end_date, s.company_name, s.id AS supplier_id
                FROM contracts c
                JOIN suppliers s ON s.id = c.supplier_id
                WHERE c.status IN ('active','draft') AND c.end_date IS NOT NULL AND c.end_date <= ?
                LIMIT 30
            ");
            $conStmt->execute([$contractSoon]);
            foreach ($conStmt->fetchAll() as $con) {
                $existsCheck->execute(['contract_expiry', $con['id'], 'contract']);
                if ($existsCheck->fetchColumn()) continue;
                $expired = ($con['end_date'] < $today);
                $expFmt  = date('d/m/Y', strtotime($con['end_date']));
                $title   = $expired ? "EXPIRED Contract: {$con['contract_number']}" : "Expiring Contract: {$con['contract_number']}";
                $msg     = $expired
                    ? "Contract '{$con['title']}' with {$con['company_name']} expired on {$expFmt}."
                    : "Contract '{$con['title']}' with {$con['company_name']} expires on {$expFmt}.";
                $prio    = $expired ? 'high' : 'medium';
                $db->prepare("INSERT INTO notifications (alert_type, title, message, link_url, priority, reference_id, reference_type) VALUES (?,?,?,?,?,?,?)")
                   ->execute(['contract_expiry', $title, $msg, \App\Core\Url::to('contract_view', ['id' => $con['id']]), $prio, $con['id'], 'contract']);
            }

            // 5. Audit Due
            $auditSoon = date('Y-m-d', strtotime("+{$auditDueDays} days"));
            try {
                $audStmt = $db->prepare("
                    SELECT id, company_name, next_audit_date
                    FROM suppliers
                    WHERE next_audit_date IS NOT NULL AND next_audit_date <= ? AND status = 'active'
                    LIMIT 30
                ");
                $audStmt->execute([$auditSoon]);
                foreach ($audStmt->fetchAll() as $sup) {
                    $existsCheck->execute(['audit_due', $sup['id'], 'supplier']);
                    if ($existsCheck->fetchColumn()) continue;
                    $dFmt  = date('d/m/Y', strtotime($sup['next_audit_date']));
                    $prio  = ($sup['next_audit_date'] < $today) ? 'high' : 'medium';
                    $db->prepare("INSERT INTO notifications (alert_type, title, message, link_url, priority, reference_id, reference_type) VALUES (?,?,?,?,?,?,?)")
                       ->execute(['audit_due', "Audit Due: {$sup['company_name']}", "Supplier audit for {$sup['company_name']} is due on {$dFmt}.", \App\Core\Url::to('supplier_view', ['id' => $sup['id'], 'tab' => 'audits']), $prio, $sup['id'], 'supplier']);
                }
            } catch (Exception $e) {
                // suppliers.next_audit_date may not exist -- ignore
            }

            // 6. Customer receivables and supplier payables overdue
            $overdueInvoices = $db->query("
                SELECT 'customer' kind,ci.id,ci.invoice_number reference,c.customer_name party,ci.due_date,ci.gross_amount
                FROM customer_invoices ci LEFT JOIN customers c ON c.id=ci.customer_id
                WHERE ci.invoice_type='final' AND ci.due_date<CURDATE() AND ci.payment_status NOT IN ('paid','cancelled','draft')
                UNION ALL
                SELECT 'supplier',si.id,COALESCE(si.supplier_invoice_number,si.invoice_number),s.company_name,si.due_date,si.gross_amount
                FROM supplier_invoices si LEFT JOIN suppliers s ON s.id=si.supplier_id
                WHERE si.due_date<CURDATE() AND si.payment_status NOT IN ('paid','cancelled','draft')
                LIMIT 60
            ")->fetchAll();
            foreach ($overdueInvoices as $invoice) {
                $refType=$invoice['kind'].'_invoice';
                $existsCheck->execute(['payment_overdue',$invoice['id'],$refType]);
                if($existsCheck->fetchColumn()) continue;
                $url=$invoice['kind']==='customer'?'/customer-invoice/'.$invoice['id']:'/supplier-invoice/'.$invoice['id'];
                $db->prepare("INSERT INTO notifications (alert_type,title,message,link_url,priority,reference_id,reference_type) VALUES (?,?,?,?,?,?,?)")
                    ->execute(['payment_overdue','Payment overdue: '.$invoice['reference'],$invoice['party'].' · due '.date('d/m/Y',strtotime($invoice['due_date'])).' · £'.number_format((float)$invoice['gross_amount'],2),\App\Core\Url::base().$url,'high',$invoice['id'],$refType]);
            }
        } catch (Exception $e) {
            // notifications are non-critical
        }
    }
}

if (!function_exists('nextSalesOrderNumber')) {
    function nextSalesOrderNumber(): string
    {
        $year = date('Y');
        $db = Database::connection();
        $stmt = $db->prepare("SELECT order_number FROM sales_orders WHERE order_number LIKE ? ORDER BY id DESC LIMIT 1");
        $stmt->execute(["SO-{$year}-%"]);
        $last = $stmt->fetchColumn();
        if ($last && preg_match('/SO-\d{4}-(\d+)/', $last, $m)) {
            $next = (int)$m[1] + 1;
        } else {
            $cnt = (int)$db->query("SELECT COUNT(*) FROM sales_orders")->fetchColumn();
            $next = $cnt + 1;
        }
        return sprintf('SO-%s-%04d', $year, $next);
    }
}

if (!function_exists('nextDispatchNumber')) {
    function nextDispatchNumber(): string
    {
        $year = date('Y');
        $db = Database::connection();
        $stmt = $db->prepare("SELECT dispatch_number FROM dispatches WHERE dispatch_number LIKE ? ORDER BY id DESC LIMIT 1");
        $stmt->execute(["DISP-{$year}-%"]);
        $last = $stmt->fetchColumn();
        if ($last && preg_match('/DISP-\d{4}-(\d+)/', $last, $m)) {
            $next = (int)$m[1] + 1;
        } else {
            $cnt = (int)$db->query("SELECT COUNT(*) FROM dispatches")->fetchColumn();
            $next = $cnt + 1;
        }
        return sprintf('DISP-%s-%04d', $year, $next);
    }
}

if (!function_exists('nextPurchaseRequestNumber')) {
    function nextPurchaseRequestNumber(): string
    {
        $year = date('Y');
        $db = Database::connection();
        $stmt = $db->prepare("SELECT request_number FROM purchase_requests WHERE request_number LIKE ? ORDER BY id DESC LIMIT 1");
        $stmt->execute(["PR-{$year}-%"]);
        $last = $stmt->fetchColumn();
        if ($last && preg_match('/PR-\d{4}-(\d+)/', $last, $m)) {
            $next = (int)$m[1] + 1;
        } else {
            $cnt = (int)$db->query("SELECT COUNT(*) FROM purchase_requests")->fetchColumn();
            $next = $cnt + 1;
        }
        return sprintf('PR-%s-%04d', $year, $next);
    }
}

if (!function_exists('nextGoodsReceivingNumber')) {
    function nextGoodsReceivingNumber(): string
    {
        $year = date('Y');
        $db = Database::connection();
        $stmt = $db->prepare("SELECT receiving_number FROM goods_receivings WHERE receiving_number LIKE ? ORDER BY id DESC LIMIT 1");
        $stmt->execute(["GRN-{$year}-%"]);
        $last = $stmt->fetchColumn();
        if ($last && preg_match('/GRN-\d{4}-(\d+)/', $last, $m)) {
            $next = (int)$m[1] + 1;
        } else {
            $cnt = (int)$db->query("SELECT COUNT(*) FROM goods_receivings")->fetchColumn();
            $next = $cnt + 1;
        }
        return sprintf('GRN-%s-%04d', $year, $next);
    }
}

if (!function_exists('nextDeviationNumber')) {
    function nextDeviationNumber(): string
    {
        $year = date('Y');
        $db = Database::connection();
        $stmt = $db->prepare("SELECT deviation_number FROM deviations WHERE deviation_number LIKE ? ORDER BY id DESC LIMIT 1");
        $stmt->execute(["DEV-{$year}-%"]);
        $last = $stmt->fetchColumn();
        if ($last && preg_match('/DEV-\d{4}-(\d+)/', $last, $m)) {
            $next = (int)$m[1] + 1;
        } else {
            $cnt = (int)$db->query("SELECT COUNT(*) FROM deviations")->fetchColumn();
            $next = $cnt + 1;
        }
        return sprintf('DEV-%s-%04d', $year, $next);
    }
}

if (!function_exists('nextCapaNumber')) {
    function nextCapaNumber(): string
    {
        $year = date('Y');
        $db = Database::connection();
        $stmt = $db->prepare("SELECT capa_number FROM capas WHERE capa_number LIKE ? ORDER BY id DESC LIMIT 1");
        $stmt->execute(["CAPA-{$year}-%"]);
        $last = $stmt->fetchColumn();
        if ($last && preg_match('/CAPA-\d{4}-(\d+)/', $last, $m)) {
            $next = (int)$m[1] + 1;
        } else {
            $cnt = (int)$db->query("SELECT COUNT(*) FROM capas")->fetchColumn();
            $next = $cnt + 1;
        }
        return sprintf('CAPA-%s-%04d', $year, $next);
    }
}

if (!function_exists('nextChangeControlNumber')) {
    function nextChangeControlNumber(): string
    {
        $year = date('Y');
        $db = Database::connection();
        $stmt = $db->prepare("SELECT change_number FROM change_controls WHERE change_number LIKE ? ORDER BY id DESC LIMIT 1");
        $stmt->execute(["CC-{$year}-%"]);
        $last = $stmt->fetchColumn();
        if ($last && preg_match('/CC-\d{4}-(\d+)/', $last, $m)) {
            $next = (int)$m[1] + 1;
        } else {
            $cnt = (int)$db->query("SELECT COUNT(*) FROM change_controls")->fetchColumn();
            $next = $cnt + 1;
        }
        return sprintf('CC-%s-%04d', $year, $next);
    }
}

if (!function_exists('nextSopNumber')) {
    function nextSopNumber(): string
    {
        $db = Database::connection();
        $stmt = $db->query("SELECT sop_number FROM sops ORDER BY id DESC LIMIT 1");
        $last = $stmt->fetchColumn();
        if ($last && preg_match('/SOP-(\d+)/', $last, $m)) {
            $next = (int)$m[1] + 1;
        } else {
            $cnt = (int)$db->query("SELECT COUNT(*) FROM sops")->fetchColumn();
            $next = $cnt + 1;
        }
        return sprintf('SOP-%03d', $next);
    }
}
