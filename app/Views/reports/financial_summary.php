<div class="page-header">
    <div><h1><i class="bi bi-currency-pound me-2"></i>Financial Summary</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/report">Reports</a></li>
        <li class="breadcrumb-item active">Financial Summary</li>
    </ol></nav></div>
    <a href="<?= \App\Core\Url::base() ?>/report/financial-summary?date_from=<?= e($dateFrom) ?>&date_to=<?= e($dateTo) ?>&export=csv" class="btn btn-outline-success"><i class="bi bi-download me-1"></i>Export CSV</a>
</div>

<div class="filter-bar mb-3">
    <form method="GET" action="<?= \App\Core\Url::base() ?>/report/financial-summary" class="row g-2 align-items-end">
        <div class="col-sm-3"><label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">From</label><input type="date" class="form-control form-control-sm" name="date_from" value="<?= e($dateFrom) ?>"></div>
        <div class="col-sm-3"><label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">To</label><input type="date" class="form-control form-control-sm" name="date_to" value="<?= e($dateTo) ?>"></div>
        <div class="col-auto"><button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-filter me-1"></i>Apply</button></div>
    </form>
</div>

<!-- KPI row -->
<div class="row g-3 mb-4">
    <div class="col-sm-4"><div class="stat-card"><div class="stat-icon bg-info-soft"><i class="bi bi-receipt"></i></div><div><div class="stat-value"><?= (int)$totRow['cnt'] ?></div><div class="stat-label">Invoices</div></div></div></div>
    <div class="col-sm-4"><div class="stat-card"><div class="stat-icon bg-success-soft"><i class="bi bi-currency-pound"></i></div><div><div class="stat-value">£<?= number_format((float)$totRow['total'],0) ?></div><div class="stat-label">Total Value</div></div></div></div>
    <div class="col-sm-4"><div class="stat-card"><div class="stat-icon bg-warning-soft"><i class="bi bi-percent"></i></div><div><div class="stat-value">£<?= number_format((float)$totRow['vat'],0) ?></div><div class="stat-label">VAT Total</div></div></div></div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="table-card h-100">
            <div class="card-header"><span><i class="bi bi-calendar3 me-2"></i>Monthly Breakdown</span></div>
            <div class="table-responsive">
                <table class="table" style="font-size:0.85rem;">
                    <thead><tr><th>Month</th><th class="text-end">Invoices</th><th class="text-end">Total (£)</th></tr></thead>
                    <tbody>
                    <?php if (empty($monthly)): ?><tr><td colspan="3" class="text-center text-muted py-4">No data for selected period.</td></tr>
                    <?php else: foreach ($monthly as $m): ?>
                    <tr><td><?= date('F Y', strtotime($m['ym'].'-01')) ?></td><td class="text-end"><?= $m['cnt'] ?></td><td class="text-end"><strong>£<?= number_format((float)$m['total'],2) ?></strong></td></tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="table-card h-100">
            <div class="card-header"><span><i class="bi bi-pie-chart me-2"></i>Status Breakdown</span></div>
            <div class="card-body">
                <?php $statusColors=['draft'=>'secondary','pending'=>'warning','paid'=>'success','overdue'=>'danger']; ?>
                <?php foreach ($statusBreak as $sb): ?>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-<?= $statusColors[$sb['status']]??'dark' ?>"><?= ucfirst(e($sb['status'])) ?></span>
                        <span style="font-size:0.85rem;"><?= $sb['cnt'] ?> invoice<?= $sb['cnt']!=1?'s':'' ?></span>
                    </div>
                    <strong>£<?= number_format((float)$sb['total'],2) ?></strong>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<div class="table-card">
    <div class="card-header"><span><i class="bi bi-building me-2"></i>Top 10 Suppliers by Spend</span></div>
    <div class="table-responsive">
        <table class="table" style="font-size:0.86rem;">
            <thead><tr><th>#</th><th>Supplier</th><th class="text-end">Invoices</th><th class="text-end">Total Spend (£)</th></tr></thead>
            <tbody>
            <?php if (empty($topSup)): ?><tr><td colspan="4" class="text-center text-muted py-4">No data found.</td></tr>
            <?php else: foreach ($topSup as $i => $s): ?>
            <tr><td><?= $i+1 ?></td><td><?= e($s['company_name']) ?></td><td class="text-end"><?= $s['cnt'] ?></td><td class="text-end"><strong>£<?= number_format((float)$s['total'],2) ?></strong></td></tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
