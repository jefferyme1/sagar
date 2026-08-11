<?php
use App\Models\SiteCompliance;

function scd(?string $d): string
{
    return (!$d || $d === '0000-00-00') ? '—' : e(date('d/m/Y', strtotime($d)));
}

$dateCol = $cfg['date'];
$numCol = $cfg['ref'];
$addRoute = [
    'premises_checks' => 'premises-check/create',
    'cleaning_logs' => 'cleaning-log/create',
    'pest_control_logs' => 'pest-control/create',
    'fire_safety_records' => 'fire-safety/create',
][$module];
$base = [
    'premises_checks' => 'premises-check',
    'cleaning_logs' => 'cleaning-log',
    'pest_control_logs' => 'pest-control',
    'fire_safety_records' => 'fire-safety',
][$module];
?>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
  <div>
    <h1><i class="bi bi-<?= e($cfg['icon']) ?> me-2"></i><?= e($cfg['title']) ?></h1>
    <p class="text-muted mb-0">Site-linked dated records for GDP inspection evidence (Company &amp; Sites FK).</p>
  </div>
  <a class="btn btn-primary" href="<?= \App\Core\Url::base() ?>/<?= $addRoute ?>">New Record</a>
</div>
<div class="row g-3 mb-3">
  <div class="col-md-3"><div class="stat-card"><div class="stat-value text-warning"><?= $kpis['premises_issues'] ?></div><div class="stat-label">Premises Issues</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value text-warning"><?= $kpis['cleaning_open'] ?></div><div class="stat-label">Cleaning Issues</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= $kpis['pest_due'] ?></div><div class="stat-label">Pest Visits Due</div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-value"><?= $kpis['fire_due'] ?></div><div class="stat-label">Fire Items Due</div></div></div>
</div>
<div class="table-card">
  <div class="table-responsive">
    <table class="table" style="font-size:.83rem">
      <thead>
        <tr>
          <th>#</th>
          <th>Date</th>
          <th>Site</th>
          <th>Area / Type</th>
          <th>Summary</th>
          <th>Status</th>
          <th>By</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr class="<?= ($r['status'] ?? '') === 'void' ? 'table-secondary' : '' ?>">
            <td><a href="<?= \App\Core\Url::base() ?>/<?= $base ?>/<?= (int)$r['id'] ?>"><?= e($r[$numCol]) ?></a></td>
            <td><?= scd($r[$dateCol] ?? null) ?></td>
            <td><?= e(($r['site_code'] ? $r['site_code'] . ' · ' : '') . ($r['site_name'] ?? $r['site_profile_name'] ?? '—')) ?></td>
            <td><?= e($r['area'] ?? $r['area_cleaned'] ?? $r['record_type'] ?? ($r['report_reference'] ?? '—')) ?></td>
            <td><?= e(substr($r['follow_up_action'] ?? $r['issue_notes'] ?? $r['findings'] ?? $r['details'] ?? '', 0, 120) ?: '—') ?></td>
            <td><?= e(SiteCompliance::STATUS[$r['status']] ?? $r['status']) ?></td>
            <td><?= e($r['created_by_name'] ?: '—') ?></td>
            <td class="text-nowrap">
              <a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::base() ?>/<?= $base ?>/<?= (int)$r['id'] ?>">View</a>
              <?php if (($r['status'] ?? '') !== 'void'): ?>
                <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/<?= $base ?>/<?= (int)$r['id'] ?>/edit">Edit</a>
                <?php
                $moduleSlug = $module;
                $recordId = (int)$r['id'];
                $recordLabel = $r[$numCol];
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
</div>
