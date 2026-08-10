<?php
namespace App\Models;
use App\Core\Model;
use App\Services\SoftLifecycle;

class ContractorInvoice extends Model
{
 public const STATUS=['draft'=>'Draft','sent'=>'Sent','pending'=>'Pending','part_paid'=>'Part Paid','paid'=>'Paid','overdue'=>'Overdue','cancelled'=>'Cancelled','sent_to_accountant'=>'Sent to Accountant','exported'=>'Exported','void'=>'Void'];
 /** Commercial receive path only. Payment posting (part_paid/paid/overdue) via Accounts & Tax — not gated here. Void via SoftLifecycle. No e-sign. */
 public const TRANSITIONS=[
  'draft'=>['sent','pending'],
  'sent'=>['pending','sent_to_accountant'],
  'pending'=>['sent_to_accountant','exported'],
  'sent_to_accountant'=>['exported'],
 ];
 public const CREATE_STATUSES=['draft'=>'Draft','sent'=>'Sent','pending'=>'Pending'];
 private const BASE="SELECT ci.*, c.contractor_name, c.service_type, tc.name tax_category_name, u.name created_by_name FROM contractor_invoices ci LEFT JOIN contractors c ON c.id=ci.contractor_id LEFT JOIN tax_categories tc ON tc.id=ci.tax_category_id LEFT JOIN users u ON u.id=ci.created_by";
 public function rows(): array {return $this->db->query(self::BASE." WHERE ci.status<>'void' ORDER BY ci.invoice_date DESC, ci.id DESC")->fetchAll();}
 public function find(int $id): ?array {$s=$this->db->prepare('SELECT * FROM contractor_invoices WHERE id=?');$s->execute([$id]);return $s->fetch()?:null;}
 public function findForView(int $id): ?array {$s=$this->db->prepare(self::BASE.' WHERE ci.id=?');$s->execute([$id]);return $s->fetch()?:null;}
 public function contractors(): array {return $this->db->query('SELECT id,contractor_name,service_type FROM contractors ORDER BY contractor_name')->fetchAll();}
 public function taxCategories(): array {
     try {
         return $this->db->query("SELECT id,name FROM tax_categories WHERE COALESCE(status,'active')='active' ORDER BY sort_order,name")->fetchAll();
     } catch (\Throwable $e) {
         return $this->db->query('SELECT id,name FROM tax_categories ORDER BY sort_order,name')->fetchAll();
     }
 }
 public function create(array $d,int $by): int {$s=$this->db->prepare('INSERT INTO contractor_invoices (contractor_id,invoice_number,invoice_date,due_date,net_amount,vat_rate,vat_amount,gross_amount,tax_category_id,bank_reference,status,paid_date,attachment_file,notes,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');$s->execute([$d['contractor_id'],$d['invoice_number'],$d['invoice_date'],$d['due_date']?:null,$d['net_amount'],$d['vat_rate'],$d['vat_amount'],$d['gross_amount'],$d['tax_category_id']?:null,$d['bank_reference']?:null,$d['status'],$d['paid_date']?:null,$d['attachment_file']?:null,$d['notes']?:null,$by]);return (int)$this->db->lastInsertId();}
 public function update(int $id,array $d): void {$this->db->prepare('UPDATE contractor_invoices SET contractor_id=?,invoice_number=?,invoice_date=?,due_date=?,net_amount=?,vat_rate=?,vat_amount=?,gross_amount=?,tax_category_id=?,bank_reference=?,status=?,paid_date=?,attachment_file=?,notes=? WHERE id=?')->execute([$d['contractor_id'],$d['invoice_number'],$d['invoice_date'],$d['due_date']?:null,$d['net_amount'],$d['vat_rate'],$d['vat_amount'],$d['gross_amount'],$d['tax_category_id']?:null,$d['bank_reference']?:null,$d['status'],$d['paid_date']?:null,$d['attachment_file']?:null,$d['notes']?:null,$id]);}
 public function kpis(): array {return ['pending'=>(int)$this->db->query("SELECT COUNT(*) FROM contractor_invoices WHERE status IN ('sent','pending','part_paid','overdue')")->fetchColumn(),'paid'=>(int)$this->db->query("SELECT COUNT(*) FROM contractor_invoices WHERE status='paid'")->fetchColumn(),'overdue'=>(int)$this->db->query("SELECT COUNT(*) FROM contractor_invoices WHERE due_date<CURDATE() AND status NOT IN ('paid','cancelled','exported','void')")->fetchColumn(),'outstanding'=>(float)$this->db->query("SELECT COALESCE(SUM(gross_amount),0) FROM contractor_invoices WHERE status IN ('sent','pending','part_paid','overdue')")->fetchColumn()];}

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
  * Commercial advance only. Does not replace Accounts payment posting.
  * @return array{ok:bool,message:string,from:?string,to:?string}
  */
 public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
 {
  $row = $this->find($id);
  if (!$row) {
   return ['ok' => false, 'message' => 'Contractor invoice not found.', 'from' => null, 'to' => null];
  }
  $from = (string)$row['status'];
  if (in_array($from, ['paid', 'cancelled', 'exported', 'void'], true)) {
   return ['ok' => false, 'message' => "Invoice is {$from}; commercial status cannot advance.", 'from' => $from, 'to' => null];
  }
  if (in_array($from, ['part_paid', 'overdue'], true)) {
   return ['ok' => false, 'message' => "Invoice is {$from}; use Accounts & Tax for payment updates.", 'from' => $from, 'to' => null];
  }
  if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
   return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
  }

  $sets = ['status=?'];
  $params = [$to];
  try {
   $col = $this->db->query(
    "SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'contractor_invoices' AND COLUMN_NAME = 'status_changed_at'"
   )->fetchColumn();
   if ((int)$col > 0) {
    $sets[] = 'status_changed_at=NOW()';
   }
  } catch (\Throwable $e) {
  }
  $params[] = $id;
  $this->db->prepare('UPDATE contractor_invoices SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

  return [
   'ok' => true,
   'message' => 'Status advanced from ' . $from . ' to ' . $to . '.',
   'from' => $from,
   'to' => $to,
  ];
 }

 public function void(int $id, string $reason): array
 {
  $row = $this->find($id);
  if (!$row) {
   return ['ok' => false, 'message' => 'Contractor invoice not found.'];
  }
  $from = (string)($row['status'] ?? '');
  if ($from === 'void') {
   return ['ok' => false, 'message' => 'Invoice is already void.'];
  }
  if (in_array($from, ['paid', 'part_paid', 'exported'], true)) {
   return ['ok' => false, 'message' => "Cannot void an invoice that is {$from}."];
  }
  if (!empty($row['paid_date']) || trim((string)($row['bank_reference'] ?? '')) !== '') {
   return ['ok' => false, 'message' => 'Cannot void an invoice that has paid date or bank reference evidence. Clear payment posting in Accounts first.'];
  }
  $result = SoftLifecycle::void(
   'contractor_invoices',
   $id,
   $reason,
   'Contractor Invoices',
   'contractor_invoice',
   $row['invoice_number'] ?? ('#' . $id)
  );
  if ($result['ok']) {
   try {
    $this->db->prepare(
     "UPDATE contractor_invoice_items SET status='void' WHERE contractor_invoice_id=? AND COALESCE(status,'active')<>'void'"
    )->execute([$id]);
   } catch (\Throwable $e) {
   }
  }
  return $result;
 }

 public function delete(int $id): void
 {
  throw new \RuntimeException('Hard delete disabled for contractor invoices. Use SoftLifecycle::void() with a mandatory reason.');
 }
}
