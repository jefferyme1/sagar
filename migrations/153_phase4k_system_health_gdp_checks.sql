-- Phase 4k — System Health GDP integrity checks (capability marker)
-- Runtime checks live in SystemHealth model (site_id orphans, SoftLifecycle
-- markers, schema migration lag, search_index site_id, pest/fire free-text DROP).
-- Idempotent marker only.

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('153_phase4k_system_health_gdp_checks');
