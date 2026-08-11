-- Phase 3b — Recall Finder ↔ Recall case linkage
-- Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='recalls' AND COLUMN_NAME='finder_run_id');
SET @s := IF(@c=0, 'ALTER TABLE `recalls` ADD COLUMN `finder_run_id` int(10) UNSIGNED DEFAULT NULL AFTER `capa_id`, ADD KEY `idx_recalls_finder_run` (`finder_run_id`)', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c2 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='recall_finder_runs' AND COLUMN_NAME='recall_id');
SET @s2 := IF(@c2=0, 'ALTER TABLE `recall_finder_runs` ADD COLUMN `recall_id` int(10) UNSIGNED DEFAULT NULL AFTER `customer_count`, ADD KEY `idx_rfr_recall` (`recall_id`)', 'SELECT 1');
PREPARE stmt2 FROM @s2; EXECUTE stmt2; DEALLOCATE PREPARE stmt2;

SET @c3 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='recall_finder_runs' AND COLUMN_NAME='results_json');
SET @s3 := IF(@c3=0, 'ALTER TABLE `recall_finder_runs` ADD COLUMN `results_json` mediumtext DEFAULT NULL AFTER `search_json`', 'SELECT 1');
PREPARE stmt3 FROM @s3; EXECUTE stmt3; DEALLOCATE PREPARE stmt3;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('017_phase3b_recall_finder_linkage');
