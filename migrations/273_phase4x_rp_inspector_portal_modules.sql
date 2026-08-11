-- Phase 4x — Seed RP Portal + Inspector Portal modules
-- Idempotent.

INSERT INTO `modules` (`name`, `slug`, `description`, `icon`, `sort_order`)
SELECT 'RP Portal', 'rp_portal', 'Responsible Person dashboard — CAPA, deviations, recalls, excursions, training, licences, SOP signoffs', 'person-badge', 4
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM modules WHERE slug='rp_portal');

INSERT INTO `modules` (`name`, `slug`, `description`, `icon`, `sort_order`)
SELECT 'Inspector Portal', 'inspector_portal', 'Read-only MHRA/inspector overview — WDA, SOPs, recalls, excursions, training, inspection packs', 'clipboard2-check', 5
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM modules WHERE slug='inspector_portal');

INSERT IGNORE INTO schema_migrations_applied (migration_key)
VALUES ('273_phase4x_rp_inspector_portal_modules');
