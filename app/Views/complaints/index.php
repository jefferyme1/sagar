<?php
$sourceBadge = ['customer'=>'<span class="badge bg-primary">Customer</span>','supplier'=>'<span class="badge bg-info">Supplier</span>','internal'=>'<span class="badge bg-secondary">Internal</span>','regulatory'=>'<span class="badge bg-danger">Regulatory</span>','other'=>'<span class="badge bg-light text-dark border">Other</span>'];
$statusBadge = ['open'=>'<span class="badge bg-secondary">Open</span>','under_investigation'=>'<span class="badge bg-info">Under Investigation</span>','pending_capa'=>'<span class="badge bg-warning text-dark">Pending CAPA</span>','closed'=>'<span class="badge bg-success">Closed</span>','void'=>'<span class="badge bg-dark">Void</span>'];
function ukDateComp(?string $d): string { if (!$d || $d==='0000-00-00') return '—'; try { return (new DateTime($d))->format('d/m/Y'); } catch(Exception $e){ return htmlspecialchars($d);} }
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-chat-dots me-2"></i>Complaints</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li><li class="breadcrumb-item active">Complaints</li></ol></nav>
    <p class="text-muted mb-0" style="font-size:0.82rem;">Source, product/batch, description, investigation, outcome — links to Product/Batch, CAPA, Recall</p></div>
    <div class="d-flex gap-2">
        <?php if (hasAccess('complaints','create')): ?><a href="<?= \App\Core\Url::base() ?>/complaint/create" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>New Complaint</a><?php endif; ?>
        <a href="<?= \App\Core\Url::base() ?>/complaint?<?= http_build_query(array_filter(['q'=>$q,'source'=>$source,'status'=>$status,'export'=>'csv'])) ?>" class="btn btn-outline-success"><i class="bi bi-download me-1"></i>Export CSV</a>
    </div>
</div>
<div class="table-card">
    <div class="card-header"><span><i class="bi bi-chat-dots me-2"></i><?= $total ?> Complaint<?= $total!==1?'s':'' ?></span></div>
    <div class="table-responsive">
        <table class="table sortable-table" style="font-size:0.83rem;">
            <thead><tr><th>Complaint #</th><th>Title</th><th>Source</th><th>Site</th><th>Product/Batch</th><th>Received</th><th>Status</th><th style="width:120px;">Actions</th></tr></thead>
            <tbody>
            <?php if (empty($complaints)): ?><tr><td colspan="8" class="text-center text-muted py-5"><i class="bi bi-chat-dots display-6 d-block mb-2 opacity-25"></i>No complaints found.</td></tr>
            <?php else: foreach ($complaints as $c): ?>
            <tr>
                <td><a href="<?= \App\Core\Url::base() ?>/complaint/<?= $c['id'] ?>" class="fw-semibold text-decoration-none" style="color:#1a3c5e;"><?= e($c['complaint_number']) ?></a></td>
                <td><div class="fw-semibold"><?= e($c['title']) ?></div></td>
                <td><?= $sourceBadge[$c['source']] ?? e($c['source']) ?></td>
                <td><?= e($c['site_name'] ?? '—') ?></td>
                <td><?php if (!empty($c['product_name'])): ?><?= e($c['product_name']) ?><?php endif; ?><?php if (!empty($c['batch_number'])): ?><div class="text-muted" style="font-size:0.72rem;"><?= e($c['batch_number']) ?></div><?php endif; ?></td>
                <td><?= ukDateComp($c['received_date']) ?></td>
                <td><?= $statusBadge[$c['status']] ?? e($c['status']) ?></td>
                <td>
                    <div class="d-flex gap-1">
                        <a href="<?= \App\Core\Url::base() ?>/complaint/<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                        <?php if (hasAccess('complaints','edit')): ?><a href="<?= \App\Core\Url::base() ?>/complaint/<?= $c['id'] ?>/edit" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a><?php endif; ?>
                        <?php if (hasAccess('complaints','void') && $c['status'] !== 'void'): ?><?php $moduleSlug='complaints'; $recordId=(int)$c['id']; $recordLabel=$c['complaint_number']; $voidButtonRequiredAction='void'; require __DIR__.'/../partials/void_button.php'; unset($voidButtonRequiredAction); ?><?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
