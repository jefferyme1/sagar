-- Phase 3be — DROP from_site / to_site VARCHAR snapshots on stock_transfers
-- Source of truth is from_site_id / to_site_id → site_profiles. Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='stock_transfers' AND COLUMN_NAME='from_site');
SET @sql := IF(@c>0, 'ALTER TABLE `stock_transfers` DROP COLUMN `from_site`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='stock_transfers' AND COLUMN_NAME='to_site');
SET @sql := IF(@c>0, 'ALTER TABLE `stock_transfers` DROP COLUMN `to_site`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('163_phase3be_drop_stock_transfer_site_varchars');
