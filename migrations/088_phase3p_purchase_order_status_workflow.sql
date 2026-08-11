-- Phase 3p — Purchase Order status workflow engine
-- Statuses already on table: draft, submitted, acknowledged, partially_received, received, cancelled, void.
-- Manual path draft→submitted→acknowledged (+ cancel from early). GRN/Delivery may set receive statuses.
-- SoftLifecycle void. Optional e-sign on submit. Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='purchase_orders' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `purchase_orders` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('088_phase3p_purchase_order_status_workflow');
