<?php
namespace App\Models;
use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Company & site profiles (site_profiles + company_profiles).
 * Site path: active ↔ under_review ↔ inactive. No void enum.
 * Company path: active ↔ inactive. No void enum.
 * Emergency contacts: active/void SoftLifecycle (create=active).
 */
class CompanySite extends Model
{
 public const SITE_TYPES=['ambient'=>'Ambient','fridge'=>'Fridge','both'=>'Ambient + Fridge','office'=>'Office','other'=>'Other'];
 public const STATUS=['active'=>'Active','inactive'=>'Inactive','under_review'=>'Under Review'];

 /** Chain only — no void. */
 public const TRANSITIONS=[
  'active'=>['under_review'],
  'under_review'=>['active','inactive'],
  'inactive'=>['under_review'],
 ];

 public const CREATE_STATUSES=[
  'active'=>'Active',
  'under_review'=>'Under Review',
  'inactive'=>'Inactive',
 ];

 public const COMPANY_TYPES=[
  'wholesale'=>'Wholesale',
  'pharmacy'=>'Pharmacy',
  'hospital'=>'Hospital',
  'clinic'=>'Clinic',
  'manufacturer'=>'Manufacturer',
  'distributor'=>'Distributor',
  'other'=>'Other',
 ];

 public const COMPANY_STATUS=[
  'active'=>'Active',
  'inactive'=>'Inactive',
 ];

 /** Simple toggle. No void enum on company_profiles. */
 public const COMPANY_TRANSITIONS=[
  'active'=>['inactive'],
  'inactive'=>['active'],
 ];

 public const COMPANY_CREATE_STATUSES=[
  'active'=>'Active',
  'inactive'=>'Inactive',
 ];

 public const DOC_TYPES=[
  'wda'=>'WDA licence',
  'floor_plan'=>'Floor plan',
  'insurance'=>'Insurance',
  'policy'=>'Policy',
  'other'=>'Other',
 ];

 /** Document SoftLifecycle — active/void only. */
 public const DOC_STATUSES=[
  'active'=>'Active',
  'void'=>'Void',
 ];

 public const DOC_TRANSITIONS=[];

 public const DOC_CREATE_STATUSES=[
  'active'=>'Active',
 ];

 /** Emergency contacts SoftLifecycle — active/void only. */
 public const CONTACT_STATUSES=[
  'active'=>'Active',
  'void'=>'Void',
 ];

 /** No forward advances. Create=active only; void via SoftLifecycle. */
 public const CONTACT_TRANSITIONS=[];

 public const CONTACT_CREATE_STATUSES=[
  'active'=>'Active',
 ];

 public function companies(): array {return $this->db->query('SELECT * FROM company_profiles ORDER BY company_name')->fetchAll();}
 public function sites(): array {
   try {
     return $this->db->query('SELECT sp.*, u.name AS responsible_user_name, cp.company_name
       FROM site_profiles sp
       LEFT JOIN users u ON u.id=sp.responsible_user_id
       LEFT JOIN company_profiles cp ON cp.id=sp.company_id
       ORDER BY sp.site_name')->fetchAll();
   } catch (\Throwable $e) {
     return $this->db->query('SELECT sp.*, u.name AS responsible_user_name FROM site_profiles sp LEFT JOIN users u ON u.id=sp.responsible_user_id ORDER BY sp.site_name')->fetchAll();
   }
 }
 public function licences(): array {return $this->db->query('SELECT * FROM wda_licences ORDER BY review_date ASC')->fetchAll();}
 public function continuity(): array
 {
  try {
   return $this->db->query(
    "SELECT bc.*, sp.site_name FROM business_continuity_plans bc
     LEFT JOIN site_profiles sp ON sp.id=bc.site_id
     WHERE COALESCE(bc.status,'active')<>'void'
     ORDER BY bc.next_review_date ASC"
   )->fetchAll();
  } catch (\Throwable $e) {
   return $this->db->query(
    'SELECT bc.*, sp.site_name FROM business_continuity_plans bc
     LEFT JOIN site_profiles sp ON sp.id=bc.site_id
     ORDER BY bc.next_review_date ASC'
   )->fetchAll();
  }
 }

 public function findContinuity(int $id): ?array
 {
  $s = $this->db->prepare(
   'SELECT bc.*, sp.site_name FROM business_continuity_plans bc
    LEFT JOIN site_profiles sp ON sp.id=bc.site_id WHERE bc.id=?'
  );
  $s->execute([$id]);
  return $s->fetch() ?: null;
 }

 public function voidContinuity(int $id, string $reason): array
 {
  $row = $this->findContinuity($id);
  if (!$row) {
   return ['ok' => false, 'message' => 'Business continuity plan not found.'];
  }
  if (($row['status'] ?? '') === 'void') {
   return ['ok' => false, 'message' => 'Business continuity plan is already void.'];
  }
  $ref = (string)($row['scenario_type'] ?? ('#' . $id));
  return SoftLifecycle::void(
   'business_continuity_plans',
   $id,
   $reason,
   'Company & Sites',
   'business_continuity_plan',
   $ref,
   $row['site_name'] ?? null
  );
 }

 public function deleteContinuity(int $id): void
 {
  throw new \RuntimeException('Hard delete disabled for business continuity plans. Use SoftLifecycle::void() with a mandatory reason.');
 }

 /** Active (non-void) emergency contacts. site_id + join only (no varchar site). */
 public function contacts(): array
 {
  try {
   return $this->db->query(
    "SELECT ec.*, sp.site_name FROM emergency_contacts ec
     LEFT JOIN site_profiles sp ON sp.id=ec.site_id
     WHERE COALESCE(ec.status,'active') <> 'void'
     ORDER BY sp.site_name, ec.role"
   )->fetchAll();
  } catch (\Throwable $e) {
   return $this->db->query(
    'SELECT ec.*, sp.site_name FROM emergency_contacts ec
     LEFT JOIN site_profiles sp ON sp.id=ec.site_id
     ORDER BY sp.site_name, ec.role'
   )->fetchAll();
  }
 }

 public function findContact(int $id): ?array
 {
  $s = $this->db->prepare(
   'SELECT ec.*, sp.site_name FROM emergency_contacts ec LEFT JOIN site_profiles sp ON sp.id=ec.site_id WHERE ec.id=?'
  );
  $s->execute([$id]);
  return $s->fetch() ?: null;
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

 public function createContact(array $d): int
 {
  $d = $this->applySiteId($d);
  $cols = $this->emergencyContactColumns();
  $siteId = !empty($d['site_id']) ? (int)$d['site_id'] : null;

  $fields = ['contact_name', 'role', 'site_id'];
  $placeholders = ['?', '?', '?'];
  $params = [$d['contact_name'], $d['role'], $siteId];

  foreach (['phone', 'mobile', 'email', 'availability', 'notes'] as $f) {
   $fields[] = $f;
   $placeholders[] = '?';
   $params[] = $d[$f] ?: null;
  }
  if (isset($cols['status'])) {
   $fields[] = 'status';
   $placeholders[] = '?';
   $params[] = 'active';
  }

  $sql = 'INSERT INTO emergency_contacts (' . implode(',', $fields) . ') VALUES (' . implode(',', $placeholders) . ')';
  $this->db->prepare($sql)->execute($params);
  return (int)$this->db->lastInsertId();
 }

 public function updateContact(int $id, array $d): void
 {
  $d = $this->applySiteId($d);
  $cols = $this->emergencyContactColumns();
  $siteId = !empty($d['site_id']) ? (int)$d['site_id'] : null;

  $sets = ['contact_name=?', 'role=?', 'site_id=?'];
  $params = [$d['contact_name'], $d['role'], $siteId];

  foreach (['phone', 'mobile', 'email', 'availability', 'notes'] as $f) {
   $sets[] = $f . '=?';
   $params[] = $d[$f] ?: null;
  }
  $params[] = $id;
  $this->db->prepare('UPDATE emergency_contacts SET ' . implode(',', $sets) . ' WHERE id=?')->execute($params);
 }

 /** @return list<string> */
 public function allowedNextContactStatuses(string $from, ?array $row = null): array
 {
  return self::CONTACT_TRANSITIONS[$from] ?? [];
 }

 public function isAllowedContactStatusChange(string $from, string $to, ?array $row = null): bool
 {
  if ($from === $to) {
   return true;
  }
  return in_array($to, $this->allowedNextContactStatuses($from, $row), true);
 }

 public function voidContact(int $id, string $reason): array
 {
  $row = $this->findContact($id);
  if (!$row) {
   return ['ok' => false, 'message' => 'Emergency contact not found.'];
  }
  if (($row['status'] ?? '') === 'void') {
   return ['ok' => false, 'message' => 'Emergency contact is already void.'];
  }
  $ref = (string)($row['contact_name'] ?? $id);
  return SoftLifecycle::void(
   'emergency_contacts',
   $id,
   $reason,
   'Company & Sites',
   'emergency_contact',
   $ref,
   $row['site_name'] ?? null
  );
 }

 public function deleteContact(int $id): void
 {
  throw new \RuntimeException('Hard delete disabled for emergency contacts. Use SoftLifecycle::void() with a mandatory reason.');
 }

 /** @return array<string,bool> */
 private function emergencyContactColumns(): array
 {
  static $cols = null;
  if ($cols !== null) {
   return $cols;
  }
  $cols = [];
  try {
   foreach ($this->db->query('SHOW COLUMNS FROM emergency_contacts') as $r) {
    $cols[$r['Field']] = true;
   }
  } catch (\Throwable $e) {
  }
  return $cols;
 }

 public function findCompany(int $id): ?array {$s=$this->db->prepare('SELECT * FROM company_profiles WHERE id=?');$s->execute([$id]);return $s->fetch()?:null;}

 public function createCompany(array $d): int
 {
  $cols = $this->companyColumns();
  $fields = ['company_name', 'status'];
  $placeholders = ['?', '?'];
  $params = [$d['company_name'], ($d['status'] ?? '') ?: 'active'];

  $optional = [
   'company_type' => ($d['company_type'] ?? '') ?: 'wholesale',
   'legal_name' => ($d['legal_name'] ?? '') ?: null,
   'company_reg_number' => ($d['company_reg_number'] ?? '') ?: null,
   'vat_number' => ($d['vat_number'] ?? '') ?: null,
   'wda_licence_number' => ($d['wda_licence_number'] ?? '') ?: null,
   'registered_office' => ($d['registered_office'] ?? '') ?: null,
   'trading_addresses' => ($d['trading_addresses'] ?? '') ?: null,
   'rp_name' => ($d['rp_name'] ?? '') ?: null,
   'rp_email' => ($d['rp_email'] ?? '') ?: null,
   'rp_phone' => ($d['rp_phone'] ?? '') ?: null,
   'deputy_rp_name' => ($d['deputy_rp_name'] ?? '') ?: null,
   'deputy_rp_email' => ($d['deputy_rp_email'] ?? '') ?: null,
   'company_email' => ($d['company_email'] ?? '') ?: null,
   'company_phone' => ($d['company_phone'] ?? '') ?: null,
   'gdp_scope' => ($d['gdp_scope'] ?? '') ?: null,
  ];
  foreach ($optional as $col => $val) {
   if (!isset($cols[$col])) {
    continue;
   }
   $fields[] = $col;
   $placeholders[] = '?';
   $params[] = $val;
  }

  $sql = 'INSERT INTO company_profiles (' . implode(',', $fields) . ') VALUES (' . implode(',', $placeholders) . ')';
  $this->db->prepare($sql)->execute($params);
  return (int)$this->db->lastInsertId();
 }

 public function updateCompany(int $id, array $d): void
 {
  $cols = $this->companyColumns();
  $sets = ['company_name=?', 'wda_licence_number=?', 'registered_office=?', 'trading_addresses=?',
   'rp_name=?', 'rp_email=?', 'rp_phone=?', 'deputy_rp_name=?', 'deputy_rp_email=?',
   'company_email=?', 'company_phone=?', 'gdp_scope=?', 'status=?'];
  $params = [
   $d['company_name'], $d['wda_licence_number'] ?: null, $d['registered_office'] ?: null, $d['trading_addresses'] ?: null,
   $d['rp_name'] ?: null, $d['rp_email'] ?: null, $d['rp_phone'] ?: null,
   $d['deputy_rp_name'] ?: null, $d['deputy_rp_email'] ?: null,
   $d['company_email'] ?: null, $d['company_phone'] ?: null, $d['gdp_scope'] ?: null,
   $d['status'] ?: 'active',
  ];
  if (isset($cols['company_type'])) {
   $sets[] = 'company_type=?';
   $params[] = ($d['company_type'] ?? '') ?: 'wholesale';
  }
  if (isset($cols['legal_name'])) {
   $sets[] = 'legal_name=?';
   $params[] = ($d['legal_name'] ?? '') ?: null;
  }
  if (isset($cols['company_reg_number'])) {
   $sets[] = 'company_reg_number=?';
   $params[] = ($d['company_reg_number'] ?? '') ?: null;
  }
  if (isset($cols['vat_number'])) {
   $sets[] = 'vat_number=?';
   $params[] = ($d['vat_number'] ?? '') ?: null;
  }
  $params[] = $id;
  $this->db->prepare('UPDATE company_profiles SET ' . implode(',', $sets) . ' WHERE id=?')->execute($params);
 }

 /** Sites belonging to a company. */
 public function sitesForCompany(int $companyId): array
 {
  $s = $this->db->prepare(
   'SELECT sp.*, u.name AS responsible_user_name
    FROM site_profiles sp
    LEFT JOIN users u ON u.id=sp.responsible_user_id
    WHERE sp.company_id=?
    ORDER BY sp.site_name'
  );
  $s->execute([$companyId]);
  return $s->fetchAll();
 }

 /** WDA licences for a company. */
 public function licencesForCompany(int $companyId): array
 {
  try {
   $s = $this->db->prepare(
    "SELECT w.* FROM wda_licences w
     WHERE w.company_id=? AND COALESCE(w.status,'active')<>'void'
     ORDER BY w.review_date ASC, w.id ASC"
   );
   $s->execute([$companyId]);
   return $s->fetchAll();
  } catch (\Throwable $e) {
   return [];
  }
 }

 /** Distinct contractors linked to any site of this company (scope-aware). */
 public function contractorsForCompany(int $companyId): array
 {
  try {
   $assign = new SiteContractorAssignment();
   $sites = $this->sitesForCompany($companyId);
   $seen = [];
   $out = [];
   foreach ($sites as $site) {
    foreach ($assign->forSite((int)$site['id']) as $row) {
     $key = (int)$row['contractor_id'] . ':' . ($row['service_type'] ?? '');
     if (isset($seen[$key])) {
      continue;
     }
     $seen[$key] = true;
     $out[] = $row;
    }
   }
   return $out;
  } catch (\Throwable $e) {
   return [];
  }
 }

 /** @return array<string,bool> */
 private function companyColumns(): array
 {
  static $cols = null;
  if ($cols !== null) {
   return $cols;
  }
  $cols = [];
  try {
   foreach ($this->db->query('SHOW COLUMNS FROM company_profiles') as $r) {
    $cols[$r['Field']] = true;
   }
  } catch (\Throwable $e) {
  }
  return $cols;
 }

 /* ---- Company / Site documents (SoftLifecycle) ---- */

 public function companyDocuments(int $companyId): array
 {
  try {
   $s = $this->db->prepare(
    "SELECT d.*, u.name AS uploaded_by_name FROM company_documents d
     LEFT JOIN users u ON u.id=d.uploaded_by
     WHERE d.company_id=? AND COALESCE(d.status,'active')<>'void'
     ORDER BY d.created_at DESC, d.id DESC"
   );
   $s->execute([$companyId]);
   return $s->fetchAll();
  } catch (\Throwable $e) {
   return [];
  }
 }

 public function siteDocuments(int $siteId): array
 {
  try {
   $s = $this->db->prepare(
    "SELECT d.*, u.name AS uploaded_by_name FROM site_documents d
     LEFT JOIN users u ON u.id=d.uploaded_by
     WHERE d.site_id=? AND COALESCE(d.status,'active')<>'void'
     ORDER BY d.created_at DESC, d.id DESC"
   );
   $s->execute([$siteId]);
   return $s->fetchAll();
  } catch (\Throwable $e) {
   return [];
  }
 }

 public function findCompanyDocument(int $id): ?array
 {
  try {
   $s = $this->db->prepare('SELECT * FROM company_documents WHERE id=?');
   $s->execute([$id]);
   return $s->fetch() ?: null;
  } catch (\Throwable $e) {
   return null;
  }
 }

 public function findSiteDocument(int $id): ?array
 {
  try {
   $s = $this->db->prepare('SELECT * FROM site_documents WHERE id=?');
   $s->execute([$id]);
   return $s->fetch() ?: null;
  } catch (\Throwable $e) {
   return null;
  }
 }

 public function createCompanyDocument(array $d, int $by): int
 {
  $this->db->prepare(
   'INSERT INTO company_documents
    (company_id,doc_type,title,file_path,original_filename,file_size,file_extension,notes,status,uploaded_by)
    VALUES (?,?,?,?,?,?,?,?,?,?)'
  )->execute([
   (int)$d['company_id'],
   ($d['doc_type'] ?? '') ?: 'other',
   $d['title'],
   $d['file_path'],
   ($d['original_filename'] ?? null) ?: null,
   (int)($d['file_size'] ?? 0),
   ($d['file_extension'] ?? null) ?: null,
   ($d['notes'] ?? null) ?: null,
   'active',
   $by ?: null,
  ]);
  return (int)$this->db->lastInsertId();
 }

 public function createSiteDocument(array $d, int $by): int
 {
  $this->db->prepare(
   'INSERT INTO site_documents
    (site_id,doc_type,title,file_path,original_filename,file_size,file_extension,notes,status,uploaded_by)
    VALUES (?,?,?,?,?,?,?,?,?,?)'
  )->execute([
   (int)$d['site_id'],
   ($d['doc_type'] ?? '') ?: 'other',
   $d['title'],
   $d['file_path'],
   ($d['original_filename'] ?? null) ?: null,
   (int)($d['file_size'] ?? 0),
   ($d['file_extension'] ?? null) ?: null,
   ($d['notes'] ?? null) ?: null,
   'active',
   $by ?: null,
  ]);
  return (int)$this->db->lastInsertId();
 }

 public function voidCompanyDocument(int $id, string $reason): array
 {
  $row = $this->findCompanyDocument($id);
  if (!$row) {
   return ['ok' => false, 'message' => 'Company document not found.'];
  }
  if (($row['status'] ?? '') === 'void') {
   return ['ok' => false, 'message' => 'Document is already void.'];
  }
  return SoftLifecycle::void(
   'company_documents',
   $id,
   $reason,
   'Company & Sites',
   'company_document',
   (string)($row['title'] ?? $id),
   null
  );
 }

 public function voidSiteDocument(int $id, string $reason): array
 {
  $row = $this->findSiteDocument($id);
  if (!$row) {
   return ['ok' => false, 'message' => 'Site document not found.'];
  }
  if (($row['status'] ?? '') === 'void') {
   return ['ok' => false, 'message' => 'Document is already void.'];
  }
  $site = $this->findSite((int)$row['site_id']);
  return SoftLifecycle::void(
   'site_documents',
   $id,
   $reason,
   'Company & Sites',
   'site_document',
   (string)($row['title'] ?? $id),
   $site['site_name'] ?? null
  );
 }

 public function deleteCompanyDocument(int $id): void
 {
  throw new \RuntimeException('Hard delete disabled for company documents. Use SoftLifecycle::void() with a mandatory reason.');
 }

 public function deleteSiteDocument(int $id): void
 {
  throw new \RuntimeException('Hard delete disabled for site documents. Use SoftLifecycle::void() with a mandatory reason.');
 }

 /** @return list<string> */
 public function allowedNextCompanyStatuses(string $from, ?array $row = null): array
 {
  return self::COMPANY_TRANSITIONS[$from] ?? [];
 }

 public function isAllowedCompanyStatusChange(string $from, string $to, ?array $row = null): bool
 {
  if ($from === $to) {
   return true;
  }
  return in_array($to, $this->allowedNextCompanyStatuses($from, $row), true);
 }

 /**
  * @return array{ok:bool,message:string,from:?string,to:?string}
  */
 public function advanceCompanyStatus(int $id, string $to, int $by = 0, array $extra = []): array
 {
  $row = $this->findCompany($id);
  if (!$row) {
   return ['ok' => false, 'message' => 'Company not found.', 'from' => null, 'to' => null];
  }
  $from = (string)$row['status'];
  $allowed = $this->allowedNextCompanyStatuses($from, $row);
  if (!in_array($to, $allowed, true)) {
   return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
  }

  $sets = ['status=?'];
  $params = [$to];
  try {
   $col = $this->db->query(
    "SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'company_profiles' AND COLUMN_NAME = 'status_changed_at'"
   )->fetchColumn();
   if ((int)$col > 0) {
    $sets[] = 'status_changed_at=NOW()';
   }
  } catch (\Throwable $e) {
  }
  $params[] = $id;
  $this->db->prepare('UPDATE company_profiles SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

  return [
   'ok' => true,
   'message' => 'Status updated to ' . (self::COMPANY_STATUS[$to] ?? $to) . '.',
   'from' => $from,
   'to' => $to,
  ];
 }

 public function findSite(int $id): ?array {
   try {
     $s=$this->db->prepare('SELECT sp.*,u.name responsible_user_name,cp.company_name FROM site_profiles sp LEFT JOIN users u ON u.id=sp.responsible_user_id LEFT JOIN company_profiles cp ON cp.id=sp.company_id WHERE sp.id=?');
   } catch (\Throwable $e) {
     $s=$this->db->prepare('SELECT sp.*,u.name responsible_user_name FROM site_profiles sp LEFT JOIN users u ON u.id=sp.responsible_user_id WHERE sp.id=?');
   }
   $s->execute([$id]);return $s->fetch()?:null;
 }
 /**
  * Site evidence by site_id (join site_profiles for name). Not free-text WHERE site=?.
  * Legacy rows without site_id matched via join on site_name.
  */
 public function siteEvidence(int $siteId): array
 {
  $out = ['assets' => [], 'premises' => []];
  if ($siteId <= 0) {
   return $out;
  }
  try {
   $sql = 'SELECT ea.* FROM equipment_assets ea
     INNER JOIN site_profiles sp ON (
       ea.site_id = sp.id
       OR (ea.site_id IS NULL AND LOWER(TRIM(COALESCE(ea.site,\'\'))) = LOWER(TRIM(sp.site_name)))
     )
     WHERE sp.id = ?
     ORDER BY ea.asset_type, ea.asset_name';
   $s = $this->db->prepare($sql);
   $s->execute([$siteId]);
   $out['assets'] = $s->fetchAll();
  } catch (\Exception $e) {
   $out['assets'] = [];
  }
  try {
   $sql = 'SELECT pc.* FROM premises_checks pc
     INNER JOIN site_profiles sp ON (
       pc.site_id = sp.id
       OR (pc.site_id IS NULL AND LOWER(TRIM(COALESCE(pc.site,\'\'))) = LOWER(TRIM(sp.site_name)))
     )
     WHERE sp.id = ?
     ORDER BY pc.check_date DESC LIMIT 5';
   $s = $this->db->prepare($sql);
   $s->execute([$siteId]);
   $out['premises'] = $s->fetchAll();
  } catch (\Exception $e) {
   $out['premises'] = [];
  }
  return $out;
 }
 public function users(): array {return $this->db->query('SELECT id,name FROM users ORDER BY name')->fetchAll();}
 public function createSite(array $d,int $by): int {
   $cols = $this->siteColumns();
   // Pest/fire via site_contractor_assignments only (Phase 1as dropped free-text columns).
   if (isset($cols['site_code'])) {
     $s=$this->db->prepare('INSERT INTO site_profiles (company_id,site_name,site_code,address,postcode,site_type,storage_description,responsible_user_id,fridge_available,logger_available,cleaning_responsibility,security_details,status,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
     $s->execute([
       $d['company_id']?:null,$d['site_name'],$d['site_code']?:null,$d['address']?:null,$d['postcode']?:null,$d['site_type'],
       $d['storage_description']?:null,$d['responsible_user_id']?:null,!empty($d['fridge_available'])?1:0,!empty($d['logger_available'])?1:0,
       $d['cleaning_responsibility']?:null,$d['security_details']?:null,$d['status'],$by
     ]);
   } else {
     $s=$this->db->prepare('INSERT INTO site_profiles (site_name,address,site_type,storage_description,responsible_user_id,fridge_available,logger_available,cleaning_responsibility,security_details,status,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
     $s->execute([$d['site_name'],$d['address']?:null,$d['site_type'],$d['storage_description']?:null,$d['responsible_user_id']?:null,!empty($d['fridge_available'])?1:0,!empty($d['logger_available'])?1:0,$d['cleaning_responsibility']?:null,$d['security_details']?:null,$d['status'],$by]);
   }
   return (int)$this->db->lastInsertId();
 }
 public function updateSite(int $id,array $d): void {
   $cols = $this->siteColumns();
   if (isset($cols['site_code'])) {
     $this->db->prepare('UPDATE site_profiles SET company_id=?,site_name=?,site_code=?,address=?,postcode=?,site_type=?,storage_description=?,responsible_user_id=?,fridge_available=?,logger_available=?,cleaning_responsibility=?,security_details=?,status=? WHERE id=?')->execute([
       $d['company_id']?:null,$d['site_name'],$d['site_code']?:null,$d['address']?:null,$d['postcode']?:null,$d['site_type'],
       $d['storage_description']?:null,$d['responsible_user_id']?:null,!empty($d['fridge_available'])?1:0,!empty($d['logger_available'])?1:0,
       $d['cleaning_responsibility']?:null,$d['security_details']?:null,$d['status'],$id
     ]);
   } else {
     $this->db->prepare('UPDATE site_profiles SET site_name=?,address=?,site_type=?,storage_description=?,responsible_user_id=?,fridge_available=?,logger_available=?,cleaning_responsibility=?,security_details=?,status=? WHERE id=?')->execute([$d['site_name'],$d['address']?:null,$d['site_type'],$d['storage_description']?:null,$d['responsible_user_id']?:null,!empty($d['fridge_available'])?1:0,!empty($d['logger_available'])?1:0,$d['cleaning_responsibility']?:null,$d['security_details']?:null,$d['status'],$id]);
   }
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
  $row = $this->findSite($id);
  if (!$row) {
   return ['ok' => false, 'message' => 'Site not found.', 'from' => null, 'to' => null];
  }
  $from = (string)$row['status'];
  $allowed = $this->allowedNextStatuses($from, $row);
  if (!in_array($to, $allowed, true)) {
   return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
  }

  $sets = ['status=?'];
  $params = [$to];
  try {
   $col = $this->db->query(
    "SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'site_profiles' AND COLUMN_NAME = 'status_changed_at'"
   )->fetchColumn();
   if ((int)$col > 0) {
    $sets[] = 'status_changed_at=NOW()';
   }
  } catch (\Throwable $e) {
  }
  $params[] = $id;
  $this->db->prepare('UPDATE site_profiles SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

  return [
   'ok' => true,
   'message' => 'Status updated to ' . (self::STATUS[$to] ?? $to) . '.',
   'from' => $from,
   'to' => $to,
  ];
 }

 private function siteColumns(): array {
   static $cols=null;
   if ($cols!==null) return $cols;
   $cols=[];
   try {
     foreach ($this->db->query('SHOW COLUMNS FROM site_profiles') as $r) { $cols[$r['Field']]=true; }
   } catch (\Throwable $e) {}
   return $cols;
 }
}
