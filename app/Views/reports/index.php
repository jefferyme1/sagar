<?php $base = \App\Core\Url::base(); ?>
<div class="page-header">
    <div><h1><i class="bi bi-bar-chart-line me-2"></i>Reports</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= $base ?>/">Dashboard</a></li>
        <li class="breadcrumb-item active">Reports</li>
    </ol></nav></div>
</div>

<?php
$commercial = [
    ['href' => '/report/financial-summary', 'icon' => 'bi-currency-pound', 'tone' => 'bg-primary-soft', 'tile' => 'tone-primary', 'title' => 'Financial Summary', 'desc' => 'Invoice totals by month and supplier. Outstanding vs paid breakdown. CSV export.'],
    ['href' => '/report/supplier-performance', 'icon' => 'bi-building-check', 'tone' => 'bg-accent-soft', 'tile' => 'tone-accent', 'title' => 'Supplier Performance', 'desc' => 'Per-supplier invoice count, spend, overdue, audit history, CAPA status and risk level.'],
    ['href' => '/report/stock-levels', 'icon' => 'bi-boxes', 'tone' => 'bg-warning-soft', 'tile' => 'tone-warning', 'title' => 'Stock Levels', 'desc' => 'All products with current stock, low stock alerts, out-of-stock items, and reorder needs.'],
    ['href' => '/report/compliance', 'icon' => 'bi-shield-check', 'tone' => 'bg-danger-soft', 'tile' => 'tone-danger', 'title' => 'Compliance Report', 'desc' => 'Supplier licence status, WDA/GDP/GMP expiry, audit due dates, CAPA overdue. UK GDP.'],
];
$gdp = [
    ['href' => '/report/open-qms', 'icon' => 'bi-clipboard2-pulse', 'tone' => 'bg-primary-soft', 'tile' => 'tone-primary', 'title' => 'Open QMS Summary', 'desc' => 'Open deviations, CAPAs, complaints and recalls with counts and detail list.'],
    ['href' => '/report/training-overdue', 'icon' => 'bi-mortarboard', 'tone' => 'bg-info-soft', 'tile' => 'tone-info', 'title' => 'Training Overdue', 'desc' => 'Training matrix rows past due or marked overdue (excludes completed / N/A / void).'],
    ['href' => '/report/calibration-due', 'icon' => 'bi-speedometer2', 'tone' => 'bg-accent-soft', 'tile' => 'tone-accent', 'title' => 'Calibration Due', 'desc' => 'Certificates with next due date within 60 days.'],
    ['href' => '/report/temperature-excursions-open', 'icon' => 'bi-thermometer-high', 'tone' => 'bg-danger-soft', 'tile' => 'tone-danger', 'title' => 'TE Open', 'desc' => 'Temperature excursions not yet closed.'],
    ['href' => '/report/stock-expiry-risk', 'icon' => 'bi-calendar-x', 'tone' => 'bg-warning-soft', 'tile' => 'tone-warning', 'title' => 'Stock Expiry Risk', 'desc' => 'Batches with available qty expiring within 90 days.'],
    ['href' => '/report/approval-pending', 'icon' => 'bi-person-check', 'tone' => 'bg-success-soft', 'tile' => 'tone-success', 'title' => 'Approval Pending', 'desc' => 'Suppliers and customers awaiting approval.'],
    ['href' => '/report/temperature-compliance', 'icon' => 'bi-graph-up', 'tone' => 'bg-info-soft', 'tile' => 'tone-info', 'title' => 'Temp Compliance', 'desc' => 'Out-of-range temperature logs in the last 30 days.'],
    ['href' => '/report/inspection-readiness', 'icon' => 'bi-briefcase', 'tone' => 'bg-primary-soft', 'tile' => 'tone-primary', 'title' => 'Inspection Readiness', 'desc' => 'GDP gap analysis + inspection pack snapshot.'],
];
$renderHub = static function (array $items) use ($base): void {
    echo '<div class="row g-4">';
    foreach ($items as $item) {
        $tile = $item['tile'] ?? 'tone-primary';
        ?>
    <div class="col-sm-6 col-xl-3">
        <div class="hub-tile <?= e($tile) ?>">
            <div class="hub-tile-icon <?= e($item['tone']) ?>"><i class="bi <?= e($item['icon']) ?>"></i></div>
            <h5><?= e($item['title']) ?></h5>
            <p><?= e($item['desc']) ?></p>
            <a href="<?= e($base . $item['href']) ?>" class="btn btn-primary mt-auto"><i class="bi bi-arrow-right me-1"></i>View Report</a>
        </div>
    </div>
        <?php
    }
    echo '</div>';
};
?>

<h2 class="h6 text-muted text-uppercase mb-3">Commercial</h2>
<div class="mb-4"><?php $renderHub($commercial); ?></div>

<h2 class="h6 text-muted text-uppercase mb-3">GDP operational</h2>
<?php $renderHub($gdp); ?>
