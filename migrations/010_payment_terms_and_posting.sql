-- Shared commercial payment terms on trading partners and operational documents.
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='customers' AND COLUMN_NAME='default_payment_terms_code');
SET @sql := IF(@c=0, 'ALTER TABLE customers ADD COLUMN default_payment_terms_code varchar(30) NOT NULL DEFAULT ''net_30'' AFTER payment_terms', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='suppliers' AND COLUMN_NAME='default_payment_terms_code');
SET @sql := IF(@c=0, 'ALTER TABLE suppliers ADD COLUMN default_payment_terms_code varchar(30) NOT NULL DEFAULT ''net_30'' AFTER payment_terms', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sales_orders' AND COLUMN_NAME='payment_terms_code');
SET @sql := IF(@c=0,
  'ALTER TABLE sales_orders
    ADD COLUMN payment_terms_code varchar(30) NOT NULL DEFAULT ''upfront'' AFTER payment_status,
    ADD COLUMN payment_terms_days smallint unsigned NOT NULL DEFAULT 0 AFTER payment_terms_code,
    ADD COLUMN payment_terms_label varchar(100) NOT NULL DEFAULT ''Upfront / Immediate'' AFTER payment_terms_days,
    ADD COLUMN payment_due_date date DEFAULT NULL AFTER payment_terms_label,
    ADD KEY idx_sales_payment_due (payment_due_date, payment_status)',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='purchase_requests' AND COLUMN_NAME='payment_terms_code');
SET @sql := IF(@c=0,
  'ALTER TABLE purchase_requests
    ADD COLUMN payment_terms_code varchar(30) NOT NULL DEFAULT ''net_30'' AFTER status,
    ADD COLUMN payment_terms_days smallint unsigned NOT NULL DEFAULT 30 AFTER payment_terms_code,
    ADD COLUMN payment_terms_label varchar(100) NOT NULL DEFAULT ''30 days'' AFTER payment_terms_days,
    ADD COLUMN payment_due_date date DEFAULT NULL AFTER payment_terms_label,
    ADD KEY idx_purchase_payment_due (payment_due_date, status)',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='customer_invoices' AND COLUMN_NAME='payment_terms_code');
SET @sql := IF(@c=0,
  'ALTER TABLE customer_invoices
    ADD COLUMN payment_terms_code varchar(30) NOT NULL DEFAULT ''upfront'' AFTER due_date,
    ADD COLUMN payment_terms_days smallint unsigned NOT NULL DEFAULT 0 AFTER payment_terms_code,
    ADD COLUMN payment_terms_label varchar(100) NOT NULL DEFAULT ''Upfront / Immediate'' AFTER payment_terms_days,
    ADD COLUMN issued_at datetime DEFAULT NULL AFTER payment_terms_label,
    ADD COLUMN posted_at datetime DEFAULT NULL AFTER issued_at,
    ADD KEY idx_customer_invoice_due (due_date, payment_status)',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='supplier_invoices' AND COLUMN_NAME='payment_terms_code');
SET @sql := IF(@c=0,
  'ALTER TABLE supplier_invoices
    ADD COLUMN payment_terms_code varchar(30) NOT NULL DEFAULT ''net_30'' AFTER due_date,
    ADD COLUMN payment_terms_days smallint unsigned NOT NULL DEFAULT 30 AFTER payment_terms_code,
    ADD COLUMN payment_terms_label varchar(100) NOT NULL DEFAULT ''30 days'' AFTER payment_terms_days,
    ADD COLUMN received_at datetime DEFAULT NULL AFTER payment_terms_label,
    ADD COLUMN posted_at datetime DEFAULT NULL AFTER received_at,
    ADD KEY idx_supplier_invoice_due (due_date, payment_status)',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- Normalize partner defaults from the existing free-text field where possible.
UPDATE customers SET default_payment_terms_code =
  CASE LOWER(TRIM(COALESCE(payment_terms,'')))
    WHEN 'upfront' THEN 'upfront' WHEN 'immediate' THEN 'upfront' WHEN 'cod' THEN 'upfront'
    WHEN '7 days' THEN 'net_7' WHEN '14 days' THEN 'net_14' WHEN '28 days' THEN 'net_28'
    WHEN '30 days' THEN 'net_30' WHEN '60 days' THEN 'net_60' WHEN '2 months' THEN 'net_60'
    WHEN '90 days' THEN 'net_90' WHEN '3 months' THEN 'net_90'
    WHEN '180 days' THEN 'net_180' WHEN '6 months' THEN 'net_180'
    ELSE default_payment_terms_code END;

UPDATE suppliers SET default_payment_terms_code =
  CASE LOWER(TRIM(COALESCE(payment_terms,'')))
    WHEN 'upfront' THEN 'upfront' WHEN 'immediate' THEN 'upfront' WHEN 'cod' THEN 'upfront'
    WHEN '7 days' THEN 'net_7' WHEN '14 days' THEN 'net_14' WHEN '28 days' THEN 'net_28'
    WHEN '30 days' THEN 'net_30' WHEN '60 days' THEN 'net_60' WHEN '2 months' THEN 'net_60'
    WHEN '90 days' THEN 'net_90' WHEN '3 months' THEN 'net_90'
    WHEN '180 days' THEN 'net_180' WHEN '6 months' THEN 'net_180'
    ELSE default_payment_terms_code END;

ALTER TABLE notifications MODIFY COLUMN alert_type enum(
  'licence_expiry','capa_overdue','stock_low','stock_out','po_overdue','delivery_overdue',
  'contract_expiry','audit_due','payment_overdue'
) NOT NULL;

-- Preserve old supplier invoices in the new operational/payables record set.
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='supplier_invoices' AND COLUMN_NAME='legacy_invoice_id');
SET @sql := IF(@c=0, 'ALTER TABLE supplier_invoices ADD COLUMN legacy_invoice_id int unsigned DEFAULT NULL, ADD UNIQUE KEY uq_supplier_invoice_legacy (legacy_invoice_id)', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='supplier_invoice_items' AND COLUMN_NAME='legacy_invoice_item_id');
SET @sql := IF(@c=0, 'ALTER TABLE supplier_invoice_items ADD COLUMN legacy_invoice_item_id int unsigned DEFAULT NULL, ADD UNIQUE KEY uq_supplier_invoice_item_legacy (legacy_invoice_item_id)', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

INSERT INTO supplier_invoices (
  invoice_number,supplier_id,supplier_invoice_number,invoice_date,due_date,
  payment_terms_code,payment_terms_days,payment_terms_label,
  net_amount,vat_amount,gross_amount,payment_status,notes,created_by,created_at,updated_at,
  legacy_invoice_id,received_at
)
SELECT CONCAT('LEG-',i.id),i.supplier_id,i.invoice_number,i.invoice_date,i.due_date,
       'custom',GREATEST(0,DATEDIFF(i.due_date,i.invoice_date)),'Legacy due date',
       i.subtotal,i.vat_amount,i.total_amount,i.status,i.notes,i.created_by,i.created_at,i.updated_at,
       i.id,IF(i.status='draft',NULL,i.created_at)
FROM invoices i
LEFT JOIN supplier_invoices si ON si.legacy_invoice_id=i.id
WHERE si.id IS NULL;

INSERT INTO supplier_invoice_items (
  supplier_invoice_id,product_name,batch_mode,quantity,list_price,unit_price,
  discount_percent,rebate_per_unit,net_unit_cost,vat_rate,vat_amount,line_total,gross_amount,
  legacy_invoice_item_id
)
SELECT si.id,ii.product_name,'pending',ii.quantity,ii.unit_price,ii.unit_price,
       0,0,ii.unit_price,ii.vat_rate,ROUND(ii.line_total*ii.vat_rate/100,2),ii.line_total,
       ROUND(ii.line_total+(ii.line_total*ii.vat_rate/100),2),ii.id
FROM invoice_items ii
JOIN supplier_invoices si ON si.legacy_invoice_id=ii.invoice_id
LEFT JOIN supplier_invoice_items sii ON sii.legacy_invoice_item_id=ii.id
WHERE sii.id IS NULL;
