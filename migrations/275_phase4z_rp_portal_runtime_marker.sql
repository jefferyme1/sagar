-- Phase 4z — RP Portal runtime
-- Route /rp-portal, module rp_portal, access: admin|rp|deputy_rp OR permission.
-- Idempotent marker only.

INSERT IGNORE INTO schema_migrations_applied (migration_key)
VALUES ('275_phase4z_rp_portal_runtime_marker');
