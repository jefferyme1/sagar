<?php
function licenceStatusCellRep(?string $expiry, string $today, string $warn): string {
    if (!$expiry || $expiry === '0000-00-00') return '<span class="text-muted">—</span>';
    $fmt = date('d/m/Y', strtotime($expiry));
    if ($expiry < $today)   return '<span class="badge bg-danger">EXPIRED '.$fmt.'</span>';
    if ($expiry <= $warn)   return '<span class="badge bg-warning text-dark">Expiring '.$fmt.'</span>';
    return '<span class="text-success fw-semibold">'.$fmt.'</span>';
}
?>
<div class="page-header">
    <div><h1><i class="bi bi-shield-check me-2"></i>Compliance Report</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/report">Reports</a></li>
        <li class="breadcrumb-item active">Compliance</li>
    </ol></nav></div>
    <a href="<?= \App\Core\Url::base() ?>/report/compliance?export=csv" class="btn btn-outline-success"><i class="bi bi-download me-1"></i>Export CSV</a>
</div>

<div class="alert alert-info py-2 mb-3" style="font-size:0.85rem;">
    <i class="bi bi-info-circle me-2"></i>
    <strong>UK GDP Compliance:</strong> Licences highlighted in <span class="badge bg-danger">red</span> are expired. <span class="badge bg-warning text-dark">Yellow</span> indicates expiry within 60 days.
</div>

<div class="table-card">
    <div class="card-header"><span><i class="bi bi-shield-check me-2"></i><?= count($rows) ?> Active Suppliers</span></div>
    <div class="table-responsive">
        <table class="table" style="font-size:0.79rem;">
            <thead><tr>
                <th>Supplier</th>
                <th>Approval</th>
                <th>WDA # / Expiry</th>
                <th>GDP Expiry</th>
                <th>GMP Expiry</th>
                <th>Last Audit</th>
                <th>CAPA</th>
                <th>Overdue CAPAs</th>
                <th>Actions</th>
            </tr></thead>
            <tbody>
            <?php if (empty($rows)): ?><tr><td colspan="9" class="text-center text-muted py-5">No supplier data found.</td></tr>
            <?php else: foreach ($rows as $r):
                $capaOK = (int)$r['capa_overdue_count'] === 0;
                $rowBg  = ($r['wda_expiry_date'] && $r['wda_expiry_date'] < $today) ? 'table-danger' :
                          ($r['wda_expiry_date'] && $r['wda_expiry_date'] <= $warn30 ? 'table-warning' : '');
            ?>
            <tr class="<?= $rowBg ?>">
                <td><a href="<?= \App\Core\Url::base() ?>/supplier/<?= $r['id'] ?>" class="fw-semibold text-decoration-none text-dark"><?= e($r['company_name']) ?></a></td>
                <td><span class="badge bg-<?= $r['approved_status']==='approved'?'success':($r['approved_status']==='pending'?'warning':'danger') ?>"><?= ucfirst(e($r['approved_status'])) ?></span></td>
                <td>
                    <?php if ($r['wda_licence_number']): ?><code style="font-size:0.73rem;"><?= e($r['wda_licence_number']) ?></code><br><?php endif; ?>
                    <?= licenceStatusCellRep($r['wda_expiry_date'], $today, $warn30) ?>
                </td>
                <td><?= licenceStatusCellRep($r['gdp_expiry_date'] ?? null, $today, $warn60) ?></td>
                <td><?= licenceStatusCellRep($r['gmp_expiry_date'] ?? null, $today, $warn60) ?></td>
                <td style="font-size:0.78rem;"><?= $r['last_audit_date'] ? date('d/m/Y',strtotime($r['last_audit_date'])) : '<span class="text-muted">Never</span>' ?></td>
                <td>
                    <?php $cs = $r['latest_capa'] ?? 'not_required'; ?>
                    <?php $cc = ['not_required'=>'secondary','open'=>'danger','in_progress'=>'warning','completed'=>'success','overdue'=>'dark']; ?>
                    <span class="badge bg-<?= $cc[$cs]??'secondary' ?>"><?= ucwords(str_replace('_',' ',$cs)) ?></span>
                </td>
                <td class="<?= !$capaOK?'text-danger fw-bold':'' ?>"><?= (int)$r['capa_overdue_count'] ?></td>
                <td><a href="<?= \App\Core\Url::base() ?>/supplier/<?= $r['id'] ?>?tab=licences" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
