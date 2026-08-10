<?php flash('flash_success'); flash('flash_error'); ?>
<div class="page-header">
    <div><h1><i class="bi bi-thermometer-half me-2"></i>Temperature Logs</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
        <li class="breadcrumb-item active">Temperature Logs</li>
    </ol></nav></div>
    <div class="d-flex gap-2">
        <?php if (hasAccess('temperature_logs','create')): ?>
        <a href="<?= \App\Core\Url::base() ?>/temperature-log/create" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>Log Reading</a>
        <?php endif; ?>
        <a href="<?= \App\Core\Url::base() ?>/temperature-log?<?= http_build_query(array_filter(['location'=>$locFilter,'date_from'=>$dateFrom,'date_to'=>$dateTo,'oor'=>$oorOnly?1:'','export'=>'csv'])) ?>" class="btn btn-outline-success"><i class="bi bi-download me-1"></i>Export CSV</a>
    </div>
</div>

<!-- KPIs -->
<div class="row g-3 mb-4">
    <div class="col-sm-4"><div class="stat-card"><div class="stat-icon bg-info-soft"><i class="bi bi-thermometer-half"></i></div><div><div class="stat-value"><?= (int)$todayKpi['cnt'] ?></div><div class="stat-label">Today's Readings</div></div></div></div>
    <div class="col-sm-4"><div class="stat-card"><div class="stat-icon <?= (int)$todayKpi['oor']>0?'bg-danger-soft':'bg-success-soft' ?>"><i class="bi bi-exclamation-triangle"></i></div><div><div class="stat-value" style="<?= (int)$todayKpi['oor']>0?'color:#c0392b;':'' ?>"><?= (int)$todayKpi['oor'] ?></div><div class="stat-label">Out-of-Range Today</div></div></div></div>
    <div class="col-sm-4">
        <div class="card p-3 h-100">
            <div style="font-size:0.78rem;color:#6c757d;font-weight:600;margin-bottom:0.5rem;">ACCEPTABLE RANGES (UK GDP)</div>
            <div style="font-size:0.8rem;"><span class="badge bg-primary me-1">Standard</span>15–25°C</div>
            <div style="font-size:0.8rem;"><span class="badge bg-info me-1">Cold Chain</span>2–8°C</div>
            <div style="font-size:0.8rem;"><span class="badge bg-dark me-1">Frozen</span>-25 to -15°C</div>
        </div>
    </div>
</div>

<?php if ($yesterdayCount < 2): ?>
<div class="alert alert-warning py-2 mb-3" style="font-size:0.86rem;">
    <i class="bi bi-exclamation-triangle me-2"></i>
    <strong>UK GDP Warning:</strong> Only <?= $yesterdayCount ?> temperature reading<?= $yesterdayCount!==1?'s':'' ?> recorded for <?= date('d/m/Y',strtotime($yesterday)) ?>.
    UK GDP guidelines require a minimum of 2 readings per day.
</div>
<?php endif; ?>

<div class="filter-bar">
    <form method="GET" action="<?= \App\Core\Url::base() ?>/temperature-log" class="row g-2 align-items-end">
        <div class="col-sm-6 col-md-2"><label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Location</label>
            <select class="form-select form-select-sm" name="location">
                <option value="">All Locations</option>
                <?php foreach ($validLocs as $l): ?><option value="<?= $l ?>" <?= $locFilter===$l?'selected':'' ?>><?= ucwords(str_replace('_',' ',$l)) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-md-2"><label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Site</label>
            <select class="form-select form-select-sm" name="site_id">
                <option value="">All Sites</option>
                <?php foreach (($sites ?? []) as $st): ?>
                <option value="<?= (int)$st['id'] ?>" <?= (int)($siteFilter ?? 0)===(int)$st['id']?'selected':'' ?>><?= e($st['site_name']) ?><?= !empty($st['site_code']) ? ' ('.e($st['site_code']).')' : '' ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-md-2"><label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Date From</label><input type="date" class="form-control form-control-sm" name="date_from" value="<?= e($dateFrom) ?>"></div>
        <div class="col-sm-6 col-md-2"><label class="form-label mb-1" style="font-size:0.78rem;font-weight:600;">Date To</label><input type="date" class="form-control form-control-sm" name="date_to" value="<?= e($dateTo) ?>"></div>
        <div class="col-sm-6 col-md-2 d-flex align-items-end">
            <div class="form-check"><input class="form-check-input" type="checkbox" name="oor" id="oorCb" value="1" <?= $oorOnly?'checked':'' ?>><label class="form-check-label" for="oorCb" style="font-size:0.85rem;">Out-of-Range Only</label></div>
        </div>
        <div class="col-auto"><button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-filter me-1"></i>Filter</button><a href="<?= \App\Core\Url::base() ?>/temperature-log" class="btn btn-outline-secondary btn-sm ms-1"><i class="bi bi-x-circle me-1"></i>Clear</a></div>
    </form>
</div>

<div class="table-card">
    <div class="card-header"><span><i class="bi bi-thermometer-half me-2"></i><?= $total ?> Reading<?= $total!==1?'s':'' ?></span></div>
    <div class="table-responsive">
        <table class="table sortable-table" style="font-size:0.83rem;">
            <thead><tr><th>Date</th><th>Time</th><th>Site</th><th>Location</th><th>Label</th><th class="text-end">Temp (°C)</th><th class="text-end">Humidity (%)</th><th>Equipment</th><th>Recorded By</th><th>Status</th><th>Deviation Notes</th><th style="width:100px;">Actions</th></tr></thead>
            <tbody>
            <?php if (empty($logs)): ?>
            <tr><td colspan="12" class="text-center text-muted py-5"><i class="bi bi-thermometer display-6 d-block mb-2 opacity-25"></i>No temperature readings found for this period.</td></tr>
            <?php else: foreach ($logs as $log):
                $rowClass = $log['out_of_range'] ? 'table-danger' : '';
            ?>
            <tr class="<?= $rowClass ?>">
                <td><?= date('d/m/Y',strtotime($log['log_date'])) ?></td>
                <td><?= e(substr($log['log_time'],0,5)) ?></td>
                <td><?= e($log['site_name']??'—') ?></td>
                <td><?= ucwords(str_replace('_',' ',$log['location'])) ?></td>
                <td><?= e($log['location_label']??'') ?></td>
                <td class="text-end fw-semibold <?= $log['out_of_range']?'text-danger':'' ?>"><?= number_format((float)$log['temp_celsius'],1) ?>°C</td>
                <td class="text-end"><?= $log['humidity_percent']!==null?number_format((float)$log['humidity_percent'],1).'%':'—' ?></td>
                <td><code style="font-size:0.75rem;"><?= e($log['equipment_id']??'—') ?></code></td>
                <td><?= e($log['recorded_by_name']??'—') ?></td>
                <td>
                    <?php if ($log['out_of_range']): ?><span class="badge bg-danger"><i class="bi bi-exclamation-triangle me-1"></i>OUT OF RANGE</span>
                    <?php else: ?><span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>OK</span><?php endif; ?>
                </td>
                <td style="font-size:0.78rem;"><?= $log['deviation_notes']?e(mb_substr($log['deviation_notes'],0,60)):'—' ?></td>
                <td>
                    <div class="d-flex gap-1">
                        <?php if (hasAccess('temperature_logs','edit') && ($log['status'] ?? 'active') !== 'void'): ?><a aria-label="Edit" href="<?= \App\Core\Url::base() ?>/temperature-log/<?= $log['id'] ?>/edit" class="btn btn-sm btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a><?php endif; ?>
                        <?php if (($log['status'] ?? 'active') !== 'void'): ?>
                        <?php
                        $moduleSlug = 'temperature_logs';
                        $recordId = (int)$log['id'];
                        $recordLabel = 'Temp log #' . $log['id'] . ' ' . ($log['log_date'] ?? '');
                        $voidButtonRequiredAction = 'void';
                        require __DIR__ . '/../partials/void_button.php';
                        unset($voidButtonRequiredAction);
                        ?>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pag['total_pages'] > 1): ?>
    <div class="d-flex align-items-center justify-content-between px-3 py-3 border-top">
        <div style="font-size:0.8rem;color:#6c757d;">Showing <?= $pag['offset']+1 ?>–<?= min($pag['offset']+$perPage,$total) ?> of <?= $total ?></div>
        <nav><ul class="pagination mb-0 pagination-sm">
            <?php $qStr=http_build_query(array_filter(['location'=>$locFilter,'date_from'=>$dateFrom,'date_to'=>$dateTo,'oor'=>$oorOnly?1:''])); $qStr=$qStr?'&'.$qStr:''; ?>
            <li class="page-item <?= $page<=1?'disabled':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/temperature-log?page=<?= $page-1 ?><?= $qStr ?>"><i class="bi bi-chevron-left"></i></a></li>
            <?php for ($p2=max(1,$page-2); $p2<=min($pag['total_pages'],$page+2); $p2++): ?><li class="page-item <?= $p2===$page?'active':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/temperature-log?page=<?= $p2 ?><?= $qStr ?>"><?= $p2 ?></a></li><?php endfor; ?>
            <li class="page-item <?= $page>=$pag['total_pages']?'disabled':'' ?>"><a class="page-link" href="<?= \App\Core\Url::base() ?>/temperature-log?page=<?= $page+1 ?><?= $qStr ?>"><i class="bi bi-chevron-right"></i></a></li>
        </ul></nav>
    </div>
    <?php endif; ?>
</div>
