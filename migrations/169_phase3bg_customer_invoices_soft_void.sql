-- Phase 3bg — Customer Invoices SoftLifecycle soft void
-- payment_status += void; void_reason + status_changed_at; line items soft-void (no hard DELETE).
-- SoftLifecycle::void uses payment_status column. Commercial cancel removed from TRANSITIONS.
-- Idempotent.

SET @c := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='customer_invoices' AND COLUMN_NAME='payment_status' AND COLUMN_TYPE LIKE '%void%'
);
SET @sql := IF(@c=0,
  'ALTER TABLE `customer_invoices` MODIFY COLUMN `payment_status` enum(''draft'',''sent'',''pending'',''part_paid'',''paid'',''overdue'',''cancelled'',''credit_note_issued'',''sent_to_accountant'',''void'') NOT NULL DEFAULT ''draft''',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='customer_invoices' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `customer_invoices` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `payment_status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='customer_invoices' AND COLUMN_NAME='void_reason');
SET @sql := IF(@c=0,
  'ALTER TABLE `customer_invoices` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status_changed_at`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='customer_invoice_items' AND COLUMN_NAME='status');
SET @sql := IF(@c=0,
  'ALTER TABLE `customer_invoice_items` ADD COLUMN `status` enum(''active'',''void'') NOT NULL DEFAULT ''active'' AFTER `notes`, ADD KEY `idx_ci_items_status` (`status`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('169_phase3bg_customer_invoices_soft_void');
