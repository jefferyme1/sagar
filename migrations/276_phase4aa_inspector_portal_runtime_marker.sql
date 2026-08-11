-- Phase 4aa — Inspector Portal runtime
-- Route /inspector-portal, module inspector_portal, access: inspector|admin;
-- blocks when users.inspector_access_until is set and expired.
-- Idempotent marker only.

INSERT IGNORE INTO schema_migrations_applied (migration_key)
VALUES ('276_phase4aa_inspector_portal_runtime_marker');
