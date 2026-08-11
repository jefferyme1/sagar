-- Phase 4y — Role permission presets (runtime)
-- Runtime: PermissionSeeder templates for deputy_rp, qa, warehouse, accounts,
-- viewer (read-only GDP), inspector (read-only GDP), rp elevated QMS+esign.
-- Idempotent marker only.

INSERT IGNORE INTO schema_migrations_applied (migration_key)
VALUES ('274_phase4y_role_permission_presets_marker');
