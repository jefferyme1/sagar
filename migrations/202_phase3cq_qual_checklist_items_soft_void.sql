-- Phase 3cq — qualification_checklist_items SoftLifecycle soft void
-- Domain workflow stays on `status` (not_started/received/verified/overdue/na).
-- SoftLifecycle uses `row_status` active/void (+ void_reason). Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='qualification_checklist_items' AND COLUMN_NAME='row_status');
SET @sql := IF(@c=0,
  'ALTER TABLE `qualification_checklist_items` ADD COLUMN `row_status` enum(''active'',''void'') NOT NULL DEFAULT ''active'' AFTER `status`, ADD KEY `idx_qci_row_status` (`row_status`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='qualification_checklist_items' AND COLUMN_NAME='void_reason');
SET @sql := IF(@c=0,
  'ALTER TABLE `qualification_checklist_items` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `row_status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('202_phase3cq_qual_checklist_items_soft_void');
