<?php
$typeBadge = ['sop'=>'SOP','policy'=>'Policy','form'=>'Form','template'=>'Template','licence'=>'Licence','certificate'=>'Certificate','agreement'=>'Agreement','mapping_report'=>'Mapping','audit_report'=>'Audit','inspection_letter'=>'Inspection','other'=>'Other'];
$statusBadge = ['draft'=>'<span class="badge bg-secondary">Draft</span>','under_review'=>'<span class="badge bg-warning text-dark">Under Review</span>','approved'=>'<span class="badge bg-primary">Approved</span>','effective'=>'<span class="badge bg-success">Effective</span>','superseded'=>'<span class="badge bg-dark">Superseded</span>','void'=>'<span class="badge bg-danger">Void</span>'];
function ukDateDoc(?string $d): string { if (!$d || $d==='0000-00-00') return '—'; try { return (new DateTime($d))->format('d/m/Y'); } catch(Exception $e){ return htmlspecialchars($d);} }
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-file-earmark me-2"></i>Document Control</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li><li class="breadcrumb-item active">Document Control</li></ol></nav>
    <p class="text-muted mb-0" style="font-size:0.82rem;">Controlled document library — broader than SOPs: policies, forms, templates, licences, certificates, agreements, mapping reports, audit reports, inspection letters</p></div>
    <div class="d-flex gap-2">
        <?php if (hasAccess('document_controls','create')): ?><a href="<?= \App\Core\Url::base() ?>/document-control/create" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>New Document</a><?php endif; ?>
        <a href="<?= \App\Core\Url::base() ?>/document-control?<?= http_build_query(array_filter(['q'=>$q,'type'=>$type,'status'=>$status,'export'=>'csv'])) ?>" class="btn btn-outline-success"><i class="bi bi-download me-1"></i>Export CSV</a>
    </div>
</div>
<div class="table-card">
    <div class="card-header"><span><i class="bi bi-file-earmark me-2"></i><?= $total ?> Document<?= $total!==1?'s':'' ?></span></div>
    <div class="table-responsive">
        <table class="table sortable-table" style="font-size:0.83rem;">
            <thead><tr><th>Doc #</th><th>Title</th><th>Type</th><th>Version</th><th>Effective</th><th>Status</th><th style="width:120px;">Actions</th></tr></thead>
            <tbody>
            <?php if (empty($documents)): ?><tr><td colspan="7" class="text-center text-muted py-5"><i class="bi bi-file-earmark display-6 d-block mb-2 opacity-25"></i>No documents found.</td></tr>
            <?php else: foreach ($documents as $doc): ?>
            <tr>
                <td><a href="<?= \App\Core\Url::base() ?>/document-control/<?= $doc['id'] ?>" class="fw-semibold text-decoration-none" style="color:#1a3c5e;"><?= e($doc['document_number']) ?></a></td>
                <td><div class="fw-semibold"><?= e($doc['title']) ?></div></td>
                <td><?= e($doc['document_type']) ?></td>
                <td><span class="badge bg-info"><?= e($doc['version']) ?></span></td>
                <td><?= ukDateDoc($doc['effective_date']) ?></td>
                <td><?= $statusBadge[$doc['status']] ?? e($doc['status']) ?></td>
                <td>
                    <div class="d-flex gap-1">
                        <a href="<?= \App\Core\Url::base() ?>/document-control/<?= $doc['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                        <?php if (hasAccess('document_controls','edit')): ?><a href="<?= \App\Core\Url::base() ?>/document-control/<?= $doc['id'] ?>/edit" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a><?php endif; ?>
                        <?php if (hasAccess('document_controls','void') && $doc['status'] !== 'void'): ?><?php $moduleSlug='document_controls'; $recordId=(int)$doc['id']; $recordLabel=$doc['document_number']; $voidButtonRequiredAction='void'; require __DIR__.'/../partials/void_button.php'; unset($voidButtonRequiredAction); ?><?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
