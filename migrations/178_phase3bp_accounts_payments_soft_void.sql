-- Phase 3bp — Accounts Payments SoftLifecycle soft void
-- payment_status += void; void_reason + status_changed_at.
-- SoftLifecycle void (status column=payment_status); hard delete blocked in app.
-- Idempotent.

SET @c := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='accounts_payments' AND COLUMN_NAME='payment_status' AND COLUMN_TYPE LIKE '%void%'
);
SET @sql := IF(@c=0,
  'ALTER TABLE `accounts_payments` MODIFY COLUMN `payment_status` enum(''pending'',''part_paid'',''paid'',''overdue'',''cancelled'',''void'') NOT NULL DEFAULT ''pending''',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='accounts_payments' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `accounts_payments` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `payment_status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='accounts_payments' AND COLUMN_NAME='void_reason');
SET @sql := IF(@c=0,
  'ALTER TABLE `accounts_payments` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status_changed_at`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('178_phase3bp_accounts_payments_soft_void');
