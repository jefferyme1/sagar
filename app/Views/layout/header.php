<?php
/**
 * Layout: header.php — Premium PharmaWholesale UK header
 * Included by Core\Controller::render(). Expects $pageTitle (optional),
 * $breadcrumb (optional array). Ported near-verbatim from the original
 * includes/header.php; only the routing (Controller::requireLogin() was
 * already run before render()) and helper namespaces changed.
 */
$pageTitle   = $pageTitle ?? 'Dashboard';
$currentRoute = $_GET['route'] ?? 'dashboard';
$currentPage  = $currentRoute . '.php';

function autoBreadcrumbParts(string $route, string $pageTitle): array {
    $map = [
        'dashboard' => ['Main', 'Dashboard'],
        'dashboard_analytics' => ['Main', 'Analytics'],
        'rp_portal' => ['Main', 'RP Portal'],
        'inspector_portal' => ['Main', 'Inspector Portal'],
        'company_sites' => ['Company & Sites', 'Company & Sites'],
        'company_site_add' => ['Company & Sites', 'New Site'],
        'company_site_edit' => ['Company & Sites', 'Edit Site'],
        'company_site_view' => ['Company & Sites', 'Site Profile'],
        'suppliers' => ['Customers & Suppliers', 'Suppliers'],
        'customers' => ['Customers & Suppliers', 'Customers'],
        'contact_directory' => ['Customers & Suppliers', 'Contact Directory'],
        'communication_logs' => ['Customers & Suppliers', 'Communication Log'],
        'technical_agreements' => ['Customers & Suppliers', 'Technical Agreements'],
        'returns' => ['Orders & Dispatch', 'Returns'],
        'qualifications' => ['Customers & Suppliers', 'Qualification'],
        'account_reopenings' => ['Customers & Suppliers', 'Account Reopening'],
        'products' => ['Products & Stock', 'Products'],
        'stock_batches' => ['Products & Stock', 'Batch / Stock'],
        'stock_transfers' => ['Products & Stock', 'Stock Transfers'],
        'non_saleable_stock' => ['Products & Stock', 'Expired / Dead Stock'],
        'sales_orders' => ['Orders & Dispatch', 'Sales Orders'],
        'dispatches' => ['Orders & Dispatch', 'Dispatch'],
        'transport_providers' => ['Orders & Dispatch', 'Transport / 3PL'],
        'purchase_requests' => ['Orders & Dispatch', 'Purchase Requests'],
        'goods_receivings' => ['Orders & Dispatch', 'Goods Receiving'],
        'deviations' => ['GDP Compliance', 'Deviations'],
        'capas' => ['GDP Compliance', 'CAPA'],
        'change_controls' => ['GDP Compliance', 'Change Control'],
        'sops' => ['GDP Compliance', 'SOPs'],
        'sop_import' => ['GDP Compliance', 'Historic SOP Import'],
        'sop_add' => ['GDP Compliance', 'New SOP'],
        'sop_edit' => ['GDP Compliance', 'Edit SOP'],
        'sop_view' => ['GDP Compliance', 'SOP'],
        'document_controls' => ['GDP Compliance', 'Document Control'],
        'evidence_attachments' => ['GDP Compliance', 'Evidence Attachments'],
        'historic_documents' => ['GDP Compliance', 'Historic Documents'],
        'trade_packs' => ['GDP Compliance', 'Trade Packs'],
        'workflow_tasks' => ['GDP Compliance', 'Workflow Tasks'],
        'forms_templates' => ['GDP Compliance', 'Forms & Templates'],
        'risk_assessments' => ['GDP Compliance', 'Risk Assessments'],
        'complaints' => ['GDP Compliance', 'Complaints'],
        'recalls' => ['GDP Compliance', 'Recalls'],
        'recall_finder' => ['GDP Compliance', 'Recall Finder'],
        'falsified_medicines' => ['GDP Compliance', 'Falsified Medicines'],
        'defective_stock' => ['GDP Compliance', 'Defective Stock'],
        'audits' => ['GDP Compliance', 'Audits'],
        'mhra_inspections' => ['GDP Compliance', 'MHRA Inspection'],
        'gdp_gap_analysis' => ['GDP Compliance', 'GDP Gap Analysis'],
        'inspection_packs' => ['Reports', 'Inspection Packs'],
        'validation_packs' => ['Reports', 'Validation Packs'],
        'production_releases' => ['Reports', 'Production Releases'],
        'training_matrix' => ['People & Training', 'Training Matrix'],
        'training_requirements' => ['People & Training', 'Training Requirements'],
        'training_requirement_add' => ['People & Training', 'New Requirement'],
        'training_requirement_edit' => ['People & Training', 'Edit Requirement'],
        'training_role_rules' => ['People & Training', 'Role × Site Rules'],
        'training_role_rule_add' => ['People & Training', 'New Role×Site Rule'],
        'training_role_rule_edit' => ['People & Training', 'Edit Role×Site Rule'],
        'sop_signoffs' => ['People & Training', 'SOP Read & Sign'],
        'training_records' => ['People & Training', 'Training Records'],
        'external_certificates' => ['People & Training', 'External Certificates'],
        'electronic_signatures' => ['People & Training', 'Electronic Signatures'],
        'premises_equipment' => ['Premises & Equipment', 'Asset Register'],
        'contractors' => ['Premises & Equipment', 'Contractor Master'],
        'contractor_add' => ['Premises & Equipment', 'New Contractor'],
        'contractor_edit' => ['Premises & Equipment', 'Edit Contractor'],
        'contractor_view' => ['Premises & Equipment', 'Contractor Master'],
        'temperature_mappings' => ['Premises & Equipment', 'Temperature Mapping'],
        'temperature_reviews' => ['Premises & Equipment', 'Temperature Reviews'],
        'temperature_excursions' => ['Premises & Equipment', 'Temperature Excursions'],
        'premises_checks' => ['Premises & Equipment', 'Premises Checks'],
        'cleaning_logs' => ['Premises & Equipment', 'Cleaning'],
        'pest_control_logs' => ['Premises & Equipment', 'Pest Control'],
        'fire_safety_records' => ['Premises & Equipment', 'Fire & Safety'],
        'cold_chain_imports' => ['Premises & Equipment', 'Cold-chain Import'],
        'accounts_finance' => ['Accounts & Tax', 'Finance Dashboard'],
        'accounts_cash_flow' => ['Accounts & Tax', 'Cash Flow & Credit'],
        'customer_invoices' => ['Accounts & Tax', 'Customer Invoices'],
        'supplier_invoices' => ['Accounts & Tax', 'Supplier Invoices'],
        'contractor_invoices' => ['Accounts & Tax', 'Contractor Invoices'],
        'tax_categories' => ['Accounts & Tax', 'Tax Categories'],
        'asset_purchases' => ['Accounts & Tax', 'Asset Purchases'],
        'account_statements' => ['Accounts & Tax', 'Statements'],
        'credit_notes' => ['Accounts & Tax', 'Credit Notes'],
        'accounting_integrations' => ['Accounts & Tax', 'Accounting Integrations'],
        'secure_credentials' => ['Accounts & Tax', 'Secure Credentials'],
        'email_reminders' => ['Automation', 'Email Reminders'],
        'email_templates' => ['Automation', 'Email Templates'],
        'scheduled_jobs' => ['Automation', 'Scheduled Jobs'],
        'advanced_reports' => ['Advanced Tools', 'AI Report Writer'],
        'ai_assistant' => ['Advanced Tools', 'Role AI Assistant'],
        'advanced_qr_labels' => ['Advanced Tools', 'QR Labels'],
        'qr_trace' => ['Advanced Tools', 'QR Trace Logs'],
        'data_imports' => ['Advanced Tools', 'Data Imports'],
        'it_portal_admin' => ['Advanced Tools', 'IT / Portal Admin'],
        'system_health' => ['Advanced Tools', 'System Health'],
        'users' => ['Admin', 'Users'],
        'permissions' => ['Admin', 'Permissions'],
        'site_settings' => ['Admin', 'Site Settings'],
        'organisation_config' => ['Admin', 'Organisation Settings'],
        'activity_log' => ['Reports', 'Audit Log'],
        'reports' => ['Reports', 'Reports'],
        'notifications' => ['Automation', 'Notifications'],
    ];
    $base = preg_replace('/_(add|edit|view)$/', 's', $route);
    if (isset($map[$route])) return $map[$route];
    if (isset($map[$base])) return [$map[$base][0], $pageTitle];
    return ['Portal', $pageTitle];
}
$autoBreadcrumb = autoBreadcrumbParts($currentRoute, $pageTitle);

// Unread notification count for badge
$unreadNotifCount = function_exists('getUnreadNotificationCount') ? getUnreadNotificationCount() : 0;

// Site-wide branding (name/tagline/logo/favicon), managed via the
// Site Settings module (App\Controllers\SiteSettingController).
$siteSettings = getSiteSettings();
$siteName     = $siteSettings['site_name'] ?? 'PharmaWholesale';
$siteTagline  = $siteSettings['tagline'] ?? '';
try {
    $orgPortalTitle = \App\Services\OrganisationConfig::portalTitle();
    if (trim($orgPortalTitle) !== '') {
        $siteName = $orgPortalTitle;
    }
} catch (\Throwable $e) {
}
$siteLogo     = !empty($siteSettings['logo_path']) ? \App\Core\Url::asset($siteSettings['logo_path']) : null;
$siteFavicon  = !empty($siteSettings['favicon_path']) ? \App\Core\Url::asset($siteSettings['favicon_path']) : (\App\Core\Url::base() . '/assets/img/favicon.svg');
$appCfg = \App\Core\Config::get('app') ?? [];
$isDemoEnvironment = (($appCfg['env'] ?? '') === 'demo') || !empty($appCfg['demo_mode']);
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — <?= e($siteName) ?></title>
  <!-- Favicon -->
  <link rel="icon" href="<?= e($siteFavicon) ?>">
  <!-- Typography: CSP-safe system stack via pharma.css --font-family (no remote fonts) -->
  <!-- Bootstrap 5.3 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons 1.11 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <!-- PharmaWholesale Premium CSS -->
  <link href="<?= \App\Core\Url::base() ?>/assets/css/pharma.css?v=<?= (int)@filemtime(dirname(__DIR__, 3) . '/assets/css/pharma.css') ?>" rel="stylesheet">
</head>
<body class="pharma-body" data-app-base="<?= e(\App\Core\Url::base()) ?>">

<!-- Sidebar Overlay (mobile) -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- ============================================================
     SIDEBAR
     ============================================================ -->
<aside class="pharma-sidebar" id="pharmaSidebar">

  <!-- Logo / Brand -->
  <div class="sidebar-brand">
    <div class="brand-icon">
      <?php if ($siteLogo): ?>
      <img src="<?= e($siteLogo) ?>" alt="<?= e($siteName) ?>" style="height:28px;max-width:28px;object-fit:contain">
      <?php else: ?>
      <svg width="28" height="28" viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg">
        <rect width="28" height="28" rx="8" fill="#00C896"/>
        <path d="M14 6v16M6 14h16" stroke="white" stroke-width="3" stroke-linecap="round"/>
      </svg>
      <?php endif; ?>
    </div>
    <div class="brand-text">
      <span class="brand-name"><?= e($siteName) ?></span>
      <span class="brand-sub"><?= e($siteTagline ?: 'UK Management') ?></span>
    </div>
    <button class="sidebar-close-btn" id="sidebarClose" aria-label="Close sidebar">
      <i class="bi bi-x-lg"></i>
    </button>
  </div>

  <!-- User identity pill -->
  <div class="sidebar-user">
    <div class="user-avatar-sm" title="<?= e($_SESSION['user_name'] ?? '') ?>">
      <?= strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 2)) ?>
    </div>
    <div style="min-width:0">
      <div class="fw-semibold text-white" style="font-size:0.83rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
        <?= e($_SESSION['user_name'] ?? '') ?>
      </div>
      <?php
        $siteNames = $_SESSION['user_site_names'] ?? [];
        $primarySite = (int)($_SESSION['primary_site_id'] ?? 0);
        $allSites = [];
        try {
          if (\App\Helpers\Auth::isSiteUnscoped()) {
            $allSites = (new \App\Models\UserSiteAssignment())->siteProfiles();
          }
        } catch (\Throwable $e) {}
      ?>
      <?php if ($primarySite || $siteNames || $allSites): ?>
      <form method="POST" action="<?= \App\Core\Url::base() ?>/site-switch" class="mt-1">
        <?php csrfField();
          $retPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
          $retBase = \App\Core\Url::base();
          if ($retBase !== '' && str_starts_with($retPath, $retBase)) {
            $retPath = substr($retPath, strlen($retBase)) ?: '/';
          }
          if ($retPath === '' || $retPath[0] !== '/') {
            $retPath = '/' . ltrim($retPath, '/');
          }
          $retQuery = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY);
          $retQs = [];
          if ($retQuery) {
            parse_str($retQuery, $retQs);
            unset($retQs['site_id']);
          }
          $returnTo = $retPath . ($retQs ? ('?' . http_build_query($retQs)) : '');
        ?>
        <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
        <select name="site_id" class="form-select form-select-sm" style="font-size:0.72rem;padding:0.15rem 0.35rem;" onchange="this.form.submit()" title="Active site focus">
          <?php if (\App\Helpers\Auth::isSiteUnscoped()): ?>
            <?php foreach ($allSites as $s): ?>
              <option value="<?= (int)$s['id'] ?>" <?= $primarySite === (int)$s['id'] ? 'selected' : '' ?>><?= e(($s['site_code'] ? $s['site_code'] . ' · ' : '') . $s['site_name']) ?></option>
            <?php endforeach; ?>
          <?php else: foreach ($siteNames as $sid => $label): ?>
            <option value="<?= (int)$sid ?>" <?= $primarySite === (int)$sid ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; endif; ?>
        </select>
      </form>
      <?php endif; ?>
      <div class="text-white-50" style="font-size:0.67rem;text-transform:capitalize">
        <?= ucfirst(e($_SESSION['user_role'] ?? '')) ?>
      </div>
    </div>
    </div>
  </div>

  <!-- Navigation -->
  <nav class="sidebar-nav" id="sidebarNav">

    <div class="nav-section-label">MAIN</div>

    <a href="<?= \App\Core\Url::base() ?>/" class="nav-item <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
      <i class="bi bi-speedometer2"></i><span>Dashboard</span>
    </a>
    <a href="<?= \App\Core\Url::base() ?>/my-tasks" class="nav-item <?= $currentPage === 'my_tasks.php' ? 'active' : '' ?>">
      <i class="bi bi-check2-square"></i><span>My Tasks</span>
    </a>
    <a href="<?= \App\Core\Url::base() ?>/search" class="nav-item <?= $currentPage === 'search.php' ? 'active' : '' ?>"><i class="bi bi-search"></i><span>Global Search</span></a>
    <?php if (hasAccess('dashboard_analytics')): ?><a href="<?= \App\Core\Url::base() ?>/analytics" class="nav-item"><i class="bi bi-graph-up-arrow"></i><span>Analytics</span></a><?php endif; ?>
    <?php
      $roleNav = (string)($_SESSION['user_role'] ?? '');
      $showRpPortal = in_array($roleNav, ['admin', 'rp', 'deputy_rp'], true) || hasAccess('rp_portal');
      $showInspectorPortal = in_array($roleNav, ['admin', 'inspector'], true) || hasAccess('inspector_portal');
    ?>
    <?php if ($showRpPortal): ?>
    <a href="<?= \App\Core\Url::base() ?>/rp-portal" class="nav-item <?= $currentPage === 'rp_portal.php' ? 'active' : '' ?>">
      <i class="bi bi-person-badge"></i><span>RP Portal</span>
    </a>
    <?php endif; ?>
    <?php if ($showInspectorPortal): ?>
    <a href="<?= \App\Core\Url::base() ?>/inspector-portal" class="nav-item <?= $currentPage === 'inspector_portal.php' ? 'active' : '' ?>">
      <i class="bi bi-clipboard2-check"></i><span>Inspector Portal</span>
    </a>
    <?php endif; ?>
    <?php if (hasAccess('company_sites')): ?>
    <a href="<?= \App\Core\Url::base() ?>/company-sites" class="nav-item <?= $currentPage === 'company_sites.php' ? 'active' : '' ?>">
      <i class="bi bi-buildings"></i><span>Company & Sites</span>
    </a>
    <?php endif; ?>

    <!-- Trading Partners (customers + suppliers + qualification dossier) -->
    <?php if (hasAccess('suppliers') || hasAccess('customers') || hasAccess('qualifications') || hasAccess('contact_directory') || hasAccess('communication_logs') || hasAccess('technical_agreements') || hasAccess('returns') || hasAccess('account_reopenings')): ?>
    <?php
      $partnerPages = [
        'suppliers.php','supplier_add.php','supplier_edit.php','supplier_view.php','supplier_categories.php',
        'customers.php','customer_add.php','customer_edit.php','customer_view.php',
        'qualifications.php','contact_directory.php','communication_logs.php','technical_agreements.php','returns.php','account_reopenings.php',
      ];
    ?>
    <div class="nav-group <?= in_array($currentPage, $partnerPages) ? 'open' : '' ?>">
      <div class="nav-group-header" data-group="trading_partners">
        <span><i class="bi bi-diagram-3 me-2"></i>Trading Partners</span>
        <i class="bi bi-chevron-down nav-arrow"></i>
      </div>
      <div class="nav-group-items">
        <?php if (hasAccess('customers')): ?>
        <a href="<?= \App\Core\Url::base() ?>/customer" class="nav-item nav-sub <?= $currentPage === 'customers.php' ? 'active' : '' ?>">
          <i class="bi bi-people"></i><span>Customers</span>
        </a>
        <?php endif; ?>
        <?php if (hasAccess('suppliers')): ?>
        <a href="<?= \App\Core\Url::base() ?>/supplier" class="nav-item nav-sub <?= $currentPage === 'suppliers.php' ? 'active' : '' ?>">
          <i class="bi bi-building"></i><span>Suppliers</span>
        </a>
        <?php endif; ?>
        <?php if (hasAccess('qualifications')): ?>
        <a href="<?= \App\Core\Url::base() ?>/qualification" class="nav-item nav-sub <?= $currentPage === 'qualifications.php' ? 'active' : '' ?>">
          <i class="bi bi-patch-check"></i><span>Qualification Dossier</span>
        </a>
        <?php endif; ?>
        <?php if (hasAccess('suppliers') && (($_SESSION['user_role'] ?? '') === 'admin')): ?>
        <a href="<?= \App\Core\Url::base() ?>/supplier-category" class="nav-item nav-sub <?= $currentPage === 'supplier_categories.php' ? 'active' : '' ?>">
          <i class="bi bi-tags"></i><span>Partner Categories</span>
        </a>
        <?php endif; ?>
        <?php if (hasAccess('contact_directory')): ?>
        <a href="<?= \App\Core\Url::base() ?>/contact-directory" class="nav-item nav-sub <?= $currentPage === 'contact_directory.php' ? 'active' : '' ?>">
          <i class="bi bi-person-lines-fill"></i><span>Contact Directory</span>
        </a>
        <?php endif; ?>
        <?php if (hasAccess('communication_logs')): ?>
        <a href="<?= \App\Core\Url::base() ?>/communication-log" class="nav-item nav-sub <?= $currentPage === 'communication_logs.php' ? 'active' : '' ?>">
          <i class="bi bi-chat-left-text"></i><span>Communication Log</span>
        </a>
        <?php endif; ?>
        <?php if (hasAccess('technical_agreements')): ?>
        <a href="<?= \App\Core\Url::base() ?>/technical-agreement" class="nav-item nav-sub <?= $currentPage === 'technical_agreements.php' ? 'active' : '' ?>">
          <i class="bi bi-file-earmark-check"></i><span>Technical Agreements</span>
        </a>
        <?php endif; ?>
        <?php if (hasAccess('returns')): ?>
        <a href="<?= \App\Core\Url::base() ?>/return" class="nav-item nav-sub <?= $currentPage === 'returns.php' ? 'active' : '' ?>">
          <i class="bi bi-arrow-return-left"></i><span>Returns</span>
        </a>
        <?php endif; ?>
        <?php if (hasAccess('account_reopenings')): ?>
        <a href="<?= \App\Core\Url::base() ?>/account-reopening" class="nav-item nav-sub <?= $currentPage === 'account_reopenings.php' ? 'active' : '' ?>">
          <i class="bi bi-unlock"></i><span>Account Reopening</span>
        </a>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Products Group -->
    <?php if (hasAccess('products') || hasAccess('storage_profiles')): ?>
    <?php $prodPages = ['products.php','product_add.php','product_edit.php','product_view.php','storage_profiles.php','storage_profile_add.php','storage_profile_edit.php','storage_profile_view.php']; ?>
    <div class="nav-group <?= in_array($currentPage, $prodPages) ? 'open' : '' ?>">
      <div class="nav-group-header" data-group="products">
        <span><i class="bi bi-capsule me-2"></i>Products</span>
        <i class="bi bi-chevron-down nav-arrow"></i>
      </div>
      <div class="nav-group-items">
        <?php if (hasAccess('products')): ?>
        <a href="<?= \App\Core\Url::base() ?>/product" class="nav-item nav-sub <?= $currentPage === 'products.php' ? 'active' : '' ?>">
          <i class="bi bi-list-ul"></i><span>All Products</span>
        </a>
        <?php endif; ?>
        <?php if (hasAccess('storage_profiles')): ?>
        <a href="<?= \App\Core\Url::base() ?>/storage-profile" class="nav-item nav-sub <?= str_starts_with($currentPage ?? '', 'storage_profile') ? 'active' : '' ?>">
          <i class="bi bi-thermometer-half"></i><span>Storage Profiles</span>
        </a>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Sales Orders & Dispatch Group (Orders & Dispatch section) -->
    <?php if (hasAccess('sales_orders') || hasAccess('customer_invoices') || hasAccess('dispatches') || hasAccess('transport_providers') || hasAccess('purchase_requests') || hasAccess('goods_receivings') || hasAccess('supplier_invoices')): ?>
    <?php $soPages = ['sales_orders.php','sales_order_add.php','sales_order_edit.php','sales_order_view.php','customer_invoices.php','dispatches.php','dispatch_add.php','dispatch_edit.php','dispatch_view.php','purchase_requests.php','goods_receivings.php','supplier_invoices.php']; ?>
    <div class="nav-group <?= in_array($currentPage, $soPages) ? 'open' : '' ?>">
      <div class="nav-group-header" data-group="orders_dispatch">
        <span><i class="bi bi-cart4 me-2"></i>Orders & Dispatch</span>
        <i class="bi bi-chevron-down nav-arrow"></i>
      </div>
      <div class="nav-group-items">
        <?php if (hasAccess('sales_orders')): ?>
        <a href="<?= \App\Core\Url::base() ?>/sales-order" class="nav-item nav-sub <?= $currentPage === 'sales_orders.php' ? 'active' : '' ?>">
          <i class="bi bi-list-ul"></i><span>All Sales Orders</span>
        </a>
        <?php endif; ?>
        <?php if (hasAccess('customer_invoices')): ?><a href="<?= \App\Core\Url::base() ?>/customer-invoice" class="nav-item nav-sub"><i class="bi bi-receipt-cutoff me-2"></i><span>Proforma / Customer Invoices</span></a><?php endif; ?>
        <?php if (hasAccess('dispatches')): ?>
        <a href="<?= \App\Core\Url::base() ?>/dispatch" class="nav-item nav-sub <?= $currentPage === 'dispatches.php' ? 'active' : '' ?>">
          <i class="bi bi-truck me-2"></i><span>All Dispatches</span>
        </a>
        <?php endif; ?>
        <?php if (hasAccess('transport_providers')): ?>
        <a href="<?= \App\Core\Url::base() ?>/transport-provider" class="nav-item nav-sub <?= $currentPage === 'transport_providers.php' ? 'active' : '' ?>">
          <i class="bi bi-truck-front me-2"></i><span>Transport / 3PL</span>
        </a>
        <?php endif; ?>
        <?php if (hasAccess('purchase_requests')): ?>
        <a href="<?= \App\Core\Url::base() ?>/purchase-request" class="nav-item nav-sub <?= $currentPage === 'purchase_requests.php' ? 'active' : '' ?>">
          <i class="bi bi-cart-plus me-2"></i><span>Purchase Requests</span>
        </a>
        <?php endif; ?>
        <?php if (hasAccess('goods_receivings')): ?>
        <a href="<?= \App\Core\Url::base() ?>/goods-receiving" class="nav-item nav-sub <?= $currentPage === 'goods_receivings.php' ? 'active' : '' ?>">
          <i class="bi bi-box-arrow-in-down me-2"></i><span>Goods Receiving</span>
        </a>
        <?php endif; ?>
        <?php if (hasAccess('supplier_invoices')): ?><a href="<?= \App\Core\Url::base() ?>/supplier-invoice" class="nav-item nav-sub"><i class="bi bi-receipt me-2"></i><span>Supplier Invoice Matching</span></a><?php endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- People & Training Group -->
    <?php if (hasAccess('training_matrix') || hasAccess('sop_signoffs') || hasAccess('training_records') || hasAccess('external_certificates') || hasAccess('electronic_signatures')): ?>
    <?php $trainingPages = ['training_matrix.php','training_matrix_add.php','training_matrix_edit.php','training_requirements.php','training_requirement_add.php','training_requirement_edit.php','training_role_rules.php','training_role_rule_add.php','training_role_rule_edit.php','sop_signoffs.php','sop_signoff_add.php','sop_signoff_edit.php','training_records.php','training_record_add.php','training_record_edit.php']; ?>
    <div class="nav-group <?= in_array($currentPage, $trainingPages) ? 'open' : '' ?>">
      <div class="nav-group-header" data-group="people_training"><span><i class="bi bi-mortarboard me-2"></i>People & Training</span><i class="bi bi-chevron-down nav-arrow"></i></div>
      <div class="nav-group-items">
        <?php if (hasAccess('training_matrix')): ?><a href="<?= \App\Core\Url::base() ?>/training-matrix" class="nav-item nav-sub <?= $currentPage === 'training_matrix.php' ? 'active' : '' ?>"><i class="bi bi-diagram-3 me-2"></i><span>Training Matrix</span></a><?php endif; ?>
        <?php if (hasAccess('training_matrix')): ?><a href="<?= \App\Core\Url::base() ?>/training-requirements" class="nav-item nav-sub <?= in_array($currentPage, ['training_requirements.php','training_requirement_add.php','training_requirement_edit.php'], true) ? 'active' : '' ?>"><i class="bi bi-list-check me-2"></i><span>Requirements Catalog</span></a><?php endif; ?>
        <?php if (hasAccess('training_matrix')): ?><a href="<?= \App\Core\Url::base() ?>/training-role-rules" class="nav-item nav-sub <?= in_array($currentPage, ['training_role_rules.php','training_role_rule_add.php','training_role_rule_edit.php'], true) ? 'active' : '' ?>"><i class="bi bi-people me-2"></i><span>Role×Site Rules</span></a><?php endif; ?>
        <?php if (hasAccess('sop_signoffs')): ?><a href="<?= \App\Core\Url::base() ?>/sop-signoff" class="nav-item nav-sub <?= $currentPage === 'sop_signoffs.php' ? 'active' : '' ?>"><i class="bi bi-pen me-2"></i><span>SOP Read & Sign</span></a><?php endif; ?>
        <?php if (hasAccess('training_records')): ?><a href="<?= \App\Core\Url::base() ?>/training-record" class="nav-item nav-sub <?= $currentPage === 'training_records.php' ? 'active' : '' ?>"><i class="bi bi-journal-check me-2"></i><span>Training Records</span></a><?php endif; ?>
        <?php if (hasAccess('external_certificates')): ?><a href="<?= \App\Core\Url::base() ?>/external-certificate" class="nav-item nav-sub"><i class="bi bi-award me-2"></i><span>External Certificates</span></a><?php endif; ?>
        <?php if (hasAccess('electronic_signatures')): ?><a href="<?= \App\Core\Url::base() ?>/electronic-signature" class="nav-item nav-sub"><i class="bi bi-pen me-2"></i><span>Electronic Signatures</span></a><?php endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- GDP Compliance Group -->
    <?php if (hasAccess('deviations') || hasAccess('capas') || hasAccess('change_controls') || hasAccess('sops') || hasAccess('document_controls') || hasAccess('evidence_attachments') || hasAccess('historic_documents') || hasAccess('trade_packs') || hasAccess('workflow_tasks') || hasAccess('forms_templates') || hasAccess('risk_assessments') || hasAccess('complaints') || hasAccess('recalls') || hasAccess('recall_finder') || hasAccess('falsified_medicines') || hasAccess('defective_stock') || hasAccess('non_saleable_stock') || hasAccess('audits') || hasAccess('mhra_inspections') || hasAccess('gdp_gap_analysis')): ?>
    <?php $qmsPages = ['deviations.php','deviation_add.php','deviation_edit.php','deviation_view.php','capas.php','capa_add.php','capa_edit.php','capa_view.php','change_controls.php','change_control_add.php','change_control_edit.php','change_control_view.php','sops.php','sop_add.php','sop_edit.php','sop_view.php','sop_import.php','document_controls.php','document_control_add.php','document_control_edit.php','document_control_view.php','forms_templates.php','form_template_add.php','form_template_edit.php','form_template_view.php','risk_assessments.php','risk_assessment_add.php','risk_assessment_edit.php','risk_assessment_view.php','complaints.php','complaint_add.php','complaint_edit.php','complaint_view.php','recalls.php','recall_add.php','recall_edit.php','recall_view.php','falsified_medicines.php','falsified_medicine_add.php','falsified_medicine_edit.php','falsified_medicine_view.php','defective_stock.php','defective_stock_add.php','defective_stock_edit.php','defective_stock_view.php','audits.php','audit_add.php','audit_edit.php','audit_view.php','gdp_gap_analysis.php','gdp_gap_analysis_add.php','gdp_gap_analysis_view.php']; ?>
    <div class="nav-group <?= in_array($currentPage, $qmsPages) ? 'open' : '' ?>">
      <div class="nav-group-header" data-group="gdp_compliance">
        <span><i class="bi bi-shield-exclamation me-2"></i>GDP Compliance</span>
        <i class="bi bi-chevron-down nav-arrow"></i>
      </div>
      <div class="nav-group-items">
        <?php if (hasAccess('deviations')): ?>
        <a href="<?= \App\Core\Url::base() ?>/deviation" class="nav-item nav-sub <?= $currentPage === 'deviations.php' ? 'active' : '' ?>">
          <i class="bi bi-exclamation-triangle me-2"></i><span>Deviations</span>
        </a>
        <?php endif; ?>
        <?php if (hasAccess('capas')): ?>
        <a href="<?= \App\Core\Url::base() ?>/capa" class="nav-item nav-sub <?= $currentPage === 'capas.php' ? 'active' : '' ?>">
          <i class="bi bi-wrench me-2"></i><span>CAPA</span>
        </a>
        <?php endif; ?>
        <?php if (hasAccess('change_controls')): ?>
        <a href="<?= \App\Core\Url::base() ?>/change-control" class="nav-item nav-sub <?= $currentPage === 'change_controls.php' ? 'active' : '' ?>">
          <i class="bi bi-arrow-repeat me-2"></i><span>Change Control</span>
        </a>
        <?php endif; ?>
        <?php if (hasAccess('sops')): ?>
        <a href="<?= \App\Core\Url::base() ?>/sop" class="nav-item nav-sub <?= $currentPage === 'sops.php' ? 'active' : '' ?>">
          <i class="bi bi-file-earmark-text me-2"></i><span>SOPs</span>
        </a>
        <?php endif; ?>
        <?php if (hasAccess('document_controls')): ?>
        <a href="<?= \App\Core\Url::base() ?>/document-control" class="nav-item nav-sub <?= $currentPage === 'document_controls.php' ? 'active' : '' ?>">
          <i class="bi bi-file-earmark me-2"></i><span>Document Control</span>
        </a>
        <?php endif; ?>
        <?php if (hasAccess('evidence_attachments')): ?><a href="<?= \App\Core\Url::base() ?>/evidence-attachment" class="nav-item nav-sub"><i class="bi bi-paperclip me-2"></i><span>Evidence Attachments</span></a><?php endif; ?>
        <?php if (hasAccess('historic_documents')): ?><a href="<?= \App\Core\Url::base() ?>/historic-document" class="nav-item nav-sub <?= str_starts_with($currentPage ?? '', 'historic_document') ? 'active' : '' ?>"><i class="bi bi-archive me-2"></i><span>Historic Documents</span></a><?php endif; ?>
        <?php if (hasAccess('trade_packs') || hasAccess('historic_documents')): ?><a href="<?= \App\Core\Url::base() ?>/trade-pack" class="nav-item nav-sub <?= str_starts_with($currentPage ?? '', 'trade_pack') ? 'active' : '' ?>"><i class="bi bi-boxes me-2"></i><span>Trade Packs</span></a><?php endif; ?>
        <?php if (hasAccess('workflow_tasks')): ?><a href="<?= \App\Core\Url::base() ?>/workflow-tasks" class="nav-item nav-sub <?= str_starts_with($currentPage ?? '', 'workflow_task') ? 'active' : '' ?>"><i class="bi bi-list-task me-2"></i><span>Workflow Tasks</span></a><?php endif; ?>
        <?php if (hasAccess('forms_templates')): ?>
        <a href="<?= \App\Core\Url::base() ?>/forms-templates" class="nav-item nav-sub <?= $currentPage === 'forms_templates.php' ? 'active' : '' ?>">
          <i class="bi bi-ui-checks-grid me-2"></i><span>Forms & Templates</span>
        </a>
        <?php endif; ?>
        <?php if (hasAccess('risk_assessments')): ?>
        <a href="<?= \App\Core\Url::base() ?>/risk-assessment" class="nav-item nav-sub <?= $currentPage === 'risk_assessments.php' ? 'active' : '' ?>">
          <i class="bi bi-shield-exclamation me-2"></i><span>Risk Assessments</span>
        </a>
        <?php endif; ?>
        <?php if (hasAccess('complaints')): ?>
        <a href="<?= \App\Core\Url::base() ?>/complaint" class="nav-item nav-sub <?= $currentPage === 'complaints.php' ? 'active' : '' ?>">
          <i class="bi bi-chat-dots me-2"></i><span>Complaints</span>
        </a>
        <?php endif; ?>
        <?php if (hasAccess('recalls')): ?>
        <a href="<?= \App\Core\Url::base() ?>/recall" class="nav-item nav-sub <?= $currentPage === 'recalls.php' ? 'active' : '' ?>">
          <i class="bi bi-megaphone me-2"></i><span>Recalls</span>
        </a>
        <?php endif; ?>
        <?php if (hasAccess('recall_finder')): ?><a href="<?= \App\Core\Url::base() ?>/recall-finder" class="nav-item nav-sub"><i class="bi bi-search-heart me-2"></i><span>Recall Finder</span></a><?php endif; ?>
        <?php if (hasAccess('falsified_medicines')): ?>
        <a href="<?= \App\Core\Url::base() ?>/falsified-medicine" class="nav-item nav-sub <?= $currentPage === 'falsified_medicines.php' ? 'active' : '' ?>">
          <i class="bi bi-shield-slash me-2"></i><span>Falsified Medicines</span>
        </a>
        <?php endif; ?>
        <?php if (hasAccess('defective_stock')): ?>
        <a href="<?= \App\Core\Url::base() ?>/defective-stock" class="nav-item nav-sub <?= $currentPage === 'defective_stock.php' ? 'active' : '' ?>">
          <i class="bi bi-box-seam me-2"></i><span>Defective Stock</span>
        </a>
        <?php endif; ?>
        <?php if (hasAccess('non_saleable_stock')): ?>
        <a href="<?= \App\Core\Url::base() ?>/non-saleable-stock" class="nav-item nav-sub"><i class="bi bi-slash-circle me-2"></i><span>Expired / Dead Stock</span></a>
        <?php endif; ?>
        <?php if (hasAccess('audits')): ?>
        <a href="<?= \App\Core\Url::base() ?>/audit" class="nav-item nav-sub <?= $currentPage === 'audits.php' ? 'active' : '' ?>">
          <i class="bi bi-clipboard-check me-2"></i><span>Audits</span>
        </a>
        <?php endif; ?>
        <?php if (hasAccess('gdp_gap_analysis')): ?>
        <a href="<?= \App\Core\Url::base() ?>/gdp-gap-analysis" class="nav-item nav-sub <?= $currentPage === 'gdp_gap_analysis.php' ? 'active' : '' ?>">
          <i class="bi bi-clipboard-data me-2"></i><span>GDP Gap Analysis</span>
        </a>
        <?php endif; ?>
        <?php if (hasAccess('mhra_inspections')): ?>
        <a href="<?= \App\Core\Url::base() ?>/mhra-inspection" class="nav-item nav-sub <?= $currentPage === 'mhra_inspections.php' ? 'active' : '' ?>">
          <i class="bi bi-bank me-2"></i><span>MHRA Inspection</span>
        </a>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Premises & Equipment Group -->
    <?php if (hasAccess('premises_equipment') || hasAccess('temperature_mappings') || hasAccess('temperature_reviews') || hasAccess('temperature_excursions') || hasAccess('premises_checks') || hasAccess('cleaning_logs') || hasAccess('pest_control_logs') || hasAccess('fire_safety_records')): ?>
    <?php $premPages = [
      'premises_equipment.php','premises_equipment_add.php','premises_equipment_edit.php','premises_equipment_view.php','calibration_add.php','contractor_add.php','contractors.php','contractor_view.php','contractor_edit.php',
      'temperature_mappings.php','temperature_mapping_add.php','temperature_mapping_edit.php','temperature_mapping_view.php',
      'temperature_reviews.php','temperature_review_add.php','temperature_review_edit.php','temperature_review_view.php',
      'temperature_excursions.php','temperature_excursion_add.php','temperature_excursion_edit.php','temperature_excursion_view.php',
      'premises_checks.php','cleaning_logs.php','pest_control_logs.php','fire_safety_records.php',
    ]; ?>
    <div class="nav-group <?= in_array($currentPage, $premPages) ? 'open' : '' ?>">
      <div class="nav-group-header" data-group="premises_equipment"><span><i class="bi bi-building-gear me-2"></i>Premises & Equipment</span><i class="bi bi-chevron-down nav-arrow"></i></div>
      <div class="nav-group-items">
        <?php if (hasAccess('premises_equipment')): ?><a href="<?= \App\Core\Url::base() ?>/premises-equipment" class="nav-item nav-sub <?= $currentPage === 'premises_equipment.php' ? 'active' : '' ?>"><i class="bi bi-boxes me-2"></i><span>Asset Register</span></a><?php endif; ?>
        <?php if (hasAccess('premises_equipment')): ?><a href="<?= \App\Core\Url::base() ?>/contractors" class="nav-item nav-sub <?= in_array($currentPage, ['contractors.php','contractor_view.php','contractor_edit.php','contractor_add.php'], true) ? 'active' : '' ?>"><i class="bi bi-people me-2"></i><span>Contractor Master</span></a><?php endif; ?>
        <?php if (hasAccess('temperature_mappings')): ?><a href="<?= \App\Core\Url::base() ?>/temperature-mapping" class="nav-item nav-sub"><i class="bi bi-thermometer-snow"></i><span>Temperature Mapping</span></a><?php endif; ?>
        <?php if (hasAccess('temperature_reviews')): ?><a href="<?= \App\Core\Url::base() ?>/temperature-review" class="nav-item nav-sub"><i class="bi bi-thermometer-half"></i><span>Temperature Reviews</span></a><?php endif; ?>
        <?php if (hasAccess('temperature_excursions')): ?><a href="<?= \App\Core\Url::base() ?>/temperature-excursion" class="nav-item nav-sub"><i class="bi bi-thermometer-sun"></i><span>Temperature Excursions</span></a><?php endif; ?>
        <?php if (hasAccess('premises_checks')): ?><a href="<?= \App\Core\Url::base() ?>/premises-check" class="nav-item nav-sub"><i class="bi bi-building-check"></i><span>Premises Checks</span></a><?php endif; ?>
        <?php if (hasAccess('cleaning_logs')): ?><a href="<?= \App\Core\Url::base() ?>/cleaning-log" class="nav-item nav-sub"><i class="bi bi-stars"></i><span>Cleaning</span></a><?php endif; ?>
        <?php if (hasAccess('pest_control_logs')): ?><a href="<?= \App\Core\Url::base() ?>/pest-control" class="nav-item nav-sub"><i class="bi bi-bug"></i><span>Pest Control</span></a><?php endif; ?>
        <?php if (hasAccess('fire_safety_records')): ?><a href="<?= \App\Core\Url::base() ?>/fire-safety" class="nav-item nav-sub"><i class="bi bi-fire"></i><span>Fire & Safety</span></a><?php endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Advanced Tools (admin/ops only — stubs hidden from general GDP users) -->
    <?php if (($_SESSION['user_role'] ?? '') === 'admin' && (hasAccess('system_health') || hasAccess('data_imports') || hasAccess('it_portal_admin') || hasAccess('qr_trace'))): ?>
    <div class="nav-group <?= in_array($currentPage, ['qr_trace.php','system_health.php','data_imports.php','it_portal_admin.php']) ? 'open' : '' ?>">
      <div class="nav-group-header" data-group="advanced_tools"><span><i class="bi bi-tools me-2"></i>Admin Tools</span><i class="bi bi-chevron-down nav-arrow"></i></div>
      <div class="nav-group-items">
        <?php if (hasAccess('qr_trace')): ?><a href="<?= \App\Core\Url::base() ?>/qr-trace" class="nav-item nav-sub"><i class="bi bi-qr-code-scan me-2"></i><span>QR Trace Logs</span></a><?php endif; ?>
        <?php if (hasAccess('system_health')): ?><a href="<?= \App\Core\Url::base() ?>/system-health" class="nav-item nav-sub"><i class="bi bi-shield-check me-2"></i><span>System Health</span></a><?php endif; ?>
        <?php if (hasAccess('data_imports')): ?><a href="<?= \App\Core\Url::base() ?>/data-import" class="nav-item nav-sub"><i class="bi bi-upload me-2"></i><span>Data Imports</span></a><?php endif; ?>
        <?php if (hasAccess('it_portal_admin')): ?><a href="<?= \App\Core\Url::base() ?>/it-admin" class="nav-item nav-sub"><i class="bi bi-hdd-network me-2"></i><span>IT / Portal Admin</span></a><?php endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Accounts & Tax Group -->
    <?php if (hasAccess('accounts_finance') || hasAccess('customer_invoices') || hasAccess('supplier_invoices') || hasAccess('contractor_invoices') || hasAccess('tax_categories') || hasAccess('asset_purchases') || hasAccess('account_statements') || hasAccess('credit_notes')): ?>
    <div class="nav-group <?= in_array($currentPage, ['accounts_finance.php','payment_tracker.php','accounts_cash_flow.php','vat_report.php','customer_invoices.php','supplier_invoices.php','contractor_invoices.php','tax_categories.php','asset_purchases.php','account_statements.php','credit_notes.php']) ? 'open' : '' ?>">
      <div class="nav-group-header" data-group="accounts_tax"><span><i class="bi bi-cash-coin me-2"></i>Accounts & Tax</span><i class="bi bi-chevron-down nav-arrow"></i></div>
      <div class="nav-group-items">
        <?php if (hasAccess('accounts_finance')): ?><a href="<?= \App\Core\Url::base() ?>/accounts" class="nav-item nav-sub"><i class="bi bi-speedometer me-2"></i><span>Finance Dashboard</span></a><?php endif; ?>
        <?php if (hasAccess('accounts_finance')): ?><a href="<?= \App\Core\Url::base() ?>/accounts/cash-flow" class="nav-item nav-sub"><i class="bi bi-graph-up-arrow me-2"></i><span>Cash Flow &amp; Credit</span></a><?php endif; ?>
        <?php if (hasAccess('customer_invoices')): ?><a href="<?= \App\Core\Url::base() ?>/customer-invoice" class="nav-item nav-sub"><i class="bi bi-cash-stack me-2"></i><span>Receivables</span></a><?php endif; ?>
        <?php if (hasAccess('supplier_invoices')): ?><a href="<?= \App\Core\Url::base() ?>/supplier-invoice" class="nav-item nav-sub"><i class="bi bi-wallet2 me-2"></i><span>Payables</span></a><?php endif; ?>
        <?php if (hasAccess('contractor_invoices')): ?><a href="<?= \App\Core\Url::base() ?>/contractor-invoice" class="nav-item nav-sub"><i class="bi bi-receipt me-2"></i><span>Contractor Invoices</span></a><?php endif; ?>
        <?php if (hasAccess('tax_categories')): ?><a href="<?= \App\Core\Url::base() ?>/tax-category" class="nav-item nav-sub"><i class="bi bi-tags me-2"></i><span>Tax Categories</span></a><?php endif; ?>
        <?php if (hasAccess('asset_purchases')): ?><a href="<?= \App\Core\Url::base() ?>/asset-purchase" class="nav-item nav-sub"><i class="bi bi-pc-display me-2"></i><span>Asset Purchases</span></a><?php endif; ?>
        <?php if (hasAccess('accounts_finance')): ?><a href="<?= \App\Core\Url::base() ?>/accounts/payment-tracker" class="nav-item nav-sub"><i class="bi bi-credit-card me-2"></i><span>Payment Tracker</span></a><?php endif; ?>
        <?php if (hasAccess('account_statements')): ?><a href="<?= \App\Core\Url::base() ?>/account-statement" class="nav-item nav-sub"><i class="bi bi-file-text me-2"></i><span>Statements</span></a><?php endif; ?>
        <?php if (hasAccess('accounts_finance')): ?><a href="<?= \App\Core\Url::base() ?>/accounts/vat-report" class="nav-item nav-sub"><i class="bi bi-percent me-2"></i><span>VAT Report</span></a><?php endif; ?>
        <?php if (hasAccess('accounts_finance')): ?><a href="<?= \App\Core\Url::base() ?>/accounts/export-pack" class="nav-item nav-sub"><i class="bi bi-file-zip me-2"></i><span>Export Pack</span></a><?php endif; ?>
        <?php if (hasAccess('credit_notes')): ?><a href="<?= \App\Core\Url::base() ?>/accounts/credit-notes" class="nav-item nav-sub"><i class="bi bi-arrow-counterclockwise me-2"></i><span>Credit Notes</span></a><?php endif; ?>
        <?php if (hasAccess('accounts_finance')): ?><a href="<?= \App\Core\Url::base() ?>/accounts/communications" class="nav-item nav-sub"><i class="bi bi-chat-left-text me-2"></i><span>Accounts Comms</span></a><?php endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Legacy Invoices / PO / Deliveries / Contracts hidden from nav (routes still work for old bookmarks) -->

    <!-- Batch / Stock Group -->
    <?php if (hasAccess('stock_batches') || hasAccess('stock_transfers')): ?>
    <?php $batchPages = ['stock_batches.php','stock_batch_add.php','stock_batch_edit.php','stock_batch_view.php','stock_batch_recall.php']; ?>
    <div class="nav-group <?= in_array($currentPage, $batchPages) ? 'open' : '' ?>">
      <div class="nav-group-header" data-group="stock_batches">
        <span><i class="bi bi-boxes me-2"></i>Batch / Stock</span>
        <i class="bi bi-chevron-down nav-arrow"></i>
      </div>
      <div class="nav-group-items">
        <?php if (hasAccess('stock_batches')): ?>
        <a href="<?= \App\Core\Url::base() ?>/batch" class="nav-item nav-sub <?= $currentPage === 'stock_batches.php' ? 'active' : '' ?>">
          <i class="bi bi-list-ul"></i><span>All Batches</span>
        </a>
        <a href="<?= \App\Core\Url::base() ?>/batch/recall" class="nav-item nav-sub <?= $currentPage === 'stock_batch_recall.php' ? 'active' : '' ?>">
          <i class="bi bi-arrow-counterclockwise"></i><span>Recall Trace</span>
        </a>
        <?php endif; ?>
        <?php if (hasAccess('stock_transfers')): ?><a href="<?= \App\Core\Url::base() ?>/stock-transfer" class="nav-item nav-sub"><i class="bi bi-arrow-left-right"></i><span>Stock Transfers</span></a><?php endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Temperature continuous logs live under Premises (Mapping + Reviews) — standalone legacy link removed -->

    <!-- Reports -->
    <?php if (hasAccess('reports') || hasAccess('inspection_packs') || hasAccess('validation_packs') || hasAccess('production_releases') || hasAccess('export_history')): ?>
    <?php $repPages = ['reports.php','report_financial_summary.php','report_supplier_performance.php','report_stock_levels.php','report_compliance.php']; ?>
    <?php if (hasAccess('reports')): ?>
    <a href="<?= \App\Core\Url::base() ?>/report" class="nav-item <?= in_array($currentPage, $repPages) ? 'active' : '' ?>">
      <i class="bi bi-bar-chart-line"></i><span>Reports</span>
    </a>
    <?php endif; ?>
    <?php if (hasAccess('inspection_packs')): ?><a href="<?= \App\Core\Url::base() ?>/inspection-pack" class="nav-item"><i class="bi bi-file-earmark-zip"></i><span>Inspection Packs</span></a><?php endif; ?>
    <?php if (hasAccess('validation_packs')): ?><a href="<?= \App\Core\Url::base() ?>/validation-pack" class="nav-item"><i class="bi bi-shield-check"></i><span>Validation Packs</span></a><?php endif; ?>
    <?php if (hasAccess('production_releases')): ?><a href="<?= \App\Core\Url::base() ?>/production-release" class="nav-item"><i class="bi bi-rocket-takeoff"></i><span>Production Releases</span></a><?php endif; ?>
    <?php if (hasAccess('export_history')): ?><a href="<?= \App\Core\Url::base() ?>/export-history" class="nav-item"><i class="bi bi-download"></i><span>Export History</span></a><?php endif; ?>
    <?php endif; ?>

    <!-- Notifications / Automation -->
    <?php if (hasAccess('notifications') || hasAccess('email_reminders') || hasAccess('scheduled_jobs') || hasAccess('email_templates')): ?>
    <div class="nav-section-label mt-2">AUTOMATION</div>
    <?php if (hasAccess('notifications')): ?>
    <a href="<?= \App\Core\Url::base() ?>/notification" class="nav-item <?= in_array($currentPage, ['notifications.php','notification_settings.php']) ? 'active' : '' ?> position-relative">
      <i class="bi bi-bell"></i><span>Notifications</span>
      <?php if ($unreadNotifCount > 0): ?><span class="badge bg-danger ms-auto" style="font-size:0.65rem;"><?= $unreadNotifCount ?></span><?php endif; ?>
    </a>
    <?php endif; ?>
    <?php if (hasAccess('email_reminders')): ?><a href="<?= \App\Core\Url::base() ?>/email-reminder" class="nav-item <?= $currentPage === 'email_reminders.php' ? 'active' : '' ?>"><i class="bi bi-envelope-bell"></i><span>Email Reminders</span></a><?php endif; ?>
    <?php if (hasAccess('scheduled_jobs')): ?><a href="<?= \App\Core\Url::base() ?>/scheduled-job" class="nav-item"><i class="bi bi-calendar2-week"></i><span>Scheduled Jobs</span></a><?php endif; ?>
    <?php if (hasAccess('email_templates')): ?><a href="<?= \App\Core\Url::base() ?>/email-template" class="nav-item"><i class="bi bi-envelope-paper"></i><span>Email Templates</span></a><?php endif; ?>
    <?php endif; ?>

    <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
    <div class="nav-section-label mt-2">ADMIN</div>

    <a href="<?= \App\Core\Url::base() ?>/user" class="nav-item <?= in_array($currentPage, ['users.php','user_add.php','user_edit.php']) ? 'active' : '' ?>">
      <i class="bi bi-people"></i><span>Users</span>
    </a>
    <a href="<?= \App\Core\Url::base() ?>/permission" class="nav-item <?= $currentPage === 'permissions.php' ? 'active' : '' ?>">
      <i class="bi bi-shield-lock"></i><span>Permissions</span>
    </a>
    <a href="<?= \App\Core\Url::base() ?>/site-settings" class="nav-item <?= $currentPage === 'site_settings.php' ? 'active' : '' ?>">
      <i class="bi bi-gear"></i><span>Site Settings</span>
    </a>
    <a href="<?= \App\Core\Url::base() ?>/organisation-config" class="nav-item <?= $currentPage === 'organisation_config.php' ? 'active' : '' ?>">
      <i class="bi bi-building"></i><span>Organisation</span>
    </a>
    <a href="<?= \App\Core\Url::base() ?>/onboarding" class="nav-item <?= $currentPage === 'onboarding.php' ? 'active' : '' ?>">
      <i class="bi bi-rocket-takeoff"></i><span>Onboarding</span>
    </a>
    <?php endif; ?>

    <?php
    $canOpenActivityLog = in_array((string)($_SESSION['user_role'] ?? ''), ['admin', 'manager'], true);
    if ($canOpenActivityLog):
    ?>
    <div class="nav-section-label mt-2">REPORTS</div>
    <a href="<?= \App\Core\Url::base() ?>/activity-log" class="nav-item <?= $currentPage === 'activity_log.php' ? 'active' : '' ?>">
      <i class="bi bi-clock-history"></i><span>Audit Log</span>
    </a>
    <?php endif; ?>

  </nav>

  <!-- Sidebar footer -->
  <div class="sidebar-footer">
    <a href="<?= \App\Core\Url::base() ?>/logout" class="nav-item nav-logout"
       data-confirm="Are you sure you want to sign out of PharmaWholesale?"
       data-confirm-url="logout.php"
       data-confirm-type="logout">
      <i class="bi bi-box-arrow-left"></i><span>Sign Out</span>
    </a>
  </div>

</aside>

<!-- ============================================================
     MAIN WRAPPER
     ============================================================ -->
<div class="pharma-main" id="pharmaMain">

  <!-- TOPBAR -->
  <header class="pharma-topbar" id="pharmaTopbar">

    <div class="topbar-left">
      <button class="topbar-toggle" id="sidebarToggle" aria-label="Toggle sidebar" aria-expanded="true" title="Open/close menu">
        <i class="bi bi-list"></i>
      </button>

      <!-- Universal Back + Home (always visible) -->
      <div class="topbar-nav-actions" role="navigation" aria-label="Page navigation">
        <button type="button" class="topbar-nav-btn" id="topbarBackBtn" title="Go back" aria-label="Go back">
          <i class="bi bi-arrow-left"></i><span class="topbar-nav-label">Back</span>
        </button>
        <a href="<?= \App\Core\Url::base() ?>/" class="topbar-nav-btn" title="Home / Dashboard" aria-label="Home">
          <i class="bi bi-house-door"></i><span class="topbar-nav-label">Home</span>
        </a>
      </div>

      <!-- Breadcrumb (desktop only) -->
      <?php if (!empty($breadcrumb)): ?>
      <nav aria-label="breadcrumb" class="d-none d-md-flex">
        <ol class="breadcrumb mb-0">
          <li class="breadcrumb-item">
            <a href="<?= \App\Core\Url::base() ?>/"><i class="bi bi-house-door"></i></a>
          </li>
          <?php foreach ($breadcrumb as $bc): ?>
          <li class="breadcrumb-item <?= empty($bc['url']) ? 'active' : '' ?>">
            <?php if (!empty($bc['url'])): ?><a href="<?= e($bc['url']) ?>"><?php endif; ?>
            <?= e($bc['label']) ?>
            <?php if (!empty($bc['url'])): ?></a><?php endif; ?>
          </li>
          <?php endforeach; ?>
        </ol>
      </nav>
      <?php else: ?>
      <nav aria-label="breadcrumb" class="d-none d-md-flex">
        <ol class="breadcrumb mb-0">
          <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/"><i class="bi bi-house-door"></i></a></li>
          <li class="breadcrumb-item"><?= e($autoBreadcrumb[0]) ?></li>
          <li class="breadcrumb-item active"><?= e($autoBreadcrumb[1]) ?></li>
        </ol>
      </nav>
      <?php endif; ?>
    </div>

    <div class="global-search-wrap d-none d-lg-block me-3" id="globalSearchWrap" style="min-width:min(420px,32vw);">
      <form class="global-search-form" id="globalSearchForm" method="GET" action="<?= \App\Core\Url::base() ?>/search" role="search" autocomplete="off">
        <div class="input-group input-group-sm">
          <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
          <input type="search" name="q" id="globalSearchInput" class="form-control global-search-input" placeholder="Search pages, customers, products, batches…" value="<?= e($_GET['q'] ?? '') ?>" autocomplete="off" aria-label="Global search" aria-controls="globalSearchDropdown" aria-expanded="false" aria-autocomplete="list">
          <button class="btn btn-outline-primary" type="submit">Search</button>
        </div>
      </form>
      <div class="global-search-dropdown" id="globalSearchDropdown" role="listbox" hidden></div>
    </div>

    <button type="button" class="topbar-icon-btn d-lg-none" id="mobileSearchToggle" aria-label="Open search" title="Search">
      <i class="bi bi-search"></i>
    </button>

    <div class="mobile-search-panel d-lg-none" id="mobileSearchPanel" hidden>
      <form class="global-search-form" id="mobileSearchForm" method="GET" action="<?= \App\Core\Url::base() ?>/search" role="search" autocomplete="off">
        <div class="input-group input-group-sm">
          <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
          <input type="search" name="q" id="mobileSearchInput" class="form-control global-search-input" placeholder="Search pages, customers, products…" autocomplete="off" aria-label="Global search">
          <button class="btn btn-primary" type="submit">Go</button>
          <button class="btn btn-outline-secondary" type="button" id="mobileSearchClose" aria-label="Close search"><i class="bi bi-x-lg"></i></button>
        </div>
      </form>
      <div class="global-search-dropdown global-search-dropdown--mobile" id="mobileSearchDropdown" role="listbox" hidden></div>
    </div>

    <div class="topbar-right">

      <!-- Notifications Bell -->
      <?php if (hasAccess('notifications')): ?>
      <a href="<?= \App\Core\Url::base() ?>/notification" class="topbar-icon-btn position-relative" title="Notifications">
        <i class="bi bi-bell"></i>
        <?php if ($unreadNotifCount > 0): ?>
        <span class="notif-dot"><?= $unreadNotifCount ?></span>
        <?php endif; ?>
      </a>
      <?php endif; ?>

      <!-- Licence expiry notifications -->
      <?php
        $licenceWarnings = function_exists('getLicenceExpiryWarnings') ? getLicenceExpiryWarnings() : [];
        $warnCount = count($licenceWarnings);
      ?>
      <?php if ($warnCount > 0): ?>
      <div class="dropdown">
        <button aria-label="Licence alerts" class="topbar-icon-btn position-relative" data-bs-toggle="dropdown" aria-expanded="false" title="Licence alerts">
          <i class="bi bi-patch-exclamation"></i>
          <span class="notif-dot"><?= $warnCount ?></span>
        </button>
        <div class="dropdown-menu dropdown-menu-end notif-dropdown p-0" style="min-width:340px">
          <div class="p-3 border-bottom d-flex align-items-center justify-content-between">
            <strong style="font-size:0.86rem">Licence Expiry Alerts</strong>
            <span class="badge bg-danger"><?= $warnCount ?></span>
          </div>
          <div style="max-height:280px;overflow-y:auto">
            <?php foreach ($licenceWarnings as $w): ?>
            <a href="<?= \App\Core\Url::base() ?>/supplier/<?= (int)($w['supplier_id'] ?? $w['id'] ?? 0) ?>" class="dropdown-item py-2 px-3 border-bottom">
              <div class="d-flex align-items-center gap-2">
                <span class="badge <?= $w['status'] === 'expired' ? 'bg-danger' : 'bg-warning text-dark' ?>" style="font-size:0.68rem;white-space:nowrap">
                  <?= $w['status'] === 'expired' ? 'EXPIRED' : 'EXPIRING' ?>
                </span>
                <div style="min-width:0">
                  <div class="fw-semibold text-truncate" style="font-size:0.83rem"><?= e($w['company_name']) ?></div>
                  <div class="text-muted" style="font-size:0.72rem">
                    <?= e($w['licence_type'] ?? '') ?>
                    &bull; <?= isset($w['expiry_date']) ? date('d/m/Y', strtotime($w['expiry_date'])) : '' ?>
                  </div>
                </div>
              </div>
            </a>
            <?php endforeach; ?>
          </div>
          <div class="p-2 text-center border-top">
            <a href="<?= \App\Core\Url::base() ?>/supplier" class="text-accent" style="font-size:0.8rem">View all suppliers →</a>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <!-- Dark mode toggle -->
      <button aria-label="Toggle dark mode" class="topbar-icon-btn" id="darkModeToggle" title="Toggle dark mode">
        <i class="bi bi-moon-stars"></i>
      </button>

      <!-- User dropdown -->
      <div class="dropdown">
        <button class="topbar-user-btn" data-bs-toggle="dropdown" aria-expanded="false">
          <div class="user-avatar">
            <?= strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 2)) ?>
          </div>
          <div class="d-none d-md-block text-start" style="line-height:1.3">
            <div class="fw-semibold" style="font-size:0.83rem"><?= e($_SESSION['user_name'] ?? '') ?></div>
            <div class="text-muted" style="font-size:0.68rem;text-transform:capitalize"><?= ucfirst(e($_SESSION['user_role'] ?? '')) ?></div>
          </div>
          <i class="bi bi-chevron-down text-muted d-none d-md-block" style="font-size:0.7rem"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 p-1" style="min-width:200px">
          <li class="px-3 py-2 border-bottom mb-1">
            <div class="fw-semibold" style="font-size:0.86rem"><?= e($_SESSION['user_name'] ?? '') ?></div>
            <div class="text-muted" style="font-size:0.75rem"><?= e($_SESSION['user_email'] ?? '') ?></div>
          </li>
          <li>
            <a class="dropdown-item rounded-2" href="<?= \App\Core\Url::base() ?>/profile">
              <i class="bi bi-person me-2 text-muted"></i>My Profile
            </a>
          </li>
          <li><hr class="dropdown-divider my-1"></li>
          <li>
            <a class="dropdown-item rounded-2 text-danger" href="<?= \App\Core\Url::base() ?>/logout"
               data-confirm="Are you sure you want to sign out of PharmaWholesale?" data-confirm-url="logout.php"
               data-confirm-type="logout">
              <i class="bi bi-box-arrow-left me-2"></i>Sign Out
            </a>
          </li>
        </ul>
      </div>

    </div>
  </header>

  <!-- PAGE CONTENT WRAPPER -->
  <main class="pharma-content" id="pharmaContent">
    <?php if ($isDemoEnvironment): ?>
    <div class="alert alert-warning text-center mb-0 rounded-0 border-0 fw-semibold py-2" role="alert" style="border-bottom:2px solid #ffc107 !important;">
      <i class="bi bi-exclamation-triangle-fill me-2"></i>DEMO ENVIRONMENT — Not for production use. Data may be reset without notice.
    </div>
    <?php endif; ?>
    <!-- Flash messages are echoed by each view via flash()/flash('flash_error') as before -->
