-- Phase 4ac / key 278 — Expanded roles + RP/Inspector portals floor
-- Runtime: SystemHealth EXPECTED_MIGRATION_FLOOR = 278;
-- Permission::EXPECTED_MODULES includes rp_portal, inspector_portal.
-- Idempotent marker only.

INSERT IGNORE INTO schema_migrations_applied (migration_key)
VALUES ('278_phase4ac_roles_portals_floor_278');
