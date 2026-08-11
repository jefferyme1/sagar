-- Phase 3s — Contractor Invoice status workflow engine
-- Uses existing enum only. Commercial advance: draft→sent/pending→sent_to_accountant/exported.
-- Payment posting (part_paid/paid/overdue) stays on Accounts & Tax / form accounts path.
-- Cancel via SoftLifecycle. No e-sign. Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='contractor_invoices' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `contractor_invoices` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('091_phase3s_contractor_invoice_status_workflow');
