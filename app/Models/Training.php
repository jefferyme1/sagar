<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Training Matrix (requirements) ≠ Training Records (evidence) ≠ SOP Read & Sign.
 * Records and signoffs link back to matrix via FK where applicable.
 */
class Training extends Model
{
    public const MATRIX_STATUSES = [
        'required' => 'Required',
        'scheduled' => 'Scheduled',
        'completed' => 'Completed',
        'overdue' => 'Overdue',
        'not_applicable' => 'Not Applicable',
        'void' => 'Void',
    ];

    /** Forward path only. Void via SoftLifecycle. Matrix ≠ Record ≠ Signoff. */
    public const MATRIX_TRANSITIONS = [
        'required'        => ['scheduled', 'completed', 'overdue', 'not_applicable'],
        'scheduled'       => ['completed', 'overdue', 'not_applicable'],
        'overdue'         => ['scheduled', 'completed', 'not_applicable'],
    ];

    public const MATRIX_CREATE_STATUSES = [
        'required'  => 'Required',
        'scheduled' => 'Scheduled',
    ];

    /** training_records.status is varchar — enforce in app. */
    public const RECORD_STATUSES = [
        'pending'   => 'Pending',
        'completed' => 'Completed',
        'void'      => 'Void',
    ];

    public const RECORD_TRANSITIONS = [
        'pending' => ['completed'],
    ];

    public const RECORD_CREATE_STATUSES = [
        'pending'   => 'Pending',
        'completed' => 'Completed',
    ];

    public const ROLE_KEYS = [
        'admin' => 'Admin',
        'rp' => 'Responsible Person',
        'manager' => 'Manager',
        'staff' => 'Staff',
    ];
    public const REQUIREMENT_TYPES = [
        'sop' => 'SOP',
        'training' => 'Training',
        'certificate' => 'Certificate',
    ];

    /** Catalog statuses — distinct from Matrix / Record / Signoff. */
    public const REQUIREMENT_STATUSES = [
        'active' => 'Active',
        'inactive' => 'Inactive',
        'void' => 'Void',
    ];

    /** active↔inactive. Void via SoftLifecycle. */
    public const REQUIREMENT_TRANSITIONS = [
        'active' => ['inactive'],
        'inactive' => ['active'],
    ];

    public const REQUIREMENT_CREATE_STATUSES = [
        'active' => 'Active',
        'inactive' => 'Inactive',
    ];

    public const SIGNOFF_STATUSES = [
        'pending' => 'Pending',
        'completed' => 'Completed',
        'overdue' => 'Overdue',
        'void' => 'Void',
    ];

    /** pending→completed; overdue↔pending. Void via SoftLifecycle. E-sign on complete. */
    public const SIGNOFF_TRANSITIONS = [
        'pending' => ['completed', 'overdue'],
        'overdue' => ['pending'],
    ];

    public const SIGNOFF_CREATE_STATUSES = [
        'pending' => 'Pending',
        'overdue' => 'Overdue',
    ];

    /** Role×site rules — active↔inactive. Void via SoftLifecycle. */
    public const RULE_STATUSES = [
        'active' => 'Active',
        'inactive' => 'Inactive',
        'void' => 'Void',
    ];

    public const RULE_TRANSITIONS = [
        'active' => ['inactive'],
        'inactive' => ['active'],
    ];

    public const RULE_CREATE_STATUSES = [
        'active' => 'Active',
        'inactive' => 'Inactive',
    ];

    public const RECORD_TYPES = ['internal' => 'Internal', 'external' => 'External'];

    public function users(): array
    {
        return $this->db->query('SELECT id,name,role FROM users WHERE status="active" ORDER BY name')->fetchAll();
    }

    public function sops(): array
    {
        return $this->db->query(
            'SELECT id,sop_number,title,version,content_hash FROM sops WHERE status IN ("approved","effective") ORDER BY sop_number,title'
        )->fetchAll();
    }

    public function sites(): array
    {
        try {
            return $this->db->query('SELECT id, site_name FROM site_profiles ORDER BY site_name')->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** Prefer site_id FK from picker; validate against site_profiles. */
    public function applySiteId(array $d): array
    {
        $siteId = (int)($d['site_id'] ?? 0) ?: null;
        if ($siteId) {
            try {
                $s = $this->db->prepare('SELECT id FROM site_profiles WHERE id=?');
                $s->execute([$siteId]);
                if ($s->fetchColumn()) {
                    $d['site_id'] = $siteId;
                    return $d;
                }
            } catch (\Throwable $e) {
            }
        }
        $d['site_id'] = null;
        return $d;
    }


    public function matrixRows(): array
    {
        $scope = \App\Helpers\Auth::siteScopeSql('tm.site_id');
        $stmt = $this->db->prepare(
            'SELECT tm.*,u.name AS user_name,u.role AS user_role,s.sop_number,s.title AS sop_title,s.version AS sop_version,sp.site_name,
                    req.code AS requirement_code,
                    (SELECT COUNT(*) FROM training_records tr WHERE tr.matrix_id=tm.id AND tr.status<>\'void\') AS record_count,
                    (SELECT COUNT(*) FROM sop_signoffs ss WHERE ss.matrix_id=tm.id AND ss.status<>\'void\') AS signoff_count
             FROM training_matrix tm
             LEFT JOIN users u ON u.id=tm.user_id
             LEFT JOIN sops s ON s.id=tm.sop_id
             LEFT JOIN site_profiles sp ON sp.id=tm.site_id
             LEFT JOIN training_requirements req ON req.id=tm.requirement_id
             WHERE tm.status<>\'void\' AND ' . $scope['sql'] . '
             ORDER BY u.name,tm.due_date'
        );
        $stmt->execute($scope['params']);
        return $stmt->fetchAll();
    }

    public function signoffRows(): array
    {
        $scope = \App\Helpers\Auth::siteScopeSql('COALESCE(s.site_id, tm.site_id)');
        $stmt = $this->db->prepare(
            'SELECT ss.*,u.name AS user_name,s.sop_number AS live_sop_number,s.title AS sop_title,s.version AS current_version,
                    s.content_hash AS live_content_hash,tm.training_title AS matrix_title,sp.site_name
             FROM sop_signoffs ss
             LEFT JOIN users u ON u.id=ss.user_id
             LEFT JOIN sops s ON s.id=ss.sop_id
             LEFT JOIN training_matrix tm ON tm.id=ss.matrix_id
             LEFT JOIN site_profiles sp ON sp.id=COALESCE(s.site_id, tm.site_id)
             WHERE ss.status<>\'void\' AND ' . $scope['sql'] . '
             ORDER BY ss.due_date,u.name'
        );
        $stmt->execute($scope['params']);
        return $stmt->fetchAll();
    }

    public function recordRows(): array
    {
        $scope = \App\Helpers\Auth::siteScopeSql('tr.site_id');
        $stmt = $this->db->prepare(
            'SELECT tr.*,u.name AS user_name,tm.training_title AS matrix_title,sp.site_name
             FROM training_records tr
             LEFT JOIN users u ON u.id=tr.user_id
             LEFT JOIN training_matrix tm ON tm.id=tr.matrix_id
             LEFT JOIN site_profiles sp ON sp.id=tr.site_id
             WHERE tr.status<>\'void\' AND ' . $scope['sql'] . '
             ORDER BY tr.training_date DESC,tr.id DESC'
        );
        $stmt->execute($scope['params']);
        return $stmt->fetchAll();
    }

    public function find(string $table, int $id): ?array
    {
        $allowed = [
            'training_matrix', 'sop_signoffs', 'training_records',
            'training_requirements', 'training_role_site_rules',
        ];
        if (!in_array($table, $allowed, true)) {
            return null;
        }
        $s = $this->db->prepare("SELECT * FROM {$table} WHERE id=?");
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function requirementRows(): array
    {
        return $this->db->query(
            "SELECT r.*, s.sop_number, s.title AS sop_title
             FROM training_requirements r
             LEFT JOIN sops s ON s.id = r.sop_id
             WHERE r.status <> 'void'
             ORDER BY r.code"
        )->fetchAll();
    }

    public function requirementOptions(): array
    {
        return $this->db->query(
            "SELECT id, code, title, requirement_type, sop_id, default_due_days, refresher_days
             FROM training_requirements WHERE status='active' ORDER BY code"
        )->fetchAll();
    }

    public function createRequirement(array $d, int $by): int
    {
        $s = $this->db->prepare(
            'INSERT INTO training_requirements (code,title,requirement_type,sop_id,default_due_days,refresher_days,status,notes,created_by)
             VALUES (?,?,?,?,?,?,?,?,?)'
        );
        $s->execute([
            strtoupper(trim($d['code'])),
            $d['title'],
            $d['requirement_type'] ?: 'training',
            !empty($d['sop_id']) ? (int)$d['sop_id'] : null,
            (int)($d['default_due_days'] ?: 30),
            $d['refresher_days'] !== '' && $d['refresher_days'] !== null ? (int)$d['refresher_days'] : null,
            $d['status'] ?: 'active',
            $d['notes'] ?: null,
            $by,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updateRequirement(int $id, array $d): void
    {
        $this->db->prepare(
            'UPDATE training_requirements SET code=?, title=?, requirement_type=?, sop_id=?, default_due_days=?, refresher_days=?, status=?, notes=? WHERE id=?'
        )->execute([
            strtoupper(trim($d['code'])),
            $d['title'],
            $d['requirement_type'] ?: 'training',
            !empty($d['sop_id']) ? (int)$d['sop_id'] : null,
            (int)($d['default_due_days'] ?: 30),
            $d['refresher_days'] !== '' && $d['refresher_days'] !== null ? (int)$d['refresher_days'] : null,
            $d['status'] ?: 'active',
            $d['notes'] ?: null,
            $id,
        ]);
    }

    public function ruleRows(): array
    {
        return $this->db->query(
            "SELECT ru.*, r.code AS requirement_code, r.title AS requirement_title, r.requirement_type,
                    sp.site_name
             FROM training_role_site_rules ru
             JOIN training_requirements r ON r.id = ru.requirement_id
             LEFT JOIN site_profiles sp ON sp.id = ru.site_id
             WHERE ru.status <> 'void'
             ORDER BY ru.role_key, sp.site_name, r.code"
        )->fetchAll();
    }

    public function createRule(array $d, int $by): int
    {
        $status = $d['status'] ?: 'active';
        if (!isset(self::RULE_CREATE_STATUSES[$status])) {
            $status = 'active';
        }
        if ($this->tableHasColumn('training_role_site_rules', 'status_changed_at')) {
            $s = $this->db->prepare(
                'INSERT INTO training_role_site_rules (role_key,site_id,requirement_id,status,status_changed_at,created_by)
                 VALUES (?,?,?,?,NOW(),?)'
            );
            $s->execute([
                $d['role_key'],
                !empty($d['site_id']) ? (int)$d['site_id'] : null,
                (int)$d['requirement_id'],
                $status,
                $by,
            ]);
        } else {
            $s = $this->db->prepare(
                'INSERT INTO training_role_site_rules (role_key,site_id,requirement_id,status,created_by)
                 VALUES (?,?,?,?,?)'
            );
            $s->execute([
                $d['role_key'],
                !empty($d['site_id']) ? (int)$d['site_id'] : null,
                (int)$d['requirement_id'],
                $status,
                $by,
            ]);
        }
        return (int)$this->db->lastInsertId();
    }

    public function updateRule(int $id, array $d): void
    {
        $row = $this->find('training_role_site_rules', $id);
        $from = (string)($row['status'] ?? 'active');
        $to = (string)($d['status'] ?: $from);
        // Preserve status on form edit unless legal one-step change; advanceRuleStatus owns toggles.
        if ($from !== $to && !$this->isAllowedRuleStatusChange($from, $to, $row)) {
            $to = $from;
        }
        $sets = 'role_key=?, site_id=?, requirement_id=?, status=?';
        $params = [
            $d['role_key'],
            !empty($d['site_id']) ? (int)$d['site_id'] : null,
            (int)$d['requirement_id'],
            $to,
        ];
        if ($from !== $to && $this->tableHasColumn('training_role_site_rules', 'status_changed_at')) {
            $sets .= ', status_changed_at=NOW()';
        }
        $params[] = $id;
        $this->db->prepare('UPDATE training_role_site_rules SET ' . $sets . ' WHERE id=?')->execute($params);
    }

    /**
     * Expand active role×site rules into training_matrix rows for matching users.
     * Dedupes on (user_id, requirement_id, site_id) for non-void rows.
     *
     * @return array{created:int,skipped:int}
     */
    public function expandRulesForUsers(int $by): array
    {
        $rules = $this->db->query(
            "SELECT ru.*, r.code, r.title, r.requirement_type, r.sop_id AS req_sop_id,
                    r.default_due_days, r.refresher_days
             FROM training_role_site_rules ru
             JOIN training_requirements r ON r.id = ru.requirement_id AND r.status = 'active'
             WHERE ru.status = 'active'"
        )->fetchAll();

        $usersByRole = [];
        foreach ($this->db->query('SELECT id, name, role FROM users WHERE status="active"')->fetchAll() as $u) {
            $usersByRole[$u['role']][] = $u;
        }

        $siteAssign = $this->db->query(
            "SELECT user_id, site_id FROM user_site_assignments WHERE status='active'"
        )->fetchAll();
        $sitesByUser = [];
        foreach ($siteAssign as $a) {
            $sitesByUser[(int)$a['user_id']][] = (int)$a['site_id'];
        }

        $existsStmt = $this->db->prepare(
            "SELECT id FROM training_matrix
             WHERE user_id=? AND requirement_id=? AND status<>'void' AND site_id <=> ?
             LIMIT 1"
        );

        $created = 0;
        $skipped = 0;

        foreach ($rules as $rule) {
            $roleKey = $rule['role_key'];
            $users = $usersByRole[$roleKey] ?? [];
            $ruleSiteId = !empty($rule['site_id']) ? (int)$rule['site_id'] : null;

            foreach ($users as $user) {
                $uid = (int)$user['id'];
                $assigned = $sitesByUser[$uid] ?? [];

                if ($ruleSiteId !== null) {
                    if (!in_array($ruleSiteId, $assigned, true)) {
                        continue;
                    }
                    $targetSites = [$ruleSiteId];
                } else {
                    $targetSites = $assigned !== [] ? $assigned : [null];
                }

                foreach ($targetSites as $sid) {
                    $existsStmt->execute([$uid, (int)$rule['requirement_id'], $sid]);
                    if ($existsStmt->fetchColumn()) {
                        $skipped++;
                        continue;
                    }

                    $dueDays = max(1, (int)($rule['default_due_days'] ?: 30));
                    $due = date('Y-m-d', strtotime('+' . $dueDays . ' days'));
                    $refresher = null;
                    if (!empty($rule['refresher_days'])) {
                        $refresher = date('Y-m-d', strtotime('+' . (int)$rule['refresher_days'] . ' days'));
                    }

                    $this->createMatrix([
                        'user_id' => $uid,
                        'role_snapshot' => $user['role'],
                        'site_id' => $sid,
                        'requirement_type' => $rule['requirement_type'] ?: 'training',
                        'sop_id' => $rule['req_sop_id'] ?: null,
                        'requirement_id' => (int)$rule['requirement_id'],
                        'source_rule_id' => (int)$rule['id'],
                        'training_title' => $rule['code'] . ' — ' . $rule['title'],
                        'due_date' => $due,
                        'completed_date' => null,
                        'refresher_due_date' => $refresher,
                        'training_provider' => null,
                        'certificate_file' => null,
                        'certificate_expiry' => null,
                        'status' => 'required',
                    ], $by);
                    $created++;
                }
            }
        }

        return ['created' => $created, 'skipped' => $skipped];
    }

    public function matrixOptions(): array
    {
        return $this->db->query(
            "SELECT id,training_title,user_id FROM training_matrix WHERE status<>'void' ORDER BY training_title"
        )->fetchAll();
    }

    public function createMatrix(array $d, int $by): int
    {
        $d = $this->applySiteId($d);
        $s = $this->db->prepare(
            'INSERT INTO training_matrix (user_id,role_snapshot,site_id,requirement_type,sop_id,requirement_id,source_rule_id,training_title,due_date,completed_date,refresher_due_date,training_provider,certificate_file,certificate_expiry,status,created_by)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $s->execute([
            $d['user_id'], $d['role_snapshot'] ?: null,
            !empty($d['site_id']) ? (int)$d['site_id'] : null, $d['requirement_type'],
            $d['sop_id'] ?: null,
            !empty($d['requirement_id']) ? (int)$d['requirement_id'] : null,
            !empty($d['source_rule_id']) ? (int)$d['source_rule_id'] : null,
            $d['training_title'], $d['due_date'] ?: null, $d['completed_date'] ?: null,
            $d['refresher_due_date'] ?: null, $d['training_provider'] ?: null, $d['certificate_file'] ?: null,
            $d['certificate_expiry'] ?: null, $d['status'], $by,
        ]);
        $id = (int)$this->db->lastInsertId();
        $this->syncSideEffects($id, $d, $by);
        return $id;
    }

    public function updateMatrix(int $id, array $d): void
    {
        $d = $this->applySiteId($d);
        $s = $this->db->prepare(
            'UPDATE training_matrix SET user_id=?,role_snapshot=?,site_id=?,requirement_type=?,sop_id=?,training_title=?,due_date=?,completed_date=?,refresher_due_date=?,training_provider=?,certificate_file=?,certificate_expiry=?,status=? WHERE id=?'
        );
        $s->execute([
            $d['user_id'], $d['role_snapshot'] ?: null,
            !empty($d['site_id']) ? (int)$d['site_id'] : null, $d['requirement_type'],
            $d['sop_id'] ?: null, $d['training_title'], $d['due_date'] ?: null, $d['completed_date'] ?: null,
            $d['refresher_due_date'] ?: null, $d['training_provider'] ?: null, $d['certificate_file'] ?: null,
            $d['certificate_expiry'] ?: null, $d['status'], $id,
        ]);
        $this->syncSideEffects($id, $d, 0);
    }

    /**
     * When matrix is SOP-type: ensure a linked signoff exists.
     * When completed: mark linked signoff completed if dates present; ensure training record stub optional.
     */
    public function syncSideEffects(int $matrixId, array $d, int $by): void
    {
        if (($d['requirement_type'] ?? '') === 'sop' && !empty($d['sop_id']) && !empty($d['user_id'])) {
            $this->ensureSignoffForMatrix($matrixId, (int)$d['user_id'], (int)$d['sop_id'], $d['due_date'] ?? null, $by);
        }
        if (($d['status'] ?? '') === 'completed') {
            $this->markMatrixComplete($matrixId, $d);
        }
    }

    public function ensureSignoffForMatrix(int $matrixId, int $userId, int $sopId, ?string $dueDate, int $by): int
    {
        $chk = $this->db->prepare(
            "SELECT id FROM sop_signoffs WHERE matrix_id=? AND status<>'void' ORDER BY id DESC LIMIT 1"
        );
        $chk->execute([$matrixId]);
        $existing = $chk->fetchColumn();
        if ($existing) {
            return (int)$existing;
        }
        // Also avoid duplicate same user+sop pending without matrix
        $chk2 = $this->db->prepare(
            "SELECT id FROM sop_signoffs WHERE user_id=? AND sop_id=? AND status='pending' AND (matrix_id IS NULL OR matrix_id=?) LIMIT 1"
        );
        $chk2->execute([$userId, $sopId, $matrixId]);
        $existing2 = $chk2->fetchColumn();
        if ($existing2) {
            $this->db->prepare('UPDATE sop_signoffs SET matrix_id=? WHERE id=?')->execute([$matrixId, (int)$existing2]);
            return (int)$existing2;
        }
        return $this->createSignoff([
            'user_id' => $userId,
            'sop_id' => $sopId,
            'matrix_id' => $matrixId,
            'due_date' => $dueDate ?: date('Y-m-d', strtotime('+14 days')),
            'read_date' => null,
            'electronic_signature' => null,
            'quiz_score' => null,
            'status' => 'pending',
        ], $by ?: 1);
    }

    public function createRecordFromMatrix(int $matrixId, int $by): ?int
    {
        $mx = $this->find('training_matrix', $matrixId);
        if (!$mx || ($mx['status'] ?? '') === 'void') {
            return null;
        }
        $chk = $this->db->prepare("SELECT id FROM training_records WHERE matrix_id=? AND status<>'void' LIMIT 1");
        $chk->execute([$matrixId]);
        if ($existing = $chk->fetchColumn()) {
            return (int)$existing;
        }
        return $this->createRecord([
            'user_id' => $mx['user_id'],
            'matrix_id' => $matrixId,
            'site_id' => $mx['site_id'] ?? null,
            'training_title' => $mx['training_title'],
            'training_date' => $mx['completed_date'] ?: date('Y-m-d'),
            'trainer_name' => $mx['training_provider'] ?: null,
            'training_type' => 'internal',
            'certificate_file' => $mx['certificate_file'] ?: null,
            'signature' => null,
            'next_review_date' => $mx['refresher_due_date'] ?: date('Y-m-d', strtotime('+1 year')),
            'status' => 'pending',
        ], $by);
    }

    private function markMatrixComplete(int $matrixId, array $d): void
    {
        if (empty($d['completed_date'])) {
            $this->db->prepare('UPDATE training_matrix SET completed_date=COALESCE(completed_date, CURDATE()) WHERE id=?')
                ->execute([$matrixId]);
        }
        // Never auto-complete sop_signoffs here — GDP e-sign must go through the signoff form
        // (signature profile + phrase + password + SOP content hash).
    }

    /** True when SOP-type matrix still has pending signoffs (blocks matrix "completed"). */
    public function hasPendingSignoffForMatrix(int $matrixId): bool
    {
        $s = $this->db->prepare(
            "SELECT COUNT(*) FROM sop_signoffs WHERE matrix_id=? AND status='pending'"
        );
        $s->execute([$matrixId]);
        return (int)$s->fetchColumn() > 0;
    }

    public function createSignoff(array $d, int $by): int
    {
        $sop = $this->sopSnapshot((int)$d['sop_id']);
        $hash = $sop['content_hash'] ?? null;
        $status = $d['status'] ?? 'pending';
        if (!isset(self::SIGNOFF_CREATE_STATUSES[$status]) && $status !== 'pending') {
            $status = 'pending';
        }
        $hasChangedAt = $this->tableHasColumn('sop_signoffs', 'status_changed_at');
        $hasAck = $this->tableHasColumn('sop_signoffs', 'ack_mode');
        $ackMode = (($d['ack_mode'] ?? '') === 'full_esign') ? 'full_esign' : 'acknowledge';
        $ackConfirmed = !empty($d['acknowledge_confirmed']) ? 1 : 0;
        $nameStamp = trim((string)($d['name_stamp'] ?? '')) ?: null;
        if ($hasAck && $hasChangedAt) {
            $s = $this->db->prepare(
                'INSERT INTO sop_signoffs (user_id,sop_id,matrix_id,sop_number,sop_version,sop_title,sop_content_hash,due_date,read_date,electronic_signature,signature_id,quiz_score,status,ack_mode,acknowledge_confirmed,name_stamp,status_changed_at,created_by)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),?)'
            );
            $s->execute([
                $d['user_id'], $d['sop_id'], $d['matrix_id'] ?: null,
                $sop['sop_number'] ?? '', $sop['version'] ?? '', $sop['title'] ?? '', $hash,
                $d['due_date'] ?: null, $d['read_date'] ?: null, $d['electronic_signature'] ?: null,
                $d['signature_id'] ?: null, $d['quiz_score'] ?: null, $status,
                $ackMode, $ackConfirmed, $nameStamp, $by,
            ]);
        } elseif ($hasChangedAt) {
            $s = $this->db->prepare(
                'INSERT INTO sop_signoffs (user_id,sop_id,matrix_id,sop_number,sop_version,sop_title,sop_content_hash,due_date,read_date,electronic_signature,signature_id,quiz_score,status,status_changed_at,created_by)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),?)'
            );
            $s->execute([
                $d['user_id'], $d['sop_id'], $d['matrix_id'] ?: null,
                $sop['sop_number'] ?? '', $sop['version'] ?? '', $sop['title'] ?? '', $hash,
                $d['due_date'] ?: null, $d['read_date'] ?: null, $d['electronic_signature'] ?: null,
                $d['signature_id'] ?: null, $d['quiz_score'] ?: null, $status, $by,
            ]);
        } else {
            $s = $this->db->prepare(
                'INSERT INTO sop_signoffs (user_id,sop_id,matrix_id,sop_number,sop_version,sop_title,sop_content_hash,due_date,read_date,electronic_signature,signature_id,quiz_score,status,created_by)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $s->execute([
                $d['user_id'], $d['sop_id'], $d['matrix_id'] ?: null,
                $sop['sop_number'] ?? '', $sop['version'] ?? '', $sop['title'] ?? '', $hash,
                $d['due_date'] ?: null, $d['read_date'] ?: null, $d['electronic_signature'] ?: null,
                $d['signature_id'] ?: null, $d['quiz_score'] ?: null, $status, $by,
            ]);
        }
        return (int)$this->db->lastInsertId();
    }

    public function updateSignoff(int $id, array $d): void
    {
        $row = $this->find('sop_signoffs', $id);
        $from = (string)($row['status'] ?? 'pending');
        $to = (string)($d['status'] ?? $from);
        if ($from !== $to && !$this->isAllowedSignoffStatusChange($from, $to, $row)) {
            $to = $from;
        }
        $sop = $this->sopSnapshot((int)$d['sop_id']);
        $hash = $sop['content_hash'] ?? null;
        $sets = 'user_id=?,sop_id=?,matrix_id=?,sop_number=?,sop_version=?,sop_title=?,sop_content_hash=?,due_date=?,read_date=?,electronic_signature=?,signature_id=?,quiz_score=?,status=?';
        $params = [
            $d['user_id'], $d['sop_id'], $d['matrix_id'] ?: null,
            $sop['sop_number'] ?? '', $sop['version'] ?? '', $sop['title'] ?? '', $hash,
            $d['due_date'] ?: null, $d['read_date'] ?: null, $d['electronic_signature'] ?: null,
            $d['signature_id'] ?: null, $d['quiz_score'] ?: null, $to,
        ];
        if ($this->tableHasColumn('sop_signoffs', 'ack_mode')) {
            $sets .= ',ack_mode=?,acknowledge_confirmed=?,name_stamp=?';
            $params[] = (($d['ack_mode'] ?? '') === 'full_esign') ? 'full_esign' : 'acknowledge';
            $params[] = !empty($d['acknowledge_confirmed']) ? 1 : 0;
            $params[] = trim((string)($d['name_stamp'] ?? '')) ?: null;
        }
        if ($from !== $to && $this->tableHasColumn('sop_signoffs', 'status_changed_at')) {
            $sets .= ',status_changed_at=NOW()';
        }
        $params[] = $id;
        $this->db->prepare('UPDATE sop_signoffs SET ' . $sets . ' WHERE id=?')->execute($params);
        // If linked to matrix and completed, sync matrix
        if ($to === 'completed' && !empty($d['matrix_id'])) {
            $this->db->prepare(
                "UPDATE training_matrix SET status='completed', completed_date=COALESCE(completed_date, CURDATE()) WHERE id=? AND status<>'void'"
            )->execute([(int)$d['matrix_id']]);
        }
    }

    public function createRecord(array $d, int $by): int
    {
        $siteId = !empty($d['site_id']) ? (int)$d['site_id'] : null;
        if ($siteId === null && !empty($d['matrix_id'])) {
            $mx = $this->find('training_matrix', (int)$d['matrix_id']);
            $siteId = !empty($mx['site_id']) ? (int)$mx['site_id'] : null;
        }
        $s = $this->db->prepare(
            'INSERT INTO training_records (user_id,matrix_id,site_id,training_title,training_date,trainer_name,training_type,certificate_file,signature,next_review_date,status,created_by)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $s->execute([
            $d['user_id'], $d['matrix_id'] ?: null, $siteId, $d['training_title'], $d['training_date'],
            $d['trainer_name'] ?: null, $d['training_type'], $d['certificate_file'] ?: null,
            $d['signature'] ?: null, $d['next_review_date'] ?: null, $d['status'], $by,
        ]);
        $id = (int)$this->db->lastInsertId();
        if (!empty($d['matrix_id']) && ($d['status'] ?? '') === 'completed') {
            $this->db->prepare(
                "UPDATE training_matrix SET status='completed', completed_date=COALESCE(?, completed_date, CURDATE()) WHERE id=? AND status<>'void'"
            )->execute([$d['training_date'] ?: null, (int)$d['matrix_id']]);
        }
        return $id;
    }

    public function updateRecord(int $id, array $d): void
    {
        $s = $this->db->prepare(
            'UPDATE training_records SET user_id=?,matrix_id=?,site_id=?,training_title=?,training_date=?,trainer_name=?,training_type=?,certificate_file=?,signature=?,next_review_date=?,status=? WHERE id=?'
        );
        $s->execute([
            $d['user_id'], $d['matrix_id'] ?: null, !empty($d['site_id']) ? (int)$d['site_id'] : null,
            $d['training_title'], $d['training_date'],
            $d['trainer_name'] ?: null, $d['training_type'], $d['certificate_file'] ?: null,
            $d['signature'] ?: null, $d['next_review_date'] ?: null, $d['status'], $id,
        ]);
        if (!empty($d['matrix_id']) && ($d['status'] ?? '') === 'completed') {
            $this->db->prepare(
                "UPDATE training_matrix SET status='completed', completed_date=COALESCE(?, completed_date, CURDATE()) WHERE id=? AND status<>'void'"
            )->execute([$d['training_date'] ?: null, (int)$d['matrix_id']]);
        }
    }

    /** Soft-void only — never hard delete GDP training evidence. */
    public function voidRecord(string $table, int $id, string $reason): array
    {
        $map = [
            'training_matrix' => ['Training Matrix', 'training_matrix', 'training_title'],
            'sop_signoffs' => ['SOP Read & Sign', 'sop_signoff', 'sop_number'],
            'training_records' => ['Training Records', 'training_record', 'training_title'],
            'training_requirements' => ['Training Requirements', 'training_requirement', 'code'],
            'training_role_site_rules' => ['Training Role×Site Rules', 'training_role_site_rule', 'id'],
        ];
        if (!isset($map[$table])) {
            return ['ok' => false, 'message' => 'Invalid table.'];
        }
        [$module, $type, $refCol] = $map[$table];
        $row = $this->find($table, $id);
        $ref = $row[$refCol] ?? (string)$id;
        return SoftLifecycle::void($table, $id, $reason, $module, $type, (string)$ref);
    }

    public function delete(string $table, int $id): void
    {
        // Hard delete disabled — callers should use voidRecord
        throw new \RuntimeException('Hard delete disabled for training modules. Use void with reason.');
    }

    public function kpis(): array
    {
        $tm = \App\Helpers\Auth::siteScopeSql('site_id');
        $tr = \App\Helpers\Auth::siteScopeSql('site_id');
        $ss = \App\Helpers\Auth::siteScopeSql('COALESCE((SELECT s.site_id FROM sops s WHERE s.id=sop_signoffs.sop_id),(SELECT tm.site_id FROM training_matrix tm WHERE tm.id=sop_signoffs.matrix_id))');
        $q = function (string $sql, array $params): int {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return (int)$stmt->fetchColumn();
        };
        return [
            'matrix_overdue' => $q(
                "SELECT COUNT(*) FROM training_matrix WHERE due_date<CURDATE() AND status NOT IN ('completed','not_applicable','void') AND {$tm['sql']}",
                $tm['params']
            ),
            'signoff_overdue' => $q(
                "SELECT COUNT(*) FROM sop_signoffs WHERE due_date<CURDATE() AND status='pending' AND {$ss['sql']}",
                $ss['params']
            ),
            'records' => $q(
                "SELECT COUNT(*) FROM training_records WHERE status<>'void' AND {$tr['sql']}",
                $tr['params']
            ),
            'cert_expiring' => $q(
                "SELECT COUNT(*) FROM training_matrix WHERE certificate_expiry IS NOT NULL AND certificate_expiry<=DATE_ADD(CURDATE(),INTERVAL 60 DAY) AND status<>'void' AND {$tm['sql']}",
                $tm['params']
            ),
        ];
    }

    private function sopSnapshot(int $id): ?array
    {
        $s = $this->db->prepare('SELECT sop_number,title,version,content_hash,requires_full_esign FROM sops WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    /** @return list<string> */
    public function allowedNextMatrixStatuses(string $from, ?array $row = null): array
    {
        $next = self::MATRIX_TRANSITIONS[$from] ?? [];
        if ($row && ($row['requirement_type'] ?? '') === 'sop' && !empty($row['id'])
            && $this->hasPendingSignoffForMatrix((int)$row['id'])) {
            $next = array_values(array_filter($next, static fn ($s) => $s !== 'completed'));
        }
        return $next;
    }

    public function isAllowedMatrixStatusChange(string $from, string $to, ?array $row = null): bool
    {
        if ($from === $to) {
            return true;
        }
        return in_array($to, $this->allowedNextMatrixStatuses($from, $row), true);
    }

    /**
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceMatrixStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find('training_matrix', $id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Training matrix row not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['completed', 'not_applicable', 'void'], true)) {
            return ['ok' => false, 'message' => "Matrix is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        $allowed = $this->allowedNextMatrixStatuses($from, $row);
        if (!in_array($to, $allowed, true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }
        if ($to === 'completed') {
            if (($row['requirement_type'] ?? '') === 'sop' && $this->hasPendingSignoffForMatrix($id)) {
                return ['ok' => false, 'message' => 'Complete SOP Read & Sign (e-sign) before marking the matrix requirement completed.', 'from' => $from, 'to' => $to];
            }
            if (empty($row['user_id']) || trim((string)($row['training_title'] ?? '')) === '') {
                return ['ok' => false, 'message' => 'Staff and training title are required before completing.', 'from' => $from, 'to' => $to];
            }
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($to === 'completed') {
            $sets[] = 'completed_date=COALESCE(completed_date, CURDATE())';
        }
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'training_matrix' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE training_matrix SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        if ($to === 'completed') {
            $this->markMatrixComplete($id, array_merge($row, ['status' => 'completed']));
        }

        return [
            'ok' => true,
            'message' => 'Matrix status advanced from ' . $from . ' to ' . $to . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    /** @return list<string> */
    public function allowedNextRecordStatuses(string $from, ?array $row = null): array
    {
        return self::RECORD_TRANSITIONS[$from] ?? [];
    }

    public function isAllowedRecordStatusChange(string $from, string $to, ?array $row = null): bool
    {
        if ($from === $to) {
            return true;
        }
        return in_array($to, $this->allowedNextRecordStatuses($from, $row), true);
    }

    /**
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceRecordStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find('training_records', $id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Training record not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['completed', 'void'], true)) {
            return ['ok' => false, 'message' => "Record is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        $allowed = $this->allowedNextRecordStatuses($from, $row);
        if (!in_array($to, $allowed, true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }
        if ($to === 'completed') {
            if (empty($row['user_id']) || empty($row['training_date']) || trim((string)($row['training_title'] ?? '')) === '') {
                return ['ok' => false, 'message' => 'Staff, title and training date are required before completing.', 'from' => $from, 'to' => $to];
            }
        }

        $sets = ['status=?'];
        $params = [$to];
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'training_records' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE training_records SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        if ($to === 'completed' && !empty($row['matrix_id'])) {
            $this->db->prepare(
                "UPDATE training_matrix SET status='completed', completed_date=COALESCE(?, completed_date, CURDATE()) WHERE id=? AND status<>'void'"
            )->execute([$row['training_date'] ?: null, (int)$row['matrix_id']]);
        }

        return [
            'ok' => true,
            'message' => 'Record status advanced from ' . $from . ' to ' . $to . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    /** @return list<string> */
    public function allowedNextRequirementStatuses(string $from, ?array $row = null): array
    {
        return self::REQUIREMENT_TRANSITIONS[$from] ?? [];
    }

    public function isAllowedRequirementStatusChange(string $from, string $to, ?array $row = null): bool
    {
        if ($from === $to) {
            return true;
        }
        return in_array($to, $this->allowedNextRequirementStatuses($from, $row), true);
    }

    /**
     * Catalog active↔inactive. Void via SoftLifecycle. Does not touch Matrix/Record/Signoff.
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceRequirementStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find('training_requirements', $id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Training requirement not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if ($from === 'void') {
            return ['ok' => false, 'message' => 'Requirement is void; status cannot advance.', 'from' => $from, 'to' => null];
        }
        if (!in_array($to, $this->allowedNextRequirementStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        $sets = ['status=?'];
        $params = [$to];
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'training_requirements' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE training_requirements SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Requirement status updated to ' . (self::REQUIREMENT_STATUSES[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    /** @return list<string> */
    public function allowedNextSignoffStatuses(string $from, ?array $row = null): array
    {
        return self::SIGNOFF_TRANSITIONS[$from] ?? [];
    }

    public function isAllowedSignoffStatusChange(string $from, string $to, ?array $row = null): bool
    {
        if ($from === $to) {
            return true;
        }
        return in_array($to, $this->allowedNextSignoffStatuses($from, $row), true);
    }

    /**
     * pending→completed (caller must enforce e-sign); overdue↔pending. Void via SoftLifecycle.
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceSignoffStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find('sop_signoffs', $id);
        if (!$row) {
            return ['ok' => false, 'message' => 'SOP signoff not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['completed', 'void'], true)) {
            return ['ok' => false, 'message' => "Signoff is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        if (!in_array($to, $this->allowedNextSignoffStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }
        if ($to === 'completed') {
            $sop = $this->sopSnapshot((int)($row['sop_id'] ?? 0));
            $requiresFull = !empty($sop['requires_full_esign']);
            $ackOk = !empty($row['acknowledge_confirmed']) && trim((string)($row['name_stamp'] ?? '')) !== '';
            if ($requiresFull || ($row['ack_mode'] ?? '') === 'full_esign') {
                if (empty($row['signature_id'])) {
                    return ['ok' => false, 'message' => 'Critical SOP requires Signature Profile + e-sign via the signoff form.', 'from' => $from, 'to' => $to];
                }
                if (empty($extra['esign_ok'])) {
                    return ['ok' => false, 'message' => 'Electronic signature required to complete SOP signoff.', 'from' => $from, 'to' => $to];
                }
            } elseif (!$ackOk && empty($extra['esign_ok'])) {
                return ['ok' => false, 'message' => 'Complete via signoff form: tick “I have read and understood”, name stamp + password.', 'from' => $from, 'to' => $to];
            }
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($to === 'completed') {
            $sets[] = 'read_date=COALESCE(read_date, CURDATE())';
            if (!empty($extra['electronic_signature'])) {
                $sets[] = 'electronic_signature=?';
                $params[] = $extra['electronic_signature'];
            }
            if (!empty($extra['signature_id'])) {
                $sets[] = 'signature_id=?';
                $params[] = (int)$extra['signature_id'];
            }
        }
        if ($this->tableHasColumn('sop_signoffs', 'status_changed_at')) {
            $sets[] = 'status_changed_at=NOW()';
        }
        $params[] = $id;
        $this->db->prepare('UPDATE sop_signoffs SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        if ($to === 'completed' && !empty($row['matrix_id'])) {
            $this->db->prepare(
                "UPDATE training_matrix SET status='completed', completed_date=COALESCE(completed_date, CURDATE()) WHERE id=? AND status<>'void'"
            )->execute([(int)$row['matrix_id']]);
        }

        return [
            'ok' => true,
            'message' => 'Signoff status advanced from ' . $from . ' to ' . $to . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    /** @return list<string> */
    public function allowedNextRuleStatuses(string $from, ?array $row = null): array
    {
        return self::RULE_TRANSITIONS[$from] ?? [];
    }

    public function isAllowedRuleStatusChange(string $from, string $to, ?array $row = null): bool
    {
        if ($from === $to) {
            return true;
        }
        return in_array($to, $this->allowedNextRuleStatuses($from, $row), true);
    }

    /**
     * active↔inactive. Void via SoftLifecycle.
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceRuleStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find('training_role_site_rules', $id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Role×site rule not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if ($from === 'void') {
            return ['ok' => false, 'message' => 'Rule is void; status cannot advance.', 'from' => $from, 'to' => null];
        }
        if (!in_array($to, $this->allowedNextRuleStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($this->tableHasColumn('training_role_site_rules', 'status_changed_at')) {
            $sets[] = 'status_changed_at=NOW()';
        }
        $params[] = $id;
        $this->db->prepare('UPDATE training_role_site_rules SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Rule status updated to ' . (self::RULE_STATUSES[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    private function tableHasColumn(string $table, string $column): bool
    {
        try {
            $s = $this->db->prepare(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?"
            );
            $s->execute([$table, $column]);
            return (int)$s->fetchColumn() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
