<?php
/**
 * Route map: legacy filename (without .php) => [ControllerClass, action]
 *
 * public/.htaccess rewrites every "name.php" request that isn't a real
 * file (e.g. suppliers.php, invoice_add.php, product_view.php) to
 * index.php?route=name, preserving the rest of the query string. That
 * means every existing bookmark / README instruction / hardcoded link
 * in the ported views keeps working unchanged.
 *
 * public/.htaccess ALSO rewrites "pretty" REST-ish paths (e.g.
 * /supplier/5/edit) to index.php?_path=supplier/5/edit, which the
 * Router resolves against the pattern in app/routeMap.php below.
 *
 * Legacy filename <-> pretty path pairs live in app/routeMap.php (the
 * single source of truth also used by App\Core\Url to build links).
 */

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\MyTaskController;
use App\Controllers\WorkflowTaskController;
use App\Controllers\SearchController;
use App\Controllers\BatchTraceabilityController;
use App\Controllers\LookupController;
use App\Controllers\DashboardAnalyticsController;
use App\Controllers\RpPortalController;
use App\Controllers\InspectorPortalController;
use App\Controllers\SupplierController;
use App\Controllers\SupplierCategoryController;
use App\Controllers\SupplierLicenceController;
use App\Controllers\SupplierAuditController;
use App\Controllers\InvoiceController;
use App\Controllers\ProductController;
use App\Controllers\CustomerController;
use App\Controllers\SalesOrderController;
use App\Controllers\DispatchController;
use App\Controllers\OutboundCommunicationController;
use App\Controllers\TransportProviderController;
use App\Controllers\PurchaseRequestController;
use App\Controllers\GoodsReceivingController;
use App\Controllers\DeviationController;
use App\Controllers\CapaController;
use App\Controllers\ChangeControlController;
use App\Controllers\SopController;
use App\Controllers\DocumentControlController;
use App\Controllers\EvidenceAttachmentController;
use App\Controllers\HistoricDocumentController;
use App\Controllers\TradePackController;
use App\Controllers\FormTemplateController;
use App\Controllers\RiskAssessmentController;
use App\Controllers\ComplaintController;
use App\Controllers\RecallController;
use App\Controllers\RecallFinderController;
use App\Controllers\FalsifiedMedicineController;
use App\Controllers\DefectiveStockController;
use App\Controllers\NonSaleableStockController;
use App\Controllers\AuditController;
use App\Controllers\GdpGapAnalysisController;
use App\Controllers\TrainingController;
use App\Controllers\ElectronicSignatureController;
use App\Controllers\ExternalCertificateController;
use App\Controllers\CustomerInvoiceController;
use App\Controllers\SupplierInvoiceController;
use App\Controllers\ContractorInvoiceController;
use App\Controllers\AssetPurchaseController;
use App\Controllers\TaxCategoryController;
use App\Controllers\StorageProfileController;
use App\Controllers\WdaLicenceController;
use App\Controllers\PartyContactController;
use App\Controllers\AccountsFinanceController;
use App\Controllers\AccountStatementController;
use App\Controllers\AccountingIntegrationController;
use App\Controllers\SecureCredentialController;
use App\Controllers\ColdChainImportController;
use App\Controllers\SystemHealthController;
use App\Controllers\DataImportController;
use App\Controllers\ItPortalAdminController;
use App\Controllers\ContactDirectoryController;
use App\Controllers\TechnicalAgreementController;
use App\Controllers\ReturnController;
use App\Controllers\QualificationController;
use App\Controllers\MhraInspectionController;
use App\Controllers\AccountReopeningController;
use App\Controllers\CompanySiteController;
use App\Controllers\SiteContractorController;
use App\Controllers\AdvancedToolController;
use App\Controllers\QrTraceController;
use App\Controllers\AiAssistantController;
use App\Controllers\PremisesEquipmentController;
use App\Controllers\TemperatureMappingController;
use App\Controllers\TemperatureReviewController;
use App\Controllers\TemperatureExcursionController;
use App\Controllers\SiteComplianceController;
use App\Controllers\PurchaseOrderController;
use App\Controllers\DeliveryController;
use App\Controllers\ContractController;
use App\Controllers\TemperatureLogController;
use App\Controllers\StockBatchController;
use App\Controllers\StockTransferController;
use App\Controllers\UserController;
use App\Controllers\ProfileController;
use App\Controllers\PermissionController;
use App\Controllers\ActivityLogController;
use App\Controllers\SiteSettingController;
use App\Controllers\OrganisationConfigController;
use App\Controllers\OnboardingController;
use App\Controllers\NotificationController;
use App\Controllers\EmailReminderController;
use App\Controllers\ScheduledJobController;
use App\Controllers\EmailTemplateController;
use App\Controllers\ReportController;
use App\Controllers\ExportHistoryController;
use App\Controllers\InspectionPackController;
use App\Controllers\ValidationPackController;
use App\Controllers\ProductionReleaseController;
use App\Controllers\InstallController;

return function (\App\Core\Router $router) {
    $pretty = require __DIR__ . '/routeMap.php';
    $p = fn(string $routeName) => $pretty[$routeName] ?? '';

    // Auth
    $router->map('login',  AuthController::class, 'login', $p('login'));
    $router->map('mfa_challenge', AuthController::class, 'mfaChallenge', $p('mfa_challenge'));
    $router->map('logout', AuthController::class, 'logout', $p('logout'));
    $router->map('site_switch', AuthController::class, 'switchSite', $p('site_switch'));

    // Dashboard
    $router->map('dashboard', DashboardController::class, 'index', $p('dashboard'));
    // Alias so /dashboard also works (pretty path was historically root only).
    $router->map('dashboard_home', DashboardController::class, 'index', 'dashboard');
    $router->map('dashboard_analytics', DashboardAnalyticsController::class, 'index', $p('dashboard_analytics'));
    $router->map('rp_portal', RpPortalController::class, 'index', $p('rp_portal'));
    $router->map('inspector_portal', InspectorPortalController::class, 'index', $p('inspector_portal'));
    $router->map('my_tasks', MyTaskController::class, 'index', $p('my_tasks'));
    $router->map('workflow_tasks', WorkflowTaskController::class, 'index', $p('workflow_tasks'));
    $router->map('workflow_task_add', WorkflowTaskController::class, 'add', $p('workflow_task_add'));
    $router->map('workflow_task_edit', WorkflowTaskController::class, 'edit', $p('workflow_task_edit'));
    $router->map('workflow_task_view', WorkflowTaskController::class, 'view', $p('workflow_task_view'));
    $router->map('search', SearchController::class, 'index', $p('search'));
    $router->map('search_suggest', SearchController::class, 'suggest', $p('search_suggest'));
    $router->map('batch_product_traceability', BatchTraceabilityController::class, 'index', $p('batch_product_traceability'));
    $router->map('lookup_suggest', LookupController::class, 'suggest', $p('lookup_suggest'));
    $router->map('search_rebuild', SearchController::class, 'rebuild', $p('search_rebuild'));

    // Suppliers
    $router->map('suppliers',            SupplierController::class, 'index', $p('suppliers'));
    $router->map('supplier_add',         SupplierController::class, 'add', $p('supplier_add'));
    $router->map('supplier_edit',        SupplierController::class, 'edit', $p('supplier_edit'));
    $router->map('supplier_view',        SupplierController::class, 'view', $p('supplier_view'));
    $router->map('supplier_verification_pack', SupplierController::class, 'verificationPack', $p('supplier_verification_pack'));
    $router->map('supplier_categories',  SupplierCategoryController::class, 'index', $p('supplier_categories'));
    $router->map('supplier_licence_add', SupplierLicenceController::class, 'add', $p('supplier_licence_add'));
    $router->map('supplier_licence_edit',SupplierLicenceController::class, 'edit', $p('supplier_licence_edit'));
    $router->map('supplier_licence_advance', SupplierLicenceController::class, 'advance', $p('supplier_licence_advance'));
    $router->map('supplier_licence_void', SupplierLicenceController::class, 'void', $p('supplier_licence_void'));
    $router->map('supplier_audit_add',   SupplierAuditController::class, 'add', $p('supplier_audit_add'));
    $router->map('supplier_audit_view',  SupplierAuditController::class, 'view', $p('supplier_audit_view'));

    // Invoices
    $router->map('invoices',     InvoiceController::class, 'index', $p('invoices'));
    $router->map('invoice_add',  InvoiceController::class, 'add', $p('invoice_add'));
    $router->map('invoice_edit', InvoiceController::class, 'edit', $p('invoice_edit'));
    $router->map('invoice_view', InvoiceController::class, 'view', $p('invoice_view'));

    // Products
    $router->map('products',     ProductController::class, 'index', $p('products'));
    $router->map('product_add',  ProductController::class, 'add', $p('product_add'));
    // Register the literal path before product/{id}, otherwise "suggest"
    // is interpreted as an ID by the pretty-route matcher.
    $router->map('product_suggest', ProductController::class, 'suggest', $p('product_suggest'));
    $router->map('product_edit', ProductController::class, 'edit', $p('product_edit'));
    $router->map('product_view', ProductController::class, 'view', $p('product_view'));

    $router->map('storage_profiles', StorageProfileController::class, 'index', $p('storage_profiles'));
    $router->map('storage_profile_add', StorageProfileController::class, 'add', $p('storage_profile_add'));
    $router->map('storage_profile_edit', StorageProfileController::class, 'edit', $p('storage_profile_edit'));
    $router->map('storage_profile_view', StorageProfileController::class, 'view', $p('storage_profile_view'));

    // Customers (GDP Compliance Portal - Customer Master)
    $router->map('customers',     CustomerController::class, 'index', $p('customers'));
    $router->map('customer_add',  CustomerController::class, 'add', $p('customer_add'));
    $router->map('customer_edit', CustomerController::class, 'edit', $p('customer_edit'));
    $router->map('customer_view', CustomerController::class, 'view', $p('customer_view'));
    $router->map('customer_verification_pack', CustomerController::class, 'verificationPack', $p('customer_verification_pack'));

    // Sales Orders (GDP Compliance Portal - Stage 1 Core)
    $router->map('sales_orders',     SalesOrderController::class, 'index', $p('sales_orders'));
    $router->map('sales_order_add',  SalesOrderController::class, 'add', $p('sales_order_add'));
    $router->map('sales_order_edit', SalesOrderController::class, 'edit', $p('sales_order_edit'));
    $router->map('sales_order_view', SalesOrderController::class, 'view', $p('sales_order_view'));

    // Dispatch (GDP Compliance Portal - Stage 1 Core, outbound handover-evidence)
    $router->map('dispatches',     DispatchController::class, 'index', $p('dispatches'));
    $router->map('dispatch_add',   DispatchController::class, 'add', $p('dispatch_add'));
    $router->map('dispatch_edit',  DispatchController::class, 'edit', $p('dispatch_edit'));
    $router->map('dispatch_consignment_issue', DispatchController::class, 'consignmentIssue', $p('dispatch_consignment_issue'));
    $router->map('dispatch_consignment_document', DispatchController::class, 'consignmentDocument', $p('dispatch_consignment_document'));
    $router->map('communication_dispatch', OutboundCommunicationController::class, 'dispatch', $p('communication_dispatch'));
    $router->map('communication_customer_invoice', OutboundCommunicationController::class, 'customerInvoice', $p('communication_customer_invoice'));
    $router->map('communication_credit_note', OutboundCommunicationController::class, 'creditNote', $p('communication_credit_note'));
    $router->map('dispatch_view',  DispatchController::class, 'view', $p('dispatch_view'));
    $router->map('transport_providers', TransportProviderController::class, 'index', $p('transport_providers'));
    $router->map('transport_provider_add', TransportProviderController::class, 'add', $p('transport_provider_add'));
    $router->map('transport_provider_edit', TransportProviderController::class, 'edit', $p('transport_provider_edit'));
    $router->map('transport_provider_view', TransportProviderController::class, 'view', $p('transport_provider_view'));

    // Purchase Requests (GDP Compliance Portal - Stage 1 Core, internal PO for phone/email/text)
    $router->map('purchase_requests',      PurchaseRequestController::class, 'index', $p('purchase_requests'));
    $router->map('purchase_request_add',   PurchaseRequestController::class, 'add', $p('purchase_request_add'));
    $router->map('purchase_request_edit',  PurchaseRequestController::class, 'edit', $p('purchase_request_edit'));
    $router->map('purchase_request_view',  PurchaseRequestController::class, 'view', $p('purchase_request_view'));

    // Goods Receiving (GDP Compliance Portal - Stage 1 Core, turns PR into Batch/Stock)
    $router->map('goods_receivings',      GoodsReceivingController::class, 'index', $p('goods_receivings'));
    $router->map('goods_receiving_add',   GoodsReceivingController::class, 'add', $p('goods_receiving_add'));
    $router->map('goods_receiving_edit',  GoodsReceivingController::class, 'edit', $p('goods_receiving_edit'));
    $router->map('goods_receiving_view',  GoodsReceivingController::class, 'view', $p('goods_receiving_view'));

    // Deviations (GDP Compliance Portal - Stage 2 QMS)
    $router->map('deviations',      DeviationController::class, 'index', $p('deviations'));
    $router->map('deviation_add',   DeviationController::class, 'add', $p('deviation_add'));
    $router->map('deviation_edit',  DeviationController::class, 'edit', $p('deviation_edit'));
    $router->map('deviation_view',  DeviationController::class, 'view', $p('deviation_view'));

    // CAPA (GDP Compliance Portal - Stage 2 QMS hub)
    $router->map('capas',      CapaController::class, 'index', $p('capas'));
    $router->map('capa_add',   CapaController::class, 'add', $p('capa_add'));
    $router->map('capa_edit',  CapaController::class, 'edit', $p('capa_edit'));
    $router->map('capa_view',  CapaController::class, 'view', $p('capa_view'));

    // Change Control (GDP Compliance Portal - Stage 2 QMS)
    $router->map('change_controls',     ChangeControlController::class, 'index', $p('change_controls'));
    $router->map('change_control_add',  ChangeControlController::class, 'add', $p('change_control_add'));
    $router->map('change_control_edit', ChangeControlController::class, 'edit', $p('change_control_edit'));
    $router->map('change_control_view', ChangeControlController::class, 'view', $p('change_control_view'));

    // SOPs (GDP Compliance Portal - Stage 2 QMS)
    $router->map('sops',      SopController::class, 'index', $p('sops'));
    $router->map('sop_add',   SopController::class, 'add', $p('sop_add'));
    $router->map('sop_import', SopController::class, 'import', $p('sop_import'));
    $router->map('sop_edit',  SopController::class, 'edit', $p('sop_edit'));
    $router->map('sop_view',  SopController::class, 'view', $p('sop_view'));

    // Document Control, Risk Assessments, Complaints (Stage 2 QMS remaining)
    $router->map('document_controls',      DocumentControlController::class, 'index', $p('document_controls'));
    $router->map('document_control_add',   DocumentControlController::class, 'add', $p('document_control_add'));
    $router->map('document_control_edit',  DocumentControlController::class, 'edit', $p('document_control_edit'));
    $router->map('document_control_view',  DocumentControlController::class, 'view', $p('document_control_view'));
    $router->map('evidence_attachments', EvidenceAttachmentController::class, 'index', $p('evidence_attachments'));
    $router->map('evidence_attachment_add', EvidenceAttachmentController::class, 'add', $p('evidence_attachment_add'));
    $router->map('evidence_attachment_edit', EvidenceAttachmentController::class, 'edit', $p('evidence_attachment_edit'));
    $router->map('evidence_attachment_view', EvidenceAttachmentController::class, 'view', $p('evidence_attachment_view'));

    $router->map('historic_documents', HistoricDocumentController::class, 'index', $p('historic_documents'));
    $router->map('historic_document_add', HistoricDocumentController::class, 'add', $p('historic_document_add'));
    $router->map('historic_document_edit', HistoricDocumentController::class, 'edit', $p('historic_document_edit'));
    $router->map('historic_document_batch', HistoricDocumentController::class, 'batchLookup', $p('historic_document_batch'));
    $router->map('historic_document_view', HistoricDocumentController::class, 'view', $p('historic_document_view'));

    $router->map('trade_packs', TradePackController::class, 'index', $p('trade_packs'));
    $router->map('trade_pack_add', TradePackController::class, 'add', $p('trade_pack_add'));
    $router->map('trade_pack_view', TradePackController::class, 'view', $p('trade_pack_view'));

    $router->map('forms_templates',     FormTemplateController::class, 'index', $p('forms_templates'));
    $router->map('form_template_add',   FormTemplateController::class, 'add', $p('form_template_add'));
    $router->map('form_template_edit',  FormTemplateController::class, 'edit', $p('form_template_edit'));
    $router->map('form_template_view',  FormTemplateController::class, 'view', $p('form_template_view'));

    $router->map('risk_assessments',      RiskAssessmentController::class, 'index', $p('risk_assessments'));
    $router->map('risk_assessment_add',   RiskAssessmentController::class, 'add', $p('risk_assessment_add'));
    $router->map('risk_assessment_edit',  RiskAssessmentController::class, 'edit', $p('risk_assessment_edit'));
    $router->map('risk_assessment_view',  RiskAssessmentController::class, 'view', $p('risk_assessment_view'));

    $router->map('complaints',      ComplaintController::class, 'index', $p('complaints'));
    $router->map('complaint_add',   ComplaintController::class, 'add', $p('complaint_add'));
    $router->map('complaint_edit',  ComplaintController::class, 'edit', $p('complaint_edit'));
    $router->map('complaint_view',  ComplaintController::class, 'view', $p('complaint_view'));

    // Recalls (GDP Compliance Portal - Stage 2 QMS / inspection strength)
    $router->map('recalls',      RecallController::class, 'index', $p('recalls'));
    $router->map('recall_add',   RecallController::class, 'add', $p('recall_add'));
    $router->map('recall_edit',  RecallController::class, 'edit', $p('recall_edit'));
    $router->map('recall_view',  RecallController::class, 'view', $p('recall_view'));
    $router->map('recall_finder', RecallFinderController::class, 'index', $p('recall_finder'));

    // Falsified / Counterfeit Medicines (GDP Compliance Portal - Stage 2 QMS)
    $router->map('falsified_medicines',      FalsifiedMedicineController::class, 'index', $p('falsified_medicines'));
    $router->map('falsified_medicine_add',   FalsifiedMedicineController::class, 'add', $p('falsified_medicine_add'));
    $router->map('falsified_medicine_edit',  FalsifiedMedicineController::class, 'edit', $p('falsified_medicine_edit'));
    $router->map('falsified_medicine_view',  FalsifiedMedicineController::class, 'view', $p('falsified_medicine_view'));

    // Defective Stock (GDP Compliance Portal - Stage 2 QMS)
    $router->map('defective_stock',      DefectiveStockController::class, 'index', $p('defective_stock'));
    $router->map('defective_stock_add',  DefectiveStockController::class, 'add', $p('defective_stock_add'));
    $router->map('defective_stock_edit', DefectiveStockController::class, 'edit', $p('defective_stock_edit'));
    $router->map('defective_stock_view', DefectiveStockController::class, 'view', $p('defective_stock_view'));
    $router->map('non_saleable_stock', NonSaleableStockController::class, 'index', $p('non_saleable_stock'));
    $router->map('non_saleable_stock_add', NonSaleableStockController::class, 'add', $p('non_saleable_stock_add'));
    $router->map('non_saleable_stock_edit', NonSaleableStockController::class, 'edit', $p('non_saleable_stock_edit'));
    $router->map('non_saleable_stock_view', NonSaleableStockController::class, 'view', $p('non_saleable_stock_view'));

    // Audits (GDP Compliance Portal - Stage 2 QMS)
    $router->map('audits',     AuditController::class, 'index', $p('audits'));
    $router->map('audit_add',  AuditController::class, 'add', $p('audit_add'));
    $router->map('audit_edit', AuditController::class, 'edit', $p('audit_edit'));
    $router->map('audit_view', AuditController::class, 'view', $p('audit_view'));

    // GDP Gap Analysis (Inspection readiness dashboard)
    $router->map('gdp_gap_analysis',      GdpGapAnalysisController::class, 'index', $p('gdp_gap_analysis'));
    $router->map('gdp_gap_analysis_add',  GdpGapAnalysisController::class, 'add', $p('gdp_gap_analysis_add'));
    $router->map('gdp_gap_analysis_view', GdpGapAnalysisController::class, 'view', $p('gdp_gap_analysis_view'));


    // People & Training (GDP Portal)
    $router->map('training_matrix',      TrainingController::class, 'matrix', $p('training_matrix'));
    $router->map('training_matrix_add',  TrainingController::class, 'matrixAdd', $p('training_matrix_add'));
    $router->map('training_matrix_edit', TrainingController::class, 'matrixEdit', $p('training_matrix_edit'));
    $router->map('training_requirements', TrainingController::class, 'requirements', $p('training_requirements'));
    $router->map('training_requirement_add', TrainingController::class, 'requirementAdd', $p('training_requirement_add'));
    $router->map('training_requirement_edit', TrainingController::class, 'requirementEdit', $p('training_requirement_edit'));
    $router->map('training_role_rules', TrainingController::class, 'rules', $p('training_role_rules'));
    $router->map('training_role_rule_add', TrainingController::class, 'ruleAdd', $p('training_role_rule_add'));
    $router->map('training_role_rule_edit', TrainingController::class, 'ruleEdit', $p('training_role_rule_edit'));
    $router->map('sop_signoffs',         TrainingController::class, 'signoffs', $p('sop_signoffs'));
    $router->map('sop_signoff_add',      TrainingController::class, 'signoffAdd', $p('sop_signoff_add'));
    $router->map('sop_signoff_edit',     TrainingController::class, 'signoffEdit', $p('sop_signoff_edit'));
    $router->map('training_records',     TrainingController::class, 'records', $p('training_records'));
    $router->map('training_record_add',  TrainingController::class, 'recordAdd', $p('training_record_add'));
    $router->map('training_record_edit', TrainingController::class, 'recordEdit', $p('training_record_edit'));
    $router->map('external_certificates', ExternalCertificateController::class, 'index', $p('external_certificates'));
    $router->map('external_certificate_add', ExternalCertificateController::class, 'add', $p('external_certificate_add'));
    $router->map('external_certificate_edit', ExternalCertificateController::class, 'edit', $p('external_certificate_edit'));
    $router->map('external_certificate_view', ExternalCertificateController::class, 'view', $p('external_certificate_view'));
    $router->map('electronic_signatures', ElectronicSignatureController::class, 'index', $p('electronic_signatures'));
    $router->map('electronic_signature_add', ElectronicSignatureController::class, 'add', $p('electronic_signature_add'));
    $router->map('electronic_signature_edit', ElectronicSignatureController::class, 'edit', $p('electronic_signature_edit'));
    $router->map('approval_signature_add', ElectronicSignatureController::class, 'approvalAdd', $p('approval_signature_add'));

    // Premises & Equipment
    $router->map('premises_equipment', PremisesEquipmentController::class, 'index', $p('premises_equipment'));
    $router->map('premises_equipment_add', PremisesEquipmentController::class, 'add', $p('premises_equipment_add'));
    $router->map('premises_equipment_edit', PremisesEquipmentController::class, 'edit', $p('premises_equipment_edit'));
    $router->map('premises_equipment_view', PremisesEquipmentController::class, 'view', $p('premises_equipment_view'));
    $router->map('calibration_add', PremisesEquipmentController::class, 'calibrationAdd', $p('calibration_add'));
    $router->map('contractors', PremisesEquipmentController::class, 'contractors', $p('contractors'));
    $router->map('contractor_add', PremisesEquipmentController::class, 'contractorAdd', $p('contractor_add'));
    $router->map('contractor_edit', PremisesEquipmentController::class, 'contractorEdit', $p('contractor_edit'));
    $router->map('contractor_view', PremisesEquipmentController::class, 'contractorView', $p('contractor_view'));
    $router->map('site_contractor_add', SiteContractorController::class, 'add', $p('site_contractor_add'));
    $router->map('site_contractor_edit', SiteContractorController::class, 'edit', $p('site_contractor_edit'));
    $router->map('site_contractor_void', SiteContractorController::class, 'void', $p('site_contractor_void'));
    $router->map('site_contractor_view', SiteContractorController::class, 'view', $p('site_contractor_view'));
    $router->map('temperature_mappings', TemperatureMappingController::class, 'index', $p('temperature_mappings'));
    $router->map('temperature_mapping_add', TemperatureMappingController::class, 'add', $p('temperature_mapping_add'));
    $router->map('temperature_mapping_edit', TemperatureMappingController::class, 'edit', $p('temperature_mapping_edit'));
    $router->map('temperature_mapping_view', TemperatureMappingController::class, 'view', $p('temperature_mapping_view'));
    $router->map('temperature_reviews', TemperatureReviewController::class, 'index', $p('temperature_reviews'));
    $router->map('temperature_review_add', TemperatureReviewController::class, 'add', $p('temperature_review_add'));
    $router->map('temperature_review_edit', TemperatureReviewController::class, 'edit', $p('temperature_review_edit'));
    $router->map('temperature_review_view', TemperatureReviewController::class, 'view', $p('temperature_review_view'));
    $router->map('temperature_excursions', TemperatureExcursionController::class, 'index', $p('temperature_excursions'));
    $router->map('temperature_excursion_add', TemperatureExcursionController::class, 'add', $p('temperature_excursion_add'));
    $router->map('temperature_excursion_edit', TemperatureExcursionController::class, 'edit', $p('temperature_excursion_edit'));
    $router->map('temperature_excursion_view', TemperatureExcursionController::class, 'view', $p('temperature_excursion_view'));

    $router->map('premises_checks', SiteComplianceController::class, 'premisesChecks', $p('premises_checks'));
    $router->map('premises_check_add', SiteComplianceController::class, 'premisesCheckAdd', $p('premises_check_add'));
    $router->map('premises_check_edit', SiteComplianceController::class, 'premisesCheckEdit', $p('premises_check_edit'));
    $router->map('premises_check_view', SiteComplianceController::class, 'premisesCheckView', $p('premises_check_view'));
    $router->map('cleaning_logs', SiteComplianceController::class, 'cleaningLogs', $p('cleaning_logs'));
    $router->map('cleaning_log_add', SiteComplianceController::class, 'cleaningLogAdd', $p('cleaning_log_add'));
    $router->map('cleaning_log_edit', SiteComplianceController::class, 'cleaningLogEdit', $p('cleaning_log_edit'));
    $router->map('cleaning_log_view', SiteComplianceController::class, 'cleaningLogView', $p('cleaning_log_view'));
    $router->map('pest_control_logs', SiteComplianceController::class, 'pestControlLogs', $p('pest_control_logs'));
    $router->map('pest_control_log_add', SiteComplianceController::class, 'pestControlLogAdd', $p('pest_control_log_add'));
    $router->map('pest_control_log_edit', SiteComplianceController::class, 'pestControlLogEdit', $p('pest_control_log_edit'));
    $router->map('pest_control_log_view', SiteComplianceController::class, 'pestControlLogView', $p('pest_control_log_view'));
    $router->map('fire_safety_records', SiteComplianceController::class, 'fireSafetyRecords', $p('fire_safety_records'));
    $router->map('fire_safety_record_add', SiteComplianceController::class, 'fireSafetyRecordAdd', $p('fire_safety_record_add'));
    $router->map('fire_safety_record_edit', SiteComplianceController::class, 'fireSafetyRecordEdit', $p('fire_safety_record_edit'));
    $router->map('fire_safety_record_view', SiteComplianceController::class, 'fireSafetyRecordView', $p('fire_safety_record_view'));

    // Accounts & Tax (Stage 3)
        // Customer Proforma / Invoices
    $router->map('customer_invoices', CustomerInvoiceController::class, 'index', $p('customer_invoices'));
    $router->map('customer_invoice_add', CustomerInvoiceController::class, 'add', $p('customer_invoice_add'));
    $router->map('customer_invoice_edit', CustomerInvoiceController::class, 'edit', $p('customer_invoice_edit'));
    $router->map('customer_invoice_document', CustomerInvoiceController::class, 'document', $p('customer_invoice_document'));
    $router->map('customer_invoice_view', CustomerInvoiceController::class, 'view', $p('customer_invoice_view'));
    $router->map('supplier_invoices', SupplierInvoiceController::class, 'index', $p('supplier_invoices'));
    $router->map('supplier_invoice_add', SupplierInvoiceController::class, 'add', $p('supplier_invoice_add'));
    $router->map('supplier_invoice_edit', SupplierInvoiceController::class, 'edit', $p('supplier_invoice_edit'));
    $router->map('supplier_invoice_view', SupplierInvoiceController::class, 'view', $p('supplier_invoice_view'));
    $router->map('contractor_invoices', ContractorInvoiceController::class, 'index', $p('contractor_invoices'));
    $router->map('contractor_invoice_add', ContractorInvoiceController::class, 'add', $p('contractor_invoice_add'));
    $router->map('contractor_invoice_edit', ContractorInvoiceController::class, 'edit', $p('contractor_invoice_edit'));
    $router->map('contractor_invoice_view', ContractorInvoiceController::class, 'view', $p('contractor_invoice_view'));
    $router->map('asset_purchases', AssetPurchaseController::class, 'index', $p('asset_purchases'));
    $router->map('asset_purchase_add', AssetPurchaseController::class, 'add', $p('asset_purchase_add'));
    $router->map('asset_purchase_edit', AssetPurchaseController::class, 'edit', $p('asset_purchase_edit'));
    $router->map('asset_purchase_view', AssetPurchaseController::class, 'view', $p('asset_purchase_view'));
    $router->map('tax_categories', TaxCategoryController::class, 'index', $p('tax_categories'));
    $router->map('tax_category_add', TaxCategoryController::class, 'add', $p('tax_category_add'));
    $router->map('tax_category_edit', TaxCategoryController::class, 'edit', $p('tax_category_edit'));
    $router->map('tax_category_view', TaxCategoryController::class, 'view', $p('tax_category_view'));

$router->map('accounts_finance', AccountsFinanceController::class, 'index', $p('accounts_finance'));
    $router->map('payment_tracker', AccountsFinanceController::class, 'payments', $p('payment_tracker'));
    $router->map('accounts_cash_flow', AccountsFinanceController::class, 'cashFlow', $p('accounts_cash_flow'));
    $router->map('accounts_invoice_payment', AccountsFinanceController::class, 'invoicePayment', $p('accounts_invoice_payment'));
    $router->map('vat_report', AccountsFinanceController::class, 'vat', $p('vat_report'));
    $router->map('account_statements', AccountStatementController::class, 'index', $p('account_statements'));
    $router->map('account_statement_add', AccountStatementController::class, 'add', $p('account_statement_add'));
    $router->map('account_statement_view', AccountStatementController::class, 'view', $p('account_statement_view'));
    $router->map('accountant_export_pack', AccountsFinanceController::class, 'exportPack', $p('accountant_export_pack'));
    $router->map('credit_notes', AccountsFinanceController::class, 'creditNotes', $p('credit_notes'));
    $router->map('credit_note_add', AccountsFinanceController::class, 'creditNoteAdd', $p('credit_note_add'));
    $router->map('credit_note_view', AccountsFinanceController::class, 'creditNoteView', $p('credit_note_view'));
    $router->map('accounts_communications', AccountsFinanceController::class, 'communications', $p('accounts_communications'));
    $router->map('accounts_communication_add', AccountsFinanceController::class, 'communicationAdd', $p('accounts_communication_add'));
    $router->map('accounting_integrations', AccountingIntegrationController::class, 'index', $p('accounting_integrations'));
    $router->map('accounting_integration_add', AccountingIntegrationController::class, 'edit', $p('accounting_integration_add'));
    $router->map('accounting_integration_edit', AccountingIntegrationController::class, 'edit', $p('accounting_integration_edit'));
    $router->map('secure_credentials', SecureCredentialController::class, 'index', $p('secure_credentials'));
    $router->map('secure_credential_add', SecureCredentialController::class, 'add', $p('secure_credential_add'));
    $router->map('secure_credential_edit', SecureCredentialController::class, 'edit', $p('secure_credential_edit'));
    $router->map('secure_credential_reveal', SecureCredentialController::class, 'reveal', $p('secure_credential_reveal'));
    $router->map('secure_credential_view', SecureCredentialController::class, 'view', $p('secure_credential_view'));
    $router->map('cold_chain_imports', ColdChainImportController::class, 'index', $p('cold_chain_imports'));
    $router->map('cold_chain_import_add', ColdChainImportController::class, 'add', $p('cold_chain_import_add'));
    $router->map('cold_chain_import_view', ColdChainImportController::class, 'view', $p('cold_chain_import_view'));
    // Production hardening / release readiness
    $router->map('system_health', SystemHealthController::class, 'index', $p('system_health'));
    $router->map('data_imports', DataImportController::class, 'index', $p('data_imports'));
    $router->map('data_import_add', DataImportController::class, 'add', $p('data_import_add'));
    $router->map('data_import_view', DataImportController::class, 'view', $p('data_import_view'));
    $router->map('data_import_template', DataImportController::class, 'template', $p('data_import_template'));
    $router->map('it_portal_admin', ItPortalAdminController::class, 'index', $p('it_portal_admin'));
    $router->map('it_change_add', ItPortalAdminController::class, 'changeAdd', $p('it_change_add'));
    $router->map('developer_access_add', ItPortalAdminController::class, 'developerAdd', $p('developer_access_add'));
    $router->map('backup_record_add', ItPortalAdminController::class, 'backupAdd', $p('backup_record_add'));

    // Global Contact Directory / Communication Log
    $router->map('contact_directory', ContactDirectoryController::class, 'index', $p('contact_directory'));
    $router->map('party_contact_save', PartyContactController::class, 'save', $p('party_contact_save'));
    $router->map('party_contact_void', PartyContactController::class, 'void', $p('party_contact_void'));
    $router->map('communication_logs', ContactDirectoryController::class, 'communications', $p('communication_logs'));
    $router->map('communication_log_add', ContactDirectoryController::class, 'communicationAdd', $p('communication_log_add'));
    // Technical Agreements
    $router->map('technical_agreements', TechnicalAgreementController::class, 'index', $p('technical_agreements'));
    $router->map('technical_agreement_add', TechnicalAgreementController::class, 'add', $p('technical_agreement_add'));
    $router->map('technical_agreement_edit', TechnicalAgreementController::class, 'edit', $p('technical_agreement_edit'));
    $router->map('technical_agreement_view', TechnicalAgreementController::class, 'view', $p('technical_agreement_view'));
    // Returns
    $router->map('returns', ReturnController::class, 'index', $p('returns'));
    $router->map('return_add', ReturnController::class, 'add', $p('return_add'));
    $router->map('return_edit', ReturnController::class, 'edit', $p('return_edit'));
    $router->map('return_view', ReturnController::class, 'view', $p('return_view'));
    // Customer / Supplier Qualification
    $router->map('qualifications', QualificationController::class, 'index', $p('qualifications'));
    $router->map('qualification_add', QualificationController::class, 'add', $p('qualification_add'));
    $router->map('qualification_edit', QualificationController::class, 'edit', $p('qualification_edit'));
    $router->map('qualification_view', QualificationController::class, 'view', $p('qualification_view'));
    // MHRA Inspection History
    $router->map('mhra_inspections', MhraInspectionController::class, 'index', $p('mhra_inspections'));
    $router->map('mhra_inspection_add', MhraInspectionController::class, 'add', $p('mhra_inspection_add'));
    $router->map('mhra_inspection_edit', MhraInspectionController::class, 'edit', $p('mhra_inspection_edit'));
    $router->map('mhra_inspection_view', MhraInspectionController::class, 'view', $p('mhra_inspection_view'));
    // Account Reopening
    $router->map('account_reopenings', AccountReopeningController::class, 'index', $p('account_reopenings'));
    $router->map('account_reopening_add', AccountReopeningController::class, 'add', $p('account_reopening_add'));
    $router->map('account_reopening_edit', AccountReopeningController::class, 'edit', $p('account_reopening_edit'));
    $router->map('account_reopening_view', AccountReopeningController::class, 'view', $p('account_reopening_view'));
    // Company & Sites
    $router->map('company_sites', CompanySiteController::class, 'index', $p('company_sites'));
    $router->map('company_profile_add', CompanySiteController::class, 'companyAdd', $p('company_profile_add'));
    $router->map('company_profile_edit', CompanySiteController::class, 'companyEdit', $p('company_profile_edit'));
    $router->map('company_profile_view', CompanySiteController::class, 'companyView', $p('company_profile_view'));
    $router->map('company_site_add', CompanySiteController::class, 'siteAdd', $p('company_site_add'));
    $router->map('company_site_edit', CompanySiteController::class, 'siteEdit', $p('company_site_edit'));
    $router->map('company_site_view', CompanySiteController::class, 'siteView', $p('company_site_view'));
    $router->map('emergency_contact_add', CompanySiteController::class, 'contactAdd', $p('emergency_contact_add'));
    $router->map('emergency_contact_edit', CompanySiteController::class, 'contactEdit', $p('emergency_contact_edit'));

    $router->map('wda_licence_add', WdaLicenceController::class, 'add', $p('wda_licence_add'));
    $router->map('wda_licence_edit', WdaLicenceController::class, 'edit', $p('wda_licence_edit'));
    $router->map('wda_licence_view', WdaLicenceController::class, 'view', $p('wda_licence_view'));

    // Stage 4 Advanced Tools
    $router->map('advanced_reports', AdvancedToolController::class, 'reports', $p('advanced_reports'));
    $router->map('advanced_report_add', AdvancedToolController::class, 'reportAdd', $p('advanced_report_add'));
    $router->map('advanced_report_view', AdvancedToolController::class, 'reportView', $p('advanced_report_view'));
    $router->map('advanced_qr_labels', AdvancedToolController::class, 'qrLabels', $p('advanced_qr_labels'));
    $router->map('qr_trace', QrTraceController::class, 'index', $p('qr_trace'));
    $router->map('qr_trace_batch', QrTraceController::class, 'batch', $p('qr_trace_batch'));
    $router->map('qr_trace_asset', QrTraceController::class, 'asset', $p('qr_trace_asset'));
    $router->map('qr_trace_recall', QrTraceController::class, 'recall', $p('qr_trace_recall'));
    $router->map('ai_assistant', AiAssistantController::class, 'index', $p('ai_assistant'));
    $router->map('ai_assistant_add', AiAssistantController::class, 'add', $p('ai_assistant_add'));
    $router->map('ai_assistant_view', AiAssistantController::class, 'view', $p('ai_assistant_view'));

    // Purchase Orders
    $router->map('purchase_orders', PurchaseOrderController::class, 'index', $p('purchase_orders'));
    $router->map('po_add',          PurchaseOrderController::class, 'add', $p('po_add'));
    $router->map('po_edit',         PurchaseOrderController::class, 'edit', $p('po_edit'));
    $router->map('po_view',         PurchaseOrderController::class, 'view', $p('po_view'));

    // Deliveries
    $router->map('deliveries',     DeliveryController::class, 'index', $p('deliveries'));
    $router->map('delivery_add',   DeliveryController::class, 'add', $p('delivery_add'));
    $router->map('delivery_edit',  DeliveryController::class, 'edit', $p('delivery_edit'));
    $router->map('delivery_view',  DeliveryController::class, 'view', $p('delivery_view'));

    // Contracts
    $router->map('contracts',      ContractController::class, 'index', $p('contracts'));
    $router->map('contract_add',   ContractController::class, 'add', $p('contract_add'));
    $router->map('contract_edit',  ContractController::class, 'edit', $p('contract_edit'));
    $router->map('contract_view',  ContractController::class, 'view', $p('contract_view'));

    // Temperature Logs
    $router->map('temperature_logs',    TemperatureLogController::class, 'index', $p('temperature_logs'));
    $router->map('temperature_log_add', TemperatureLogController::class, 'add', $p('temperature_log_add'));
    $router->map('temperature_log_edit',TemperatureLogController::class, 'edit', $p('temperature_log_edit'));

    // Batch / Stock (GDP traceability register)
    // NOTE: 'stock_batch_recall' (batch/recall) and 'stock_batch_add'
    // (batch/create) MUST be registered before 'stock_batch_view'
    // (batch/{id}) -- Router::matchPretty() checks patterns in
    // registration order and a literal 2-segment path like
    // "batch/recall" would otherwise be swallowed by the earlier
    // {id} placeholder pattern (id="recall").
    $router->map('stock_batches',            StockBatchController::class, 'index', $p('stock_batches'));
    $router->map('stock_batch_add',          StockBatchController::class, 'add', $p('stock_batch_add'));
    $router->map('stock_batch_recall',       StockBatchController::class, 'recall', $p('stock_batch_recall'));
    $router->map('stock_transfers',      StockTransferController::class, 'index', $p('stock_transfers'));
    $router->map('stock_transfer_add',   StockTransferController::class, 'add', $p('stock_transfer_add'));
    $router->map('stock_transfer_edit',  StockTransferController::class, 'edit', $p('stock_transfer_edit'));
    $router->map('stock_transfer_view',  StockTransferController::class, 'view', $p('stock_transfer_view'));
    $router->map('stock_batch_edit',         StockBatchController::class, 'edit', $p('stock_batch_edit'));
    $router->map('stock_batch_movement_add', StockBatchController::class, 'addMovement', $p('stock_batch_movement_add'));
    $router->map('stock_batch_view',         StockBatchController::class, 'view', $p('stock_batch_view'));

    // Users (admin)
    $router->map('users',     UserController::class, 'index', $p('users'));
    $router->map('user_add',  UserController::class, 'add', $p('user_add'));
    $router->map('user_edit', UserController::class, 'edit', $p('user_edit'));

    // My Profile (any logged-in user)
    $router->map('profile', ProfileController::class, 'index', $p('profile'));

    // Permissions (admin)
    $router->map('permissions',      PermissionController::class, 'index', $p('permissions'));
    $router->map('permission_save',  PermissionController::class, 'save', $p('permission_save'));

    // Activity Log
    $router->map('activity_log', ActivityLogController::class, 'index', $p('activity_log'));

    // Site Settings (admin)
    $router->map('site_settings', SiteSettingController::class, 'index', $p('site_settings'));
    $router->map('organisation_config', OrganisationConfigController::class, 'index', $p('organisation_config'));
    $router->map('onboarding', OnboardingController::class, 'index', $p('onboarding'));

    // Notifications
    $router->map('notifications',          NotificationController::class, 'index', $p('notifications'));
    $router->map('notification_settings',  NotificationController::class, 'settings', $p('notification_settings'));

    // Reports
    $router->map('reports',                       ReportController::class, 'index', $p('reports'));
    $router->map('report_stock_levels',           ReportController::class, 'stockLevels', $p('report_stock_levels'));
    $router->map('report_financial_summary',      ReportController::class, 'financialSummary', $p('report_financial_summary'));
    $router->map('report_supplier_performance',   ReportController::class, 'supplierPerformance', $p('report_supplier_performance'));
    $router->map('report_compliance',             ReportController::class, 'compliance', $p('report_compliance'));
    $router->map('report_open_qms',               ReportController::class, 'openQms', $p('report_open_qms'));
    $router->map('report_training_overdue',       ReportController::class, 'trainingOverdue', $p('report_training_overdue'));
    $router->map('report_calibration_due',        ReportController::class, 'calibrationDue', $p('report_calibration_due'));
    $router->map('report_te_open',                ReportController::class, 'temperatureExcursionsOpen', $p('report_te_open'));
    $router->map('report_stock_expiry_risk',      ReportController::class, 'stockExpiryRisk', $p('report_stock_expiry_risk'));
    $router->map('report_approval_pending',       ReportController::class, 'approvalPending', $p('report_approval_pending'));
    $router->map('report_temperature_compliance', ReportController::class, 'temperatureCompliance', $p('report_temperature_compliance'));
    $router->map('report_inspection_readiness',   ReportController::class, 'inspectionReadiness', $p('report_inspection_readiness'));

    // Automation (was nav-linked but unwired)
    $router->map('email_reminders',        EmailReminderController::class, 'index', $p('email_reminders'));
    $router->map('email_reminder_add',     EmailReminderController::class, 'add', $p('email_reminder_add'));
    $router->map('email_reminder_dry_run', EmailReminderController::class, 'dryRun', $p('email_reminder_dry_run'));

    $router->map('scheduled_jobs',         ScheduledJobController::class, 'index', $p('scheduled_jobs'));
    $router->map('scheduled_job_add',      ScheduledJobController::class, 'add', $p('scheduled_job_add'));
    $router->map('scheduled_job_edit',     ScheduledJobController::class, 'edit', $p('scheduled_job_edit'));
    $router->map('scheduled_job_view',     ScheduledJobController::class, 'view', $p('scheduled_job_view'));
    $router->map('scheduled_job_dry_run',  ScheduledJobController::class, 'dryRun', $p('scheduled_job_dry_run'));

    $router->map('email_templates',          EmailTemplateController::class, 'index', $p('email_templates'));
    $router->map('email_template_add',       EmailTemplateController::class, 'add', $p('email_template_add'));
    $router->map('email_template_edit',      EmailTemplateController::class, 'edit', $p('email_template_edit'));
    $router->map('email_template_view',      EmailTemplateController::class, 'view', $p('email_template_view'));
    $router->map('email_template_settings',  EmailTemplateController::class, 'settings', $p('email_template_settings'));

    // Inspection evidence (GDP-valuable)
    $router->map('inspection_packs',      InspectionPackController::class, 'index', $p('inspection_packs'));
    $router->map('inspection_pack_add',   InspectionPackController::class, 'add', $p('inspection_pack_add'));
    $router->map('inspection_pack_edit',  InspectionPackController::class, 'edit', $p('inspection_pack_edit'));
    $router->map('inspection_pack_view',  InspectionPackController::class, 'view', $p('inspection_pack_view'));
    $router->map('validation_packs',      ValidationPackController::class, 'index', $p('validation_packs'));
    $router->map('validation_pack_add',   ValidationPackController::class, 'add', $p('validation_pack_add'));
    $router->map('validation_pack_edit',  ValidationPackController::class, 'edit', $p('validation_pack_edit'));
    $router->map('validation_pack_view',  ValidationPackController::class, 'view', $p('validation_pack_view'));
    $router->map('production_releases',     ProductionReleaseController::class, 'index', $p('production_releases'));
    $router->map('production_release_add',  ProductionReleaseController::class, 'add', $p('production_release_add'));
    $router->map('production_release_edit', ProductionReleaseController::class, 'edit', $p('production_release_edit'));
    $router->map('production_release_view', ProductionReleaseController::class, 'view', $p('production_release_view'));

    $router->map('export_history',        ExportHistoryController::class, 'index', $p('export_history'));
    $router->map('export_history_add',    ExportHistoryController::class, 'add', $p('export_history_add'));
    $router->map('export_history_edit',   ExportHistoryController::class, 'edit', $p('export_history_edit'));
    $router->map('export_history_view',   ExportHistoryController::class, 'view', $p('export_history_view'));

    // Auth-gated file downloads (uploads/ must not be web-readable)
    $router->map('file_download', \App\Controllers\FileController::class, 'download', $p('file_download'));

    // Installer
    $router->map('install', InstallController::class, 'index', $p('install'));
};
