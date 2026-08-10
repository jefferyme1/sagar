<?php
$settings = getSiteSettings();
$vatBreakdown = [];
foreach ($items as $it) {
    $rate = (float)$it['vat_rate'];
    $vatBreakdown[(string)$rate] = ($vatBreakdown[(string)$rate] ?? 0) + (float)($it['vat_amount'] ?? 0);
}
?>
<style>
@media print {
  .pharma-sidebar,.pharma-topbar,.pharma-site-footer,.no-invoice-print,.bottom-nav{display:none!important}
  .pharma-main{margin:0!important}.pharma-content{padding:0!important}
  .invoice-document{box-shadow:none!important;border:0!important}
}
.invoice-document{max-width:1000px;margin:auto;background:#fff;padding:36px;border:1px solid #dde3ea;border-radius:12px}
</style>
<div class="no-invoice-print d-flex justify-content-between mb-3">
  <a class="btn btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/customer-invoice/<?= (int)$id ?>">Back to internal record</a>
  <button class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print / Save PDF</button>
</div>
<article class="invoice-document">
  <header class="d-flex justify-content-between border-bottom pb-3 mb-4">
    <div>
      <h2 class="mb-1"><?= e($settings['site_name'] ?? 'AARJAY Healthcare') ?></h2>
      <div class="text-muted"><?= e($settings['contact_email'] ?? '') ?> <?= e($settings['contact_phone'] ?? '') ?></div>
    </div>
    <div class="text-end">
      <h2><?= ($row['invoice_type'] ?? '') === 'proforma' ? 'PROFORMA INVOICE' : 'INVOICE' ?></h2>
      <strong><?= e($row['invoice_number']) ?></strong>
    </div>
  </header>
  <div class="row mb-4">
    <div class="col-7"><div class="text-muted small">INVOICE TO</div><h5><?= e($row['customer_name']) ?></h5><div>Customer PO: <?= e($row['customer_po_number'] ?: '—') ?></div></div>
    <div class="col-5 text-end"><div>Invoice date: <?= e(date('d/m/Y',strtotime($row['invoice_date']))) ?></div><div>Payment terms: <?= e($row['payment_terms_label']??'—') ?></div><div>Due date: <?= $row['due_date']?e(date('d/m/Y',strtotime($row['due_date']))):'—' ?></div><div>Order: <?= e($row['order_number'] ?: '—') ?></div></div>
  </div>
  <div class="table-responsive">
    <table class="table">
      <thead><tr><th>Product description</th><th class="text-end">Qty</th><th class="text-end">Rate £</th><th class="text-end">VAT</th><th class="text-end">VAT £</th><th class="text-end">Amount ex VAT £</th></tr></thead>
      <tbody>
      <?php foreach ($items as $it):
        $effectiveRate=max(0,(float)$it['unit_price']*(1-(float)$it['discount_percent']/100)-(float)($it['discount_rebate_per_unit']??$it['rebate_per_unit']??0));
      ?>
        <tr><td><?= e($it['product_name']) ?></td><td class="text-end"><?= number_format((float)$it['quantity'],2) ?></td><td class="text-end"><?= number_format($effectiveRate,4) ?></td><td class="text-end"><?= number_format((float)$it['vat_rate'],2) ?>%</td><td class="text-end"><?= number_format((float)($it['vat_amount']??0),2) ?></td><td class="text-end"><?= number_format((float)$it['line_total'],2) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="row justify-content-end mt-4"><div class="col-md-5">
    <div class="d-flex justify-content-between py-1"><span>Total without VAT</span><strong>£<?= number_format((float)$row['net_amount'],2) ?></strong></div>
    <?php foreach ($vatBreakdown as $rate=>$amount): ?><div class="d-flex justify-content-between py-1"><span>VAT <?= e($rate) ?>%</span><strong>£<?= number_format($amount,2) ?></strong></div><?php endforeach; ?>
    <div class="d-flex justify-content-between py-2 border-top fs-5"><span>Final total</span><strong>£<?= number_format((float)$row['gross_amount'],2) ?></strong></div>
  </div></div>
</article>
