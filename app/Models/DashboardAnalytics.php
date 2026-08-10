<?php
namespace App\Models;
use App\Core\Model;
class DashboardAnalytics extends Model
{
 public function summary(): array
 {
  $qi=fn($sql)=>(int)$this->db->query($sql)->fetchColumn();
  $qm=fn($sql)=>(float)$this->db->query($sql)->fetchColumn();
  $out=[];
  foreach([
   'open_capas'=>"SELECT COUNT(*) FROM capas WHERE status NOT IN ('completed','closed','void')",
   'open_deviations'=>"SELECT COUNT(*) FROM deviations WHERE status NOT IN ('closed','void')",
   'open_recalls'=>"SELECT COUNT(*) FROM recalls WHERE status NOT IN ('closed','void')",
   'stock_expiring_90'=>"SELECT COUNT(*) FROM stock_batches WHERE expiry_date<=DATE_ADD(CURDATE(),INTERVAL 90 DAY) AND quantity_available>0 AND status<>'void'",
   'training_overdue'=>"SELECT COUNT(*) FROM training_matrix WHERE due_date<CURDATE() AND status NOT IN ('completed','not_applicable','void')",
   'calibration_due_60'=>"SELECT COUNT(*) FROM calibration_certificates WHERE next_due_date<=DATE_ADD(CURDATE(),INTERVAL 60 DAY) AND status<>'void'",
  ] as $k=>$sql){try{$out[$k]=$qi($sql);}catch(\Exception $e){$out[$k]=0;}}
  try{
   $out['accounts_outstanding']=$qm("SELECT (SELECT COALESCE(SUM(gross_amount),0) FROM customer_invoices WHERE invoice_type='final' AND payment_status IN ('sent','pending','part_paid','overdue')) + (SELECT COALESCE(SUM(gross_amount),0) FROM supplier_invoices WHERE payment_status IN ('received','pending','part_paid','overdue'))");
  }catch(\Exception $e){$out['accounts_outstanding']=0.0;}
  return $out;
 }
 public function deviationTrend(): array { return $this->safeAll("SELECT DATE_FORMAT(deviation_date,'%Y-%m') period, COUNT(*) count FROM deviations WHERE status<>'void' GROUP BY period ORDER BY period DESC LIMIT 12"); }
 public function capaByStatus(): array { return $this->safeAll("SELECT status, COUNT(*) count FROM capas WHERE status<>'void' GROUP BY status ORDER BY count DESC"); }
 public function stockRisk(): array { return $this->safeAll("SELECT status, COUNT(*) batches, COALESCE(SUM(quantity_available),0) qty FROM stock_batches WHERE status<>'void' GROUP BY status ORDER BY batches DESC"); }
 public function trainingByStatus(): array { return $this->safeAll("SELECT status, COUNT(*) count FROM training_matrix WHERE status<>'void' GROUP BY status ORDER BY count DESC"); }
 public function vatByPeriod(): array { return $this->safeAll("SELECT period, source, vat_amount, gross_amount FROM (SELECT DATE_FORMAT(invoice_date,'%Y-%m') period, 'Customer invoices' source, COALESCE(SUM(vat_amount),0) vat_amount, COALESCE(SUM(gross_amount),0) gross_amount FROM customer_invoices WHERE invoice_type='final' AND payment_status NOT IN ('draft','cancelled','void') GROUP BY period UNION ALL SELECT DATE_FORMAT(invoice_date,'%Y-%m'), 'Supplier invoices', COALESCE(SUM(vat_amount),0), COALESCE(SUM(gross_amount),0) FROM supplier_invoices WHERE payment_status NOT IN ('draft','cancelled','void') GROUP BY period UNION ALL SELECT DATE_FORMAT(invoice_date,'%Y-%m'), 'Contractor', COALESCE(SUM(vat_amount),0), COALESCE(SUM(gross_amount),0) FROM contractor_invoices WHERE status NOT IN ('cancelled','void') GROUP BY period) x ORDER BY period DESC, source LIMIT 36"); }
 public function saveSnapshot(int $by): int { $data=['summary'=>$this->summary(),'deviation_trend'=>$this->deviationTrend(),'capa_status'=>$this->capaByStatus(),'stock_risk'=>$this->stockRisk(),'training_status'=>$this->trainingByStatus(),'vat_period'=>$this->vatByPeriod()]; $s=$this->db->prepare('INSERT INTO dashboard_analytics_snapshots (snapshot_date,summary_json,created_by) VALUES (?,?,?)'); $s->execute([date('Y-m-d'),json_encode($data),$by]); return (int)$this->db->lastInsertId(); }
 public function snapshots(): array { return $this->safeAll('SELECT s.*, u.name created_by_name FROM dashboard_analytics_snapshots s LEFT JOIN users u ON u.id=s.created_by ORDER BY s.created_at DESC LIMIT 20'); }
 private function safeAll(string $sql): array { try{return $this->db->query($sql)->fetchAll();}catch(\Exception $e){return [];} }
}
