<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use PDO;

/**
 * ActivityLogController - read/list/export UI on top of the activity_log
 * table. Do NOT confuse with \App\Helpers\ActivityLog (the write-side
 * logActivity() helper used by every other controller) - that file is
 * untouched.
 *
 * Legacy source: activity_log.php
 */
class ActivityLogController extends Controller
{
    public function indexAction(): void
    {
        $this->requireRole(['admin', 'manager']);
        $db = Database::connection();

        $userId     = (int)($_GET['user_id']    ?? 0);
        $module     = trim($_GET['module']      ?? '');
        $action     = trim($_GET['action_q']    ?? '');
        $severity   = trim($_GET['severity']    ?? '');
        $recordType = trim($_GET['record_type'] ?? '');
        $dateFrom   = trim($_GET['date_from']   ?? '');
        $dateTo     = trim($_GET['date_to']     ?? '');

        $where  = [];
        $params = [];
        if ($userId)            { $where[] = 'al.user_id = ?';            $params[] = $userId; }
        if ($module !== '')     { $where[] = 'al.module = ?';             $params[] = $module; }
        if ($action !== '')     { $where[] = 'al.action LIKE ?';          $params[] = "%{$action}%"; }
        if ($severity !== '')   { $where[] = 'al.severity = ?';           $params[] = $severity; }
        if ($recordType !== '') { $where[] = 'al.record_type = ?';        $params[] = $recordType; }
        if ($dateFrom)          { $where[] = 'DATE(al.created_at) >= ?';  $params[] = $dateFrom; }
        if ($dateTo)            { $where[] = 'DATE(al.created_at) <= ?';  $params[] = $dateTo; }
        $whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $qStrParts = array_filter([
            'user_id'     => $userId ?: '',
            'module'      => $module,
            'action_q'    => $action,
            'severity'    => $severity,
            'record_type' => $recordType,
            'date_from'   => $dateFrom,
            'date_to'     => $dateTo,
        ]);

        // ── CSV Export ──────────────────────────────────────────────
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireRole(['admin', 'manager']);
            $this->requireAccess('activity_log', 'export');
            $stmt = $db->prepare(
                "SELECT al.created_at, u.name AS user_name, al.action, al.module,
                        al.record_type, al.record_id, al.description, al.severity, al.retention_flag,
                        al.ip_address, al.session_id, al.user_agent,
                        al.old_values, al.new_values
                 FROM activity_log al
                 LEFT JOIN users u ON u.id = al.user_id
                 {$whereSQL}
                 ORDER BY al.created_at DESC"
            );
            $stmt->execute($params);
            $rows = $stmt->fetchAll();

            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="activity_log_uk_gdp_' . date('Y-m-d_His') . '.csv"');
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Date/Time (UTC)', 'User', 'Action', 'Module',
                'Record Type', 'Record ID', 'Description',
                'Severity', 'Retention Flag', 'IP Address',
                'Session ID', 'User Agent', 'Old Values (JSON)', 'New Values (JSON)'
            ]);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row['created_at'],
                    $row['user_name'] ?? 'System',
                    $row['action'],
                    $row['module'],
                    $row['record_type'] ?? '',
                    $row['record_id']   ?? '',
                    $row['description'],
                    $row['severity']    ?? 'info',
                    $row['retention_flag'] ? 'YES' : '',
                    $row['ip_address']  ?? '',
                    $row['session_id']  ?? '',
                    $row['user_agent']  ?? '',
                    $row['old_values']  ?? '',
                    $row['new_values']  ?? '',
                ]);
            }
            fclose($out);
            exit;
        }

        // ── Filtered/paginated list ──────────────────────────────────
        $page    = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 50;

        $totalStmt = $db->prepare("SELECT COUNT(*) FROM activity_log al {$whereSQL}");
        $totalStmt->execute($params);
        $total = (int)$totalStmt->fetchColumn();

        $pag    = paginate($total, $perPage, $page, '');
        $offset = $pag['offset'];

        $logsStmt = $db->prepare(
            "SELECT al.*, u.name AS user_name
             FROM activity_log al
             LEFT JOIN users u ON u.id = al.user_id
             {$whereSQL}
             ORDER BY al.created_at DESC
             LIMIT {$perPage} OFFSET {$offset}"
        );
        $logsStmt->execute($params);
        $logs = $logsStmt->fetchAll();

        $allUsers       = $db->query("SELECT id, name FROM users ORDER BY name")->fetchAll();
        $allModules     = $db->query("SELECT DISTINCT module FROM activity_log ORDER BY module")->fetchAll(PDO::FETCH_COLUMN);
        $allRecordTypes = $db->query("SELECT DISTINCT record_type FROM activity_log WHERE record_type IS NOT NULL ORDER BY record_type")->fetchAll(PDO::FETCH_COLUMN);

        $this->render('activity_log/index', [
            'pageTitle'      => 'Audit Log',
            'breadcrumb'     => [['label' => 'Audit Log']],
            'logs'           => $logs,
            'total'          => $total,
            'pag'            => $pag,
            'page'           => $page,
            'perPage'        => $perPage,
            'offset'         => $offset,
            'allUsers'       => $allUsers,
            'allModules'     => $allModules,
            'allRecordTypes' => $allRecordTypes,
            'userId'         => $userId,
            'module'         => $module,
            'action'         => $action,
            'severity'       => $severity,
            'recordType'     => $recordType,
            'dateFrom'       => $dateFrom,
            'dateTo'         => $dateTo,
            'qStrParts'      => $qStrParts,
        ]);
    }
}
