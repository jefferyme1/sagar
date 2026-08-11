-- Phase 3i — Sales Order status workflow engine
-- Adds status_changed_at. Transitions enforced in app (SalesOrder::TRANSITIONS).
-- partially_dispatched / dispatched may also be set by Dispatch. Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sales_orders' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `sales_orders` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('075_phase3i_sales_order_status_workflow');
