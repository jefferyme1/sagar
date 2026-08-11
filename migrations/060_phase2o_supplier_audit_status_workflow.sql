-- Phase 2o — Supplier Audit status workflow engine
-- Adds lifecycle status + status_changed_at + closure_notes.
-- Transitions enforced in app (SupplierAudit::TRANSITIONS).
-- Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='supplier_audits' AND COLUMN_NAME='status');
SET @sql := IF(@c=0,
  'ALTER TABLE `supplier_audits` ADD COLUMN `status` enum(''planned'',''in_progress'',''report_draft'',''capa_required'',''closed'',''void'') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT ''report_draft'' AFTER `capa_status`, ADD KEY `idx_sa_status` (`status`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='supplier_audits' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `supplier_audits` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='supplier_audits' AND COLUMN_NAME='closure_notes');
SET @sql := IF(@c=0,
  'ALTER TABLE `supplier_audits` ADD COLUMN `closure_notes` text COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `status_changed_at`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Backfill once (before migration key is recorded): completed / no-CAPA → closed; open CAPA → capa_required
UPDATE `supplier_audits`
SET `status` = CASE
  WHEN `capa_required` = 1 AND `capa_status` IN ('open', 'in_progress', 'overdue') THEN 'capa_required'
  WHEN `capa_required` = 0 OR `capa_status` IN ('completed', 'not_required') THEN 'closed'
  ELSE 'report_draft'
END
WHERE NOT EXISTS (
  SELECT 1 FROM `schema_migrations_applied` WHERE `migration_key` = '060_phase2o_supplier_audit_status_workflow'
);

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('060_phase2o_supplier_audit_status_workflow');
