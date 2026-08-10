<?php
namespace App\Models;

use App\Core\Model;

/**
 * Sop - GDP SOP Master: central controlled SOP library with version control
 * Spec: 07-gdp-compliance.md §7.1
 */
class Sop extends Model
{
    public const STATUSES = [
        'draft'        => 'Draft',
        'under_review' => 'Under Review',
        'approved'     => 'Approved',
        'effective'    => 'Effective',
        'superseded'   => 'Superseded',
        'obsolete'     => 'Obsolete / Archived',
        'void'         => 'Void',
    ];

    /** Forward path only. Void via SoftLifecycle. Issue-new-version supersedes outside this map. */
    public const TRANSITIONS = [
        'draft'        => ['under_review'],
        'under_review' => ['approved'],
        'approved'     => ['effective'],
        'effective'    => ['superseded', 'obsolete'],
        'superseded'   => ['obsolete'],
    ];

    public const CHANGE_SCOPES = [
        'version_only' => 'Version only',
        'bundle' => 'Bundle / multi-SOP',
    ];

    public const CREATE_STATUSES = [
        'draft'        => 'Draft',
        'under_review' => 'Under Review',
    ];

    private function buildWhere(array $filters): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['q'])) {
            $like = "%{$filters['q']}%";
            $where[] = "(s.sop_number LIKE ? OR s.title LIKE ? OR s.applicable_site LIKE ? OR sp.site_name LIKE ?)";
            $params = array_merge($params, [$like, $like, $like, $like]);
        }
        if (!empty($filters['status']) && isset(self::STATUSES[$filters['status']])) {
            $where[] = "s.status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['site_id'])) {
            $where[] = 's.site_id=?';
            $params[] = (int)$filters['site_id'];
        } elseif (!empty($filters['site'])) {
            // Legacy free-text filter (Both/All still match text column)
            $where[] = "(s.applicable_site = ? OR s.applicable_site = 'Both' OR s.applicable_site = 'All')";
            $params[] = $filters['site'];
        }
        $scope = \App\Helpers\Auth::siteScopeSql('s.site_id');
        $where[] = $scope['sql'];
        $params = array_merge($params, $scope['params']);

        return [$where, $params];
    }

    private const BASE_SELECT = "SELECT s.*, u1.name AS approved_by_name, u2.name AS created_by_name, ss.sop_number AS superseded_by_number, ss.title AS superseded_by_title, sp.site_name
         FROM sops s
         LEFT JOIN users u1 ON u1.id = s.approved_by
         LEFT JOIN users u2 ON u2.id = s.created_by
         LEFT JOIN sops ss ON ss.id = s.superseded_by_id
         LEFT JOIN site_profiles sp ON sp.id = s.site_id";

    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);

        $cnt = $this->db->prepare("SELECT COUNT(*) FROM sops s LEFT JOIN site_profiles sp ON sp.id = s.site_id {$wsql}");
        $cnt->execute($params);
        $total = (int)$cnt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->db->prepare(self::BASE_SELECT . " {$wsql} ORDER BY s.effective_date DESC, s.id DESC LIMIT {$perPage} OFFSET {$offset}");
        $stmt->execute($params);

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function exportRows(array $filters): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);
        $stmt = $this->db->prepare(self::BASE_SELECT . " {$wsql} ORDER BY s.effective_date DESC");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM sops WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findForView(int $id): ?array
    {
        $stmt = $this->db->prepare(self::BASE_SELECT . " WHERE s.id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function sites(): array
    {
        try {
            return $this->db->query('SELECT id, site_name FROM site_profiles ORDER BY site_name')->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function allSopsForSupersede(int $excludeId = 0): array
    {
        if ($excludeId) {
            $stmt = $this->db->prepare("SELECT id, sop_number, title, version FROM sops WHERE id != ? ORDER BY sop_number, version DESC");
            $stmt->execute([$excludeId]);
        } else {
            $stmt = $this->db->query("SELECT id, sop_number, title, version FROM sops ORDER BY sop_number, version DESC");
        }
        return $stmt->fetchAll();
    }

    public function findByNumberVersion(string $sopNumber, string $version): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM sops WHERE sop_number=? AND version=? LIMIT 1');
        $stmt->execute([$sopNumber, $version]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Historic bulk import — does NOT call issueNewVersion (no re-sign queue).
     * Default: force status=superseded. Optional allowLiveCurrent permits one live
     * row per sop_number when CSV status is approved/effective.
     *
     * @param list<array<string,string>> $rows
     * @return array{ok:bool,created:int,skipped:int,linked:int,errors:list<string>,preview?:list<array>}
     */
    public function importHistoric(array $rows, int $by, bool $dryRun = false, bool $allowLiveCurrent = false): array
    {
        $errors = [];
        $normalized = [];
        foreach ($rows as $i => $raw) {
            $line = $i + 2; // header = line 1
            $num = trim((string)($raw['sop_number'] ?? ''));
            $title = trim((string)($raw['title'] ?? ''));
            $ver = trim((string)($raw['version'] ?? ''));
            if ($num === '' || $title === '' || $ver === '') {
                $errors[] = "Line {$line}: sop_number, title, and version are required.";
                continue;
            }
            $statusIn = strtolower(trim((string)($raw['status'] ?? 'superseded')));
            if ($statusIn === '' || $statusIn === 'obsolete') {
                $statusIn = 'superseded';
            }
            if (!isset(self::STATUSES[$statusIn])) {
                $errors[] = "Line {$line}: invalid status '{$statusIn}'.";
                continue;
            }
            if (!$allowLiveCurrent || !in_array($statusIn, ['approved', 'effective'], true)) {
                $statusIn = 'superseded';
            }
            $siteId = trim((string)($raw['site_id'] ?? ''));
            if ($siteId !== '' && !ctype_digit($siteId)) {
                $errors[] = "Line {$line}: site_id must be numeric or blank.";
                continue;
            }
            $normalized[] = [
                'line' => $line,
                'sop_number' => $num,
                'title' => $title,
                'version' => $ver,
                'effective_date' => trim((string)($raw['effective_date'] ?? '')),
                'review_date' => trim((string)($raw['review_date'] ?? '')),
                'author' => trim((string)($raw['author'] ?? '')),
                'status' => $statusIn,
                'supersedes_version' => trim((string)($raw['supersedes_version'] ?? '')),
                'change_history' => trim((string)($raw['change_history'] ?? '')),
                'site_id' => $siteId,
                'applicable_site' => trim((string)($raw['applicable_site'] ?? '')),
                'applicable_roles' => trim((string)($raw['applicable_roles'] ?? '')),
            ];
        }

        if ($errors) {
            return ['ok' => false, 'created' => 0, 'skipped' => 0, 'linked' => 0, 'errors' => $errors];
        }

        usort($normalized, static function (array $a, array $b): int {
            $c = strcasecmp($a['sop_number'], $b['sop_number']);
            if ($c !== 0) {
                return $c;
            }
            return version_compare($a['version'], $b['version']);
        });

        // At most one live current per sop_number when allowLiveCurrent
        if ($allowLiveCurrent) {
            $byNum = [];
            foreach ($normalized as $idx => $r) {
                $byNum[$r['sop_number']][] = $idx;
            }
            foreach ($byNum as $idxs) {
                $liveIdxs = [];
                foreach ($idxs as $idx) {
                    if (in_array($normalized[$idx]['status'], ['approved', 'effective'], true)) {
                        $liveIdxs[] = $idx;
                    }
                }
                if (count($liveIdxs) > 1) {
                    // Keep only the highest version as live; demote others
                    $keep = end($liveIdxs);
                    foreach ($liveIdxs as $idx) {
                        if ($idx !== $keep) {
                            $normalized[$idx]['status'] = 'superseded';
                        }
                    }
                }
            }
        }

        if ($dryRun) {
            $preview = [];
            foreach ($normalized as $r) {
                $exists = $this->findByNumberVersion($r['sop_number'], $r['version']);
                $preview[] = [
                    'line' => $r['line'],
                    'sop_number' => $r['sop_number'],
                    'version' => $r['version'],
                    'title' => $r['title'],
                    'status' => $r['status'],
                    'action' => $exists ? 'skip (exists)' : 'create',
                ];
            }
            return ['ok' => true, 'created' => 0, 'skipped' => 0, 'linked' => 0, 'errors' => [], 'preview' => $preview];
        }

        $created = 0;
        $skipped = 0;
        $idByKey = []; // sop_number|version => id

        foreach ($normalized as $r) {
            $key = $r['sop_number'] . '|' . $r['version'];
            $existing = $this->findByNumberVersion($r['sop_number'], $r['version']);
            if ($existing) {
                $idByKey[$key] = (int)$existing['id'];
                $skipped++;
                continue;
            }
            $history = $r['change_history'];
            if ($history === '') {
                $history = date('Y-m-d') . ' — Historic import (status=' . $r['status'] . ')';
            } elseif (stripos($history, 'historic import') === false) {
                $history .= "\n" . date('Y-m-d') . ' — Historic import';
            }
            $id = $this->create([
                'sop_number' => $r['sop_number'],
                'title' => $r['title'],
                'version' => $r['version'],
                'effective_date' => $r['effective_date'],
                'review_date' => $r['review_date'],
                'author' => $r['author'],
                'approved_by' => null,
                'applicable_site' => $r['applicable_site'],
                'site_id' => $r['site_id'],
                'applicable_roles' => $r['applicable_roles'],
                'file_path' => null,
                'superseded_by_id' => null,
                'supersedes_id' => null,
                'change_history' => $history,
                'status' => $r['status'],
            ], $by);
            $idByKey[$key] = $id;
            $created++;
        }

        // Resolve version chains within import + existing rows
        $linked = 0;
        foreach ($normalized as $r) {
            $key = $r['sop_number'] . '|' . $r['version'];
            $id = $idByKey[$key] ?? null;
            if (!$id) {
                continue;
            }

            $supersedesId = null;
            if ($r['supersedes_version'] !== '') {
                $prevKey = $r['sop_number'] . '|' . $r['supersedes_version'];
                if (isset($idByKey[$prevKey])) {
                    $supersedesId = $idByKey[$prevKey];
                } else {
                    $prev = $this->findByNumberVersion($r['sop_number'], $r['supersedes_version']);
                    $supersedesId = $prev ? (int)$prev['id'] : null;
                }
            } else {
                $bestVer = null;
                $bestId = null;
                foreach ($idByKey as $k => $candId) {
                    [$n, $v] = explode('|', $k, 2);
                    if ($n === $r['sop_number'] && version_compare($v, $r['version']) < 0) {
                        if ($bestVer === null || version_compare($v, $bestVer) > 0) {
                            $bestVer = $v;
                            $bestId = $candId;
                        }
                    }
                }
                $supersedesId = $bestId;
            }

            if (!$supersedesId) {
                continue;
            }

            $this->db->prepare('UPDATE sops SET supersedes_id=? WHERE id=?')->execute([$supersedesId, $id]);
            $prevRow = $this->find($supersedesId);
            $prevStatus = (string)($prevRow['status'] ?? '');
            $newIsLive = in_array($r['status'], ['approved', 'effective'], true);
            $prevIsLive = in_array($prevStatus, ['approved', 'effective'], true);
            // Never demote an existing live SOP when importing historic (superseded) rows beneath it.
            if ($prevStatus !== 'void' && (!$prevIsLive || $newIsLive)) {
                $this->db->prepare("UPDATE sops SET superseded_by_id=?, status='superseded' WHERE id=?")
                    ->execute([$id, $supersedesId]);
            } elseif (!$prevIsLive && $prevStatus !== 'void') {
                $this->db->prepare('UPDATE sops SET superseded_by_id=? WHERE id=?')
                    ->execute([$id, $supersedesId]);
            }
            $linked++;
        }

        return ['ok' => true, 'created' => $created, 'skipped' => $skipped, 'linked' => $linked, 'errors' => []];
    }

    public function computeContentHash(array $d): string
    {
        $fileHash = '';
        $path = (string)($d['file_path'] ?? '');
        if ($path !== '') {
            $full = dirname(__DIR__, 2) . '/' . ltrim($path, '/');
            if (is_file($full)) {
                $fileHash = hash_file('sha256', $full) ?: '';
            }
        }
        return hash('sha256', implode('|', [
            (string)($d['sop_number'] ?? ''),
            (string)($d['version'] ?? ''),
            (string)($d['title'] ?? ''),
            $path,
            $fileHash,
            (string)($d['effective_date'] ?? ''),
            (string)($d['change_history'] ?? ''),
        ]));
    }

    public function create(array $d, int $createdBy): int
    {
        $hash = $this->computeContentHash($d);
        $stmt = $this->db->prepare(
            "INSERT INTO sops
                (sop_number, title, version, effective_date, review_date, author, approved_by, applicable_site, site_id, applicable_roles, file_path, content_hash, superseded_by_id, supersedes_id, change_history, why_change, what_changed, who_affected, change_scope, training_impact, linked_change_control_id, status, requires_full_esign, created_by)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
        );
        $stmt->execute([
            $d['sop_number'],
            $d['title'],
            $d['version'],
            $d['effective_date'] ?: null,
            $d['review_date'] ?: null,
            $d['author'] ?: null,
            $d['approved_by'] ?: null,
            $d['applicable_site'] ?: null,
            !empty($d['site_id']) ? (int)$d['site_id'] : null,
            $d['applicable_roles'] ?: null,
            $d['file_path'] ?: null,
            $hash,
            $d['superseded_by_id'] ?: null,
            $d['supersedes_id'] ?? null,
            $d['change_history'] ?: null,
            $d['why_change'] ?? null,
            $d['what_changed'] ?? null,
            $d['who_affected'] ?? null,
            !empty($d['change_scope']) && isset(self::CHANGE_SCOPES[$d['change_scope']]) ? $d['change_scope'] : null,
            $d['training_impact'] ?? null,
            !empty($d['linked_change_control_id']) ? (int)$d['linked_change_control_id'] : null,
            $d['status'],
            !empty($d['requires_full_esign']) ? 1 : 0,
            $createdBy,
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $hash = $this->computeContentHash($d);
        $stmt = $this->db->prepare(
            "UPDATE sops SET
                sop_number=?, title=?, version=?, effective_date=?, review_date=?, author=?, approved_by=?, applicable_site=?, site_id=?, applicable_roles=?, file_path=?, content_hash=?, superseded_by_id=?, supersedes_id=?, change_history=?, why_change=?, what_changed=?, who_affected=?, change_scope=?, training_impact=?, linked_change_control_id=?, status=?, requires_full_esign=?
             WHERE id=?"
        );
        $stmt->execute([
            $d['sop_number'],
            $d['title'],
            $d['version'],
            $d['effective_date'] ?: null,
            $d['review_date'] ?: null,
            $d['author'] ?: null,
            $d['approved_by'] ?: null,
            $d['applicable_site'] ?: null,
            !empty($d['site_id']) ? (int)$d['site_id'] : null,
            $d['applicable_roles'] ?: null,
            $d['file_path'] ?: null,
            $hash,
            $d['superseded_by_id'] ?: null,
            $d['supersedes_id'] ?? null,
            $d['change_history'] ?: null,
            $d['why_change'] ?? null,
            $d['what_changed'] ?? null,
            $d['who_affected'] ?? null,
            !empty($d['change_scope']) && isset(self::CHANGE_SCOPES[$d['change_scope']]) ? $d['change_scope'] : null,
            $d['training_impact'] ?? null,
            !empty($d['linked_change_control_id']) ? (int)$d['linked_change_control_id'] : null,
            $d['status'],
            !empty($d['requires_full_esign']) ? 1 : 0,
            $id,
        ]);
    }

    /**
     * Issue a new version: create draft, point old → superseded_by new, new.supersedes = old.
     * Creates pending SOP signoffs for users who previously signed the superseded version.
     */
    public function issueNewVersion(int $sourceId, string $newVersion, string $changeNote, int $by): array
    {
        $src = $this->find($sourceId);
        if (!$src) {
            return ['ok' => false, 'message' => 'Source SOP not found.', 'id' => 0];
        }
        if (in_array($src['status'], ['superseded', 'obsolete', 'void'], true)) {
            return ['ok' => false, 'message' => 'Cannot version a superseded/obsolete/void SOP.', 'id' => 0];
        }
        $newVersion = trim($newVersion);
        if ($newVersion === '' || $newVersion === $src['version']) {
            return ['ok' => false, 'message' => 'New version number must differ from current.', 'id' => 0];
        }

        $payload = $src;
        $payload['version'] = $newVersion;
        $payload['status'] = 'draft';
        $payload['superseded_by_id'] = null;
        $payload['supersedes_id'] = $sourceId;
        $payload['effective_date'] = date('Y-m-d');
        $payload['review_date'] = date('Y-m-d', strtotime('+1 year'));
        $payload['change_history'] = trim(
            ($src['change_history'] ? $src['change_history'] . "\n" : '')
            . date('Y-m-d') . " — Issued v{$newVersion} from v{$src['version']}: " . ($changeNote ?: 'New controlled version')
        );

        $newId = $this->create($payload, $by);
        $this->db->prepare(
            "UPDATE sops SET status='superseded', superseded_by_id=? WHERE id=?"
        )->execute([$newId, $sourceId]);

        // Pending re-sign for users who completed prior version
        $users = $this->db->prepare(
            "SELECT DISTINCT user_id FROM sop_signoffs WHERE sop_id=? AND status='completed'"
        );
        $users->execute([$sourceId]);
        $ins = $this->db->prepare(
            'INSERT INTO sop_signoffs (user_id,sop_id,sop_number,sop_version,sop_title,sop_content_hash,due_date,status,created_by)
             VALUES (?,?,?,?,?,?,?,?,?)'
        );
        $newRow = $this->find($newId);
        $due = date('Y-m-d', strtotime('+14 days'));
        $n = 0;
        foreach ($users->fetchAll() as $u) {
            $ins->execute([
                $u['user_id'], $newId,
                $newRow['sop_number'] ?? $src['sop_number'],
                $newVersion,
                $newRow['title'] ?? $src['title'],
                $newRow['content_hash'] ?? null,
                $due, 'pending', $by,
            ]);
            $n++;
        }

        return ['ok' => true, 'message' => "Issued v{$newVersion}; {$n} re-sign task(s) queued.", 'id' => $newId];
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for SOPs. Use SoftLifecycle::void() with a mandatory reason.');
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
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $sop = $this->find($id);
        if (!$sop) {
            return ['ok' => false, 'message' => 'SOP not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$sop['status'];
        if (in_array($from, ['obsolete', 'void'], true)) {
            return ['ok' => false, 'message' => "SOP is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        $allowed = $this->allowedNextStatuses($from, $sop);
        if (!in_array($to, $allowed, true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        if (in_array($to, ['approved', 'effective'], true) && trim((string)($sop['title'] ?? '')) === '') {
            return ['ok' => false, 'message' => 'Title is required before approval/effective.', 'from' => $from, 'to' => $to];
        }
        if ($to === 'superseded') {
            $sid = (int)($extra['superseded_by_id'] ?? $sop['superseded_by_id'] ?? 0);
            if ($sid <= 0) {
                return ['ok' => false, 'message' => 'Select the superseding SOP before marking superseded (or use Issue new version).', 'from' => $from, 'to' => $to];
            }
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($to === 'approved' && $by > 0 && empty($sop['approved_by'])) {
            $sets[] = 'approved_by=?';
            $params[] = $by;
        }
        if ($to === 'effective') {
            $eff = trim((string)($extra['effective_date'] ?? $sop['effective_date'] ?? ''));
            if ($eff === '') {
                $eff = date('Y-m-d');
            }
            $sets[] = 'effective_date=?';
            $params[] = $eff;
        }
        if ($to === 'superseded') {
            $sets[] = 'superseded_by_id=?';
            $params[] = (int)($extra['superseded_by_id'] ?? $sop['superseded_by_id']);
        }
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sops' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE sops SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status updated to ' . (self::STATUSES[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    public function kpis(): array
    {
        $scope = \App\Helpers\Auth::siteScopeSql('site_id');
        $run = function (string $extra) use ($scope): int {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM sops WHERE {$extra} AND {$scope['sql']}");
            $stmt->execute($scope['params']);
            return (int)$stmt->fetchColumn();
        };

        return [
            'total'        => $run('1=1'),
            'effective'    => $run("status = 'effective'"),
            'under_review' => $run("status = 'under_review'"),
            'review_due'   => 0,
            'draft'        => $run("status = 'draft'"),
        ];
    }

    public function reviewDueCount(): int
    {
        $soon = date('Y-m-d', strtotime('+30 days'));
        $scope = \App\Helpers\Auth::siteScopeSql('site_id');
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM sops WHERE review_date <= ? AND status = 'effective' AND {$scope['sql']}"
        );
        $stmt->execute(array_merge([$soon], $scope['params']));
        return (int)$stmt->fetchColumn();
    }
}
