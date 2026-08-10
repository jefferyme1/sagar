<?php
use App\Models\Qualification;
function qd($d){return (!$d||$d==='0000-00-00')?'—':e(date('d/m/Y',strtotime($d)));}
$siteId = $siteId ?? '';
$canListAllSites = !empty($canListAllSites);
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1>Customer / Supplier Qualification</h1>
    <p class="text-muted mb-0">Interactive partner dossier — clickable checklist, evidence, licence reviews and RP approval before trade.</p>
  </div>
  <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/qualification/create">New Qualification</a>
</div>
<div class="row g-3 mb-3">
  <div class="col-md-2"><a href="?queue=working<?= $siteId !== '' ? '&site_id=' . rawurlencode((string)$siteId) : '' ?>" class="stat-card d-block"><div class="stat-value"><?= (int)($kpis['working'] ?? 0) ?></div><div class="stat-label">Working</div></a></div>
  <div class="col-md-2"><a href="?queue=awaiting_rp<?= $siteId !== '' ? '&site_id=' . rawurlencode((string)$siteId) : '' ?>" class="stat-card d-block"><div class="stat-value text-warning"><?= (int)($kpis['pending_rp'] ?? 0) ?></div><div class="stat-label">Awaiting RP</div></a></div>
  <div class="col-md-2"><a href="?queue=returned<?= $siteId !== '' ? '&site_id=' . rawurlencode((string)$siteId) : '' ?>" class="stat-card d-block"><div class="stat-value text-warning"><?= (int)($kpis['returned'] ?? 0) ?></div><div class="stat-label">Returned for correction</div></a></div>
  <div class="col-md-2"><div class="stat-card"><div class="stat-value text-warning"><?= (int)$kpis['due'] ?></div><div class="stat-label">Due Review ≤60d</div></div></div>
  <div class="col-md-2"><div class="stat-card"><div class="stat-value text-danger"><?= (int)($kpis['licence_due'] ?? 0) ?></div><div class="stat-label">Licence review ≤14d</div></div></div>
  <div class="col-md-2"><div class="stat-card"><div class="stat-value text-danger"><?= (int)$kpis['critical'] ?></div><div class="stat-label">Critical Risk</div></div></div>
</div>
<div class="filter-bar mb-3">
  <form method="GET" class="row g-2 align-items-end">
    <div class="col-md-3">
      <label class="form-label small">Queue</label>
      <select name="queue" class="form-select">
        <option value="">All dossiers</option>
        <option value="working" <?= ($queue ?? '') === 'working' ? 'selected' : '' ?>>Working</option>
        <option value="awaiting_rp" <?= ($queue ?? '') === 'awaiting_rp' ? 'selected' : '' ?>>Awaiting RP</option>
        <option value="returned" <?= ($queue ?? '') === 'returned' ? 'selected' : '' ?>>Returned for correction</option>
      </select>
    </div>
    <div class="col-md-2">
      <label class="form-label small">Party</label>
      <select name="type" class="form-select">
        <option value="">Customer and supplier</option>
        <option value="customer" <?= ($type ?? '') === 'customer' ? 'selected' : '' ?>>Customer</option>
        <option value="supplier" <?= ($type ?? '') === 'supplier' ? 'selected' : '' ?>>Supplier</option>
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label small">Site</label>
      <select name="site_id" class="form-select">
        <?php if ($canListAllSites): ?>
        <option value="all" <?= $siteId === 'all' ? 'selected' : '' ?>>All sites</option>
        <?php endif; ?>
        <?php foreach (($sites ?? []) as $s): ?>
        <option value="<?= (int)$s['id'] ?>" <?= (string)$siteId === (string)$s['id'] ? 'selected' : '' ?>><?= e($s['site_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button class="btn btn-primary">Apply</button>
      <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/qualification">Clear</a>
    </div>
  </form>
  <div class="small text-muted mt-2">Defaults to your sidebar site. Approved dossiers are view-only until a controlled re-qualification.</div>
</div>
<div class="table-card">
  <div class="table-responsive">
  <table class="table" style="font-size:.83rem">
    <thead>
      <tr>
        <th>#</th><th>Party</th><th>Type</th><th>Queue</th><th>Dossier</th><th>Decision</th><th>%</th><th>Risk</th><th>Submitted</th><th>Actions</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <?php
      $rStatus = (string)($r['dossier_status'] ?? 'draft');
      $isReturned = in_array($rStatus, ['draft','in_progress','under_review'], true)
          && !empty($r['returned_at'])
          && (empty($r['submitted_at']) || strtotime((string)$r['returned_at']) > strtotime((string)$r['submitted_at']));
      $queueLabel = $rStatus === 'pending_rp' ? 'Awaiting RP' : ($isReturned ? 'Returned for correction' : (in_array($rStatus, ['draft','in_progress','under_review'], true) ? 'Working' : 'Decision recorded'));
      $editable = in_array($rStatus, ['draft','in_progress','under_review'], true);
      $decisionLabel = Qualification::decisionDisplayForRow($r);
      ?>
      <tr>
        <td><a href="<?= \App\Core\Url::base() ?>/qualification/<?= (int)$r['id'] ?>"><?= e($r['qualification_number']) ?></a></td>
        <td><?= e($r['customer_name'] ?: ($r['company_name'] ?: '—')) ?></td>
        <td><?= e(Qualification::TYPES[$r['party_type']] ?? $r['party_type']) ?></td>
        <td><span class="badge bg-light text-dark border"><?= e($queueLabel) ?></span></td>
        <td><?= e(Qualification::DOSSIER[$r['dossier_status'] ?? ''] ?? ($r['dossier_status'] ?? '—')) ?></td>
        <td><?= e($decisionLabel) ?></td>
        <td><?= isset($r['dossier_complete_pct']) ? ((int)$r['dossier_complete_pct'] . '%') : '—' ?></td>
        <td><?= e($r['risk_rating']) ?></td>
        <td>
          <?= !empty($r['submitted_at']) ? e($r['submitted_at']) : '—' ?>
          <?php if (!empty($r['submitted_by_name'])): ?><span class="d-block small text-muted">by <?= e($r['submitted_by_name']) ?></span><?php endif; ?>
        </td>
        <td>
          <a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::base() ?>/qualification/<?= (int)$r['id'] ?>">Dossier</a>
          <?php if ($editable): ?>
          <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/qualification/<?= (int)$r['id'] ?>/edit">Edit</a>
          <?php else: ?>
          <span class="badge bg-light text-dark border" title="Locked after submit / RP decision"><i class="bi bi-lock"></i> View only</span>
          <?php endif; ?>
          <?php
          $moduleSlug = 'qualifications';
          $recordId = (int)$r['id'];
          $recordLabel = $r['qualification_number'] ?? ('qualification #' . $r['id']);
          $voidButtonRequiredAction = 'void';
          require __DIR__ . '/../partials/void_button.php';
          ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (empty($rows)): ?><tr><td colspan="10" class="text-muted">No qualifications in this queue for this site.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
</div>
