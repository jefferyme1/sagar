<?php flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-plus-circle me-2"></i>New Complaint</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/\">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/complaint">Complaints</a></li>
        <li class="breadcrumb-item active">New Complaint</li>
    </ol></nav></div>
    <a href="<?= \App\Core\Url::base() ?>/complaint" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="POST" action="<?= \App\Core\Url::base() ?>/complaint/create" id="complaintForm" novalidate>
<?php csrfField(); ?>
<div class="form-card mb-3"><div class="section-heading">Complaint Details</div><div class="row g-3">
<div class="col-md-2"><label class="form-label">Source</label>
    <select class="form-select" name="source" id="complaintSource"><?php foreach (\App\Models\Complaint::SOURCES as $val=>$label): ?><option value="<?= $val ?>" <?= ($d['source']??'')===$val?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select>
</div>
<div class="col-md-3 party-wrap" data-party="customer" id="customerWrap"><label class="form-label">Customer</label>
    <?php
      $lookupName='customer_id'; $lookupType='customer';
      $lookupValue=(string)(int)($d['customer_id']??0) ?: '';
      $lookupLabel=lookupLabelFromList($customers??[], $d['customer_id']??0, 'customer_name');
      $lookupRequired=false; $lookupPlaceholder='Type to search customer…';
      $lookupErrors=$errors['customer_id']??''; $lookupValueMode='id'; $lookupFilterSelector=''; $lookupExtraClass='';
      require __DIR__.'/../partials/lookup_picker.php';
    ?>
</div>
<div class="col-md-3 party-wrap" data-party="supplier" id="supplierWrap"><label class="form-label">Supplier</label>
    <?php
      $lookupName='supplier_id'; $lookupType='supplier';
      $lookupValue=(string)(int)($d['supplier_id']??0) ?: '';
      $lookupLabel=lookupLabelFromList($suppliers??[], $d['supplier_id']??0, 'company_name');
      $lookupRequired=false; $lookupPlaceholder='Type to search supplier…';
      $lookupErrors=$errors['supplier_id']??''; $lookupValueMode='id'; $lookupFilterSelector=''; $lookupExtraClass='';
      require __DIR__.'/../partials/lookup_picker.php';
    ?>
</div>
<div class="col-md-3"><label class="form-label">Product</label>
    <?php
      $lookupName='product_id'; $lookupType='product';
      $lookupValue=(string)(int)($d['product_id']??0) ?: '';
      $lookupLabel=lookupLabelFromList($products??[], $d['product_id']??0, 'name', 'sku');
      $lookupRequired=false; $lookupPlaceholder='Type to search product…';
      $lookupErrors=''; $lookupValueMode='id'; $lookupFilterSelector=''; $lookupExtraClass='';
      require __DIR__.'/../partials/lookup_picker.php';
    ?>
</div>
<div class="col-md-2"><label class="form-label">Batch</label>
    <?php
      $lookupName='batch_id'; $lookupType='batch';
      $lookupValue=(string)(int)($d['batch_id']??0) ?: '';
      $lookupLabel=lookupBatchLabelFromList($batches??[], $d['batch_id']??0);
      $lookupRequired=false; $lookupPlaceholder='Type to search batch…';
      $lookupErrors=$errors['batch_id']??''; $lookupValueMode='id';
      $lookupFilterSelector='#complaintForm input[name="product_id"]'; $lookupExtraClass='';
      require __DIR__.'/../partials/lookup_picker.php';
    ?>
</div>
<div class="col-md-2"><label class="form-label">Received Date *</label><input type="date" class="form-control" name="received_date" value="<?= e($d['received_date']??'') ?>"></div>
<div class="col-md-8"><label class="form-label">Title *</label><input type="text" class="form-control" name="title" value="<?= e($d['title']??'') ?>"></div>
<div class="col-md-2"><label class="form-label">Priority</label><select class="form-select" name="priority"><option value="low" <?= ($d['priority']??'')==='low'?'selected':'' ?>>Low</option><option value="medium" <?= ($d['priority']??'')==='medium'?'selected':'' ?>>Medium</option><option value="high" <?= ($d['priority']??'')==='high'?'selected':'' ?>>High</option><option value="critical" <?= ($d['priority']??'')==='critical'?'selected':'' ?>>Critical</option></select></div>
<div class="col-md-2"><label class="form-label">Status</label>
    <select class="form-select <?= isset($errors['status'])?'is-invalid':'' ?>" name="status">
        <?php foreach (\App\Models\Complaint::CREATE_STATUSES as $val=>$label): ?>
        <option value="<?= $val ?>" <?= ($d['status']??'')===$val?'selected':'' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
    <?php if (isset($errors['status'])): ?><div class="invalid-feedback d-block"><?= e($errors['status']) ?></div><?php endif; ?>
</div>
<div class="col-12"><label class="form-label">Description *</label><textarea class="form-control" name="description" rows="3"><?= e($d['description']??'') ?></textarea></div>
<div class="col-md-4"><label class="form-label">Investigation</label><textarea class="form-control" name="investigation" rows="2"><?= e($d['investigation']??'') ?></textarea></div>
<div class="col-md-4"><label class="form-label">Root cause</label><textarea class="form-control" name="root_cause" rows="2"><?= e($d['root_cause']??'') ?></textarea></div>
<div class="col-md-4"><label class="form-label">Outcome</label><textarea class="form-control" name="outcome" rows="2"><?= e($d['outcome']??'') ?></textarea></div>
<div class="col-md-4"><label class="form-label">Assigned To</label><select class="form-select" name="assigned_to"><option value="">—</option><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= (int)($d['assigned_to']??0)===(int)$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-4"><label class="form-label">Site</label><select class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>" name="site_id"><option value="">— Unassigned —</option><?php foreach (($sites??[]) as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)($d['site_id']??0)===(int)$s['id']?'selected':'' ?>><?= e($s['site_name']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-4"><label class="form-label">Linked CAPA (optional)</label><select class="form-select" name="capa_id"><option value="">— none —</option><?php foreach (($capas??[]) as $ca): ?><option value="<?= $ca['id'] ?>" <?= (int)($d['capa_id']??0)===(int)$ca['id']?'selected':'' ?>><?= e($ca['capa_number'].' — '.$ca['title']) ?></option><?php endforeach; ?></select></div>
</div></div>
<p class="small text-muted mb-3">New complaints start Open or Under Investigation. Close via <strong>Advance status</strong> on the view (e-sign).</p>
<?php $esignSignatures = $esignSignatures ?? []; $esignRequired = false; require __DIR__ . '/../partials/esign_fields.php'; ?>
<div class="d-flex justify-content-end gap-2"><a href="<?= \App\Core\Url::base() ?>/complaint" class="btn btn-outline-secondary">Cancel</a><button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Save Complaint</button></div>
</form>
<script>
(function(){
  function syncParty(){
    var s=document.getElementById('complaintSource')?.value||'customer';
    document.getElementById('customerWrap').style.display=(s==='customer')?'block':'none';
    document.getElementById('supplierWrap').style.display=(s==='supplier')?'block':'none';
  }
  document.getElementById('complaintSource')?.addEventListener('change', syncParty);
  syncParty();
})();
</script>
