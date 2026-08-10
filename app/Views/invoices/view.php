<?php
use App\Models\Invoice;
$statusBadge = ['draft'=>'secondary','pending'=>'warning','paid'=>'success','overdue'=>'danger','void'=>'dark'];
$appName = \App\Core\Config::get('app')['name'] ?? 'PharmaWholesale';
$nextStatuses = $nextStatuses ?? [];
$canAdvance = hasAccess('invoices','edit') && !in_array($invoice['status'], ['paid','void'], true);
?>
<?php flash('flash_success'); flash('flash_error'); ?>

<div class="page-header no-print">
    <div>
        <h1>
            <i class="bi bi-receipt me-2"></i>
            Invoice <?= e($invoice['invoice_number']) ?>
            <span class="badge bg-<?= $statusBadge[$invoice['status']] ?? 'secondary' ?> ms-2"
                  style="font-size:0.65rem;vertical-align:middle;">
                <?= e(Invoice::STATUSES[$invoice['status']] ?? ucfirst($invoice['status'])) ?>
            </span>
            <?php if (!empty($invoice['status_changed_at'])): ?>
            <span class="small text-muted ms-1">changed <?= e($invoice['status_changed_at']) ?></span>
            <?php endif; ?>
        </h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/invoice">Invoices</a></li>
                <li class="breadcrumb-item active"><?= e($invoice['invoice_number']) ?></li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= \App\Core\Url::base() ?>/invoice" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Back
        </a>
        <?php if (($invoice['status'] ?? '') !== 'void'): ?>
        <a href="<?= \App\Core\Url::base() ?>/invoice/<?= $id ?>/edit" class="btn btn-outline-primary">
            <i class="bi bi-pencil me-1"></i>Edit
        </a>
        <?php endif; ?>
        <button type="button" class="btn btn-primary" onclick="window.print()">
            <i class="bi bi-printer me-1"></i>Print
        </button>
    </div>
</div>

<?php if ($canAdvance && !empty($nextStatuses)): ?>
<div class="form-card mb-3 no-print">
    <div class="section-heading">Advance status</div>
    <p class="small text-muted mb-2">Path draft→pending→paid; overdue branch from pending. Void via SoftLifecycle.</p>
    <div class="d-flex flex-wrap gap-2">
        <?php foreach ($nextStatuses as $to): ?>
        <form method="POST" class="d-inline">
            <?php csrfField(); ?>
            <input type="hidden" name="advance_status" value="<?= e($to) ?>">
            <button type="submit" class="btn btn-sm <?= $to === 'overdue' ? 'btn-outline-warning' : 'btn-outline-primary' ?>">
                → <?= e(Invoice::STATUSES[$to] ?? $to) ?>
            </button>
        </form>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>
<?php if (hasAccess('invoices','void') && ($invoice['status'] ?? '') !== 'void'): ?>
<div class="form-card mb-3 no-print">
    <div class="section-heading">Void</div>
    <form method="POST" onsubmit="var r=prompt('Void this invoice?\nMandatory reason:'); if(!r||!r.trim()){alert('Reason required');return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;">
        <?php csrfField(); ?>
        <input type="hidden" name="void_id" value="<?= (int)$id ?>">
        <input type="hidden" name="void_reason" value="">
        <button type="submit" class="btn btn-sm btn-outline-danger">Void invoice</button>
    </form>
</div>
<?php endif; ?>

<div class="card" id="invoiceDocument">
    <div class="card-body" style="padding: 40px 48px;">

        <div class="row align-items-start mb-4">
            <div class="col-sm-6">
                <div style="display:flex;align-items:center;gap:12px;margin-bottom:8px;">
                    <div style="width:48px;height:48px;background:#1a3c5e;border-radius:10px;display:flex;align-items:center;justify-content:center;">
                        <span style="color:#2ecc71;font-size:1.5rem;">&#9672;</span>
                    </div>
                    <div>
                        <div style="font-size:1.3rem;font-weight:800;color:#1a3c5e;letter-spacing:0.3px;">
                            <?= e($appName) ?>
                        </div>
                        <div style="font-size:0.72rem;color:#9ca3af;text-transform:uppercase;letter-spacing:1px;">
                            UK Pharmacy Wholesale
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 text-sm-end">
                <div style="font-size:2rem;font-weight:800;color:#1a3c5e;letter-spacing:-0.5px;">
                    INVOICE
                </div>
                <div style="font-size:1rem;font-weight:600;color:#374151;">
                    <?= e($invoice['invoice_number']) ?>
                </div>
            </div>
        </div>

        <hr style="border-color:#e9ecef;margin:24px 0;">

        <div class="row mb-4">
            <div class="col-sm-6">
                <div style="font-size:0.7rem;text-transform:uppercase;letter-spacing:0.8px;color:#9ca3af;font-weight:700;margin-bottom:8px;">
                    Bill To
                </div>
                <div style="font-weight:700;font-size:1rem;color:#1a3c5e;"><?= e($invoice['company_name']) ?></div>
                <div style="font-size:0.875rem;color:#374151; line-height:1.7;">
                    <?php if ($invoice['contact_name']): ?><?= e($invoice['contact_name']) ?><br><?php endif; ?>
                    <?php if ($invoice['sup_address']): ?><?= e($invoice['sup_address']) ?><br><?php endif; ?>
                    <?= e($invoice['sup_city']) ?>, <?= e($invoice['sup_postcode']) ?><br>
                    <?= e($invoice['sup_country']) ?><br>
                    <?php if ($invoice['sup_email']): ?>
                    <a href="mailto:<?= e($invoice['sup_email']) ?>" style="color:#1a3c5e;"><?= e($invoice['sup_email']) ?></a><br>
                    <?php endif; ?>
                    <?php if ($invoice['sup_phone']): ?><?= e($invoice['sup_phone']) ?><?php endif; ?>
                    <?php if ($invoice['sup_vat']): ?>
                    <br><span style="font-size:0.78rem;color:#6c757d;">VAT: <?= e($invoice['sup_vat']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-sm-6 text-sm-end">
                <table style="margin-left:auto;font-size:0.875rem;">
                    <tr>
                        <td style="padding:4px 12px 4px 0;color:#9ca3af;text-align:right;">Invoice Number:</td>
                        <td style="padding:4px 0;font-weight:600;color:#1a3c5e;"><?= e($invoice['invoice_number']) ?></td>
                    </tr>
                    <tr>
                        <td style="padding:4px 12px 4px 0;color:#9ca3af;text-align:right;">Invoice Date:</td>
                        <td style="padding:4px 0;color:#374151;"><?= e($invoice['invoice_date']) ?></td>
                    </tr>
                    <tr>
                        <td style="padding:4px 12px 4px 0;color:#9ca3af;text-align:right;">Due Date:</td>
                        <td style="padding:4px 0;color:#374151;font-weight:600;">
                            <?= e($invoice['due_date']) ?>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:4px 12px 4px 0;color:#9ca3af;text-align:right;">Status:</td>
                        <td style="padding:4px 0;">
                            <span class="badge bg-<?= $statusBadge[$invoice['status']] ?? 'secondary' ?>">
                                <?= ucfirst(e($invoice['status'])) ?>
                            </span>
                        </td>
                    </tr>
                    <?php if ($invoice['created_by_name']): ?>
                    <tr>
                        <td style="padding:4px 12px 4px 0;color:#9ca3af;text-align:right;">Created By:</td>
                        <td style="padding:4px 0;color:#374151;"><?= e($invoice['created_by_name']) ?></td>
                    </tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>

        <div class="table-responsive mb-4">
            <table class="table" style="font-size:0.875rem;">
                <thead>
                    <tr style="background:#1a3c5e;">
                        <th style="color:#fff;padding:10px 14px;width:40%;">Description</th>
                        <th style="color:#fff;padding:10px 14px;text-align:right;width:10%;">Qty</th>
                        <th style="color:#fff;padding:10px 14px;text-align:right;width:15%;">Unit Price</th>
                        <th style="color:#fff;padding:10px 14px;text-align:center;width:10%;">VAT</th>
                        <th style="color:#fff;padding:10px 14px;text-align:right;width:15%;">Line Total</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($items)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-3">No line items.</td></tr>
                <?php else: ?>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td style="padding:10px 14px;"><?= e($item['product_name']) ?></td>
                        <td style="padding:10px 14px;text-align:right;"><?= e($item['quantity']) ?></td>
                        <td style="padding:10px 14px;text-align:right;">£<?= number_format((float)$item['unit_price'], 2) ?></td>
                        <td style="padding:10px 14px;text-align:center;"><?= e($item['vat_rate']) ?>%</td>
                        <td style="padding:10px 14px;text-align:right;font-weight:600;">£<?= number_format((float)$item['line_total'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="row">
            <div class="col-sm-7">
                <?php if ($invoice['notes']): ?>
                <div style="background:#f8fafc;border-left:3px solid #2ecc71;padding:12px 16px;border-radius:0 6px 6px 0;font-size:0.875rem;">
                    <strong>Notes:</strong><br>
                    <?= nl2br(e($invoice['notes'])) ?>
                </div>
                <?php endif; ?>
            </div>
            <div class="col-sm-5">
                <table style="width:100%;font-size:0.9rem;">
                    <tr>
                        <td style="padding:6px 0;color:#6c757d;">Subtotal:</td>
                        <td style="padding:6px 0;text-align:right;">£<?= number_format((float)$invoice['subtotal'], 2) ?></td>
                    </tr>
                    <?php foreach ($vatBreakdown as $rate => $vatAmt): ?>
                    <tr>
                        <td style="padding:4px 0;color:#6c757d;">VAT @ <?= $rate ?>%:</td>
                        <td style="padding:4px 0;text-align:right;">£<?= number_format($vatAmt, 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <tr style="border-top:2px solid #1a3c5e;">
                        <td style="padding:10px 0 6px;font-weight:800;font-size:1.05rem;color:#1a3c5e;">
                            Total Amount Due:
                        </td>
                        <td style="padding:10px 0 6px;text-align:right;font-weight:800;font-size:1.2rem;color:#1a3c5e;">
                            £<?= number_format((float)$invoice['total_amount'], 2) ?>
                        </td>
                    </tr>
                </table>
            </div>
        </div>

        <hr style="border-color:#e9ecef;margin:28px 0 20px;">

        <div style="text-align:center;font-size:0.75rem;color:#9ca3af;">
            <?= e($appName) ?> &nbsp;|&nbsp; UK Pharmacy Wholesale Management
            &nbsp;|&nbsp; <?= date('d/m/Y') ?>
        </div>

    </div>
</div>

<style>
@media print {
    .no-print { display: none !important; }
    #sidebar, #topbar, .alert { display: none !important; }
    #mainContent { margin: 0 !important; padding: 10px !important; }
    #invoiceDocument { border: none !important; box-shadow: none !important; }
    body { background: #fff !important; }
    .page-header { display: none !important; }
    .breadcrumb { display: none !important; }
}
</style>
