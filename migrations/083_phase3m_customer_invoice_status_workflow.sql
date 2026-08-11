-- Phase 3m — Customer Invoice payment_status workflow engine
-- Uses existing enum only. Commercial advance: draft→sent/pending→sent_to_accountant.
-- Payment posting (part_paid/paid/overdue/credit_note_issued) stays on Accounts & Tax.
-- No e-sign (never used for issue). Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='customer_invoices' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `customer_invoices` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `payment_status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('083_phase3m_customer_invoice_status_workflow');
