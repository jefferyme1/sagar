<?php
/** Printable counterparty verification pack (bare layout). */
$partyType = $partyType ?? 'customer';
$party = $party ?? [];
$partyContacts = $partyContacts ?? [];
$licences = $licences ?? [];
$name = $partyType === 'supplier'
    ? ($party['company_name'] ?? 'Supplier')
    : ($party['customer_name'] ?? 'Customer');
$uk = static function (?string $d): string {
    if (!$d || $d === '0000-00-00' || $d === '0000-00-00 00:00:00') return '—';
    try { return (new DateTime($d))->format('d/m/Y'); } catch (Exception $e) { return htmlspecialchars((string)$d, ENT_QUOTES); }
};
$v = static function ($val): string {
    $s = trim((string)($val ?? ''));
    return $s === '' ? '—' : htmlspecialchars($s, ENT_QUOTES);
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Verification pack — <?= htmlspecialchars($name, ENT_QUOTES) ?></title>
  <style>
    :root { color-scheme: light; }
    body { font-family: Georgia, "Times New Roman", serif; color: #1a1a1a; margin: 0; padding: 24px; line-height: 1.45; font-size: 13px; }
    h1 { font-size: 22px; margin: 0 0 4px; }
    h2 { font-size: 15px; margin: 22px 0 8px; border-bottom: 1px solid #333; padding-bottom: 4px; }
    .meta { color: #555; font-size: 12px; margin-bottom: 16px; }
    .toolbar { margin-bottom: 18px; }
    .toolbar button { font: inherit; padding: 8px 14px; cursor: pointer; }
    .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 6px 18px; }
    .field strong { display: block; font-size: 11px; text-transform: uppercase; letter-spacing: .03em; color: #444; }
    .field span { display: block; margin-top: 2px; }
    table { width: 100%; border-collapse: collapse; margin-top: 6px; }
    th, td { border: 1px solid #999; padding: 6px 8px; text-align: left; vertical-align: top; }
    th { background: #f0f0f0; font-size: 11px; text-transform: uppercase; }
    .sign { margin-top: 28px; border: 1px solid #333; padding: 14px; }
    .sign-row { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-top: 18px; }
    .sign-line { border-top: 1px solid #333; margin-top: 36px; padding-top: 4px; font-size: 11px; }
    .note { background: #f7f7f7; border-left: 3px solid #333; padding: 10px 12px; margin: 12px 0 18px; }
    @media print {
      .toolbar { display: none !important; }
      body { padding: 0; }
      a { color: inherit; text-decoration: none; }
    }
  </style>
</head>
<body>
  <div class="toolbar">
    <button type="button" onclick="window.print()">Print / Save as PDF</button>
    <button type="button" onclick="window.close()">Close</button>
  </div>

  <h1>Trading partner verification pack</h1>
  <div class="meta">
    <?= $partyType === 'supplier' ? 'Supplier' : 'Customer' ?> · <?= htmlspecialchars($name, ENT_QUOTES) ?>
    · Generated <?= htmlspecialchars($generatedAt ?? date('Y-m-d H:i'), ENT_QUOTES) ?>
    · Record #<?= (int)($partyId ?? $party['id'] ?? 0) ?>
  </div>

  <div class="note">
    Please review the master data below, correct any errors in writing, then sign and return this pack
    (or a scanned signed copy) to confirm the information is accurate for GDP due diligence.
  </div>

  <h2>1. Master data</h2>
  <div class="grid">
    <?php if ($partyType === 'customer'): ?>
      <div class="field"><strong>Customer name</strong><span><?= $v($party['customer_name'] ?? '') ?></span></div>
      <div class="field"><strong>Trading name</strong><span><?= $v($party['trading_name'] ?? '') ?></span></div>
      <div class="field"><strong>Customer type</strong><span><?= $v($party['customer_type'] ?? '') ?></span></div>
      <div class="field"><strong>Approval status</strong><span><?= $v($party['approval_status'] ?? '') ?></span></div>
      <div class="field"><strong>Companies House</strong><span><?= $v($party['company_reg_number'] ?? '') ?></span></div>
      <div class="field"><strong>VAT number</strong><span><?= $v($party['vat_number'] ?? '') ?></span></div>
      <div class="field"><strong>Risk rating</strong><span><?= $v($party['risk_rating'] ?? '') ?></span></div>
      <div class="field"><strong>Account status</strong><span><?= $v($party['account_status'] ?? '') ?></span></div>
    <?php else: ?>
      <div class="field"><strong>Company name</strong><span><?= $v($party['company_name'] ?? '') ?></span></div>
      <div class="field"><strong>Trading name</strong><span><?= $v($party['trading_name'] ?? '') ?></span></div>
      <div class="field"><strong>Companies House</strong><span><?= $v($party['company_reg_number'] ?? '') ?></span></div>
      <div class="field"><strong>VAT number</strong><span><?= $v($party['vat_number'] ?? '') ?></span></div>
      <div class="field"><strong>Approved status</strong><span><?= $v($party['approved_status'] ?? '') ?></span></div>
      <div class="field"><strong>Risk level</strong><span><?= $v($party['risk_level'] ?? '') ?></span></div>
      <div class="field"><strong>Status</strong><span><?= $v($party['status'] ?? '') ?></span></div>
      <div class="field"><strong>NHS supplier</strong><span><?= !empty($party['nhs_supplier']) ? 'Yes' : 'No' ?></span></div>
    <?php endif; ?>
    <div class="field"><strong>Address</strong><span><?= nl2br($v($party['address'] ?? '')) ?></span></div>
    <div class="field"><strong>City / Postcode / Country</strong><span><?= $v($party['city'] ?? '') ?> · <?= $v($party['postcode'] ?? '') ?> · <?= $v($party['country'] ?? '') ?></span></div>
    <div class="field"><strong>Website</strong><span><?= $v($party['website'] ?? '') ?></span></div>
    <div class="field"><strong>Payment terms</strong><span><?= $v($party['payment_terms'] ?? '') ?></span></div>
  </div>

  <h2>2. Licences &amp; authorisations</h2>
  <div class="grid">
    <?php if ($partyType === 'customer'): ?>
      <div class="field"><strong>Licence number</strong><span><?= $v($party['licence_number'] ?? $party['wda_licence_number'] ?? '') ?></span></div>
      <div class="field"><strong>Licence expiry</strong><span><?= $uk($party['licence_expiry_date'] ?? $party['wda_expiry_date'] ?? null) ?></span></div>
      <div class="field"><strong>WDA(H)</strong><span><?= $v($party['wda_licence_number'] ?? '') ?> · <?= $uk($party['wda_expiry_date'] ?? null) ?></span></div>
      <div class="field"><strong>MHRA</strong><span><?= $v($party['mhra_registration'] ?? '') ?></span></div>
      <div class="field"><strong>GDP certificate</strong><span><?= $v($party['gdp_certificate_number'] ?? '') ?> · <?= $uk($party['gdp_expiry_date'] ?? null) ?></span></div>
      <div class="field"><strong>GMP certificate</strong><span><?= $v($party['gmp_certificate_number'] ?? '') ?> · <?= $uk($party['gmp_expiry_date'] ?? null) ?></span></div>
      <div class="field"><strong>Specials</strong><span><?= $v($party['specials_licence_number'] ?? '') ?></span></div>
      <div class="field"><strong>Controlled drugs</strong><span><?= $v($party['controlled_drugs_licence'] ?? '') ?></span></div>
      <div class="field" style="grid-column:1/-1"><strong>Licence details</strong><span><?= nl2br($v($party['licence_details'] ?? '')) ?></span></div>
    <?php else: ?>
      <div class="field"><strong>WDA licence</strong><span><?= $v($party['wda_licence_number'] ?? '') ?> · <?= $uk($party['wda_expiry_date'] ?? null) ?></span></div>
      <div class="field"><strong>MHRA registration</strong><span><?= $v($party['mhra_registration'] ?? '') ?></span></div>
      <div class="field"><strong>GDP certificate</strong><span><?= $v($party['gdp_certificate_number'] ?? '') ?> · <?= $uk($party['gdp_expiry_date'] ?? null) ?></span></div>
      <div class="field"><strong>GMP certificate</strong><span><?= $v($party['gmp_certificate_number'] ?? '') ?> · <?= $uk($party['gmp_expiry_date'] ?? null) ?></span></div>
    <?php endif; ?>
  </div>

  <?php if ($partyType === 'supplier' && !empty($licences)): ?>
  <table>
    <thead><tr><th>Type</th><th>Number</th><th>Authority</th><th>Expiry</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($licences as $lic): ?>
      <tr>
        <td><?= $v($lic['licence_type'] ?? '') ?></td>
        <td><?= $v($lic['licence_number'] ?? '') ?></td>
        <td><?= $v($lic['issuing_authority'] ?? '') ?></td>
        <td><?= $uk($lic['expiry_date'] ?? null) ?></td>
        <td><?= $v($lic['status'] ?? '') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>

  <h2>3. Responsible Person</h2>
  <div class="grid">
    <div class="field"><strong>Name</strong><span><?= $v($party['responsible_person_name'] ?? '') ?></span></div>
    <div class="field"><strong>Email</strong><span><?= $v($party['responsible_person_email'] ?? '') ?></span></div>
    <div class="field"><strong>Phone</strong><span><?= $v($party['responsible_person_phone'] ?? '') ?></span></div>
  </div>

  <h2>4. Contacts</h2>
  <div class="grid">
    <?php if ($partyType === 'customer'): ?>
      <div class="field"><strong>Main contact</strong><span><?= $v($party['main_contact_name'] ?? '') ?> · <?= $v($party['main_contact_phone'] ?? '') ?></span></div>
      <div class="field"><strong>Order email</strong><span><?= $v($party['order_email'] ?? '') ?></span></div>
      <div class="field"><strong>Accounts email</strong><span><?= $v($party['accounts_email'] ?? '') ?></span></div>
      <div class="field"><strong>Quality / recall email</strong><span><?= $v($party['quality_recall_email'] ?? '') ?></span></div>
      <div class="field"><strong>Delivery / collection</strong><span><?= $v($party['delivery_collection_contact'] ?? '') ?></span></div>
      <div class="field"><strong>Emergency</strong><span><?= $v($party['emergency_contact_name'] ?? '') ?> · <?= $v($party['emergency_contact_phone'] ?? '') ?></span></div>
    <?php else: ?>
      <div class="field"><strong>Contact name</strong><span><?= $v($party['contact_name'] ?? '') ?></span></div>
      <div class="field"><strong>Email</strong><span><?= $v($party['email'] ?? '') ?></span></div>
      <div class="field"><strong>Phone</strong><span><?= $v($party['phone'] ?? '') ?></span></div>
      <div class="field"><strong>Accounts email</strong><span><?= $v($party['accounts_email'] ?? '') ?></span></div>
      <div class="field"><strong>Quality / recall email</strong><span><?= $v($party['quality_recall_email'] ?? '') ?></span></div>
    <?php endif; ?>
  </div>

  <?php if (!empty($partyContacts)): ?>
  <table>
    <thead><tr><th>Name</th><th>Department</th><th>Email</th><th>Phone</th><th>Primary</th></tr></thead>
    <tbody>
    <?php foreach ($partyContacts as $c): ?>
      <tr>
        <td><?= $v($c['contact_name'] ?? '') ?><?php if (!empty($c['job_title'])): ?><br><small><?= $v($c['job_title']) ?></small><?php endif; ?></td>
        <td><?= $v(\App\Models\PartyContact::DEPARTMENTS[$c['department'] ?? ''] ?? ($c['department'] ?? '')) ?></td>
        <td><?= $v($c['email'] ?? '') ?></td>
        <td><?= $v($c['phone'] ?? '') ?><?php if (!empty($c['mobile'])): ?> / <?= $v($c['mobile']) ?><?php endif; ?></td>
        <td><?= !empty($c['is_primary']) ? 'Yes' : '—' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>

  <div class="sign">
    <strong>Counterparty declaration</strong>
    <p style="margin:8px 0 0;">I confirm that the information in this verification pack is accurate and complete to the best of my knowledge, and that any corrections have been marked on this document.</p>
    <div class="sign-row">
      <div>
        <div class="sign-line">Authorised signatory name</div>
        <div class="sign-line">Position / role</div>
      </div>
      <div>
        <div class="sign-line">Signature</div>
        <div class="sign-line">Date</div>
      </div>
    </div>
  </div>
</body>
</html>
