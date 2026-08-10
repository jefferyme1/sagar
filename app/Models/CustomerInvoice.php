<?php
namespace App\Models;
use App\Core\Model;
use App\Services\SoftLifecycle;

class CustomerInvoice extends Model
{
 public const TYPES=['proforma'=>'Proforma','final'=>'Final Invoice'];
 public const STATUS=['draft'=>'Draft','sent'=>'Sent','pending'=>'Payment Pending','part_paid'=>'Part Paid','paid'=>'Paid','overdue'=>'Overdue','cancelled'=>'Cancelled','credit_note_issued'=>'Credit Note Issued','sent_to_accountant'=>'Sent to Accountant','void'=>'Void'];
 /** Commercial issue path only. Payment posting (part_paid/paid/overdue/credit_note_issued) via Accounts & Tax — not gated here. Void via SoftLifecycle. No e-sign. */
 public const TRANSITIONS=[
  'draft'=>['sent','pending'],
  'sent'=>['pending','sent_to_accountant'],
  'pending'=>['sent_to_accountant'],
 ];
 private const BASE="SELECT ci.*,c.customer_name,so.order_number,src.invoice_number source_proforma_number,cr.credit_number,u.name created_by_name,sp.site_name,sp.site_code FROM customer_invoices ci LEFT JOIN customers c ON c.id=ci.customer_id LEFT JOIN sales_orders so ON so.id=ci.sales_order_id LEFT JOIN customer_invoices src ON src.id=ci.source_proforma_id LEFT JOIN credit_notes cr ON cr.id=ci.credit_note_id LEFT JOIN users u ON u.id=ci.created_by LEFT JOIN site_profiles sp ON sp.id=ci.site_id";
 public function rows(): array {
  $scope=\App\Helpers\Auth::siteScopeSql('ci.site_id');
  $s=$this->db->prepare(self::BASE." WHERE ci.payment_status<>'void' AND {$scope['sql']} ORDER BY ci.invoice_date DESC,ci.id DESC");
  $s->execute($scope['params']);
  return $s->fetchAll();
 }
 /** @return list<array{id:int,site_code:?string,site_name:string}> */
 public function siteProfiles(): array {
  try{return $this->db->query("SELECT id, site_code, site_name FROM site_profiles WHERE status IN ('active','under_review') ORDER BY site_name")->fetchAll();}
  catch(\Throwable $e){return [];}
 }
 public function applySiteId(array $d): array {
  $siteId=(int)($d['site_id']??0)?:null;
  if($siteId){
   try{$s=$this->db->prepare('SELECT id FROM site_profiles WHERE id=?');$s->execute([$siteId]);if($s->fetchColumn()){$d['site_id']=$siteId;return $d;}}catch(\Throwable $e){}
  }
  $soId=(int)($d['sales_order_id']??0);
  if($soId){
   try{$s=$this->db->prepare('SELECT site_id FROM sales_orders WHERE id=? AND site_id IS NOT NULL');$s->execute([$soId]);$from=$s->fetchColumn();if($from){$d['site_id']=(int)$from;return $d;}}catch(\Throwable $e){}
  }
  $d['site_id']=null;
  return $d;
 }
 public function find(int $id): ?array {$s=$this->db->prepare('SELECT * FROM customer_invoices WHERE id=?');$s->execute([$id]);return $s->fetch()?:null;}
 public function findForView(int $id): ?array {$s=$this->db->prepare(self::BASE.' WHERE ci.id=?');$s->execute([$id]);return $s->fetch()?:null;}
 public function customers(): array {return $this->db->query('SELECT id,customer_name,default_payment_terms_code FROM customers ORDER BY customer_name')->fetchAll();}
 public function orders(): array {return $this->db->query('SELECT id,order_number,customer_id,total_amount,subtotal,vat_amount,payment_terms_code,payment_due_date FROM sales_orders ORDER BY order_date DESC LIMIT 200')->fetchAll();}
 public function creditNotes(): array {try{return $this->db->query("SELECT id,credit_number,party_name FROM credit_notes WHERE status<>'void' ORDER BY credit_date DESC")->fetchAll();}catch(\Exception $e){return [];} }
 public function creditNotesForInvoice(int $id): array {try{$s=$this->db->prepare("SELECT * FROM credit_notes WHERE customer_invoice_id=? AND status<>'void' ORDER BY credit_date,id");$s->execute([$id]);return $s->fetchAll();}catch(\Throwable $e){return [];}}
 public function create(array $d,int $by): int {$d=$this->applySiteId($d);$num=$this->nextNumber($d['invoice_type']);$s=$this->db->prepare('INSERT INTO customer_invoices (invoice_number,invoice_type,source_proforma_id,customer_id,sales_order_id,customer_po_number,invoice_date,due_date,payment_terms_code,payment_terms_days,payment_terms_label,net_amount,vat_amount,gross_amount,payment_status,paid_date,bank_reference,batch_details_added,final_invoice_generated,credit_note_id,notes,created_by,issued_at,site_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');$s->execute([$num,$d['invoice_type'],$d['source_proforma_id']?:null,$d['customer_id'],$d['sales_order_id']?:null,$d['customer_po_number']?:null,$d['invoice_date'],$d['due_date']?:null,$d['payment_terms_code'],$d['payment_terms_days'],$d['payment_terms_label'],$d['net_amount'],$d['vat_amount'],$d['gross_amount'],$d['payment_status'],$d['paid_date']?:null,$d['bank_reference']?:null,!empty($d['batch_details_added'])?1:0,!empty($d['final_invoice_generated'])?1:0,$d['credit_note_id']?:null,$d['notes']?:null,$by,$d['payment_status']!=='draft'?date('Y-m-d H:i:s'):null,$d['site_id']]);return (int)$this->db->lastInsertId();}
 public function update(int $id,array $d): void {$d=$this->applySiteId($d);$this->db->prepare("UPDATE customer_invoices SET invoice_type=?,source_proforma_id=?,customer_id=?,sales_order_id=?,customer_po_number=?,invoice_date=?,due_date=?,payment_terms_code=?,payment_terms_days=?,payment_terms_label=?,net_amount=?,vat_amount=?,gross_amount=?,payment_status=?,paid_date=?,bank_reference=?,batch_details_added=?,final_invoice_generated=?,credit_note_id=?,notes=?,site_id=?,issued_at=CASE WHEN ?<>'draft' AND issued_at IS NULL THEN NOW() ELSE issued_at END WHERE id=?")->execute([$d['invoice_type'],$d['source_proforma_id']?:null,$d['customer_id'],$d['sales_order_id']?:null,$d['customer_po_number']?:null,$d['invoice_date'],$d['due_date']?:null,$d['payment_terms_code'],$d['payment_terms_days'],$d['payment_terms_label'],$d['net_amount'],$d['vat_amount'],$d['gross_amount'],$d['payment_status'],$d['paid_date']?:null,$d['bank_reference']?:null,!empty($d['batch_details_added'])?1:0,!empty($d['final_invoice_generated'])?1:0,$d['credit_note_id']?:null,$d['notes']?:null,$d['site_id'],$d['payment_status'],$id]);}
 public function items(int $id): array {try{$s=$this->db->prepare("SELECT * FROM customer_invoice_items WHERE customer_invoice_id=? AND COALESCE(status,'active')<>'void' ORDER BY id");$s->execute([$id]);return $s->fetchAll();}catch(\Throwable $e){try{$s=$this->db->prepare('SELECT * FROM customer_invoice_items WHERE customer_invoice_id=? ORDER BY id');$s->execute([$id]);return $s->fetchAll();}catch(\Throwable $e2){return [];}}}

 /**
  * Replace line set without hard DELETE: soft-void prior active lines, then INSERT new active rows.
  */
 public function saveItems(int $id, array $items): void
 {
  try {
   $this->db->prepare(
    "UPDATE customer_invoice_items SET status='void' WHERE customer_invoice_id=? AND COALESCE(status,'active')<>'void'"
   )->execute([$id]);
  } catch (\Throwable $e) {
   throw new \RuntimeException('Hard delete disabled for customer invoice line items. Soft-void requires status column (migration 169).');
  }
  $s = $this->db->prepare('INSERT INTO customer_invoice_items (customer_invoice_id,product_id,product_name,batch_mode,stock_batch_id,batch_number,expiry_date,quantity,list_price,unit_price,discount_percent,rebate_per_unit,discount_rebate_per_unit,cost_basis,margin_per_unit,vat_rate,vat_amount,line_total,gross_amount,notes) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
  foreach ($items as $i) {
   $s->execute([$id,$i['product_id']?:null,$i['product_name'],$i['batch_mode'],$i['stock_batch_id']?:null,$i['batch_number']?:null,$i['expiry_date']?:null,$i['quantity'],$i['rate'],$i['rate'],$i['discount_percent'],$i['discount_rebate_per_unit'],$i['discount_rebate_per_unit'],0,0,$i['vat_rate'],$i['vat_amount'],$i['line_total'],$i['gross_amount'],$i['notes']?:null]);
  }
 }

 public function markProformaConverted(int $id): void {$this->db->prepare('UPDATE customer_invoices SET final_invoice_generated=1 WHERE id=? AND invoice_type=\'proforma\'')->execute([$id]);}
 public function kpis(): array {return ['draft'=>(int)$this->db->query("SELECT COUNT(*) FROM customer_invoices WHERE payment_status='draft'")->fetchColumn(),'pending'=>(int)$this->db->query("SELECT COUNT(*) FROM customer_invoices WHERE payment_status IN ('sent','pending','part_paid','overdue')")->fetchColumn(),'paid'=>(int)$this->db->query("SELECT COUNT(*) FROM customer_invoices WHERE payment_status='paid'")->fetchColumn(),'outstanding'=>(float)$this->db->query("SELECT COALESCE(SUM(gross_amount),0) FROM customer_invoices WHERE payment_status IN ('sent','pending','part_paid','overdue')")->fetchColumn()];}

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
   return ['ok' => false, 'message' => 'Customer invoice not found.', 'from' => null, 'to' => null];
  }
  $from = (string)$row['payment_status'];
  if (in_array($from, ['paid', 'cancelled', 'void', 'credit_note_issued'], true)) {
   return ['ok' => false, 'message' => "Invoice is {$from}; commercial status cannot advance.", 'from' => $from, 'to' => null];
  }
  if (in_array($from, ['part_paid', 'overdue', 'sent_to_accountant'], true)) {
   return ['ok' => false, 'message' => "Invoice is {$from}; use Accounts & Tax for payment updates.", 'from' => $from, 'to' => null];
  }
  if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
   return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
  }

  $sets = ['payment_status=?'];
  $params = [$to];
  if (in_array($to, ['sent', 'pending'], true)) {
   $sets[] = 'issued_at=COALESCE(issued_at,NOW())';
  }
  try {
   $col = $this->db->query(
    "SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'customer_invoices' AND COLUMN_NAME = 'status_changed_at'"
   )->fetchColumn();
   if ((int)$col > 0) {
    $sets[] = 'status_changed_at=NOW()';
   }
  } catch (\Throwable $e) {
  }
  $params[] = $id;
  $this->db->prepare('UPDATE customer_invoices SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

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
   return ['ok' => false, 'message' => 'Customer invoice not found.'];
  }
  $from = (string)($row['payment_status'] ?? '');
  if ($from === 'void') {
   return ['ok' => false, 'message' => 'Invoice is already void.'];
  }
  if (in_array($from, ['paid', 'part_paid', 'credit_note_issued'], true)) {
   return ['ok' => false, 'message' => "Cannot void an invoice that is {$from}."];
  }
  if (!empty($row['paid_date']) || trim((string)($row['bank_reference'] ?? '')) !== '') {
   return ['ok' => false, 'message' => 'Cannot void an invoice that has paid date or bank reference evidence. Clear payment posting in Accounts first.'];
  }
  $result = SoftLifecycle::void(
   'customer_invoices',
   $id,
   $reason,
   'Customer Invoices',
   'customer_invoice',
   $row['invoice_number'] ?? ('#' . $id),
   null,
   'payment_status'
  );
  if ($result['ok']) {
   try {
    $this->db->prepare(
     "UPDATE customer_invoice_items SET status='void' WHERE customer_invoice_id=? AND COALESCE(status,'active')<>'void'"
    )->execute([$id]);
   } catch (\Throwable $e) {
   }
  }
  return $result;
 }

 public function delete(int $id): void
 {
  throw new \RuntimeException('Hard delete disabled for customer invoices. Use SoftLifecycle::void() with a mandatory reason.');
 }

 private function nextNumber(string $type): string {$p=$type==='proforma'?'PRO':'CI';$y=date('Y');$s=$this->db->prepare('SELECT invoice_number FROM customer_invoices WHERE invoice_number LIKE ? ORDER BY id DESC LIMIT 1');$s->execute(["$p-$y-%"]);$last=$s->fetchColumn();$n=($last&&preg_match('/(\d+)$/',$last,$m))?((int)$m[1]+1):1;return sprintf('%s-%s-%04d',$p,$y,$n);}
}
