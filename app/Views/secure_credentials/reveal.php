<div class="page-header"><div><h1><?= e($pageTitle) ?></h1><p class="text-danger mb-0">Confidential — this access has been recorded in the audit log.</p></div></div>
<div class="form-card">
  <dl class="row">
    <dt class="col-sm-3">Credential</dt><dd class="col-sm-9"><?= e($row['credential_name']) ?></dd>
    <dt class="col-sm-3">Username / ID</dt><dd class="col-sm-9"><code><?= e($row['public_identifier']?:'—') ?></code></dd>
    <dt class="col-sm-3">Password / Secret</dt><dd class="col-sm-9"><?php if($secret!==null): ?><input class="form-control" value="<?= e($secret) ?>" readonly onclick="this.select()"><?php else: ?><span class="text-danger">No decryptable secret is stored.</span><?php endif; ?></dd>
  </dl>
  <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/secure-credential/<?= (int)$id ?>">Return to credential</a>
</div>
