-- Phase 3bk — Contractor Invoices SoftLifecycle soft void
-- status += void; void_reason + status_changed_at; SoftLifecycle::void (replaces cancel).
-- No line-items table in schema; conditional soft-void if contractor_invoice_items exists.
-- Idempotent.

SET @c := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='contractor_invoices' AND COLUMN_NAME='status' AND COLUMN_TYPE LIKE '%void%'
);
SET @sql := IF(@c=0,
  'ALTER TABLE `contractor_invoices` MODIFY COLUMN `status` enum(''draft'',''sent'',''pending'',''part_paid'',''paid'',''overdue'',''cancelled'',''sent_to_accountant'',''exported'',''void'') NOT NULL DEFAULT ''pending''',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='contractor_invoices' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `contractor_invoices` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='contractor_invoices' AND COLUMN_NAME='void_reason');
SET @sql := IF(@c=0,
  'ALTER TABLE `contractor_invoices` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status_changed_at`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Optional line items (not in stock install.sql): soft-void column if table exists
SET @t := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='contractor_invoice_items');
SET @c := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='contractor_invoice_items' AND COLUMN_NAME='status'
);
SET @sql := IF(@t>0 AND @c=0,
  'ALTER TABLE `contractor_invoice_items` ADD COLUMN `status` enum(''active'',''void'') NOT NULL DEFAULT ''active'', ADD KEY `idx_coi_items_status` (`status`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('173_phase3bk_contractor_invoices_soft_void');
