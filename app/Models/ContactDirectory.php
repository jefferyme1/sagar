<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Contact directory search + global communication logs.
 * Comm log path: open→waiting_response→closed. Void via SoftLifecycle.
 */
class ContactDirectory extends Model
{
    public const METHODS = [
        'email' => 'Email',
        'phone' => 'Phone',
        'whatsapp' => 'WhatsApp',
        'portal' => 'Portal',
        'letter' => 'Letter',
        'meeting' => 'Meeting',
        'in_person' => 'In Person (legacy)',
        'other' => 'Other',
    ];

    public const REASONS = [
        'training' => 'Training',
        'retraining' => 'Retraining',
        'reminder' => 'Reminder',
        'ordering_goods' => 'Ordering goods',
        'recall' => 'Recall',
        'qualification' => 'Qualification',
        'complaint' => 'Complaint',
        'other' => 'Other',
    ];

    /** Methods that open an external compose link (still require summary logged). */
    public const LINK_METHODS = ['email', 'whatsapp'];

    public const COMM_STATUSES = [
        'open' => 'Open',
        'waiting_response' => 'Waiting Response',
        'closed' => 'Closed',
        'void' => 'Void',
    ];

    /** Forward path only. Closed is terminal for advances. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'open' => ['waiting_response'],
        'waiting_response' => ['closed'],
    ];

    public const CREATE_STATUSES = [
        'open' => 'Open',
    ];

    public function search(string $q=''): array
    {
        $like='%'.$q.'%'; $out=[];
        $sql="SELECT 'customer' type,id,customer_name name,main_contact_name contact,main_contact_phone phone,order_email email,accounts_email,quality_recall_email recall_email,website,customer_portal_link portal,emergency_contact_name emergency_contact,emergency_contact_phone emergency_phone,address,city,account_status status FROM customers";
        if($q){$sql.=" WHERE customer_name LIKE ? OR main_contact_name LIKE ? OR order_email LIKE ? OR accounts_email LIKE ? OR quality_recall_email LIKE ? OR city LIKE ?"; $s=$this->db->prepare($sql); $s->execute([$like,$like,$like,$like,$like,$like]);} else {$s=$this->db->query($sql.' ORDER BY customer_name LIMIT 50');}
        foreach($q?$s->fetchAll():$s->fetchAll() as $r){$out[]=$r;}
        $sql="SELECT 'supplier' type,id,company_name name,contact_name contact,phone,email,email accounts_email,responsible_person_email recall_email,website,NULL portal,emergency_contact_name emergency_contact,emergency_contact_phone emergency_phone,COALESCE(registered_address,address) address,city,status FROM suppliers";
        if($q){$s=$this->db->prepare($sql." WHERE company_name LIKE ? OR contact_name LIKE ? OR email LIKE ? OR responsible_person_email LIKE ? OR city LIKE ?"); $s->execute([$like,$like,$like,$like,$like]);} else {$s=$this->db->query($sql.' ORDER BY company_name LIMIT 50');}
        foreach($s->fetchAll() as $r){$out[]=$r;}
        try{
            $sql="SELECT 'contractor' type,id,contractor_name name,main_contact contact,phone,email,accounts_email,NULL recall_email,website,portal_link portal,NULL emergency_contact,emergency_phone,NULL address,NULL city,payment_status status FROM contractors";
            if($q){$s=$this->db->prepare($sql." WHERE contractor_name LIKE ? OR main_contact LIKE ? OR email LIKE ? OR service_type LIKE ?"); $s->execute([$like,$like,$like,$like]);} else {$s=$this->db->query($sql.' ORDER BY contractor_name LIMIT 50');}
            foreach($s->fetchAll() as $r){$out[]=$r;}
        }catch(\Exception $e){}
        try{
            $sql="SELECT 'staff' type,id,name,email,NULL phone,email accounts_email,NULL recall_email,NULL website,NULL portal,NULL emergency_contact,NULL emergency_phone,NULL address,NULL city,status,NULL contact FROM users";
            if($q){$s=$this->db->prepare($sql." WHERE name LIKE ? OR email LIKE ? OR role LIKE ?"); $s->execute([$like,$like,$like]);} else {$s=$this->db->query($sql.' ORDER BY name LIMIT 50');}
            foreach($s->fetchAll() as $r){$out[]=$r;}
        }catch(\Exception $e){}
        // Structured department contacts (Phase 1t) — one row per contact with party name
        try {
            $sql = "SELECT pc.party_type AS type, pc.party_id AS id,
                           COALESCE(c.customer_name, s.company_name, ct.contractor_name, CONCAT(pc.party_type,' #',pc.party_id)) AS name,
                           pc.contact_name AS contact, pc.phone, pc.email,
                           CASE WHEN pc.department='accounts' THEN pc.email ELSE NULL END AS accounts_email,
                           CASE WHEN pc.department='quality_recall' THEN pc.email ELSE NULL END AS recall_email,
                           NULL AS website, NULL AS portal,
                           CASE WHEN pc.department='emergency' THEN pc.contact_name ELSE NULL END AS emergency_contact,
                           CASE WHEN pc.department='emergency' THEN COALESCE(pc.phone,pc.mobile) ELSE NULL END AS emergency_phone,
                           NULL AS address, NULL AS city, pc.status,
                           CONCAT(pc.department, IF(pc.job_title IS NULL OR pc.job_title='', '', CONCAT(' · ', pc.job_title))) AS department_label
                    FROM party_contacts pc
                    LEFT JOIN customers c ON pc.party_type='customer' AND c.id=pc.party_id
                    LEFT JOIN suppliers s ON pc.party_type='supplier' AND s.id=pc.party_id
                    LEFT JOIN contractors ct ON pc.party_type='contractor' AND ct.id=pc.party_id
                    WHERE pc.status='active'";
            if ($q) {
                $s = $this->db->prepare($sql . " AND (pc.contact_name LIKE ? OR pc.email LIKE ? OR pc.phone LIKE ? OR pc.mobile LIKE ?
                    OR c.customer_name LIKE ? OR s.company_name LIKE ? OR ct.contractor_name LIKE ?)");
                $s->execute([$like, $like, $like, $like, $like, $like, $like]);
            } else {
                $s = $this->db->query($sql . ' ORDER BY name LIMIT 80');
            }
            foreach ($s->fetchAll() as $r) {
                $out[] = $r;
            }
        } catch (\Exception $e) {
        }
        return $out;
    }

    public function communications(array $filters=[]): array
    {
        $where=['1=1']; $p=[];
        if(!empty($filters['party_type'])){$where[]='party_type=?';$p[]=$filters['party_type'];}
        if(!empty($filters['q'])){$like='%'.$filters['q'].'%';$where[]='(party_name LIKE ? OR person_contacted LIKE ? OR subject LIKE ? OR summary LIKE ?)';array_push($p,$like,$like,$like,$like);}
        if(!empty($filters['status']) && isset(self::COMM_STATUSES[$filters['status']])){
            $where[]='cl.status=?';$p[]=$filters['status'];
        } elseif(empty($filters['include_void'])){
            $where[]="cl.status <> 'void'";
        }
        $s=$this->db->prepare('SELECT cl.*,u.name created_by_name FROM communication_logs cl LEFT JOIN users u ON u.id=cl.created_by WHERE '.implode(' AND ',$where).' ORDER BY cl.contact_datetime DESC,cl.id DESC LIMIT 200');
        $s->execute($p);
        return $s->fetchAll();
    }

    public function findCommunication(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM communication_logs WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function createCommunication(array $d,int $by): int
    {
        $status = $d['status'] ?? 'open';
        if (!isset(self::CREATE_STATUSES[$status])) {
            $status = 'open';
        }
        if ($this->hasCommStatusChangedAt()) {
            $s=$this->db->prepare('INSERT INTO communication_logs (party_type,party_id,party_name,contact_datetime,method,person_contacted,contact_email,contact_phone,reason,subject,summary,attachment_file,follow_up_required,follow_up_due_date,follow_up_owner,status,status_changed_at,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),?)');
            $s->execute([$d['party_type'],$d['party_id']?:null,$d['party_name']?:null,$d['contact_datetime'],$d['method'],$d['person_contacted']?:null,$d['contact_email']??null,$d['contact_phone']??null,$d['reason'],$d['subject'],$d['summary'],$d['attachment_file']?:null,!empty($d['follow_up_required'])?1:0,$d['follow_up_due_date']?:null,$d['follow_up_owner']?:null,$status,$by]);
        } else {
            $s=$this->db->prepare('INSERT INTO communication_logs (party_type,party_id,party_name,contact_datetime,method,person_contacted,contact_email,contact_phone,reason,subject,summary,attachment_file,follow_up_required,follow_up_due_date,follow_up_owner,status,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $s->execute([$d['party_type'],$d['party_id']?:null,$d['party_name']?:null,$d['contact_datetime'],$d['method'],$d['person_contacted']?:null,$d['contact_email']??null,$d['contact_phone']??null,$d['reason'],$d['subject'],$d['summary'],$d['attachment_file']?:null,!empty($d['follow_up_required'])?1:0,$d['follow_up_due_date']?:null,$d['follow_up_owner']?:null,$status,$by]);
        }
        return (int)$this->db->lastInsertId();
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

    public function requiresEsign(string $to): bool
    {
        return false;
    }

    /**
     * @return array{ok:bool,message:string,from:?string,to:?string,requires_esign:bool}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->findCommunication($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Communication not found.', 'from' => null, 'to' => null, 'requires_esign' => false];
        }
        $from = (string)$row['status'];
        if ($from === 'void') {
            return ['ok' => false, 'message' => 'Communication is void; status cannot advance.', 'from' => $from, 'to' => null, 'requires_esign' => false];
        }
        if ($from === 'closed') {
            return ['ok' => false, 'message' => 'Communication is closed; status cannot advance.', 'from' => $from, 'to' => null, 'requires_esign' => false];
        }
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to, 'requires_esign' => false];
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($this->hasCommStatusChangedAt()) {
            $sets[] = 'status_changed_at=NOW()';
        }
        $params[] = $id;
        $this->db->prepare('UPDATE communication_logs SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status advanced from ' . $from . ' to ' . $to . '.',
            'from' => $from,
            'to' => $to,
            'requires_esign' => false,
        ];
    }

    public function users(): array { return $this->db->query('SELECT id,name FROM users ORDER BY name')->fetchAll(); }

    public function voidCommunication(int $id, string $reason): array
    {
        $row = $this->findCommunication($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Communication not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Communication is already void.'];
        }
        return SoftLifecycle::void(
            'communication_logs',
            $id,
            $reason,
            'Communication Log',
            'communication_log',
            (string)($row['subject'] ?? $id)
        );
    }

    public function deleteCommunication(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for communication logs. Use SoftLifecycle::void() with a mandatory reason.');
    }

    private function hasCommStatusChangedAt(): bool
    {
        static $has = null;
        if ($has !== null) {
            return $has;
        }
        try {
            $has = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='communication_logs' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            $has = false;
        }
        return $has;
    }
}
