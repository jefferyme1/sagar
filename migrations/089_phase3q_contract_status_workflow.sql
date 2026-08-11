-- Phase 3q — Contract status workflow engine
-- Statuses already on table: draft, active, expired, renewed, terminated, void.
-- Path draft→active→expired|terminated|renewed. SoftLifecycle void. E-sign on activate/terminate. Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='contracts' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `contracts` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('089_phase3q_contract_status_workflow');
