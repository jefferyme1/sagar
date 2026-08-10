<?php
namespace App\Models;
use App\Core\Model;
use App\Services\SoftLifecycle;

class SupplierInvoice extends Model
{
 public const STATUS=['draft'=>'Draft','received'=>'Received','pending'=>'Payment Pending','part_paid'=>'Part Paid','paid'=>'Paid','overdue'=>'Overdue','cancelled'=>'Cancelled','sent_to_accountant'=>'Sent to Accountant','void'=>'Void'];
 /** Commercial receive path only. Payment posting (part_paid/paid/overdue) via Accounts & Tax — not gated here. Void via SoftLifecycle. No e-sign. */
 public const TRANSITIONS=[
  'draft'=>['received','pending'],
  'received'=>['pending','sent_to_accountant'],
  'pending'=>['sent_to_accountant'],
 ];
 private const BASE="SELECT si.*,s.company_name,s.portal_url,s.portal_username,s.portal_credential_id,pr.request_number,gr.receiving_number,tc.name tax_category_name,u.name created_by_name,sp.site_name,sp.site_code FROM supplier_invoices si LEFT JOIN suppliers s ON s.id=si.supplier_id LEFT JOIN purchase_requests pr ON pr.id=si.purchase_request_id LEFT JOIN goods_receivings gr ON gr.id=si.goods_receiving_id LEFT JOIN tax_categories tc ON tc.id=si.tax_category_id LEFT JOIN users u ON u.id=si.created_by LEFT JOIN site_profiles sp ON sp.id=si.site_id";
 public function rows(): array {
  $scope=\App\Helpers\Auth::siteScopeSql('si.site_id');
  $s=$this->db->prepare(self::BASE." WHERE si.payment_status<>'void' AND {$scope['sql']} ORDER BY si.invoice_date DESC,si.id DESC");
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
  $prId=(int)($d['purchase_request_id']??0);
  if($prId){
   try{$s=$this->db->prepare('SELECT site_id FROM purchase_requests WHERE id=? AND site_id IS NOT NULL');$s->execute([$prId]);$from=$s->fetchColumn();if($from){$d['site_id']=(int)$from;return $d;}}catch(\Throwable $e){}
  }
  $grId=(int)($d['goods_receiving_id']??0);
  if($grId){
   try{$s=$this->db->prepare('SELECT site_id FROM goods_receivings WHERE id=? AND site_id IS NOT NULL');$s->execute([$grId]);$from=$s->fetchColumn();if($from){$d['site_id']=(int)$from;return $d;}}catch(\Throwable $e){}
  }
  $d['site_id']=null;
  return $d;
 }
 public function find(int $id): ?array {$q=$this->db->prepare('SELECT * FROM supplier_invoices WHERE id=?');$q->execute([$id]);return $q->fetch()?:null;}
 public function findForView(int $id): ?array {$q=$this->db->prepare(self::BASE.' WHERE si.id=?');$q->execute([$id]);return $q->fetch()?:null;}
 public function suppliers(): array {return $this->db->query('SELECT id,company_name,default_payment_terms_code FROM suppliers ORDER BY company_name')->fetchAll();}
 public function purchaseRequests(): array {return $this->db->query('SELECT id,request_number,supplier_id,total_amount,payment_terms_code,payment_due_date FROM purchase_requests ORDER BY order_date DESC LIMIT 200')->fetchAll();}
 public function goodsReceivings(): array {return $this->db->query("SELECT id,receiving_number,purchase_request_id,supplier_id,received_date,supplier_invoice_reference,status FROM goods_receivings WHERE status IN ('inspected','accepted') ORDER BY received_date DESC LIMIT 200")->fetchAll();}
 public function taxCategories(): array {
     try {
         return $this->db->query("SELECT id,name FROM tax_categories WHERE COALESCE(status,'active')='active' ORDER BY sort_order,name")->fetchAll();
     } catch (\Throwable $e) {
         return $this->db->query('SELECT id,name FROM tax_categories ORDER BY sort_order,name')->fetchAll();
     }
 }
 public function create(array $d,int $by): int {$d=$this->applySiteId($d);$n=$this->nextNumber();$s=$this->db->prepare('INSERT INTO supplier_invoices (invoice_number,supplier_id,purchase_request_id,goods_receiving_id,supplier_invoice_number,invoice_date,delivery_date,due_date,payment_terms_code,payment_terms_days,payment_terms_label,net_amount,vat_amount,gross_amount,match_status,expected_net_amount,variance_amount,payment_status,paid_date,bank_reference,tax_category_id,attachment_file,notes,created_by,received_at,site_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');$s->execute([$n,$d['supplier_id'],$d['purchase_request_id']?:null,$d['goods_receiving_id']?:null,$d['supplier_invoice_number']?:null,$d['invoice_date'],$d['delivery_date']?:null,$d['due_date']?:null,$d['payment_terms_code'],$d['payment_terms_days'],$d['payment_terms_label'],$d['net_amount'],$d['vat_amount'],$d['gross_amount'],$d['match_status'],$d['expected_net_amount'],$d['variance_amount'],$d['payment_status'],$d['paid_date']?:null,$d['bank_reference']?:null,$d['tax_category_id']?:null,$d['attachment_file']?:null,$d['notes']?:null,$by,$d['payment_status']!=='draft'?date('Y-m-d H:i:s'):null,$d['site_id']]);return (int)$this->db->lastInsertId();}
 public function update(int $id,array $d): void {$d=$this->applySiteId($d);$this->db->prepare("UPDATE supplier_invoices SET supplier_id=?,purchase_request_id=?,goods_receiving_id=?,supplier_invoice_number=?,invoice_date=?,delivery_date=?,due_date=?,payment_terms_code=?,payment_terms_days=?,payment_terms_label=?,net_amount=?,vat_amount=?,gross_amount=?,match_status=?,expected_net_amount=?,variance_amount=?,payment_status=?,paid_date=?,bank_reference=?,tax_category_id=?,attachment_file=?,notes=?,site_id=?,received_at=CASE WHEN ?<>'draft' AND received_at IS NULL THEN NOW() ELSE received_at END WHERE id=?")->execute([$d['supplier_id'],$d['purchase_request_id']?:null,$d['goods_receiving_id']?:null,$d['supplier_invoice_number']?:null,$d['invoice_date'],$d['delivery_date']?:null,$d['due_date']?:null,$d['payment_terms_code'],$d['payment_terms_days'],$d['payment_terms_label'],$d['net_amount'],$d['vat_amount'],$d['gross_amount'],$d['match_status'],$d['expected_net_amount'],$d['variance_amount'],$d['payment_status'],$d['paid_date']?:null,$d['bank_reference']?:null,$d['tax_category_id']?:null,$d['attachment_file']?:null,$d['notes']?:null,$d['site_id'],$d['payment_status'],$id]);}
 public function items(int $id): array {try{$s=$this->db->prepare("SELECT * FROM supplier_invoice_items WHERE supplier_invoice_id=? AND COALESCE(status,'active')<>'void' ORDER BY id");$s->execute([$id]);return $s->fetchAll();}catch(\Throwable $e){try{$s=$this->db->prepare('SELECT * FROM supplier_invoice_items WHERE supplier_invoice_id=? ORDER BY id');$s->execute([$id]);return $s->fetchAll();}catch(\Throwable $e2){return [];}}}

 /**
  * Replace line set without hard DELETE: soft-void prior active lines, then INSERT new active rows.
  */
 public function saveItems(int $id, array $items): void
 {
  try {
   $this->db->prepare(
    "UPDATE supplier_invoice_items SET status='void' WHERE supplier_invoice_id=? AND COALESCE(status,'active')<>'void'"
   )->execute([$id]);
  } catch (\Throwable $e) {
   throw new \RuntimeException('Hard delete disabled for supplier invoice line items. Soft-void requires status column (migration 170).');
  }
  $s = $this->db->prepare('INSERT INTO supplier_invoice_items (supplier_invoice_id,product_id,product_name,batch_mode,stock_batch_id,batch_number,expiry_date,quantity,list_price,unit_price,discount_percent,rebate_per_unit,discount_rebate_per_unit,net_unit_cost,vat_rate,vat_amount,line_total,gross_amount,notes) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
  foreach ($items as $i) {
   $s->execute([$id,$i['product_id']?:null,$i['product_name'],$i['batch_mode'],$i['stock_batch_id']?:null,$i['batch_number']?:null,$i['expiry_date']?:null,$i['quantity'],$i['rate'],$i['rate'],$i['discount_percent'],$i['discount_rebate_per_unit'],$i['discount_rebate_per_unit'],$i['effective_rate'],$i['vat_rate'],$i['vat_amount'],$i['line_total'],$i['gross_amount'],$i['notes']?:null]);
  }
 }

 public function kpis(): array {return ['pending'=>(int)$this->db->query("SELECT COUNT(*) FROM supplier_invoices WHERE payment_status IN ('received','pending','part_paid','overdue')")->fetchColumn(),'paid'=>(int)$this->db->query("SELECT COUNT(*) FROM supplier_invoices WHERE payment_status='paid'")->fetchColumn(),'overdue'=>(int)$this->db->query("SELECT COUNT(*) FROM supplier_invoices WHERE due_date<CURDATE() AND payment_status NOT IN ('paid','cancelled','void')")->fetchColumn(),'outstanding'=>(float)$this->db->query("SELECT COALESCE(SUM(gross_amount),0) FROM supplier_invoices WHERE payment_status IN ('received','pending','part_paid','overdue')")->fetchColumn()];}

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
   return ['ok' => false, 'message' => 'Supplier invoice not found.', 'from' => null, 'to' => null];
  }
  $from = (string)$row['payment_status'];
  if (in_array($from, ['paid', 'cancelled', 'void'], true)) {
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
  if (in_array($to, ['received', 'pending'], true)) {
   $sets[] = 'received_at=COALESCE(received_at,NOW())';
  }
  try {
   $col = $this->db->query(
    "SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'supplier_invoices' AND COLUMN_NAME = 'status_changed_at'"
   )->fetchColumn();
   if ((int)$col > 0) {
    $sets[] = 'status_changed_at=NOW()';
   }
  } catch (\Throwable $e) {
  }
  $params[] = $id;
  $this->db->prepare('UPDATE supplier_invoices SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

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
   return ['ok' => false, 'message' => 'Supplier invoice not found.'];
  }
  $from = (string)($row['payment_status'] ?? '');
  if ($from === 'void') {
   return ['ok' => false, 'message' => 'Invoice is already void.'];
  }
  if (in_array($from, ['paid', 'part_paid'], true)) {
   return ['ok' => false, 'message' => "Cannot void an invoice that is {$from}."];
  }
  if (!empty($row['paid_date']) || trim((string)($row['bank_reference'] ?? '')) !== '') {
   return ['ok' => false, 'message' => 'Cannot void an invoice that has paid date or bank reference evidence. Clear payment posting in Accounts first.'];
  }
  $result = SoftLifecycle::void(
   'supplier_invoices',
   $id,
   $reason,
   'Supplier Invoices',
   'supplier_invoice',
   $row['invoice_number'] ?? ('#' . $id),
   null,
   'payment_status'
  );
  if ($result['ok']) {
   try {
    $this->db->prepare(
     "UPDATE supplier_invoice_items SET status='void' WHERE supplier_invoice_id=? AND COALESCE(status,'active')<>'void'"
    )->execute([$id]);
   } catch (\Throwable $e) {
   }
  }
  return $result;
 }

 public function delete(int $id): void
 {
  throw new \RuntimeException('Hard delete disabled for supplier invoices. Use SoftLifecycle::void() with a mandatory reason.');
 }

 private function nextNumber(): string {$y=date('Y');$q=$this->db->prepare('SELECT invoice_number FROM supplier_invoices WHERE invoice_number LIKE ? ORDER BY id DESC LIMIT 1');$q->execute(["SI-$y-%"]);$last=$q->fetchColumn();$n=($last&&preg_match('/(\d+)$/',$last,$m))?((int)$m[1]+1):1;return sprintf('SI-%s-%04d',$y,$n);}
}
