<?php
use App\Models\EvidenceAttachment;
function ead($d)
{
    return !$d ? '—' : e(date('d/m/Y H:i', strtotime($d)));
}
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><i class="bi bi-paperclip me-2"></i>Evidence Attachments</h1>
    <p class="text-muted mb-0">Central evidence register. Also attach from CAPA (and other record views as they are wired).</p>
  </div>
  <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/evidence-attachment/create">New Attachment</a>
</div>
<div class="row g-3 mb-3">
  <div class="col-md-4"><div class="stat-card"><div class="stat-value"><?= $kpis['total'] ?></div><div class="stat-label">Total</div></div></div>
  <div class="col-md-4"><div class="stat-card"><div class="stat-value"><?= $kpis['active'] ?></div><div class="stat-label">Active</div></div></div>
  <div class="col-md-4"><div class="stat-card"><div class="stat-value"><?= $kpis['void'] ?></div><div class="stat-label">Void</div></div></div>
</div>
<div class="filter-bar mb-3">
  <form class="row g-2">
    <div class="col-md-4"><input name="q" class="form-control" value="<?= e($q) ?>" placeholder="Search title/file/notes"></div>
    <div class="col-md-3">
      <select name="record_type" class="form-select">
        <option value="">All record types</option>
        <?php foreach (EvidenceAttachment::RECORD_TYPES as $k => $v): ?>
          <option value="<?= e($k) ?>" <?= $recordType === $k ? 'selected' : '' ?>><?= e($v) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3">
      <select name="category" class="form-select">
        <option value="">All categories</option>
        <?php foreach (EvidenceAttachment::CATEGORIES as $k => $v): ?>
          <option value="<?= e($k) ?>" <?= $category === $k ? 'selected' : '' ?>><?= e($v) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2"><button class="btn btn-outline-primary w-100">Filter</button></div>
  </form>
</div>
<div class="table-card">
  <table class="table" style="font-size:.83rem">
    <thead><tr><th>#</th><th>Title</th><th>Record</th><th>Category</th><th>File</th><th>Size</th><th>Status</th><th>Uploaded</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <tr class="<?= ($r['status'] ?? '') === 'void' ? 'table-secondary' : '' ?>">
          <td><a href="<?= \App\Core\Url::base() ?>/evidence-attachment/<?= (int)$r['id'] ?>"><?= e($r['attachment_number']) ?></a></td>
          <td><?= e($r['title']) ?></td>
          <td><?= e($r['record_type']) ?> #<?= e($r['record_id'] ?: '') ?></td>
          <td><?= e(EvidenceAttachment::CATEGORIES[$r['category']] ?? $r['category']) ?></td>
          <td><a href="<?= e(fileUrl($r['file_path'])) ?>" target="_blank"><?= e($r['original_filename'] ?: basename((string)$r['file_path'])) ?></a></td>
          <td><?= number_format(((int)$r['file_size']) / 1024, 1) ?> KB</td>
          <td><?= e($r['status']) ?></td>
          <td><?= ead($r['created_at']) ?></td>
          <td class="text-nowrap">
            <a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::base() ?>/evidence-attachment/<?= (int)$r['id'] ?>">View</a>
            <?php if (($r['status'] ?? '') !== 'void'): ?>
              <?php
              $moduleSlug = 'evidence_attachments';
              $recordId = (int)$r['id'];
              $recordLabel = $r['attachment_number'];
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
