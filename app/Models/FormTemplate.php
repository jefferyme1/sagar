<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Forms & Templates — controlled GDP form catalogue.
 * Forward path draft→…→superseded. Void via SoftLifecycle.
 */
class FormTemplate extends Model
{
    public const CATEGORIES = [
        'account_opening' => 'Account Opening',
        'supplier_customer_questionnaire' => 'Supplier / Customer Questionnaire',
        'technical_agreement' => 'Technical Agreement',
        'deviation' => 'Deviation',
        'capa' => 'CAPA',
        'change_control' => 'Change Control',
        'recall' => 'Recall',
        'returns' => 'Returns',
        'temperature' => 'Temperature',
        'cleaning' => 'Cleaning',
        'fire_safety' => 'Fire Safety',
        'pest_control' => 'Pest Control',
        'audit' => 'Audit',
        'consignment_note' => 'Consignment Note',
        'box_count' => 'Box Count',
        'ambient_only_goods' => 'Ambient-Only Goods',
        'fridge_goods' => 'Fridge Goods',
        'returns_checklist' => 'Returns Checklist',
        'cleaning_checklist' => 'Cleaning Checklist',
        'goods_receiving_checklist' => 'Goods Receiving Checklist',
        'other' => 'Other',
    ];

    public const MODULES = [
        'suppliers' => 'Suppliers',
        'customers' => 'Customers',
        'contracts' => 'Contracts / Technical Agreements',
        'deviations' => 'Deviations',
        'capas' => 'CAPA',
        'change_controls' => 'Change Control',
        'recalls' => 'Recalls',
        'returns' => 'Returns',
        'temperature_logs' => 'Temperature Logs',
        'premises_equipment' => 'Premises & Equipment',
        'audits' => 'Audits',
        'document_controls' => 'Document Control',
        'goods_receivings' => 'Goods Receiving',
        'consignment_documents' => 'Consignment Documents',
        'cleaning_logs' => 'Cleaning Logs',
        'other' => 'Other',
    ];

    public const STATUSES = [
        'draft' => 'Draft',
        'under_review' => 'Under Review',
        'approved' => 'Approved',
        'effective' => 'Effective',
        'superseded' => 'Superseded',
        'void' => 'Void',
    ];

    /** Forward path only. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'draft'        => ['under_review'],
        'under_review' => ['approved'],
        'approved'     => ['effective'],
        'effective'    => ['superseded'],
    ];

    public const CREATE_STATUSES = [
        'draft'        => 'Draft',
        'under_review' => 'Under Review',
    ];

    private const BASE_SELECT = "SELECT ft.*, dc.document_number AS linked_document_number, dc.title AS linked_document_title, u.name AS created_by_name, sp.site_name FROM forms_templates ft LEFT JOIN document_controls dc ON dc.id = ft.linked_document_id LEFT JOIN users u ON u.id = ft.created_by LEFT JOIN site_profiles sp ON sp.id = ft.site_id";

    private function buildWhere(array $filters): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['q'])) {
            $like = '%' . $filters['q'] . '%';
            $where[] = "(ft.form_number LIKE ? OR ft.template_code LIKE ? OR ft.form_name LIKE ? OR ft.notes LIKE ?)";
            array_push($params, $like, $like, $like, $like);
        }
        if (!empty($filters['category']) && isset(self::CATEGORIES[$filters['category']])) {
            $where[] = 'ft.category = ?';
            $params[] = $filters['category'];
        }
        if (!empty($filters['module']) && isset(self::MODULES[$filters['module']])) {
            $where[] = 'ft.applicable_module = ?';
            $params[] = $filters['module'];
        }
        if (!empty($filters['status']) && isset(self::STATUSES[$filters['status']])) {
            $where[] = 'ft.status = ?';
            $params[] = $filters['status'];
        } elseif (empty($filters['include_void'])) {
            $where[] = "ft.status <> 'void'";
        }
        if (!empty($filters['site_id'])) {
            $where[] = 'ft.site_id = ?';
            $params[] = (int)$filters['site_id'];
        }
        $scope = \App\Helpers\Auth::siteScopeSql('ft.site_id');
        $where[] = $scope['sql'];
        $params = array_merge($params, $scope['params']);
        return [$where, $params];
    }

    /** @return list<array{id:int,site_name:string}> */
    public function siteProfiles(): array
    {
        try {
            return $this->db->query("SELECT id, site_name FROM site_profiles WHERE status IN ('active','under_review') ORDER BY site_name")->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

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

    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);
        $cnt = $this->db->prepare("SELECT COUNT(*) FROM forms_templates ft {$wsql}");
        $cnt->execute($params);
        $total = (int)$cnt->fetchColumn();
        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->db->prepare(self::BASE_SELECT . " {$wsql} ORDER BY ft.category, ft.form_name LIMIT {$perPage} OFFSET {$offset}");
        $stmt->execute($params);
        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function exportRows(array $filters): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);
        $stmt = $this->db->prepare(self::BASE_SELECT . " {$wsql} ORDER BY ft.category, ft.form_name");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM forms_templates WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findForView(int $id): ?array
    {
        $stmt = $this->db->prepare(self::BASE_SELECT . ' WHERE ft.id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function linkedDocuments(): array
    {
        return $this->db->query("SELECT id, document_number, title, version FROM document_controls WHERE status NOT IN ('void') ORDER BY document_number")->fetchAll();
    }

    public function create(array $d, int $createdBy): int
    {
        $d = $this->applySiteId($d);
        $number = $this->nextFormNumber();
        $code = $this->normalizeTemplateCode($d['template_code'] ?? '', $number);
        $fieldsJson = $this->normalizeFieldsJson($d['template_fields_json'] ?? null);
        $stmt = $this->db->prepare("INSERT INTO forms_templates (form_number, template_code, form_name, category, version, applicable_module, file_path, linked_document_id, review_date, status, notes, template_fields_json, created_by, site_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([
            $number, $code, $d['form_name'], $d['category'], $d['version'], $d['applicable_module'],
            $d['file_path'] ?: null, $d['linked_document_id'] ?: null, $d['review_date'] ?: null,
            $d['status'], $d['notes'] ?: null, $fieldsJson, $createdBy, $d['site_id'],
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $d = $this->applySiteId($d);
        $row = $this->find($id);
        $code = $this->normalizeTemplateCode($d['template_code'] ?? '', (string)($row['form_number'] ?? ('FRM-' . $id)));
        $fieldsJson = $this->normalizeFieldsJson($d['template_fields_json'] ?? null);
        $stmt = $this->db->prepare("UPDATE forms_templates SET template_code=?, form_name=?, category=?, version=?, applicable_module=?, file_path=?, linked_document_id=?, review_date=?, status=?, notes=?, template_fields_json=?, site_id=? WHERE id=?");
        $stmt->execute([
            $code, $d['form_name'], $d['category'], $d['version'], $d['applicable_module'],
            $d['file_path'] ?: null, $d['linked_document_id'] ?: null, $d['review_date'] ?: null,
            $d['status'], $d['notes'] ?: null, $fieldsJson, $d['site_id'], $id,
        ]);
    }

    private function normalizeTemplateCode(string $code, string $fallback): ?string
    {
        $code = strtoupper(trim(preg_replace('/[^A-Za-z0-9\-_]/', '', $code) ?? ''));
        if ($code === '') {
            $code = strtoupper(preg_replace('/[^A-Za-z0-9\-_]/', '-', $fallback) ?? $fallback);
        }
        return $code !== '' ? substr($code, 0, 50) : null;
    }

    private function normalizeFieldsJson(?string $raw): ?string
    {
        $raw = trim((string)$raw);
        if ($raw === '') {
            return null;
        }
        $decoded = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \InvalidArgumentException('template_fields_json must be valid JSON.');
        }
        return json_encode($decoded, JSON_UNESCAPED_UNICODE);
    }

    /**
     * Issue a blank controlled copy: log row + stamped download filename.
     * @return array{ok:bool,message:string,issued_code?:string,filename?:string,file_path?:?string,issue_id?:int}
     */
    public function issueBlankCopy(int $id, int $by, string $notes = ''): array
    {
        $form = $this->find($id);
        if (!$form) {
            return ['ok' => false, 'message' => 'Form/template not found.'];
        }
        if (($form['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Cannot issue a blank copy of a void template.'];
        }
        if (!in_array(($form['status'] ?? ''), ['approved', 'effective'], true)) {
            return ['ok' => false, 'message' => 'Blank copies may only be issued from Approved or Effective templates.'];
        }

        $codeBase = trim((string)($form['template_code'] ?? '')) ?: (string)$form['form_number'];
        $codeBase = preg_replace('/[^A-Za-z0-9\-_]/', '-', $codeBase) ?: 'FRM';
        $stamp = date('Ymd');
        $issuedCode = $codeBase . '-' . $stamp . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
        $ext = 'pdf';
        if (!empty($form['file_path'])) {
            $ext = strtolower(pathinfo((string)$form['file_path'], PATHINFO_EXTENSION) ?: 'pdf');
        }
        $filename = $codeBase . '_' . $stamp . '.' . $ext;

        try {
            $stmt = $this->db->prepare(
                "INSERT INTO forms_template_issued_copies (form_template_id, issued_code, issued_filename, file_path, issued_by, notes, status) VALUES (?,?,?,?,?,?, 'active')"
            );
            $stmt->execute([
                $id,
                $issuedCode,
                $filename,
                $form['file_path'] ?: null,
                $by ?: null,
                $notes !== '' ? $notes : null,
            ]);
            $issueId = (int)$this->db->lastInsertId();
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Could not record issued copy: ' . $e->getMessage()];
        }

        return [
            'ok' => true,
            'message' => 'Blank copy issued.',
            'issued_code' => $issuedCode,
            'filename' => $filename,
            'file_path' => $form['file_path'] ?: null,
            'issue_id' => $issueId,
        ];
    }

    /** @return list<array> */
    public function issuedCopies(int $templateId, int $limit = 50): array
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT ic.*, u.name AS issued_by_name
                 FROM forms_template_issued_copies ic
                 LEFT JOIN users u ON u.id = ic.issued_by
                 WHERE ic.form_template_id = ? AND ic.status <> 'void'
                 ORDER BY ic.issued_at DESC LIMIT " . max(1, min(200, $limit))
            );
            $stmt->execute([$templateId]);
            return $stmt->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function void(int $id, string $reason): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Form/template not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Form/template is already void.'];
        }
        return SoftLifecycle::void(
            'forms_templates',
            $id,
            $reason,
            'Forms & Templates',
            'form_template',
            (string)($row['form_number'] ?? ('#' . $id))
        );
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for Forms & Templates. Use SoftLifecycle::void() with a mandatory reason.');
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
        $form = $this->find($id);
        if (!$form) {
            return ['ok' => false, 'message' => 'Form/template not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$form['status'];
        if (in_array($from, ['superseded', 'void'], true)) {
            return ['ok' => false, 'message' => "Form/template is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        $allowed = $this->allowedNextStatuses($from, $form);
        if (!in_array($to, $allowed, true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        if (in_array($to, ['approved', 'effective'], true) && trim((string)($form['form_name'] ?? '')) === '') {
            return ['ok' => false, 'message' => 'Form/template name is required before approval/effective.', 'from' => $from, 'to' => $to];
        }

        $sets = ['status=?'];
        $params = [$to];
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'forms_templates' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE forms_templates SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status updated to ' . (self::STATUSES[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    private function nextFormNumber(): string
    {
        $year = date('Y');
        $stmt = $this->db->prepare('SELECT form_number FROM forms_templates WHERE form_number LIKE ? ORDER BY id DESC LIMIT 1');
        $stmt->execute(["FRM-{$year}-%"]);
        $last = $stmt->fetchColumn();
        if ($last && preg_match('/FRM-\d{4}-(\d+)/', $last, $m)) {
            $next = (int)$m[1] + 1;
        } else {
            $next = (int)$this->db->query('SELECT COUNT(*) FROM forms_templates')->fetchColumn() + 1;
        }
        return sprintf('FRM-%s-%04d', $year, $next);
    }

    public function kpis(): array
    {
        return [
            'total' => (int)$this->db->query("SELECT COUNT(*) FROM forms_templates WHERE status<>'void'")->fetchColumn(),
            'effective' => (int)$this->db->query("SELECT COUNT(*) FROM forms_templates WHERE status = 'effective'")->fetchColumn(),
            'due_review' => (int)$this->db->query("SELECT COUNT(*) FROM forms_templates WHERE review_date IS NOT NULL AND review_date <= DATE_ADD(CURDATE(), INTERVAL 60 DAY) AND status IN ('approved','effective')")->fetchColumn(),
            'draft' => (int)$this->db->query("SELECT COUNT(*) FROM forms_templates WHERE status = 'draft'")->fetchColumn(),
        ];
    }
}
