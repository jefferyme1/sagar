
<?php
$ratingBadge = [
    'satisfactory'   => '<span class="badge bg-success">Satisfactory</span>',
    'conditional'    => '<span class="badge bg-warning text-dark">Conditional</span>',
    'unsatisfactory' => '<span class="badge" style="background:#fd7e14;color:#fff;">Unsatisfactory</span>',
    'critical'       => '<span class="badge bg-danger">Critical</span>',
];
$riskBadge = [
    'low'      => '<span class="badge bg-success">Low</span>',
    'medium'   => '<span class="badge bg-warning text-dark">Medium</span>',
    'high'     => '<span class="badge" style="background:#fd7e14;color:#fff;">High</span>',
    'critical' => '<span class="badge bg-danger">Critical</span>',
];
$capaBadge = [
    'not_required' => '<span class="badge bg-secondary">N/A</span>',
    'open'         => '<span class="badge bg-danger">Open</span>',
    'in_progress'  => '<span class="badge bg-warning text-dark">In Progress</span>',
    'completed'    => '<span class="badge bg-success">Completed</span>',
    'overdue'      => '<span class="badge bg-dark">Overdue</span>',
];
function ukDateD(?string $d): string {
    if (!$d || $d === '0000-00-00') return '—';
    try { return (new DateTime($d))->format('d/m/Y'); } catch(Exception $e) { return htmlspecialchars($d); }
}

$suppressMainKpis = $suppressMainKpis ?? [];
$showKpi = static function (string $key) use ($suppressMainKpis): bool {
    return empty($suppressMainKpis[$key]);
};
$canViewCustomers = hasAccess('customers');
$canViewSuppliers = hasAccess('suppliers');
$canViewPartners = $canViewCustomers || $canViewSuppliers;
$partnerApprovalsHref = $partnerApprovalsHref ?? '';
/** In-page fragments must stay bare; route paths keep the application base prefix. */
$dashHref = static function (string $href): string {
    $href = ltrim($href, '/');
    if ($href === '') {
        return '';
    }
    return str_starts_with($href, '#') ? $href : \App\Core\Url::base() . '/' . $href;
};
/** Reserve equal note-slot height in every KPI card (visible text only when $show). */
$dashZeroNote = static function (bool $show): void {
    if ($show) {
        echo '<div class="stat-zero-note">No action required</div>';
        return;
    }
    echo '<div class="stat-zero-note is-empty" aria-hidden="true"></div>';
};
?>

<?php flash('flash_success'); flash('flash_error'); ?>

<div class="portal-ui-page">
<div class="page-header">
  <div class="portal-ui-page-header__text">
    <h1 class="portal-ui-page-title">Dashboard</h1>
    <p class="portal-ui-page-subtitle">Overview</p>
  </div>
  <div class="portal-ui-page-actions portal-ui-action-group">
        <?php if (hasAccess('sales_orders','create')): ?>
        <a href="<?= \App\Core\Url::base() ?>/sales-order/create" class="btn btn-primary btn-sm">
            <i class="bi bi-diagram-3 me-1"></i>New customer order
        </a>
        <?php endif; ?>
        <?php if (hasAccess('goods_receivings','create')): ?>
        <a href="<?= \App\Core\Url::base() ?>/goods-receiving/create" class="btn btn-outline-success btn-sm">
            <i class="bi bi-box-seam me-1"></i>Receive goods
        </a>
        <?php endif; ?>
        <a href="<?= \App\Core\Url::base() ?>/my-tasks" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-check2-square me-1"></i>My Tasks
        </a>
        <?php if (hasAccess('suppliers','create')): ?>
        <a href="<?= \App\Core\Url::base() ?>/supplier/create" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-building-add me-1"></i>New Supplier
        </a>
        <?php endif; ?>
        <?php if (hasAccess('supplier_invoices','create')): ?>
        <a href="<?= \App\Core\Url::base() ?>/supplier-invoice/create" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-plus-circle me-1"></i>Supplier invoice
        </a>
        <?php endif; ?>
        <?php if (hasAccess('purchase_orders','create')): ?>
        <a href="<?= \App\Core\Url::base() ?>/purchase-order/create" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-cart-check me-1"></i>New PO
        </a>
        <?php endif; ?>
        <?php if (hasAccess('temperature_logs','create')): ?>
        <a href="<?= \App\Core\Url::base() ?>/temperature-log/create" class="btn btn-outline-info btn-sm">
            <i class="bi bi-thermometer-half me-1"></i>Log Temp
        </a>
        <?php endif; ?>
  </div>
</div>

<!-- ── Licence Expiry Banner ─────────────────────────────────────────────────── -->
<?php if (!empty($expiredLicences) && hasAccess('suppliers')): ?>
<div class="alert alert-danger d-flex align-items-start gap-2 mb-3">
    <i class="bi bi-exclamation-octagon-fill fs-4 mt-1"></i>
    <div>
        <strong>⚠️ EXPIRED LICENCES — Immediate Action Required</strong>
        <ul class="mb-0 mt-1">
            <?php foreach ($expiredLicences as $w): ?>
            <li>
                <a href="<?= \App\Core\Url::base() ?>/supplier/<?= $w['supplier_id'] ?>?tab=licences" class="alert-link">
                    <?= e($w['company_name']) ?>
                </a>
                — <?= e($w['licence_type']) ?>
                (<code><?= e($w['licence_number']) ?></code>)
                expired <strong><?= ukDateD($w['expiry_date']) ?></strong>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>
<?php endif; ?>

<?php if (!empty($soonLicences) && hasAccess('suppliers')): ?>
<div class="alert alert-warning d-flex align-items-start gap-2 mb-3">
    <i class="bi bi-exclamation-triangle-fill fs-4 mt-1"></i>
    <div>
        <strong>Licences Expiring Within 30 Days</strong>
        <ul class="mb-0 mt-1">
            <?php foreach ($soonLicences as $w): ?>
            <li>
                <a href="<?= \App\Core\Url::base() ?>/supplier/<?= $w['supplier_id'] ?>?tab=licences" class="alert-link">
                    <?= e($w['company_name']) ?>
                </a>
                — <?= e($w['licence_type']) ?> expires <strong><?= ukDateD($w['expiry_date']) ?></strong>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>
<?php endif; ?>

<?php if ($todayOorCount > 0 && hasAccess('temperature_logs')): ?>
<div class="alert alert-danger d-flex align-items-start gap-2 mb-3">
    <i class="bi bi-thermometer-high fs-4 mt-1"></i>
    <div>
        <strong>🌡️ Temperature Out-of-Range Today — UK GDP Action Required</strong>
        <div style="font-size:0.88rem;"><?= $todayOorCount ?> out-of-range reading<?= $todayOorCount!==1?'s':'' ?> recorded today.
        <a href="<?= \App\Core\Url::base() ?>/temperature-log?oor=1&date_from=<?= date('Y-m-d') ?>&date_to=<?= date('Y-m-d') ?>" class="alert-link">Review now →</a>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (!empty(($roleFocus ?? [])['items'])): ?>
<?php
$toneSoft = [
    'primary' => 'bg-primary-soft',
    'warning' => 'bg-warning-soft',
    'danger'  => 'bg-danger-soft',
    'info'    => 'bg-info-soft',
    'success' => 'bg-success-soft',
];
?>
<div class="mb-3">
  <div class="mb-2">
    <h2 class="h5 mb-0"><?= e($roleFocus['title'] ?? 'Start here') ?></h2>
    <?php if (!empty($roleFocus['subtitle'])): ?>
    <div class="text-muted small"><?= e($roleFocus['subtitle']) ?></div>
    <?php endif; ?>
  </div>
  <div class="kpi-grid">
    <?php foreach ($roleFocus['items'] as $item):
        $href = ltrim((string)($item['href'] ?? ''), '/');
        $tone = (string)($item['tone'] ?? 'primary');
        $soft = $toneSoft[$tone] ?? 'bg-primary-soft';
        $icon = (string)($item['icon'] ?? 'bi-speedometer2');
        $val  = (int)($item['value'] ?? 0);
        $alert = $val > 0 && in_array($tone, ['danger', 'warning'], true);
        $borderColor = $tone === 'danger' ? '#dc3545' : '#ffc107';
        $quietZero = $val === 0 && in_array($tone, ['danger', 'warning'], true);
    ?>
      <?php if ($href !== ''): ?><a href="<?= e($dashHref($href)) ?>" class="stat-card-link"><?php endif; ?>
        <div class="stat-card<?= $quietZero ? ' stat-card--zero' : '' ?>"<?= $alert ? ' style="border:2px solid ' . $borderColor . ';"' : '' ?>>
          <div class="stat-icon <?= e($soft) ?>"><i class="bi <?= e($icon) ?>"></i></div>
          <div class="stat-body">
            <div class="stat-value<?= ($tone === 'danger' && $val > 0) ? ' text-danger' : '' ?>"><?= $val ?></div>
            <div class="stat-label"><?= e($item['label'] ?? '') ?></div>
            <?php $dashZeroNote($quietZero); ?>
          </div>
        </div>
      <?php if ($href !== ''): ?></a><?php endif; ?>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<!-- Trading Partners -->
<?php if ($canViewPartners): ?>
<div class="dash-section mb-3">
  <h2 class="dash-section-heading">Trading Partners</h2>
  <div class="kpi-grid">
    <?php if ($canViewSuppliers && $showKpi('active_suppliers')): ?>
        <a href="<?= \App\Core\Url::base() ?>/supplier" class="stat-card-link">
        <div class="stat-card">
            <div class="stat-icon bg-primary-soft"><i class="bi bi-building"></i></div>
            <div class="stat-body">
                <div class="stat-value"><?= $totalActiveSuppliers ?></div>
                <div class="stat-label">Active Suppliers</div>
                <?php $dashZeroNote(false); ?>
            </div>
        </div>
        </a>
    <?php endif; ?>
    <?php if ($showKpi('pending_approvals')): ?>
        <?php if ($partnerApprovalsHref !== ''): ?>
        <a href="<?= e($dashHref($partnerApprovalsHref)) ?>" class="stat-card-link">
        <?php endif; ?>
        <div class="stat-card<?= ((int)$pendingApprovals === 0) ? ' stat-card--zero' : '' ?>">
            <div class="stat-icon bg-warning-soft"><i class="bi bi-hourglass-split"></i></div>
            <div class="stat-body">
                <div class="stat-value"><?= $pendingApprovals ?></div>
                <div class="stat-label">Partner Approvals Pending</div>
                <?php $dashZeroNote((int)$pendingApprovals === 0); ?>
            </div>
        </div>
        <?php if ($partnerApprovalsHref !== ''): ?>
        </a>
        <?php endif; ?>
    <?php endif; ?>
    <?php if ($canViewSuppliers): ?>
        <div class="stat-card<?= ((int)$expiringCount === 0) ? ' stat-card--zero' : '' ?>">
            <div class="stat-icon <?= $expiringCount > 0 ? 'bg-warning-soft' : 'bg-success-soft' ?>">
                <i class="bi bi-patch-exclamation"></i>
            </div>
            <div class="stat-body">
                <div class="stat-value" style="<?= $expiringCount > 0 ? 'color:#d68910;' : '' ?>">
                    <?= $expiringCount ?>
                </div>
                <div class="stat-label">Licences Expiring</div>
                <?php $dashZeroNote((int)$expiringCount === 0); ?>
            </div>
        </div>
        <div class="stat-card<?= ((int)$overdueCapaCount === 0) ? ' stat-card--zero' : '' ?>">
            <div class="stat-icon <?= $overdueCapaCount > 0 ? 'bg-danger-soft' : 'bg-success-soft' ?>">
                <i class="bi bi-wrench"></i>
            </div>
            <div class="stat-body">
                <div class="stat-value" style="<?= $overdueCapaCount > 0 ? 'color:#c0392b;' : '' ?>">
                    <?= $overdueCapaCount ?>
                </div>
                <div class="stat-label">Supplier CAPAs Overdue</div>
                <?php $dashZeroNote((int)$overdueCapaCount === 0); ?>
            </div>
        </div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<!-- Stock & Cold Chain -->
<?php
$showLowOut = hasAccess('products');
$showTemp = hasAccess('temperature_logs');
$showOpenPo = hasAccess('purchase_orders') && $showKpi('open_pos');
$lowOutTotal = (int)$lowStockCount + (int)$outOfStockCount;
?>
<?php if ($showLowOut || $showTemp || $showOpenPo): ?>
<div class="dash-section mb-3">
  <h2 class="dash-section-heading">Stock &amp; Cold Chain</h2>
  <div class="kpi-grid">
    <?php if ($showLowOut): ?>
        <?php if (hasAccess('reports')): ?>
        <a href="<?= \App\Core\Url::base() ?>/report/stock-levels?filter=reorder" class="stat-card-link">
        <?php endif; ?>
        <div class="stat-card<?= $lowOutTotal > 0 ? ' border-warning' : ' stat-card--zero' ?>" style="border:2px solid <?= $lowOutTotal > 0 ? '#ffc107' : 'transparent' ?>;">
            <div class="stat-icon <?= $lowOutTotal > 0 ? 'bg-warning-soft' : 'bg-success-soft' ?>"><i class="bi bi-capsule"></i></div>
            <div class="stat-body">
                <div class="stat-value<?= $lowOutTotal > 0 ? ' text-warning' : '' ?>"><?= $lowOutTotal ?></div>
                <div class="stat-label">Low/Out Stock Products</div>
                <?php $dashZeroNote($lowOutTotal === 0); ?>
            </div>
        </div>
        <?php if (hasAccess('reports')): ?>
        </a>
        <?php endif; ?>
    <?php endif; ?>
    <?php if ($showTemp): ?>
        <a href="<?= \App\Core\Url::base() ?>/temperature-log" class="stat-card-link">
        <div class="stat-card<?= $todayOorCount > 0 ? ' border-danger' : (((int)$todayTempReadings === 0) ? ' stat-card--zero' : '') ?>" style="border:2px solid <?= $todayOorCount > 0 ? '#dc3545' : 'transparent' ?>;">
            <div class="stat-icon <?= $todayOorCount > 0 ? 'bg-danger-soft' : 'bg-info-soft' ?>"><i class="bi bi-thermometer-half"></i></div>
            <div class="stat-body">
                <div class="stat-value"><?= $todayTempReadings ?></div>
                <div class="stat-label">Temp Readings Today<?= $todayOorCount > 0 ? ' <span class="badge bg-danger" style="font-size:0.6rem;">' . $todayOorCount . ' OOR</span>' : '' ?></div>
                <?php $dashZeroNote((int)$todayTempReadings === 0 && (int)$todayOorCount === 0); ?>
            </div>
        </div>
        </a>
    <?php endif; ?>
    <?php if ($showOpenPo): ?>
        <a href="<?= \App\Core\Url::base() ?>/purchase-order?status=submitted" class="stat-card-link">
        <div class="stat-card">
            <div class="stat-icon bg-primary-soft"><i class="bi bi-cart-check"></i></div>
            <div class="stat-body">
                <div class="stat-value"><?= $openPoCount ?></div>
                <div class="stat-label">Open Purchase Orders</div>
                <?php $dashZeroNote(false); ?>
            </div>
        </div>
        </a>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<!-- GDP & Quality -->
<?php
$gdpShow = [
    'open_deviations' => hasAccess('deviations') && $showKpi('open_deviations'),
    'open_capas' => hasAccess('capas') && $showKpi('open_capas'),
    'open_recalls' => hasAccess('recalls') && $showKpi('open_recalls'),
    'falsified' => hasAccess('falsified_medicines'),
    'defective' => hasAccess('defective_stock'),
    // Combined Gap Red/Amber is a different displayed metric from separate Start-here Gap Red / Gap Amber.
    'gap' => hasAccess('gdp_gap_analysis'),
    'audits' => hasAccess('audits') && $showKpi('audit_actions'),
];
?>
<?php if (array_filter($gdpShow)): ?>
<div class="dash-section mb-3">
  <h2 class="dash-section-heading">GDP &amp; Quality</h2>
  <div class="kpi-grid">
    <?php if ($gdpShow['open_deviations']): ?>
      <a href="<?= \App\Core\Url::base() ?>/deviation" class="stat-card-link">
        <div class="stat-card<?= ((int)$qmsKpis['open_deviations'] === 0) ? ' stat-card--zero' : '' ?>">
          <div class="stat-icon bg-warning-soft"><i class="bi bi-exclamation-triangle"></i></div>
          <div class="stat-body">
            <div class="stat-value"><?= (int)$qmsKpis['open_deviations'] ?></div>
            <div class="stat-label">Open Deviations</div>
            <?php $dashZeroNote((int)$qmsKpis['open_deviations'] === 0); ?>
          </div>
        </div>
      </a>
    <?php endif; ?>
    <?php if ($gdpShow['open_capas']): ?>
      <a href="<?= \App\Core\Url::base() ?>/capa" class="stat-card-link">
        <div class="stat-card<?= ((int)$qmsKpis['open_capas'] === 0) ? ' stat-card--zero' : '' ?>">
          <div class="stat-icon bg-danger-soft"><i class="bi bi-wrench"></i></div>
          <div class="stat-body">
            <div class="stat-value"><?= (int)$qmsKpis['open_capas'] ?></div>
            <div class="stat-label">QMS CAPAs Open</div>
            <?php $dashZeroNote((int)$qmsKpis['open_capas'] === 0); ?>
          </div>
        </div>
      </a>
    <?php endif; ?>
    <?php if ($gdpShow['open_recalls']): ?>
      <a href="<?= \App\Core\Url::base() ?>/recall" class="stat-card-link">
        <div class="stat-card<?= ((int)$qmsKpis['open_recalls'] === 0) ? ' stat-card--zero' : '' ?>">
          <div class="stat-icon bg-danger-soft"><i class="bi bi-megaphone"></i></div>
          <div class="stat-body">
            <div class="stat-value"><?= (int)$qmsKpis['open_recalls'] ?></div>
            <div class="stat-label">Open Recalls</div>
            <?php $dashZeroNote((int)$qmsKpis['open_recalls'] === 0); ?>
          </div>
        </div>
      </a>
    <?php endif; ?>
    <?php if ($gdpShow['falsified']): ?>
      <a href="<?= \App\Core\Url::base() ?>/falsified-medicine" class="stat-card-link">
        <div class="stat-card<?= ((int)$qmsKpis['falsified_open'] === 0) ? ' stat-card--zero' : '' ?>">
          <div class="stat-icon bg-danger-soft"><i class="bi bi-shield-slash"></i></div>
          <div class="stat-body">
            <div class="stat-value"><?= (int)$qmsKpis['falsified_open'] ?></div>
            <div class="stat-label">Falsified Cases</div>
            <?php $dashZeroNote((int)$qmsKpis['falsified_open'] === 0); ?>
          </div>
        </div>
      </a>
    <?php endif; ?>
    <?php if ($gdpShow['defective']): ?>
      <a href="<?= \App\Core\Url::base() ?>/defective-stock" class="stat-card-link">
        <div class="stat-card<?= ((int)$qmsKpis['defective_open'] === 0) ? ' stat-card--zero' : '' ?>">
          <div class="stat-icon bg-warning-soft"><i class="bi bi-box-seam"></i></div>
          <div class="stat-body">
            <div class="stat-value"><?= (int)$qmsKpis['defective_open'] ?></div>
            <div class="stat-label">Defective Stock</div>
            <?php $dashZeroNote((int)$qmsKpis['defective_open'] === 0); ?>
          </div>
        </div>
      </a>
    <?php endif; ?>
    <?php if ($gdpShow['gap']): ?>
      <a href="<?= \App\Core\Url::base() ?>/gdp-gap-analysis" class="stat-card-link">
        <div class="stat-card<?= (((int)$qmsKpis['gap_red'] + (int)$qmsKpis['gap_amber']) === 0) ? ' stat-card--zero' : '' ?>">
          <div class="stat-icon bg-info-soft"><i class="bi bi-clipboard-data"></i></div>
          <div class="stat-body">
            <div class="stat-value"><?= (int)$qmsKpis['gap_red'] ?>/<?= (int)$qmsKpis['gap_amber'] ?></div>
            <div class="stat-label">Gap Red / Amber</div>
            <?php $dashZeroNote(((int)$qmsKpis['gap_red'] + (int)$qmsKpis['gap_amber']) === 0); ?>
          </div>
        </div>
      </a>
    <?php endif; ?>
    <?php if ($gdpShow['audits']): ?>
      <a href="<?= \App\Core\Url::base() ?>/audit" class="stat-card-link">
        <div class="stat-card<?= ((int)$qmsKpis['audit_actions'] === 0) ? ' stat-card--zero' : '' ?>">
          <div class="stat-icon bg-primary-soft"><i class="bi bi-clipboard-check"></i></div>
          <div class="stat-body">
            <div class="stat-value"><?= (int)$qmsKpis['audit_actions'] ?></div>
            <div class="stat-label">Audit Actions</div>
            <?php $dashZeroNote((int)$qmsKpis['audit_actions'] === 0); ?>
          </div>
        </div>
      </a>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<!-- People & Premises -->
<?php
$peopleShow = [
    'training' => (hasAccess('training_matrix') || hasAccess('sop_signoffs')) && $showKpi('training_overdue'),
    'calibration' => hasAccess('premises_equipment'),
    'premises' => hasAccess('premises_checks'),
    'notifications' => hasAccess('notifications'),
];
?>
<?php if (array_filter($peopleShow)): ?>
<div class="dash-section mb-3">
  <h2 class="dash-section-heading">People &amp; Premises</h2>
  <div class="kpi-grid">
    <?php if ($peopleShow['training']): ?>
      <a href="<?= \App\Core\Url::base() ?>/training-matrix" class="stat-card-link">
        <div class="stat-card<?= ((int)$qmsKpis['training_overdue'] === 0) ? ' stat-card--zero' : '' ?>">
          <div class="stat-icon bg-warning-soft"><i class="bi bi-mortarboard"></i></div>
          <div class="stat-body">
            <div class="stat-value"><?= (int)$qmsKpis['training_overdue'] ?></div>
            <div class="stat-label">Training / SOP Overdue</div>
            <?php $dashZeroNote((int)$qmsKpis['training_overdue'] === 0); ?>
          </div>
        </div>
      </a>
    <?php endif; ?>
    <?php if ($peopleShow['calibration']): ?>
      <a href="<?= \App\Core\Url::base() ?>/premises-equipment" class="stat-card-link">
        <div class="stat-card<?= ((int)$qmsKpis['calibration_due'] === 0) ? ' stat-card--zero' : '' ?>">
          <div class="stat-icon bg-info-soft"><i class="bi bi-building-gear"></i></div>
          <div class="stat-body">
            <div class="stat-value"><?= (int)$qmsKpis['calibration_due'] ?></div>
            <div class="stat-label">Calibration Due</div>
            <?php $dashZeroNote((int)$qmsKpis['calibration_due'] === 0); ?>
          </div>
        </div>
      </a>
    <?php endif; ?>
    <?php if ($peopleShow['premises']): ?>
      <a href="<?= \App\Core\Url::base() ?>/premises-check" class="stat-card-link">
        <div class="stat-card<?= ((int)$qmsKpis['premises_actions'] === 0) ? ' stat-card--zero' : '' ?>">
          <div class="stat-icon bg-warning-soft"><i class="bi bi-building-check"></i></div>
          <div class="stat-body">
            <div class="stat-value"><?= (int)$qmsKpis['premises_actions'] ?></div>
            <div class="stat-label">Site-Control Actions</div>
            <?php $dashZeroNote((int)$qmsKpis['premises_actions'] === 0); ?>
          </div>
        </div>
      </a>
    <?php endif; ?>
    <?php if ($peopleShow['notifications']): ?>
        <a href="<?= \App\Core\Url::base() ?>/notification?status=unread" class="stat-card-link">
        <div class="stat-card <?= $unreadNotifCount>0?'border-danger':'stat-card--zero' ?>" style="border:2px solid <?= $unreadNotifCount>0?'#dc3545':'transparent' ?>;">
            <div class="stat-icon <?= $unreadNotifCount>0?'bg-danger-soft':'bg-success-soft' ?>"><i class="bi bi-bell"></i></div>
            <div class="stat-body">
                <div class="stat-value <?= $unreadNotifCount>0?'text-danger':'' ?>"><?= $unreadNotifCount ?></div>
                <div class="stat-label">Unread Notifications</div>
                <?php $dashZeroNote((int)$unreadNotifCount === 0); ?>
            </div>
        </div>
        </a>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<!-- Accounts & Reports -->
<?php
$acctShow = [
    'invoices' => hasAccess('customer_invoices') || hasAccess('supplier_invoices'),
    'contracts' => hasAccess('contracts'),
    'reports' => hasAccess('reports'),
];
?>
<?php if (array_filter($acctShow)): ?>
<div class="dash-section mb-4">
  <h2 class="dash-section-heading">Accounts &amp; Reports</h2>
  <div class="kpi-grid">
    <?php if ($acctShow['invoices']): ?>
        <div class="stat-card">
            <div class="stat-icon bg-info-soft"><i class="bi bi-receipt"></i></div>
            <div class="stat-body">
                <div class="stat-value"><?= $totalInvoices ?></div>
                <div class="stat-label">Total Invoices</div>
                <?php $dashZeroNote(false); ?>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon bg-danger-soft"><i class="bi bi-currency-pound"></i></div>
            <div class="stat-body">
                <div class="stat-value">£<?= number_format($outstandingValue, 0) ?></div>
                <div class="stat-label">Outstanding Value</div>
                <?php $dashZeroNote(false); ?>
            </div>
        </div>
    <?php endif; ?>
    <?php if ($acctShow['contracts']): ?>
        <a href="<?= \App\Core\Url::base() ?>/contract?status=active" class="stat-card-link">
        <div class="stat-card <?= $expiringContractCount>0?'border-warning':'border-0' ?>" style="border:2px solid <?= $expiringContractCount>0?'#ffc107':'transparent' ?>;">
            <div class="stat-icon bg-success-soft"><i class="bi bi-file-earmark-text"></i></div>
            <div class="stat-body">
                <div class="stat-value"><?= $activeContractsCount ?></div>
                <div class="stat-label">Active Contracts<?= $expiringContractCount>0?' <span class="badge bg-warning text-dark" style="font-size:0.6rem;">'.$expiringContractCount.' expiring</span>':'' ?></div>
                <?php $dashZeroNote(false); ?>
            </div>
        </div>
        </a>
    <?php endif; ?>
    <?php if ($acctShow['reports']): ?>
        <a href="<?= \App\Core\Url::base() ?>/report" class="stat-card-link">
        <div class="stat-card">
            <div class="stat-icon bg-info-soft"><i class="bi bi-bar-chart-line"></i></div>
            <div class="stat-body">
                <div class="stat-value" style="font-size:1.15rem;">Reports</div>
                <div class="stat-label">Open reports hub</div>
                <?php $dashZeroNote(false); ?>
            </div>
        </div>
        </a>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<!-- Approval Queue + Quick Actions (side by side) -->
<?php
$showQuickActions = hasAccess('suppliers','create') || hasAccess('supplier_invoices','create')
    || hasAccess('purchase_orders','create') || hasAccess('temperature_logs','create')
    || hasAccess('sales_orders','create') || hasAccess('goods_receivings','create')
    || hasAccess('suppliers') || hasAccess('reports') || hasAccess('activity_log');
$showPartnerQueue = $canViewPartners;
?>
<?php if ($showPartnerQueue || $showQuickActions): ?>
<div class="row g-3 mb-4">
    <?php if ($showPartnerQueue): ?>
    <!-- Pending Approvals -->
    <div id="partner-approval-queue" class="<?= $showQuickActions ? 'col-lg-7' : 'col-12' ?>">
        <div class="table-card h-100">
            <div class="card-header">
                <span><i class="bi bi-hourglass-split me-2 text-warning"></i>Partner Approval Queue</span>
                <?php if ($partnerApprovalsHref !== '' && !str_starts_with($partnerApprovalsHref, '#')): ?>
                <a href="<?= e($dashHref($partnerApprovalsHref)) ?>" class="btn btn-sm btn-outline-secondary">View All</a>
                <?php endif; ?>
            </div>
            <div class="table-responsive">
                <table class="table" style="font-size:0.83rem;">
                    <thead>
                        <tr><th>Partner</th><th>Type</th><th>Contact</th><th>Risk</th><th>Onboarded</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                    <?php if (empty($pendingPartners)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">
                            <i class="bi bi-check-circle text-success me-1"></i>No pending approvals.
                        </td></tr>
                    <?php else: ?>
                        <?php foreach ($pendingPartners as $partner):
                            $partyType = (string)$partner['party_type'];
                            $partyPath = $partyType === 'customer' ? 'customer' : 'supplier';
                            $partyLabel = $partyType === 'customer' ? 'Customer' : 'Supplier';
                        ?>
                        <tr>
                            <td><a href="<?= \App\Core\Url::base() ?>/<?= $partyPath ?>/<?= (int)$partner['id'] ?>" class="text-decoration-none fw-semibold"><?= e($partner['partner_name']) ?></a></td>
                            <td><span class="badge bg-light text-dark border"><?= e($partyLabel) ?></span></td>
                            <td><?= e($partner['contact_name'] ?? '—') ?></td>
                            <td><?= $riskBadge[$partner['risk_level'] ?? 'medium'] ?></td>
                            <td><?= ukDateD($partner['onboarding_date'] ?? null) ?></td>
                            <td><a href="<?= \App\Core\Url::base() ?>/<?= $partyPath ?>/<?= (int)$partner['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye me-1"></i>Review</a></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($showQuickActions): ?>
    <!-- Quick Actions -->
    <div class="<?= $showPartnerQueue ? 'col-lg-5' : 'col-12' ?>">
        <div class="card h-100">
            <div class="card-header"><span><i class="bi bi-lightning me-2"></i>Quick Actions</span></div>
            <div class="card-body d-flex flex-column gap-2">
                <?php if (hasAccess('sales_orders','create')): ?>
                <a href="<?= \App\Core\Url::base() ?>/sales-order/create" class="btn btn-primary d-flex align-items-center gap-2"><i class="bi bi-diagram-3"></i>New Customer Order</a>
                <?php endif; ?>
                <?php if (hasAccess('goods_receivings','create')): ?>
                <a href="<?= \App\Core\Url::base() ?>/goods-receiving/create" class="btn btn-outline-success d-flex align-items-center gap-2"><i class="bi bi-box-seam"></i>Receive Goods</a>
                <?php endif; ?>
                <a href="<?= \App\Core\Url::base() ?>/my-tasks" class="btn btn-outline-primary d-flex align-items-center gap-2"><i class="bi bi-check2-square"></i>Open My Tasks</a>
                <?php if (hasAccess('suppliers','create')): ?>
                <a href="<?= \App\Core\Url::base() ?>/supplier/create" class="btn btn-outline-secondary d-flex align-items-center gap-2"><i class="bi bi-building-add"></i>Add New Supplier</a>
                <?php endif; ?>
                <?php if (hasAccess('supplier_invoices','create')): ?>
                <a href="<?= \App\Core\Url::base() ?>/supplier-invoice/create" class="btn btn-outline-secondary d-flex align-items-center gap-2"><i class="bi bi-plus-circle"></i>Add Supplier Invoice</a>
                <?php endif; ?>
                <?php if (hasAccess('purchase_orders','create')): ?>
                <a href="<?= \App\Core\Url::base() ?>/purchase-order/create" class="btn btn-outline-secondary d-flex align-items-center gap-2"><i class="bi bi-cart-check"></i>New Purchase Order</a>
                <?php endif; ?>
                <?php if (hasAccess('temperature_logs','create')): ?>
                <a href="<?= \App\Core\Url::base() ?>/temperature-log/create" class="btn btn-outline-info d-flex align-items-center gap-2"><i class="bi bi-thermometer-half"></i>Log Temperature Reading</a>
                <?php endif; ?>
                <?php if (hasAccess('suppliers')): ?>
                <a href="<?= \App\Core\Url::base() ?>/supplier?approved_status=pending" class="btn btn-outline-warning d-flex align-items-center gap-2">
                    <i class="bi bi-hourglass-split"></i>Review Pending Suppliers
                    <?php if ($pendingSupplierApprovals): ?><span class="badge bg-warning text-dark ms-auto"><?= $pendingSupplierApprovals ?></span><?php endif; ?>
                </a>
                <?php endif; ?>
                <?php if (hasAccess('reports')): ?>
                <a href="<?= \App\Core\Url::base() ?>/report" class="btn btn-outline-secondary d-flex align-items-center gap-2"><i class="bi bi-bar-chart-line"></i>View Reports</a>
                <?php endif; ?>
                <?php if (hasAccess('activity_log')): ?>
                <a href="<?= \App\Core\Url::base() ?>/activity-log" class="btn btn-outline-secondary d-flex align-items-center gap-2"><i class="bi bi-clock-history"></i>View Audit Log</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Low Stock + Temperature Alerts Row -->
<?php if ((hasAccess('products') && !empty($lowStockProducts)) || (hasAccess('temperature_logs') && !empty($recentOorTemps))): ?>
<div class="row g-3 mb-4">
    <?php if (hasAccess('products') && !empty($lowStockProducts)): ?>
    <div class="col-lg-6">
        <div class="table-card h-100">
            <div class="card-header">
                <span><i class="bi bi-exclamation-triangle me-2 text-warning"></i>Low / Out of Stock Products</span>
                <?php if (hasAccess('reports')): ?>
                <a href="<?= \App\Core\Url::base() ?>/report/stock-levels?filter=reorder" class="btn btn-sm btn-outline-secondary">Full Report</a>
                <?php endif; ?>
            </div>
            <table class="table" style="font-size:0.83rem;">
                <thead><tr><th>Product</th><th class="text-end">Stock</th><th class="text-end">Reorder Level</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($lowStockProducts as $p):
                    $isOut = ($p['current_stock'] == 0);
                ?>
                <tr class="<?= $isOut?'table-danger':'table-warning' ?>">
                    <td><a href="<?= \App\Core\Url::base() ?>/product/<?= $p['id'] ?>" class="text-decoration-none fw-semibold"><?= e($p['name']) ?></a>
                    <?php if ($isOut): ?><span class="badge bg-danger ms-1" style="font-size:0.65rem;">OUT</span><?php else: ?><span class="badge bg-warning text-dark ms-1" style="font-size:0.65rem;">LOW</span><?php endif; ?></td>
                    <td class="text-end fw-bold <?= $isOut?'text-danger':'text-warning' ?>"><?= number_format((float)$p['current_stock'],2) ?></td>
                    <td class="text-end text-muted"><?= number_format((float)$p['reorder_level'],2) ?></td>
                    <td><?php if (hasAccess('purchase_orders','create')): ?><a aria-label="Create PO" href="<?= \App\Core\Url::base() ?>/purchase-order/create" class="btn btn-sm btn-outline-primary" title="Create PO"><i class="bi bi-cart-plus"></i></a><?php endif; ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <?php if (hasAccess('temperature_logs') && !empty($recentOorTemps)): ?>
    <div class="col-lg-6">
        <div class="table-card h-100">
            <div class="card-header">
                <span><i class="bi bi-thermometer-high me-2 text-danger"></i>Recent Out-of-Range Temperature Alerts</span>
                <a href="<?= \App\Core\Url::base() ?>/temperature-log?oor=1" class="btn btn-sm btn-outline-danger">View All</a>
            </div>
            <table class="table table-danger" style="font-size:0.83rem;">
                <thead><tr><th>Date/Time</th><th>Location</th><th class="text-end">Temp</th><th>Notes</th></tr></thead>
                <tbody>
                <?php foreach ($recentOorTemps as $tl): ?>
                <tr>
                    <td style="font-size:0.78rem;"><?= date('d/m/Y', strtotime($tl['log_date'])) ?> <?= substr($tl['log_time'],0,5) ?></td>
                    <td><?= ucwords(str_replace('_',' ',$tl['location'])) ?><?= $tl['location_label']?' — '.e($tl['location_label']):'' ?></td>
                    <td class="text-end text-danger fw-bold"><?= number_format((float)$tl['temp_celsius'],1) ?>°C</td>
                    <td style="font-size:0.77rem;"><?= e(mb_substr($tl['deviation_notes']??'No notes',0,50)) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Recent Audits -->
<?php if (hasAccess('suppliers')): ?>
<div class="row g-3 mb-4">
    <div class="col-12">
        <div class="table-card">
            <div class="card-header"><span><i class="bi bi-clipboard-check me-2"></i>Recent Supplier Audits</span></div>
            <div class="table-responsive">
                <table class="table sortable-table" style="font-size:0.85rem;">
                    <thead><tr><th>Company</th><th>Audit Date</th><th>Report Ref</th><th>Rating</th><th>CAPA Status</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php if (empty($recentAudits)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">No audit records yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentAudits as $aud): ?>
                        <tr>
                            <td><a href="<?= \App\Core\Url::base() ?>/supplier/<?= (int)$aud['supplier_id'] ?>?tab=audits" class="text-decoration-none fw-semibold"><?= e($aud['company_name']) ?></a></td>
                            <td><?= ukDateD($aud['audit_date']) ?></td>
                            <td><code style="font-size:0.78rem;"><?= e($aud['report_reference'] ?? '—') ?></code></td>
                            <td><?= $ratingBadge[$aud['overall_rating']] ?? e($aud['overall_rating']) ?></td>
                            <td><?= $capaBadge[$aud['capa_status'] ?? 'not_required'] ?></td>
                            <td><a href="<?= \App\Core\Url::base() ?>/supplier-audit/<?= (int)$aud['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye me-1"></i>View</a></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Invoice Status + Recent Invoices -->
<?php if (hasAccess('customer_invoices') || hasAccess('supplier_invoices') || hasAccess('accounts_finance')): ?>
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="table-card">
            <div class="card-header">
                <span><i class="bi bi-receipt me-2"></i>Recent Invoices</span>
                <a href="<?= \App\Core\Url::base() ?>/accounts/payment-tracker" class="btn btn-sm btn-outline-secondary">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table sortable-table" style="font-size:0.85rem;">
                    <thead><tr><th>Invoice #</th><th>Customer / Supplier</th><th>Date</th><th>Total</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php if (empty($recentInvoices)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">No invoices yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentInvoices as $inv): ?>
                        <tr>
                            <td><strong><?= e($inv['invoice_number']) ?></strong></td>
                            <td><?= e($inv['company_name']) ?></td>
                            <td><?= ukDateD($inv['invoice_date']) ?></td>
                            <td><strong>£<?= number_format((float)$inv['total_amount'],2) ?></strong></td>
                            <td><span class="badge badge-status-<?= e($inv['status']) ?>"><?= ucfirst(e($inv['status'])) ?></span></td>
                            <td><a href="<?= \App\Core\Url::base().e($inv['url']) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><span><i class="bi bi-pie-chart me-2"></i>Invoice Status</span></div>
            <div class="card-body">
                <?php foreach (['draft'=>'secondary','pending'=>'warning','paid'=>'success','overdue'=>'danger'] as $st => $col): ?>
                <?php $row = $statusMap[$st] ?? ['cnt'=>0,'total'=>0]; ?>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-<?= $col ?>"><?= ucfirst($st) ?></span>
                        <span style="font-size:0.85rem;"><?= (int)$row['cnt'] ?> invoice<?= (int)$row['cnt']!==1?'s':''?></span>
                    </div>
                    <strong style="font-size:0.85rem;">£<?= number_format((float)$row['total'],2) ?></strong>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Recent Activity -->
<?php if (in_array((string)(\App\Core\Session::get('user_role') ?? ''), ['admin','manager'], true)): ?>
<div class="row g-3">
    <div class="col-12">
        <div class="table-card">
            <div class="card-header">
                <span><i class="bi bi-clock-history me-2"></i>Recent Activity</span>
                <a href="<?= \App\Core\Url::base() ?>/activity-log" class="btn btn-sm btn-outline-secondary">View Full Log</a>
            </div>
            <div class="table-responsive">
                <table class="table" style="font-size:0.83rem;">
                    <thead><tr><th>Date/Time</th><th>User</th><th>Action</th><th>Module</th><th>Description</th><th>Severity</th></tr></thead>
                    <tbody>
                    <?php if (empty($recentActivity)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">No activity recorded yet.</td></tr>
                    <?php else: ?>
                        <?php
                        $actionColors = ['LOGIN'=>'success','LOGOUT'=>'secondary','CREATE'=>'primary','UPDATE'=>'info','DELETE'=>'danger'];
                        $sevColors    = ['info'=>'primary','warning'=>'warning','critical'=>'danger'];
                        ?>
                        <?php foreach ($recentActivity as $log): ?>
                        <tr>
                            <td style="white-space:nowrap;color:#6c757d;font-size:0.78rem;">
                                <?php try { $dt=new DateTime($log['created_at']); $dt->setTimezone(new DateTimeZone('Europe/London')); echo $dt->format('d/m/Y H:i'); } catch(Exception $e){ echo e($log['created_at']); } ?>
                            </td>
                            <td><?= e($log['user_name'] ?? 'System') ?></td>
                            <td><?php $ac=$actionColors[$log['action']]??'dark'; ?><span class="badge bg-<?= $ac ?>"><?= e($log['action']) ?></span></td>
                            <td><span class="badge bg-light text-dark border"><?= e($log['module']) ?></span></td>
                            <td style="font-size:0.83rem;"><?= e($log['description']) ?></td>
                            <td><?php $sc=$sevColors[$log['severity']??'info']??'primary'; ?><span class="badge bg-<?= $sc ?>"><?= ucfirst($log['severity']??'info') ?></span><?php if($log['retention_flag']): ?>🔒<?php endif; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
</div>
