<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

class PremisesEquipment extends Model
{
    public const ASSET_TYPES = ['fridge'=>'Fridge / Cold Chain','temperature_logger'=>'Temperature Logger','temperature_probe'=>'Temperature Probe','fire_safety'=>'Fire & Safety','cleaning'=>'Cleaning Equipment','pest_control'=>'Pest Control','it'=>'IT / Portal','vehicle'=>'Vehicle','shelving'=>'Shelving / Storage','other'=>'Other'];
    public const STATUSES = ['active'=>'Active','qualification_pending'=>'Qualification Pending','maintenance'=>'Maintenance','broken'=>'Broken','removed'=>'Removed','sold'=>'Sold','replaced'=>'Replaced'];

    /** GDP-sensible forward path. No void enum — hard delete disabled. */
    public const TRANSITIONS = [
        'qualification_pending' => ['active', 'removed'],
        'active'                => ['maintenance', 'broken', 'removed', 'sold', 'replaced'],
        'maintenance'           => ['active', 'broken', 'removed', 'replaced'],
        'broken'                => ['maintenance', 'removed', 'replaced'],
        'removed'               => [],
        'sold'                  => [],
        'replaced'              => [],
    ];

    public const CREATE_STATUSES = [
        'qualification_pending' => 'Qualification Pending',
        'active'                => 'Active',
    ];

    /** Contractor SoftLifecycle: active/void only; no forward advances. */
    public const CONTRACTOR_STATUSES = [
        'active' => 'Active',
        'void' => 'Void',
    ];
    public const CONTRACTOR_TRANSITIONS = [];
    public const CONTRACTOR_CREATE_STATUSES = [
        'active' => 'Active',
    ];

    /** Calibration certificate SoftLifecycle: active/void only; no forward advances. */
    public const CALIBRATION_STATUSES = [
        'active' => 'Active',
        'void' => 'Void',
    ];
    public const CALIBRATION_TRANSITIONS = [];
    public const CALIBRATION_CREATE_STATUSES = [
        'active' => 'Active',
    ];

    public const CAL_STATUS = ['pass'=>'Pass','fail'=>'Fail','pending'=>'Pending','expired'=>'Expired'];
    public const CONTRACTOR_TYPES = [
        'pest_control'=>'Pest Control','fire_safety'=>'Fire Safety','cleaning'=>'Cleaning',
        'fridge_engineer'=>'Fridge Engineer','calibration'=>'Calibration Provider',
        'temperature_monitoring'=>'Temperature Monitoring','security'=>'Security / CCTV','alarm'=>'Alarm',
        'waste'=>'Waste / Disposal','transport'=>'Transport','maintenance'=>'Maintenance',
        'it_hosting'=>'IT / Hosting','developer'=>'Developer','insurance'=>'Insurance','other'=>'Other',
    ];

    private const BASE = "SELECT e.*, c.contractor_name, u.name AS created_by_name, sp.site_name FROM equipment_assets e LEFT JOIN contractors c ON c.id=e.contractor_id LEFT JOIN users u ON u.id=e.created_by LEFT JOIN site_profiles sp ON sp.id=e.site_id";

    public function sites(): array
    {
        try {
            return $this->db->query('SELECT id, site_name FROM site_profiles ORDER BY site_name')->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function assets(array $filters=[]): array
    {
        $where=['1=1']; $params=[];
        if(!empty($filters['q'])){ $like='%'.$filters['q'].'%'; $where[]='(e.asset_name LIKE ? OR e.asset_tag LIKE ? OR e.serial_number LIKE ? OR e.location LIKE ? OR sp.site_name LIKE ?)'; array_push($params,$like,$like,$like,$like,$like); }
        if(!empty($filters['type']) && isset(self::ASSET_TYPES[$filters['type']])){ $where[]='e.asset_type=?'; $params[]=$filters['type']; }
        if(!empty($filters['status']) && isset(self::STATUSES[$filters['status']])){ $where[]='e.status=?'; $params[]=$filters['status']; }
        if(!empty($filters['site_id'])){ $where[]='e.site_id=?'; $params[]=(int)$filters['site_id']; }
        $scope=\App\Helpers\Auth::siteScopeSql('e.site_id');
        $where[]=$scope['sql'];
        $params=array_merge($params,$scope['params']);
        $stmt=$this->db->prepare(self::BASE.' WHERE '.implode(' AND ',$where).' ORDER BY sp.site_name,e.asset_type,e.asset_name');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    public function findAsset(int $id): ?array { $s=$this->db->prepare(self::BASE.' WHERE e.id=?'); $s->execute([$id]); return $s->fetch()?:null; }
    public function calibrations(int $assetId=0, bool $includeVoid=false): array
    {
        $voidSql = $includeVoid ? '' : " AND COALESCE(cc.status,'active') <> 'void'";
        try {
            if($assetId){
                $s=$this->db->prepare(
                    'SELECT cc.*,c.contractor_name FROM calibration_certificates cc
                     LEFT JOIN contractors c ON c.id=cc.contractor_id
                     WHERE cc.asset_id=?'.$voidSql.'
                     ORDER BY cc.next_due_date DESC'
                );
                $s->execute([$assetId]);
                return $s->fetchAll();
            }
            $scope=\App\Helpers\Auth::siteScopeSql('e.site_id');
            $stmt=$this->db->prepare(
                'SELECT cc.*,e.asset_name,e.asset_tag,c.contractor_name FROM calibration_certificates cc
                 LEFT JOIN equipment_assets e ON e.id=cc.asset_id
                 LEFT JOIN contractors c ON c.id=cc.contractor_id
                 WHERE '.$scope['sql'].$voidSql.'
                 ORDER BY cc.next_due_date ASC'
            );
            $stmt->execute($scope['params']);
            return $stmt->fetchAll();
        } catch (\Throwable $e) {
            // Pre-migration fallback (no status column)
            if($assetId){
                $s=$this->db->prepare('SELECT cc.*,c.contractor_name FROM calibration_certificates cc LEFT JOIN contractors c ON c.id=cc.contractor_id WHERE cc.asset_id=? ORDER BY cc.next_due_date DESC');
                $s->execute([$assetId]);
                return $s->fetchAll();
            }
            $scope=\App\Helpers\Auth::siteScopeSql('e.site_id');
            $stmt=$this->db->prepare(
                'SELECT cc.*,e.asset_name,e.asset_tag,c.contractor_name FROM calibration_certificates cc
                 LEFT JOIN equipment_assets e ON e.id=cc.asset_id
                 LEFT JOIN contractors c ON c.id=cc.contractor_id
                 WHERE '.$scope['sql'].'
                 ORDER BY cc.next_due_date ASC'
            );
            $stmt->execute($scope['params']);
            return $stmt->fetchAll();
        }
    }
    public function findCalibration(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM calibration_certificates WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }
    /** Active (non-void) contractors for master list / pickers. */
    public function contractors(bool $includeVoid = false): array
    {
        try {
            $sql = 'SELECT * FROM contractors';
            if (!$includeVoid) {
                $sql .= " WHERE COALESCE(status,'active') <> 'void'";
            }
            $sql .= ' ORDER BY contractor_name';
            return $this->db->query($sql)->fetchAll();
        } catch (\Throwable $e) {
            return $this->db->query('SELECT * FROM contractors ORDER BY contractor_name')->fetchAll();
        }
    }
    public function users(): array { return $this->db->query('SELECT id,name FROM users ORDER BY name')->fetchAll(); }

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


    public function createAsset(array $d,int $by): int
    {
        $d = $this->applySiteId($d);
        $tag=$this->nextAssetTag($d['asset_type']);
        $s=$this->db->prepare('INSERT INTO equipment_assets (asset_tag,asset_name,asset_type,serial_number,site_id,location,make_model,purchase_date,purchase_invoice,warranty_expiry,calibration_required,qualification_status,mapping_status,logger_id,emergency_plan,service_date,contractor_id,status,notes,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $s->execute([$tag,$d['asset_name'],$d['asset_type'],$d['serial_number']?:null,!empty($d['site_id'])?(int)$d['site_id']:null,$d['location']?:null,$d['make_model']?:null,$d['purchase_date']?:null,$d['purchase_invoice']?:null,$d['warranty_expiry']?:null,!empty($d['calibration_required'])?1:0,$d['qualification_status']?:null,$d['mapping_status']?:null,$d['logger_id']?:null,$d['emergency_plan']?:null,$d['service_date']?:null,$d['contractor_id']?:null,$d['status'],$d['notes']?:null,$by]);
        return (int)$this->db->lastInsertId();
    }
    public function updateAsset(int $id,array $d): void
    {
        $d = $this->applySiteId($d);
        $s=$this->db->prepare('UPDATE equipment_assets SET asset_name=?,asset_type=?,serial_number=?,site_id=?,location=?,make_model=?,purchase_date=?,purchase_invoice=?,warranty_expiry=?,calibration_required=?,qualification_status=?,mapping_status=?,logger_id=?,emergency_plan=?,service_date=?,contractor_id=?,status=?,notes=? WHERE id=?');
        $s->execute([$d['asset_name'],$d['asset_type'],$d['serial_number']?:null,!empty($d['site_id'])?(int)$d['site_id']:null,$d['location']?:null,$d['make_model']?:null,$d['purchase_date']?:null,$d['purchase_invoice']?:null,$d['warranty_expiry']?:null,!empty($d['calibration_required'])?1:0,$d['qualification_status']?:null,$d['mapping_status']?:null,$d['logger_id']?:null,$d['emergency_plan']?:null,$d['service_date']?:null,$d['contractor_id']?:null,$d['status'],$d['notes']?:null,$id]);
    }
    public function createCalibration(array $d,int $by): int
    {
        $siteId = null;
        $assetId = (int)($d['asset_id'] ?? 0);
        if ($assetId) {
            try {
                $s = $this->db->prepare('SELECT site_id FROM equipment_assets WHERE id=?');
                $s->execute([$assetId]);
                $siteId = $s->fetchColumn();
                $siteId = $siteId !== false && $siteId !== null ? (int)$siteId : null;
            } catch (\Throwable $e) {
                $siteId = null;
            }
        }
        if (!$siteId && !empty($d['site_id'])) {
            $siteId = (int)$d['site_id'] ?: null;
        }
        try {
            $s=$this->db->prepare('INSERT INTO calibration_certificates (asset_id,site_id,calibration_date,certificate_file,next_due_date,contractor_id,result,status,notes,created_by) VALUES (?,?,?,?,?,?,?,?,?,?)');
            $s->execute([$d['asset_id'],$siteId,$d['calibration_date'],$d['certificate_file']?:null,$d['next_due_date'],$d['contractor_id']?:null,$d['result'],'active',$d['notes']?:null,$by]);
        } catch (\Throwable $e) {
            try {
                $s=$this->db->prepare('INSERT INTO calibration_certificates (asset_id,calibration_date,certificate_file,next_due_date,contractor_id,result,status,notes,created_by) VALUES (?,?,?,?,?,?,?,?,?)');
                $s->execute([$d['asset_id'],$d['calibration_date'],$d['certificate_file']?:null,$d['next_due_date'],$d['contractor_id']?:null,$d['result'],'active',$d['notes']?:null,$by]);
            } catch (\Throwable $e2) {
                $s=$this->db->prepare('INSERT INTO calibration_certificates (asset_id,calibration_date,certificate_file,next_due_date,contractor_id,result,notes,created_by) VALUES (?,?,?,?,?,?,?,?)');
                $s->execute([$d['asset_id'],$d['calibration_date'],$d['certificate_file']?:null,$d['next_due_date'],$d['contractor_id']?:null,$d['result'],$d['notes']?:null,$by]);
            }
        }
        return (int)$this->db->lastInsertId();
    }
    public function createContractor(array $d,int $by): int
    {
        try {
            $s=$this->db->prepare('INSERT INTO contractors (contractor_name,service_type,main_contact,email,phone,emergency_phone,website,portal_link,accounts_email,insurance_file,service_agreement_file,payment_status,status,notes,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $s->execute([$d['contractor_name'],$d['service_type'],$d['main_contact']?:null,$d['email']?:null,$d['phone']?:null,$d['emergency_phone']?:null,$d['website']?:null,$d['portal_link']?:null,$d['accounts_email']?:null,$d['insurance_file']?:null,$d['service_agreement_file']?:null,$d['payment_status'],'active',$d['notes']?:null,$by]);
        } catch (\Throwable $e) {
            $s=$this->db->prepare('INSERT INTO contractors (contractor_name,service_type,main_contact,email,phone,emergency_phone,website,portal_link,accounts_email,insurance_file,service_agreement_file,payment_status,notes,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $s->execute([$d['contractor_name'],$d['service_type'],$d['main_contact']?:null,$d['email']?:null,$d['phone']?:null,$d['emergency_phone']?:null,$d['website']?:null,$d['portal_link']?:null,$d['accounts_email']?:null,$d['insurance_file']?:null,$d['service_agreement_file']?:null,$d['payment_status'],$d['notes']?:null,$by]);
        }
        return (int)$this->db->lastInsertId();
    }
    public function findContractor(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM contractors WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }
    public function updateContractor(int $id, array $d): void
    {
        $this->db->prepare('UPDATE contractors SET contractor_name=?,service_type=?,main_contact=?,email=?,phone=?,emergency_phone=?,website=?,portal_link=?,accounts_email=?,insurance_file=?,service_agreement_file=?,payment_status=?,notes=? WHERE id=?')
            ->execute([$d['contractor_name'],$d['service_type'],$d['main_contact']?:null,$d['email']?:null,$d['phone']?:null,$d['emergency_phone']?:null,$d['website']?:null,$d['portal_link']?:null,$d['accounts_email']?:null,$d['insurance_file']?:null,$d['service_agreement_file']?:null,$d['payment_status'],$d['notes']?:null,$id]);
    }
    public function kpis(): array
    {
        $scope=\App\Helpers\Auth::siteScopeSql('site_id');
        $run=function(string $extra) use ($scope): int {
            $stmt=$this->db->prepare("SELECT COUNT(*) FROM equipment_assets WHERE {$extra} AND {$scope['sql']}");
            $stmt->execute($scope['params']);
            return (int)$stmt->fetchColumn();
        };
        $calScope=\App\Helpers\Auth::siteScopeSql('e.site_id');
        try {
            $calStmt=$this->db->prepare(
                "SELECT COUNT(*) FROM calibration_certificates cc
                 JOIN equipment_assets e ON e.id=cc.asset_id
                 WHERE cc.next_due_date<=DATE_ADD(CURDATE(),INTERVAL 60 DAY) AND cc.result='pass'
                   AND COALESCE(cc.status,'active') <> 'void' AND {$calScope['sql']}"
            );
            $calStmt->execute($calScope['params']);
            $calDue = (int)$calStmt->fetchColumn();
        } catch (\Throwable $e) {
            $calStmt=$this->db->prepare(
                "SELECT COUNT(*) FROM calibration_certificates cc
                 JOIN equipment_assets e ON e.id=cc.asset_id
                 WHERE cc.next_due_date<=DATE_ADD(CURDATE(),INTERVAL 60 DAY) AND cc.result='pass' AND {$calScope['sql']}"
            );
            $calStmt->execute($calScope['params']);
            $calDue = (int)$calStmt->fetchColumn();
        }
        try {
            $contractorCount = (int)$this->db->query(
                "SELECT COUNT(*) FROM contractors WHERE COALESCE(status,'active') <> 'void'"
            )->fetchColumn();
        } catch (\Throwable $e) {
            $contractorCount = (int)$this->db->query('SELECT COUNT(*) FROM contractors')->fetchColumn();
        }
        return [
            'assets'=>$run('1=1'),
            'fridges'=>$run("asset_type='fridge'"),
            'cal_due'=>$calDue,
            'contractors'=>$contractorCount,
        ];
    }
    private function nextAssetTag(string $type): string { $prefix=strtoupper(substr(preg_replace('/[^a-z]/','',$type),0,3) ?: 'AST'); $n=(int)$this->db->query('SELECT COUNT(*) FROM equipment_assets')->fetchColumn()+1; return sprintf('%s-%04d',$prefix,$n); }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for Premises Equipment. Advance to Removed/Sold/Replaced instead.');
    }

    public function deleteContractor(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for contractors. Use SoftLifecycle::void() with a mandatory reason.');
    }

    public function deleteCalibration(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for calibration certificates. Use SoftLifecycle::void() with a mandatory reason.');
    }

    public function voidContractor(int $id, string $reason): array
    {
        $row = $this->findContractor($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Contractor not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Contractor is already void.'];
        }
        return SoftLifecycle::void(
            'contractors',
            $id,
            $reason,
            'Premises & Equipment',
            'contractor',
            $row['contractor_name'] ?? ('#' . $id)
        );
    }

    public function voidCalibration(int $id, string $reason): array
    {
        $row = $this->findCalibration($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Calibration certificate not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Calibration certificate is already void.'];
        }
        $ref = 'CAL#' . $id;
        if (!empty($row['calibration_date'])) {
            $ref .= ' ' . $row['calibration_date'];
        }
        return SoftLifecycle::void(
            'calibration_certificates',
            $id,
            $reason,
            'Premises & Equipment',
            'calibration_certificate',
            $ref
        );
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
        $row = $this->findAsset($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Asset not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['removed', 'sold', 'replaced'], true)) {
            return ['ok' => false, 'message' => "Asset is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        $allowed = $this->allowedNextStatuses($from, $row);
        if (!in_array($to, $allowed, true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        $sets = ['status=?'];
        $params = [$to];
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'equipment_assets' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE equipment_assets SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status updated to ' . (self::STATUSES[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }
}
