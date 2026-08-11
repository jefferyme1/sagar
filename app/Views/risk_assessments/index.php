<?php
$ratingBadge = ['low'=>'<span class="badge bg-success">Low</span>','medium'=>'<span class="badge bg-warning text-dark">Medium</span>','high'=>'<span class="badge bg-danger">High</span>','critical'=>'<span class="badge bg-dark">Critical</span>'];
$statusBadge = ['draft'=>'<span class="badge bg-secondary">Draft</span>','active'=>'<span class="badge bg-success">Active</span>','under_review'=>'<span class="badge bg-warning text-dark">Under Review</span>','closed'=>'<span class="badge bg-dark">Closed</span>','void'=>'<span class="badge bg-danger">Void</span>'];
function ukDateRisk(?string $d): string { if (!$d || $d==='0000-00-00') return '—'; try { return (new DateTime($d))->format('d/m/Y'); } catch(Exception $e){ return htmlspecialchars($d);} }
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-shield-exclamation me-2"></i>Risk Assessments</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li><li class="breadcrumb-item active">Risk Assessments</li></ol></nav>
    <p class="text-muted mb-0" style="font-size:0.82rem;">GDP risk controls by site/process/product/customer — likelihood, impact, risk rating, mitigation, owner, review date. Links to Change Control, CAPA, Audit</p></div>
    <div class="d-flex gap-2">
        <?php if (hasAccess('risk_assessments','create')): ?><a href="<?= \App\Core\Url::base() ?>/risk-assessment/create" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>New Risk</a><?php endif; ?>
        <a href="<?= \App\Core\Url::base() ?>/risk-assessment?<?= http_build_query(array_filter(['q'=>$q,'area'=>$area,'rating'=>$rating,'status'=>$status,'export'=>'csv'])) ?>" class="btn btn-outline-success"><i class="bi bi-download me-1"></i>Export CSV</a>
    </div>
</div>
<div class="table-card">
    <div class="card-header"><span><i class="bi bi-shield-exclamation me-2"></i><?= $total ?> Risk Assessment<?= $total!==1?'s':'' ?></span></div>
    <div class="table-responsive">
        <table class="table sortable-table" style="font-size:0.83rem;">
            <thead><tr><th>Risk #</th><th>Title</th><th>Area</th><th>Site</th><th>Rating</th><th>Review Date</th><th>Status</th><th style="width:120px;">Actions</th></tr></thead>
            <tbody>
            <?php if (empty($risks)): ?><tr><td colspan="8" class="text-center text-muted py-5"><i class="bi bi-shield-exclamation display-6 d-block mb-2 opacity-25"></i>No risk assessments found.</td></tr>
            <?php else: foreach ($risks as $r): ?>
            <tr class="<?= $r['risk_rating']==='critical'?'table-danger':($r['risk_rating']==='high'?'table-warning':'') ?>">
                <td><a href="<?= \App\Core\Url::base() ?>/risk-assessment/<?= $r['id'] ?>" class="fw-semibold text-decoration-none" style="color:#1a3c5e;"><?= e($r['risk_number']) ?></a></td>
                <td><div class="fw-semibold"><?= e($r['title']) ?></div></td>
                <td><?= e($r['risk_area']) ?></td>
                <td><?= e($r['site_name'] ?? '—') ?></td>
                <td><?= $ratingBadge[$r['risk_rating']] ?? e($r['risk_rating']) ?></td>
                <td><?= ukDateRisk($r['review_date']) ?></td>
                <td><?= $statusBadge[$r['status']] ?? e($r['status']) ?></td>
                <td>
                    <div class="d-flex gap-1">
                        <a href="<?= \App\Core\Url::base() ?>/risk-assessment/<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                        <?php if (hasAccess('risk_assessments','edit')): ?><a href="<?= \App\Core\Url::base() ?>/risk-assessment/<?= $r['id'] ?>/edit" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a><?php endif; ?>
                        <?php if (hasAccess('risk_assessments','void') && $r['status'] !== 'void'): ?><?php $moduleSlug='risk_assessments'; $recordId=(int)$r['id']; $recordLabel=$r['risk_number']; $voidButtonRequiredAction='void'; require __DIR__.'/../partials/void_button.php'; unset($voidButtonRequiredAction); ?><?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
