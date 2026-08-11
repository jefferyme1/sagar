<?php
use App\Models\Qualification;
function qd($d){return (!$d||$d==='0000-00-00')?'—':e(date('d/m/Y',strtotime($d)));}
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1>Customer / Supplier Qualification</h1>
    <p class="text-muted mb-0">Partner qualification dossier — checklist, evidence, licence reviews and RP approval before trade.</p>
  </div>
  <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/qualification/create">New Qualification</a>
</div>
<div class="row g-3 mb-3">
  <div class="col-md-2"><div class="stat-card"><div class="stat-value"><?= (int)$kpis['pending'] ?></div><div class="stat-label">Pending</div></div></div>
  <div class="col-md-2"><div class="stat-card"><div class="stat-value text-warning"><?= (int)($kpis['pending_rp'] ?? 0) ?></div><div class="stat-label">Pending RP</div></div></div>
  <div class="col-md-2"><div class="stat-card"><div class="stat-value text-warning"><?= (int)$kpis['due'] ?></div><div class="stat-label">Due Review ≤60d</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value text-danger"><?= (int)($kpis['licence_due'] ?? 0) ?></div><div class="stat-label">Licence review ≤14d</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value text-danger"><?= (int)$kpis['critical'] ?></div><div class="stat-label">Critical Risk</div></div></div>
</div>
<div class="table-card">
  <table class="table" style="font-size:.83rem">
    <thead>
      <tr>
        <th>#</th><th>Party</th><th>Type</th><th>Dossier</th><th>Decision</th><th>%</th><th>Risk</th><th>Review Due</th><th>RP</th><th>Actions</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><a href="<?= \App\Core\Url::base() ?>/qualification/<?= (int)$r['id'] ?>"><?= e($r['qualification_number']) ?></a></td>
        <td><?= e($r['customer_name'] ?: ($r['company_name'] ?: '—')) ?></td>
        <td><?= e(Qualification::TYPES[$r['party_type']] ?? $r['party_type']) ?></td>
        <td><?= e(Qualification::DOSSIER[$r['dossier_status'] ?? ''] ?? ($r['dossier_status'] ?? '—')) ?></td>
        <td><?= e($r['approval_decision']) ?></td>
        <td><?= isset($r['dossier_complete_pct']) ? ((int)$r['dossier_complete_pct'] . '%') : '—' ?></td>
        <td><?= e($r['risk_rating']) ?></td>
        <td><?= qd($r['review_due_date']) ?></td>
        <td><?= e($r['rp_approved_by_name'] ?: '—') ?></td>
        <td>
          <a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::base() ?>/qualification/<?= (int)$r['id'] ?>">Dossier</a>
          <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/qualification/<?= (int)$r['id'] ?>/edit">Edit</a>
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
    <?php if (empty($rows)): ?><tr><td colspan="10" class="text-muted">No qualifications yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
