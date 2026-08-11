-- Phase 4u / key 245 — UI polish marker
-- Universal Back+Home topbar, product filter uniformity, analytics dashboard redesign.
-- Idempotent marker only (no schema change).

INSERT IGNORE INTO schema_migrations_applied (migration_key)
VALUES ('245_phase4u_ui_nav_analytics_polish');
