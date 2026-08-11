-- Phase 3dd / key 226 — document_controls + forms_templates site_id → site_profiles
-- No applicable_site field: company-wide may omit site_id (SystemHealth exception like SOPs).
-- Soft backfill from creator primary site only (no forced first-site — leftovers stay company-wide NULL).
-- SoftLifecycle / TRANSITIONS unchanged. Idempotent.

-- ── document_controls ───────────────────────────────────────────────
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='document_controls' AND COLUMN_NAME='site_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `document_controls` ADD COLUMN `site_id` int unsigned DEFAULT NULL AFTER `created_by`, ADD KEY `idx_doc_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE document_controls d
SET d.site_id = (
  SELECT usa.site_id FROM user_site_assignments usa
  WHERE usa.user_id = d.created_by AND usa.status='active'
  ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1
)
WHERE d.site_id IS NULL AND d.created_by IS NOT NULL;

SET @orphans := (SELECT COUNT(*) FROM document_controls WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='document_controls' AND CONSTRAINT_NAME='fk_document_controls_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `document_controls` ADD CONSTRAINT `fk_document_controls_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ── forms_templates ─────────────────────────────────────────────────
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='forms_templates' AND COLUMN_NAME='site_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `forms_templates` ADD COLUMN `site_id` int unsigned DEFAULT NULL AFTER `created_by`, ADD KEY `idx_ft_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE forms_templates ft
SET ft.site_id = (
  SELECT usa.site_id FROM user_site_assignments usa
  WHERE usa.user_id = ft.created_by AND usa.status='active'
  ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1
)
WHERE ft.site_id IS NULL AND ft.created_by IS NOT NULL;

SET @orphans := (SELECT COUNT(*) FROM forms_templates WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='forms_templates' AND CONSTRAINT_NAME='fk_forms_templates_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `forms_templates` ADD CONSTRAINT `fk_forms_templates_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('226_phase3dd_document_forms_site_id');
