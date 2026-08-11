-- Phase 3n — Supplier Invoice payment_status workflow engine
-- Uses existing enum only. Commercial advance: draft→received/pending→sent_to_accountant.
-- Payment posting (part_paid/paid/overdue) stays on Accounts & Tax.
-- No e-sign (never used for issue). Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='supplier_invoices' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `supplier_invoices` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `payment_status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('084_phase3n_supplier_invoice_status_workflow');
