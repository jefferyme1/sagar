-- Phase 1bh — Customer/Supplier verification_status for verification pack workflow.
-- Values: draft → sent_for_verification → signed_received → approved.
-- Separate from approval_status / approved_status (trade gate). Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='customers' AND COLUMN_NAME='verification_status');
SET @sql := IF(@c=0,
  'ALTER TABLE `customers` ADD COLUMN `verification_status` enum(''draft'',''sent_for_verification'',''signed_received'',''approved'') NOT NULL DEFAULT ''draft'' AFTER `approval_status`, ADD KEY `idx_customers_verification` (`verification_status`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='suppliers' AND COLUMN_NAME='verification_status');
SET @sql := IF(@c=0,
  'ALTER TABLE `suppliers` ADD COLUMN `verification_status` enum(''draft'',''sent_for_verification'',''signed_received'',''approved'') NOT NULL DEFAULT ''draft'' AFTER `approved_status`, ADD KEY `idx_suppliers_verification` (`verification_status`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('279_phase1bh_party_verification_status');
