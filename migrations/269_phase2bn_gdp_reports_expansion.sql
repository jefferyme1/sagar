-- Phase 2bn — GDP Reports expansion (app-layer marker)
-- Adds Open QMS, Training overdue, Calibration due, TE open, Stock expiry,
-- Approval pending, Temp compliance, Inspection readiness report pages.
-- No schema change required (aggregate queries only). Idempotent.

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('269_phase2bn_gdp_reports_expansion');
