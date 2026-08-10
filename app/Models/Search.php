<?php
namespace App\Models;
use App\Core\Model;

class Search extends Model
{
    public const MODULES = [
        'customers'=>'Customers','suppliers'=>'Suppliers','contractors'=>'Contractors','products'=>'Products','stock_batches'=>'Batch / Stock','sales_orders'=>'Sales Orders','purchase_requests'=>'Purchase Requests','dispatches'=>'Dispatch','customer_invoices'=>'Customer Invoices','supplier_invoices'=>'Supplier Invoices','contractor_invoices'=>'Contractor Invoices','sops'=>'SOPs','capas'=>'CAPA','deviations'=>'Deviations','recalls'=>'Recalls','documents'=>'Documents','evidence_attachments'=>'Evidence','temperature'=>'Temperature','technical_agreements'=>'Technical Agreements','communication_logs'=>'Communications'
    ];

    private ?bool $hasSiteId = null;

    public function search(array $f, callable $can, int $minLen = 2): array
    {
        $q=trim($f['q']??''); if(strlen($q)<$minLen && empty($f['module']) && empty($f['site_id']) && empty($f['site'])) return [];
        $like='%'.$q.'%'; $rows=[]; $params=[]; $where=['1=1'];
        if($q!==''){ $where[]='(title LIKE ? OR summary LIKE ? OR search_text LIKE ? OR reference LIKE ?)'; array_push($params,$like,$like,$like,$like); }
        if(!empty($f['module'])){ $where[]='module=?'; $params[]=$f['module']; }
        if(!empty($f['status'])){ $where[]='status=?'; $params[]=$f['status']; }
        $siteId = (int)($f['site_id'] ?? 0);
        if ($siteId > 0 && $this->hasSiteIdColumn()) {
            $where[] = 'site_id=?';
            $params[] = $siteId;
        } elseif (!empty($f['site'])) {
            $where[] = 'site LIKE ?';
            $params[] = '%' . $f['site'] . '%';
        }
        if(!empty($f['date_from'])){ $where[]='date_ref>=?'; $params[]=$f['date_from']; }
        if(!empty($f['date_to'])){ $where[]='date_ref<=?'; $params[]=$f['date_to']; }
        $sql='SELECT * FROM search_index WHERE '.implode(' AND ',$where).' ORDER BY rank_score DESC, date_ref DESC, updated_at DESC LIMIT 200';
        try{ $s=$this->db->prepare($sql); $s->execute($params); $all=$s->fetchAll(); }catch(\Exception $e){ $all=[]; }
        foreach($all as $r){ if($can($r['permission_slug']?:$r['module'])) $rows[]=$r; }
        return $this->group($rows);
    }

    /** Active site profiles for search filter picker. */
    public function siteProfiles(): array
    {
        try {
            return $this->db->query(
                "SELECT id, site_code, site_name FROM site_profiles WHERE status<>'inactive' ORDER BY site_name"
            )->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function suggest(string $q, callable $can): array
    {
        $q = trim($q);
        if ($q === '') {
            return [];
        }
        $groups = $this->search(['q' => $q], $can, 1);
        $out = [];
        foreach ($groups as $g => $rows) {
            foreach (array_slice($rows, 0, 4) as $r) {
                $out[] = [
                    'module' => $g,
                    'module_label' => self::MODULES[$g] ?? ucwords(str_replace('_', ' ', $g)),
                    'title' => $r['title'],
                    'summary' => $r['summary'],
                    'url' => $r['url'],
                    'reference' => $r['reference'] ?? '',
                ];
            }
        }
        return array_slice($out, 0, 12);
    }
    private function group(array $rows): array { $g=[]; foreach($rows as $r){$g[$r['module']][]=$r;} return $g; }
    public function rebuild(): int
    {
        $this->db->exec('TRUNCATE TABLE search_index'); $n=0;
        $add=function($module,$slug,$id,$title,$summary,$text,$url,$ref='',$status='',$site='',$date=null,$rank=50,$siteId=null) use (&$n){$this->insert($module,$slug,$id,$title,$summary,$text,$url,$ref,$status,$site,$date,$rank,$siteId);$n++;};
        foreach($this->safe("SELECT id,customer_name,licence_number,main_contact_name,order_email,accounts_email,quality_recall_email,city,account_status,next_review_date FROM customers") as $r) $add('customers','customers',$r['id'],$r['customer_name'],"{$r['account_status']} {$r['city']}",implode(' ',$r),'/customer/'.$r['id'],$r['licence_number'],$r['account_status'],$r['city'],$r['next_review_date'],90);
        foreach($this->safe("SELECT id,company_name,wda_licence_number,contact_name,email,city,status,next_audit_due FROM suppliers") as $r) $add('suppliers','suppliers',$r['id'],$r['company_name'],"{$r['status']} {$r['city']}",implode(' ',$r),'/supplier/'.$r['id'],$r['wda_licence_number'],$r['status'],$r['city'],$r['next_audit_due'],90);
        foreach($this->safe("SELECT id,contractor_name,service_type,main_contact,email,phone,payment_status,COALESCE(status,'active') AS status FROM contractors WHERE COALESCE(status,'active') <> 'void'") as $r) $add('contractors','premises_equipment',$r['id'],$r['contractor_name'],$r['service_type'],implode(' ',$r),'/contractor/'.$r['id'],'',$r['status'],'',null,70);
        foreach($this->safe("SELECT id,name,sku,generic_name,brand,manufacturer,status FROM products") as $r) $add('products','products',$r['id'],$r['name'],$r['sku'],implode(' ',$r),'/product/'.$r['id'],$r['sku'],$r['status'],'',null,85);
        foreach($this->safe(
            "SELECT sb.id, sb.batch_number, sb.expiry_date, sb.status, sb.site_id, sb.storage_location,
                    sp.site_name AS site_name,
                    p.name product_name, s.company_name supplier
             FROM stock_batches sb
             LEFT JOIN products p ON p.id = sb.product_id
             LEFT JOIN suppliers s ON s.id = sb.supplier_id
             LEFT JOIN site_profiles sp ON sp.id = sb.site_id"
        ) as $r) {
            $add(
                'stock_batches', 'stock_batches', $r['id'], $r['batch_number'],
                $r['product_name'] . ' exp ' . $r['expiry_date'], implode(' ', $r),
                '/batch/' . $r['id'], $r['batch_number'], $r['status'],
                $r['site_name'] ?? '', $r['expiry_date'], 100,
                !empty($r['site_id']) ? (int)$r['site_id'] : null
            );
        }
        foreach($this->safe("SELECT id,order_number,customer_po_number,status,order_date,payment_terms_label,payment_due_date,total_amount FROM sales_orders") as $r) $add('sales_orders','sales_orders',$r['id'],$r['order_number'],'PO '.$r['customer_po_number'].' · '.$r['payment_terms_label'].' · due '.$r['payment_due_date'].' · £'.$r['total_amount'],implode(' ',$r),'/sales-order/'.$r['id'],$r['order_number'],$r['status'],'',$r['order_date'],80);
        foreach($this->safe("SELECT id,request_number,status,order_date,payment_terms_label,payment_due_date,total_amount FROM purchase_requests") as $r) $add('purchase_requests','purchase_requests',$r['id'],$r['request_number'],$r['payment_terms_label'].' · due '.$r['payment_due_date'].' · £'.$r['total_amount'],implode(' ',$r),'/purchase-request/'.$r['id'],$r['request_number'],$r['status'],'',$r['order_date'],80);
        foreach($this->safe(
            "SELECT d.id, d.dispatch_number, d.status, d.dispatch_date, d.consignment_note, d.transport_company, d.site_id,
                    sp.site_name AS site_name
             FROM dispatches d
             LEFT JOIN site_profiles sp ON sp.id = d.site_id"
        ) as $r) {
            $add(
                'dispatches', 'dispatches', $r['id'], $r['dispatch_number'], $r['transport_company'],
                implode(' ', $r), '/dispatch/' . $r['id'], $r['dispatch_number'], $r['status'],
                $r['site_name'] ?? '', $r['dispatch_date'], 75,
                !empty($r['site_id']) ? (int)$r['site_id'] : null
            );
        }
        foreach($this->safe("SELECT id,invoice_number,invoice_type,payment_status,invoice_date,due_date,payment_terms_label,gross_amount,customer_po_number FROM customer_invoices") as $r) $add('customer_invoices','customer_invoices',$r['id'],$r['invoice_number'],$r['payment_status'].' · '.$r['payment_terms_label'].' · due '.$r['due_date'].' · £'.$r['gross_amount'],implode(' ',$r),'/customer-invoice/'.$r['id'],$r['invoice_number'],$r['payment_status'],'',$r['invoice_date'],82);
        foreach($this->safe("SELECT id,invoice_number,supplier_invoice_number,payment_status,invoice_date,due_date,payment_terms_label,gross_amount FROM supplier_invoices") as $r) $add('supplier_invoices','supplier_invoices',$r['id'],$r['invoice_number'],$r['supplier_invoice_number'].' · '.$r['payment_terms_label'].' · due '.$r['due_date'].' · £'.$r['gross_amount'],implode(' ',$r),'/supplier-invoice/'.$r['id'],$r['invoice_number'],$r['payment_status'],'',$r['invoice_date'],82);
        foreach($this->safe("SELECT id,invoice_number,status,invoice_date,gross_amount FROM contractor_invoices WHERE status<>'void'") as $r) $add('contractor_invoices','contractor_invoices',$r['id'],$r['invoice_number'],'£'.$r['gross_amount'],implode(' ',$r),'/contractor-invoice/'.$r['id'],$r['invoice_number'],$r['status'],'',$r['invoice_date'],78);
        foreach($this->safe(
            "SELECT s.id, s.sop_number, s.title, s.version, s.status, s.review_date, s.site_id,
                    sp.site_name AS site_name
             FROM sops s
             LEFT JOIN site_profiles sp ON sp.id = s.site_id"
        ) as $r) {
            $add(
                'sops', 'sops', $r['id'], $r['sop_number'] . ' ' . $r['title'], 'v' . $r['version'],
                implode(' ', $r), '/sop/' . $r['id'], $r['sop_number'], $r['status'],
                $r['site_name'] ?? '', $r['review_date'], 88,
                !empty($r['site_id']) ? (int)$r['site_id'] : null
            );
        }
        foreach($this->safe(
            "SELECT c.id, c.capa_number, c.title, c.status, c.priority, c.due_date, c.site_id,
                    sp.site_name AS site_name
             FROM capas c
             LEFT JOIN site_profiles sp ON sp.id = c.site_id"
        ) as $r) {
            $add(
                'capas', 'capas', $r['id'], $r['capa_number'] . ' ' . $r['title'],
                $r['priority'] . ' ' . $r['status'], implode(' ', $r), '/capa/' . $r['id'],
                $r['capa_number'], $r['status'], $r['site_name'] ?? '', $r['due_date'], 92,
                !empty($r['site_id']) ? (int)$r['site_id'] : null
            );
        }
        foreach($this->safe(
            "SELECT d.id, d.deviation_number, d.title, d.status, d.severity, d.deviation_date, d.site_id,
                    sp.site_name AS site_name
             FROM deviations d
             LEFT JOIN site_profiles sp ON sp.id = d.site_id"
        ) as $r) {
            $add(
                'deviations', 'deviations', $r['id'], $r['deviation_number'] . ' ' . $r['title'],
                $r['severity'] . ' ' . $r['status'], implode(' ', $r), '/deviation/' . $r['id'],
                $r['deviation_number'], $r['status'], $r['site_name'] ?? '', $r['deviation_date'], 90,
                !empty($r['site_id']) ? (int)$r['site_id'] : null
            );
        }
        foreach($this->safe(
            "SELECT r.id, r.recall_number, r.recall_reference, r.batch_number, r.status, r.date_received,
                    r.source_of_recall, r.site_id, sp.site_name AS site_name
             FROM recalls r
             LEFT JOIN site_profiles sp ON sp.id = r.site_id"
        ) as $r) {
            $add(
                'recalls', 'recalls', $r['id'], $r['recall_number'] . ' ' . $r['batch_number'],
                $r['status'], implode(' ', $r), '/recall/' . $r['id'], $r['recall_number'], $r['status'],
                $r['site_name'] ?? '', $r['date_received'], 95,
                !empty($r['site_id']) ? (int)$r['site_id'] : null
            );
        }
        foreach($this->safe("SELECT id,document_number,title,document_type,status,review_date FROM document_controls") as $r) $add('documents','document_controls',$r['id'],$r['document_number'].' '.$r['title'],$r['document_type'],implode(' ',$r),'/document-control/'.$r['id'],$r['document_number'],$r['status'],'',$r['review_date'],78);
        foreach($this->safe("SELECT id,attachment_number,title,record_type,category,original_filename,status,created_at FROM evidence_attachments") as $r) $add('evidence_attachments','evidence_attachments',$r['id'],$r['attachment_number'].' '.$r['title'],$r['category'].' '.$r['original_filename'],implode(' ',$r),'/evidence-attachment/'.$r['id'],$r['attachment_number'],$r['status'],'',$r['created_at'],65);
        foreach($this->safe("SELECT id,contact_datetime,party_type,party_name,method,reason,subject,summary,status FROM communication_logs WHERE status <> 'void'") as $r) $add('communication_logs','communication_logs',$r['id'],$r['subject'],$r['party_type'].' '.$r['party_name'],implode(' ',$r),'/communication-log',$r['subject'],$r['status'],'',$r['contact_datetime'],60);
        return $n;
    }
    private function safe(string $sql): array { try{return $this->db->query($sql)->fetchAll();}catch(\Exception $e){return [];} }

    private function hasSiteIdColumn(): bool
    {
        if ($this->hasSiteId !== null) {
            return $this->hasSiteId;
        }
        try {
            $this->hasSiteId = (bool)$this->db->query("SHOW COLUMNS FROM search_index LIKE 'site_id'")->fetch();
        } catch (\Throwable $e) {
            $this->hasSiteId = false;
        }
        return $this->hasSiteId;
    }

    private function insert($module,$slug,$id,$title,$summary,$text,$url,$ref,$status,$site,$date,$rank,?int $siteId=null): void
    {
        if ($this->hasSiteIdColumn()) {
            $this->db->prepare(
                'INSERT INTO search_index (module,permission_slug,record_id,title,summary,search_text,url,reference,status,site,site_id,date_ref,rank_score) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)'
            )->execute([
                $module, $slug, $id, (string)$title, (string)$summary, (string)$text, (string)$url,
                (string)$ref, (string)$status, (string)$site, $siteId, $date ?: null, (int)$rank,
            ]);
            return;
        }
        $this->db->prepare(
            'INSERT INTO search_index (module,permission_slug,record_id,title,summary,search_text,url,reference,status,site,date_ref,rank_score) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
        )->execute([
            $module, $slug, $id, (string)$title, (string)$summary, (string)$text, (string)$url,
            (string)$ref, (string)$status, (string)$site, $date ?: null, (int)$rank,
        ]);
    }
}
