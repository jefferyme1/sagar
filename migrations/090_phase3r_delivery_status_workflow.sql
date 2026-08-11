-- Phase 3r — Delivery status workflow engine
-- Statuses already on table: pending, in_transit, arrived, checked, accepted, rejected, partial, void.
-- Forward logistics path. SoftLifecycle void. PO/GRN links preserved. Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='deliveries' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `deliveries` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('090_phase3r_delivery_status_workflow');
