-- Phase 3h — Purchase Request status workflow engine
-- Adds status_changed_at. Transitions enforced in app (PurchaseRequest::TRANSITIONS).
-- part_received / fully_received may also be set by Goods Receiving. Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='purchase_requests' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `purchase_requests` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('074_phase3h_purchase_request_status_workflow');
