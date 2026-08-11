-- Phase 4o — Report + DashboardAnalytics void-aware financial/training KPIs (capability marker)
-- Runtime: exclude payment_status/status void (and cancelled) from financial aggregates;
-- training_overdue excludes SoftLifecycle void.
-- Idempotent marker only.

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('230_phase4o_report_dashboard_void_kpis');
