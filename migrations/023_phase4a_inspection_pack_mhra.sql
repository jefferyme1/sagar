-- Phase 4a — Inspection pack hardening (MHRA FK + soft void readiness)
-- Idempotent.

SET @c := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inspection_report_packs' AND COLUMN_NAME='mhra_inspection_id'
);
SET @s := IF(@c=0,
  'ALTER TABLE `inspection_report_packs` ADD COLUMN `mhra_inspection_id` int(10) UNSIGNED DEFAULT NULL AFTER `prepared_by`, ADD KEY `idx_irp_mhra` (`mhra_inspection_id`)',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Refresh stale section routes on existing packs (best-effort)
UPDATE inspection_report_pack_items SET source_route='/company-sites' WHERE section_key='company' AND (source_route IS NULL OR source_route IN ('/company-sites','/company'));
UPDATE inspection_report_pack_items SET source_route='/gdp-gap-analysis' WHERE section_key='qms' AND source_route LIKE '%gdp%';
UPDATE inspection_report_pack_items SET source_route='/recall' WHERE section_key='stock' AND (source_route LIKE '%batch%' OR source_route LIKE '%recall%');
UPDATE inspection_report_pack_items SET source_route='/training-matrix' WHERE section_key='training';
UPDATE inspection_report_pack_items SET source_route='/premises-equipment' WHERE section_key='premises';
UPDATE inspection_report_pack_items SET source_route='/accounts' WHERE section_key='accounts';
UPDATE inspection_report_pack_items SET source_route='/audit' WHERE section_key='audit';

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('023_phase4a_inspection_pack_mhra');
