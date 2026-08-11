-- Phase 4n — System Health stock_transfers from/to site FK check (capability marker)
-- Runtime: SystemHealth checks from_site_id/to_site_id (not site_id) on stock_transfers.
-- Idempotent marker only.

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('159_phase4n_system_health_transfer_site_fks');
