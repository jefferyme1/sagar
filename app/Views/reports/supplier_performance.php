<?php
$riskBadge = ['low'=>'success','medium'=>'warning','high'=>'danger','critical'=>'dark'];
$approvalBadge = ['approved'=>'success','pending'=>'warning','suspended'=>'danger','rejected'=>'dark'];
$capaBadge = ['not_required'=>'secondary','open'=>'danger','in_progress'=>'warning','completed'=>'success','overdue'=>'dark'];

function ukDateSPR(?string $d): string { if(!$d||$d==='0000-00-00') return '—'; try{return (new DateTime($d))->format('d/m/Y');}catch(Exception $e){return htmlspecialchars($d);} }
?>
<div class="page-header">
    <div><h1><i class="bi bi-building-check me-2"></i>Supplier Performance</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/report">Reports</a></li>
        <li class="breadcrumb-item active">Supplier Performance</li>
    </ol></nav></div>
    <a href="<?= \App\Core\Url::base() ?>/report/supplier-performance?export=csv" class="btn btn-outline-success"><i class="bi bi-download me-1"></i>Export CSV</a>
</div>

<div class="table-card">
    <div class="card-header"><span><i class="bi bi-building me-2"></i><?= count($rows) ?> Active Suppliers</span></div>
    <div class="table-responsive">
        <table class="table sortable-table" style="font-size:0.82rem;">
            <thead><tr><th>Supplier</th><th>Approval</th><th>Risk</th><th class="text-end">Invoices</th><th class="text-end">Total Spend</th><th class="text-end">Overdue</th><th class="text-end">Audits</th><th>Last Audit</th><th>CAPA Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (empty($rows)): ?>
            <tr><td colspan="10" class="text-center text-muted py-5">No supplier data found.</td></tr>
            <?php else: foreach ($rows as $r): ?>
            <tr>
                <td><a href="<?= \App\Core\Url::base() ?>/supplier/<?= $r['id'] ?>" class="fw-semibold text-decoration-none text-dark"><?= e($r['company_name']) ?></a></td>
                <td><span class="badge bg-<?= $approvalBadge[$r['approved_status']]??'secondary' ?>"><?= ucfirst(e($r['approved_status'])) ?></span></td>
                <td><span class="badge bg-<?= $riskBadge[$r['risk_level']]??'secondary' ?>"><?= ucfirst(e($r['risk_level'])) ?></span></td>
                <td class="text-end"><?= (int)$r['invoice_count'] ?></td>
                <td class="text-end"><strong>£<?= number_format((float)$r['total_spend'],2) ?></strong></td>
                <td class="text-end <?= $r['overdue_count']>0?'text-danger fw-semibold':'' ?>"><?= (int)$r['overdue_count'] ?></td>
                <td class="text-end"><?= (int)$r['audit_count'] ?></td>
                <td style="font-size:0.78rem;"><?= ukDateSPR($r['last_audit_date']) ?></td>
                <td>
                    <?php $cs = $r['latest_capa_status'] ?? 'not_required'; ?>
                    <span class="badge bg-<?= $capaBadge[$cs]??'secondary' ?>"><?= ucwords(str_replace('_',' ',$cs)) ?></span>
                </td>
                <td><a href="<?= \App\Core\Url::base() ?>/supplier/<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
