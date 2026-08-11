-- Phase 3a — Stock Transfer site FKs + void reason
-- Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='stock_transfers' AND COLUMN_NAME='from_site_id');
SET @s := IF(@c=0, 'ALTER TABLE `stock_transfers` ADD COLUMN `from_site_id` int(10) UNSIGNED DEFAULT NULL AFTER `from_site`, ADD KEY `idx_st_from_site` (`from_site_id`)', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c2 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='stock_transfers' AND COLUMN_NAME='to_site_id');
SET @s2 := IF(@c2=0, 'ALTER TABLE `stock_transfers` ADD COLUMN `to_site_id` int(10) UNSIGNED DEFAULT NULL AFTER `to_site`, ADD KEY `idx_st_to_site` (`to_site_id`)', 'SELECT 1');
PREPARE stmt2 FROM @s2; EXECUTE stmt2; DEALLOCATE PREPARE stmt2;

SET @c3 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='stock_transfers' AND COLUMN_NAME='void_reason');
SET @s3 := IF(@c3=0, 'ALTER TABLE `stock_transfers` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status`', 'SELECT 1');
PREPARE stmt3 FROM @s3; EXECUTE stmt3; DEALLOCATE PREPARE stmt3;

-- Backfill site IDs from site_profiles by name match
UPDATE stock_transfers st
JOIN site_profiles sp ON sp.site_name = st.from_site
SET st.from_site_id = sp.id
WHERE st.from_site_id IS NULL;

UPDATE stock_transfers st
JOIN site_profiles sp ON sp.site_name = st.to_site
SET st.to_site_id = sp.id
WHERE st.to_site_id IS NULL;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('016_phase3a_stock_transfers');
