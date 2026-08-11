<?php
use App\Models\ColdChainImport;
function cciDate($d)
{
    return (!$d || $d === '0000-00-00') ? '—' : e(date('d/m/Y', strtotime($d)));
}
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><i class="bi bi-cloud-arrow-down me-2"></i>Cold-chain Imports</h1>
    <p class="text-muted mb-0">CSV file or paste import for logger portal readings. Out-of-range rows (alarm or outside 2–8°C) create Temperature Log alerts. Live API fetch is not enabled.</p>
  </div>
  <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/cold-chain-import/create">New Import</a>
</div>
<div class="alert alert-info py-2" style="font-size:.86rem;">
  Secure Credentials with type <strong>cold_chain_api</strong>: <?= (int)($apiCredentialCount ?? 0) ?> configured.
  These are stored for a future connector only — this screen never calls an external API.
</div>
<div class="row g-3 mb-3">
  <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= $kpis['imports'] ?></div><div class="stat-label">Imports</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value text-danger"><?= $kpis['failed'] ?></div><div class="stat-label">Failed Imports</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value text-warning"><?= $kpis['alerts'] ?></div><div class="stat-label">Imported Alerts</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= $kpis['last_rows'] ?></div><div class="stat-label">Rows 30d</div></div></div>
</div>
<div class="table-card">
  <table class="table" style="font-size:.84rem">
    <thead>
      <tr>
        <th>Import #</th><th>Date</th><th>Source</th><th>Portal</th><th>Logger</th><th>File</th><th>Rows</th><th>Status</th><th>By</th><th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($imports as $i): ?>
        <tr class="<?= ($i['status'] ?? '') === 'void' ? 'table-secondary' : '' ?>">
          <td><a href="<?= \App\Core\Url::base() ?>/cold-chain-import/<?= (int)$i['id'] ?>"><?= e($i['import_number']) ?></a></td>
          <td><?= cciDate($i['import_date']) ?></td>
          <td><?= e(ColdChainImport::SOURCES[$i['source']] ?? $i['source']) ?></td>
          <td><?= e($i['portal_name'] ?: '—') ?></td>
          <td><?= e($i['logger_id'] ?: '—') ?></td>
          <td><?= e($i['source_file_path'] ? basename($i['source_file_path']) : '—') ?></td>
          <td><?= (int)$i['imported_count'] ?>/<?= (int)$i['row_count'] ?></td>
          <td><?= e(ColdChainImport::STATUSES[$i['status']] ?? $i['status']) ?></td>
          <td><?= e($i['imported_by_name'] ?: '—') ?></td>
          <td class="text-nowrap">
            <a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::base() ?>/cold-chain-import/<?= (int)$i['id'] ?>">View</a>
            <?php if (($i['status'] ?? '') !== 'void'): ?>
              <?php
              $moduleSlug = 'cold_chain_imports';
              $recordId = (int)$i['id'];
              $recordLabel = $i['import_number'];
              $voidButtonRequiredAction = 'void';
              require __DIR__ . '/../partials/void_button.php';
              unset($voidButtonRequiredAction);
              ?>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
