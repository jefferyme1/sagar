-- Phase 1p — Site pest/fire free-text cutover → Contractor Master assignments
-- Clears placeholder free-text; columns retained read-only for archive.
-- Idempotent.

UPDATE site_profiles
SET pest_control_contractor = NULL
WHERE pest_control_contractor IS NOT NULL
  AND (
    TRIM(pest_control_contractor) = ''
    OR LOWER(pest_control_contractor) LIKE '%to be linked%'
    OR LOWER(pest_control_contractor) LIKE '%tba%'
    OR LOWER(pest_control_contractor) LIKE '%tbd%'
  );

UPDATE site_profiles
SET fire_safety_contractor = NULL
WHERE fire_safety_contractor IS NOT NULL
  AND (
    TRIM(fire_safety_contractor) = ''
    OR LOWER(fire_safety_contractor) LIKE '%to be linked%'
    OR LOWER(fire_safety_contractor) LIKE '%tba%'
    OR LOWER(fire_safety_contractor) LIKE '%tbd%'
  );

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('046_phase1p_site_contractor_freetext_cutover');
