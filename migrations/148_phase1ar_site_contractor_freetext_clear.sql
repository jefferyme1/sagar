-- Phase 1ar — Clear legacy pest/fire free-text on site_profiles
-- Source of truth is site_contractor_assignments (Phase 1p). Columns retained
-- for archive; DROP deferred until no read paths remain. Idempotent.

UPDATE site_profiles
SET pest_control_contractor = NULL
WHERE pest_control_contractor IS NOT NULL;

UPDATE site_profiles
SET fire_safety_contractor = NULL
WHERE fire_safety_contractor IS NOT NULL;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('148_phase1ar_site_contractor_freetext_clear');
