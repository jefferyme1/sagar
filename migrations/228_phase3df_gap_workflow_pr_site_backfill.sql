-- Phase 3df / key 228 — backfill NULL site_id on gdp_gap_analyses, workflow_tasks, production_releases
-- Columns already exist (024 / 022 / 026). Creator primary → first active site.
-- SoftLifecycle / TRANSITIONS unchanged. Idempotent.

-- ── gdp_gap_analyses ────────────────────────────────────────────────
UPDATE gdp_gap_analyses g
SET g.site_id = (
  SELECT usa.site_id FROM user_site_assignments usa
  WHERE usa.user_id = COALESCE(g.created_by, g.assessed_by) AND usa.status='active'
  ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1
)
WHERE g.site_id IS NULL AND COALESCE(g.created_by, g.assessed_by) IS NOT NULL;

UPDATE gdp_gap_analyses g
SET g.site_id = (
  SELECT sp.id FROM site_profiles sp
  WHERE sp.status IN ('active','under_review') OR sp.status IS NULL OR sp.status=''
  ORDER BY sp.id ASC LIMIT 1
)
WHERE g.site_id IS NULL;

SET @orphans := (SELECT COUNT(*) FROM gdp_gap_analyses WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='gdp_gap_analyses' AND CONSTRAINT_NAME='fk_gdp_gap_analyses_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `gdp_gap_analyses` ADD CONSTRAINT `fk_gdp_gap_analyses_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ── workflow_tasks ──────────────────────────────────────────────────
UPDATE workflow_tasks wt
SET wt.site_id = (
  SELECT usa.site_id FROM user_site_assignments usa
  WHERE usa.user_id = wt.created_by AND usa.status='active'
  ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1
)
WHERE wt.site_id IS NULL AND wt.created_by IS NOT NULL;

UPDATE workflow_tasks wt
SET wt.site_id = (
  SELECT usa.site_id FROM user_site_assignments usa
  WHERE usa.user_id = wt.assigned_to AND usa.status='active'
  ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1
)
WHERE wt.site_id IS NULL AND wt.assigned_to IS NOT NULL;

UPDATE workflow_tasks wt
SET wt.site_id = (
  SELECT sp.id FROM site_profiles sp
  WHERE sp.status IN ('active','under_review') OR sp.status IS NULL OR sp.status=''
  ORDER BY sp.id ASC LIMIT 1
)
WHERE wt.site_id IS NULL;

SET @orphans := (SELECT COUNT(*) FROM workflow_tasks WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='workflow_tasks' AND CONSTRAINT_NAME='fk_workflow_tasks_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `workflow_tasks` ADD CONSTRAINT `fk_workflow_tasks_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ── production_releases ─────────────────────────────────────────────
UPDATE production_releases pr
SET pr.site_id = (
  SELECT usa.site_id FROM user_site_assignments usa
  WHERE usa.user_id = COALESCE(pr.created_by, pr.requested_by) AND usa.status='active'
  ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1
)
WHERE pr.site_id IS NULL AND COALESCE(pr.created_by, pr.requested_by) IS NOT NULL;

UPDATE production_releases pr
SET pr.site_id = (
  SELECT sp.id FROM site_profiles sp
  WHERE sp.status IN ('active','under_review') OR sp.status IS NULL OR sp.status=''
  ORDER BY sp.id ASC LIMIT 1
)
WHERE pr.site_id IS NULL;

SET @orphans := (SELECT COUNT(*) FROM production_releases WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='production_releases' AND CONSTRAINT_NAME='fk_production_releases_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `production_releases` ADD CONSTRAINT `fk_production_releases_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('228_phase3df_gap_workflow_pr_site_backfill');
